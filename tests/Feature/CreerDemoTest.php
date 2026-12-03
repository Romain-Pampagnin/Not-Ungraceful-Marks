<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreerDemoTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir().'/notes-demo-'.uniqid();
        mkdir($this->dossier);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dossier.'/*'));
        rmdir($this->dossier);
        parent::tearDown();
    }

    public function test_cree_une_promo_fictive(): void
    {
        $fichier = $this->dossier.'/demo.sqlite';

        $this->artisan('notes:demo', ['--fichier' => $fichier, '--etudiants' => 8])->assertExitCode(0);

        config(['database.connections.verif' => ['driver' => 'sqlite', 'database' => $fichier, 'prefix' => '']]);
        $base = DB::connection('verif');
        $this->assertSame(8, $base->table('releves')->count());
        $this->assertSame(6, $base->table('elements')->where('type', 'ue')->count());
        $this->assertSame(['A900001'], $base->table('etudiants')->where('anonymat', 'A900001')->pluck('anonymat')->all());
        $this->assertGreaterThan(0, $base->table('notes')->whereNotNull('valeur')->count());
    }

    public function test_refuse_la_base_principale_et_une_base_existante(): void
    {
        $principale = $this->dossier.'/principale.sqlite';
        file_put_contents($principale, 'donnees reelles');
        config(['database.connections.sqlite.database' => $principale]);

        $this->artisan('notes:demo', ['--fichier' => $principale, '--force' => true])->assertExitCode(1);
        $this->assertSame('donnees reelles', file_get_contents($principale));

        $existante = $this->dossier.'/existante.sqlite';
        file_put_contents($existante, 'ancienne demo');
        $this->artisan('notes:demo', ['--fichier' => $existante])->assertExitCode(1);
        $this->assertSame('ancienne demo', file_get_contents($existante));
    }
}
