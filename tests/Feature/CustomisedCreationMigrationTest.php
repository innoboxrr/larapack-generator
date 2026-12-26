<?php

namespace Innoboxrr\LarapackGenerator\Tests\Feature;

use Innoboxrr\LarapackGenerator\Tests\Support\FakeProject;
use Innoboxrr\LarapackGenerator\Tests\TestCase;
use Symfony\Component\Console\Command\Command;

/**
 * Una migración de creación editada a mano no se altera: se dice y se deja al
 * proyecto. Eso incluye las llaves hacia tablas nuevas, que se escriben aparte
 * y salían sin la columna que las sostiene. Pasa con prefijo de tablas: sin él,
 * el modelo nuevo se crea antes y la llave no se aparta.
 */
final class CustomisedCreationMigrationTest extends TestCase
{
    /**
     * @param  list<array<string, mixed>>  $models
     */
    private function import(array $models): void
    {
        $path = $this->project->path.'/laraimport.json';
        file_put_contents($path, json_encode(['table_prefix' => 'grades_', 'models' => $models]));

        $this->assertSame(Command::SUCCESS, $this->runCommand('larapack:import', ['jsonPath' => $path]), $this->lastOutput);
    }

    public function test_no_escribe_la_llave_de_una_columna_que_no_anade(): void
    {
        $this->useProject(FakeProject::library('Acme\\Grades\\'));
        $entry = ['name' => 'Entry', 'props' => [['name' => 'title', 'type' => 'string']]];
        $this->import([$entry]);

        $creation = $this->project->path.'/'.$this->project->glob('database/migrations/*_create_grades_entries_table.php');
        file_put_contents($creation, str_replace("\$table->string('title');", "\$table->string('title')->index();", (string) file_get_contents($creation)));

        $entry['props'][] = ['name' => 'result_id', 'type' => 'foreignId', 'constraint' => 'grades_results', 'nullable' => true];
        $this->import([$entry, ['name' => 'Result', 'props' => [['name' => 'title', 'type' => 'string']]]]);

        $this->assertStringContainsString('escribe la alteración', $this->lastOutput);
        $this->assertNotNull($this->project->glob('database/migrations/*_create_grades_results_table.php'));
        $this->assertNull($this->project->glob('database/migrations/*_add_foreign_keys_to_grades_entries_table.php'));
        $this->assertNull($this->project->glob('database/migrations/*_alter_grades_entries_table.php'));
    }
}
