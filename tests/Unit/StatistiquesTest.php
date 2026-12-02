<?php

namespace Tests\Unit;

use App\Services\Stats\Statistiques;
use PHPUnit\Framework\TestCase;

class StatistiquesTest extends TestCase
{
    public function test_decrire(): void
    {
        $s = Statistiques::decrire([12, 8, 15, 0, 20]);

        $this->assertSame(5, $s['n']);
        $this->assertEqualsWithDelta(11.0, $s['moyenne'], 1e-9);
        $this->assertEqualsWithDelta(12.0, $s['mediane'], 1e-9);
        $this->assertEqualsWithDelta(8.0, $s['q1'], 1e-9);
        $this->assertEqualsWithDelta(15.0, $s['q3'], 1e-9);
        $this->assertSame([0.0, 20.0], [(float) $s['min'], (float) $s['max']]);
        $this->assertEqualsWithDelta(0.6, $s['reussite'], 1e-9);
        $this->assertEqualsWithDelta(0.4, Statistiques::partEnDessous($s, 12), 1e-9);
    }

    public function test_liste_vide(): void
    {
        $this->assertSame(['n' => 0], Statistiques::decrire([]));
        $this->assertNull(Statistiques::partEnDessous(['n' => 0], 10));
    }
}
