<?php

namespace Innoboxrr\LarapackGenerator\Tests\Feature;

use Innoboxrr\LarapackGenerator\Support\Import\Endpoints;
use Innoboxrr\LarapackGenerator\Support\Import\ImportDocument;
use Innoboxrr\LarapackGenerator\Support\Manifest;
use Innoboxrr\LarapackGenerator\Support\Verifier;
use Innoboxrr\LarapackGenerator\Tests\Support\FakeProject;
use Innoboxrr\LarapackGenerator\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;

/**
 * Una ruta escrita a mano que se declara conserva lo que un cliente nota de
 * ella: su nombre, aunque sea el de una acción CRUD; su URI, aunque sea la
 * raíz del archivo; sus restricciones y todos sus verbos.
 */
final class DeclaredEndpointsKeepRoutesTest extends TestCase
{
    /** @param  list<array<string, mixed>>  $endpoints */
    private function generate(array $endpoints): void
    {
        $this->useProject(FakeProject::library('Acme\\School\\'));
        $path = $this->project->path.'/laraimport.json';
        file_put_contents($path, json_encode(['models' => [], 'controllers' => [['name' => 'Desk', 'endpoints' => $endpoints]]]));

        $this->assertSame(Command::SUCCESS, $this->runCommand('larapack:import', ['jsonPath' => $path]), $this->lastOutput);
        $this->assertGeneratedPhpCompiles();
    }

    /** @return list<array<string, mixed>> */
    private function errors(): array
    {
        return array_values(array_filter((new Verifier(new Manifest($this->project->path)))->run(), fn (array $finding): bool => $finding['level'] === 'error'));
    }

    public function test_una_ruta_que_se_llama_como_una_accion_crud_no_es_un_rastro_si_la_declara_un_endpoint(): void
    {
        $this->generate([
            ['name' => 'updateDesk', 'method' => 'post', 'uri' => 'update', 'route_name' => 'update'],
            ['name' => 'showDesk', 'method' => 'get', 'uri' => 'show', 'route_name' => 'show'],
        ]);

        $this->assertStringContainsString("->name('update')", $this->project->read('routes/api/models/desk.php'));
        $this->assertSame([], $this->errors());
    }

    public function test_una_ruta_crud_que_nadie_declara_sigue_siendo_un_error(): void
    {
        $this->generate([['name' => 'updateDesk', 'method' => 'post', 'uri' => 'update', 'route_name' => 'update']]);
        $file = $this->project->path.'/routes/api/models/desk.php';
        file_put_contents($file, file_get_contents($file)."\nRoute::post('restore', [DeskController::class, 'updateDesk'])->name('restore');\n");

        $this->assertContains('route-not-declared', array_column($this->errors(), 'check'));
    }

    public function test_la_uri_vacia_es_la_raiz_del_archivo(): void
    {
        $this->generate([['name' => 'today', 'method' => 'get', 'uri' => '', 'route_name' => 'index']]);

        $this->assertStringContainsString("Route::get('', [DeskController::class, 'today'])", $this->project->read('routes/api/models/desk.php'));
        $this->assertSame([], $this->errors());
        $this->assertSame('today', Endpoints::uri(['name' => 'today']), 'sin declararla, sigue saliendo del nombre');
    }

    public function test_wheres_restringe_el_parametro_y_el_test_generado_llega_a_la_ruta(): void
    {
        $this->generate([
            ['name' => 'piece', 'method' => 'get', 'uri' => 'pieces/{uuid}/{kind}', 'wheres' => ['uuid' => '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}', 'kind' => "Users|O'Hara"]],
        ]);

        $routes = $this->project->read('routes/api/models/desk.php');
        $this->assertStringContainsString("->where('uuid', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}')", $routes);
        $this->assertStringContainsString("->where('kind', 'Users|O\\'Hara')", $routes, 'es texto, no código');
        $this->assertStringContainsString("['uuid' => '00000000-0000-4000-8000-000000000000', 'kind' => 'Users']", $this->project->read('tests/Feature/Endpoints/Desk/PieceTest.php'));
        $this->assertSame([], $this->errors());
    }

    public function test_also_registra_los_demas_verbos_en_la_misma_ruta(): void
    {
        $this->generate([
            ['name' => 'state', 'method' => 'get', 'also' => ['post', 'put']],
            ['name' => 'preflight', 'method' => 'options', 'uri' => 'state', 'public' => true, 'middleware' => ['throttle:60,1']],
        ]);

        $routes = $this->project->read('routes/api/models/desk.php');
        $this->assertStringContainsString("Route::match(['get', 'post', 'put'], 'state', [DeskController::class, 'state'])", $routes);
        $this->assertStringContainsString("Route::options('state', [DeskController::class, 'preflight'])", $routes);
        $this->assertSame([], $this->errors());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalid(): array
    {
        return [
            'restringe un parámetro que no está' => [['uri' => 'a/{id}', 'wheres' => ['uuid' => '[0-9]+']], '/controllers/0/endpoints/0/wheres/uuid'],
            'una expresión que no compila' => [['uri' => 'a/{id}', 'wheres' => ['id' => '[0-9']], '/controllers/0/endpoints/0/wheres/id'],
            'repite su propio verbo' => [['also' => ['get']], '/controllers/0/endpoints/0/also'],
        ];
    }

    /** @param  array<string, mixed>  $extra */
    #[DataProvider('invalid')]
    public function test_lo_que_laravel_no_podria_registrar_es_un_error(array $extra, string $path): void
    {
        $errors = ImportDocument::fromArray(['models' => [], 'controllers' => [['name' => 'Desk', 'endpoints' => [['name' => 'one', 'method' => 'get'] + $extra]]]])['errors'];

        $this->assertContains($path, array_column($errors, 'path'));
    }

    public function test_dos_extremos_no_atienden_el_mismo_verbo_en_la_misma_uri_tampoco_por_also(): void
    {
        $errors = ImportDocument::fromArray(['models' => [], 'controllers' => [['name' => 'Desk', 'endpoints' => [
            ['name' => 'read', 'method' => 'get', 'uri' => 'state', 'also' => ['post']],
            ['name' => 'write', 'method' => 'post', 'uri' => 'state'],
        ]]]])['errors'];

        $this->assertContains('/controllers/0/endpoints/1/uri', array_column($errors, 'path'));
    }

    public function test_un_parametro_restringido_al_principio_no_tapa_a_los_demas(): void
    {
        $findings = fn (array $wheres): array => ImportDocument::fromArray(['models' => [], 'controllers' => [['name' => 'Desk', 'endpoints' => [
            ['name' => 'one', 'method' => 'get', 'uri' => '{id}'] + $wheres,
            ['name' => 'stats', 'method' => 'get'],
        ]]]])['errors'];

        $this->assertNotSame([], $findings([]));
        $this->assertSame([], $findings(['wheres' => ['id' => '[0-9]+']]));
    }
}
