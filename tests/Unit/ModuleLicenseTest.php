<?php

namespace Innoboxrr\LarapackGenerator\Tests\Unit;

use Innoboxrr\LarapackGenerator\Tests\Support\FakeProject;
use Innoboxrr\LarapackGenerator\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * El módulo de interfaz lleva la licencia de su paquete. Con MIT escrita en la
 * plantilla, regenerar un paquete GPL le cambiaba la licencia a código ajeno.
 */
final class ModuleLicenseTest extends TestCase
{
    /**
     * @return array<string, array{mixed, string}>
     */
    public static function licenses(): array
    {
        return [
            'la del paquete' => ['GPL-3.0-or-later', 'GPL-3.0-or-later'],
            'a elegir' => [['LGPL-2.1-only', 'MIT'], '(LGPL-2.1-only OR MIT)'],
            'propietaria' => ['proprietary', 'UNLICENSED'],
            'sin licencia' => [null, 'MIT'],
            'una que no cabe en un JSON' => ['x", "scripts": {"postinstall": "id"}, "y": "', 'MIT'],
        ];
    }

    #[DataProvider('licenses')]
    public function test_la_licencia_sale_de_composer_json(mixed $declared, string $expected): void
    {
        $project = $this->useProject(FakeProject::library('Acme\\Blog\\'));
        $composer = json_decode($project->read('composer.json'), true);
        file_put_contents($project->path.'/composer.json', json_encode(['license' => $declared] + $composer));
        file_put_contents($project->path.'/laraimport.json', json_encode(['models' => [['name' => 'Post', 'props' => [['name' => 'title', 'type' => 'string']]]]]));

        $this->runCommand('larapack:import', ['jsonPath' => $project->path.'/laraimport.json', '--react' => true, '--vue' => true]);

        foreach (['react', 'vue'] as $framework) {
            $this->assertSame($expected, json_decode($project->read("resources/{$framework}/package.json"), true)['license']);
        }
    }
}
