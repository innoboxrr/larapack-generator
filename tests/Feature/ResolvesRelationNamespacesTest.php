<?php

namespace Innoboxrr\LarapackGenerator\Tests\Feature;

use AcmeRun\Blog\Models\Traits\Relations\PostRelations;
use Innoboxrr\LarapackGenerator\Tests\Support\FakeProject;
use Innoboxrr\LarapackGenerator\Tests\TestCase;
use Symfony\Component\Console\Command\Command;

/**
 * Un `laraimport` describe un conjunto de modelos que viven juntos. Hasta
 * ahora el trait de relaciones importaba siempre desde `App\Models`, así que
 * en modo paquete el `use` apuntaba a una clase que no existía y el modelo
 * generado reventaba en el primer acceso a la relación.
 */
final class ResolvesRelationNamespacesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->useProject(FakeProject::library('Acme\\Blog\\'));

        $this->assertSame(
            Command::SUCCESS,
            $this->runCommand('larapack:import', [
                'jsonPath' => dirname(__DIR__).'/Fixtures/laraimport-relations.json',
            ]),
            "larapack:import terminó con error:\n".$this->lastOutput
        );
    }

    public function test_todo_el_php_importado_compila(): void
    {
        $this->assertGeneratedPhpCompiles();
    }

    public function test_un_modelo_del_mismo_archivo_se_importa_desde_el_paquete(): void
    {
        $relations = $this->project->read('src/Models/Traits/Relations/PostRelations.php');

        $this->assertStringContainsString('use Acme\Blog\Models\Category;', $relations);
        $this->assertStringNotContainsString('use App\Models\Category;', $relations);
    }

    public function test_un_modelo_ajeno_sigue_resolviendo_a_la_aplicacion(): void
    {
        $relations = $this->project->read('src/Models/Traits/Relations/PostRelations.php');

        $this->assertStringContainsString('use App\Models\User;', $relations);
    }

    public function test_respeta_el_namespace_declarado_a_mano(): void
    {
        $relations = $this->project->read('src/Models/Traits/Relations/PostRelations.php');

        $this->assertStringContainsString('use Acme\Tenancy\Tenant;', $relations);
    }

    /**
     * Una relación recursiva (`parent`) es de lo más normal. El modelo se
     * importa como cualquier otro: el trait vive en otro namespace, y sin el
     * `use` `Post::class` nombraba `...\Traits\Relations\Post`, que no existe.
     */
    public function test_una_relacion_consigo_mismo_lleva_al_modelo(): void
    {
        $relations = $this->project->read('src/Models/Traits/Relations/PostRelations.php');

        $this->assertStringContainsString('return $this->belongsTo(Post::class);', $relations);

        // Se carga el trait de verdad y se pregunta a qué clase lleva.
        $code = str_replace('namespace Acme\Blog\\', 'namespace AcmeRun\Blog\\', substr($relations, 5));
        eval($code);
        $model = new class
        {
            use PostRelations;

            public function belongsTo(string $class): never
            {
                throw new \RuntimeException($class);
            }
        };

        $this->expectExceptionMessage('Acme\Blog\Models\Post');
        $model->parent();
    }

    /** Para PHPStan, y para quien lee: a qué modelo lleva cada una. */
    public function test_cada_relacion_dice_a_que_modelo_lleva(): void
    {
        $posts = $this->project->read('src/Models/Traits/Relations/PostRelations.php');
        $this->assertStringContainsString("    /** @return BelongsTo<Category, \$this> */\n    public function category(): BelongsTo\n", $posts);
        $this->assertSame(1, substr_count($posts, 'use Illuminate\Database\Eloquent\Relations\BelongsTo;'));

        $this->assertStringContainsString("    /** @return HasMany<Post, \$this> */\n    public function posts(): HasMany\n", $this->project->read('src/Models/Traits/Relations/CategoryRelations.php'));
    }

    /**
     * La relación inversa se resuelve igual: Category vive en el paquete, así
     * que su `use Post` también.
     */
    public function test_la_relacion_inversa_resuelve_igual(): void
    {
        $relations = $this->project->read('src/Models/Traits/Relations/CategoryRelations.php');

        $this->assertStringContainsString('use Acme\Blog\Models\Post;', $relations);
        $this->assertStringContainsString('public function posts(): HasMany', $relations);
    }
}
