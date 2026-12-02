<?php

namespace Tests\Unit;

use App\Services\Stats\CompositionUe;
use PHPUnit\Framework\TestCase;

class CompositionUeTest extends TestCase
{
    public function test_les_codes_du_tableau_et_des_releves_se_rejoignent(): void
    {
        $paires = [
            ['S3.01', 'SAÉ 3.1A'],
            ['S4.A.01', 'SAÉ 4.1A'],
            ['PPP', 'PPP3'],
            ['Portfolio', 'Portfolio4'],
            ['A31', 'A31'],
        ];
        foreach ($paires as [$tableau, $releve]) {
            $this->assertSame(CompositionUe::normaliser($tableau), CompositionUe::normaliser($releve), "$tableau / $releve");
        }
        // Une matière ordinaire ne doit pas être prise pour une SAÉ
        $this->assertNotSame(CompositionUe::normaliser('S31'), CompositionUe::normaliser('S3.01'));
    }

    public function test_numero_ue(): void
    {
        $this->assertSame(2, CompositionUe::numeroUe('UE 3.2'));
        $this->assertSame(6, CompositionUe::numeroUe('UE 4.6'));
    }

    public function test_chaque_ue_totalise_100(): void
    {
        $config = require __DIR__.'/../../config/ue.php';
        foreach ($config as $semestre => $matieres) {
            for ($ue = 1; $ue <= 6; $ue++) {
                $this->assertEquals(100, array_sum(array_column($matieres, $ue)), "$semestre UE$ue");
            }
        }
    }
}
