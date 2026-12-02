<?php

namespace Tests\Unit;

use App\Services\Bulletin\BulletinParser;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le lecteur sur de vrais relevés, gardés hors du dépôt (cf. tests/Fixtures/README.md) :
 *   - tests/Fixtures/<anonymat>.bbox.html : sortie de `pdftotext -bbox <anonymat>.pdf`
 *   - tests/Fixtures/attendus.php : ce que le lecteur doit en extraire
 * Sans ces fichiers, le test est ignoré.
 */
class BulletinParserTest extends TestCase
{
    public function test_releves_de_reference(): void
    {
        $dossier = __DIR__.'/../Fixtures';
        $cas = is_file("{$dossier}/attendus.php") ? require "{$dossier}/attendus.php" : [];
        $cas = array_filter($cas, fn ($anonymat) => is_file("{$dossier}/{$anonymat}.bbox.html"), ARRAY_FILTER_USE_KEY);

        if (! $cas) {
            $this->markTestSkipped('Aucun relevé de référence dans tests/Fixtures (fichiers non publiés).');
        }

        foreach ($cas as $anonymat => $attendu) {
            $r = (new BulletinParser)->parseBbox(file_get_contents("{$dossier}/{$anonymat}.bbox.html"));

            foreach ($attendu['meta'] ?? [] as $cle => $valeur) {
                $this->assertSame($valeur, $r['meta'][$cle], "{$anonymat} : en-tête {$cle}");
            }
            if (isset($attendu['nb_lignes'])) {
                $this->assertCount($attendu['nb_lignes'], $r['lignes'], "{$anonymat} : nombre de lignes");
            }
            foreach ($attendu['lignes'] ?? [] as [$code, $evaluation, $champs]) {
                $ligne = $this->ligne($r['lignes'], $code, $evaluation);
                foreach ($champs as $cle => $valeur) {
                    $this->assertSame($valeur, $ligne[$cle], "{$anonymat} : {$code} / {$evaluation} / {$cle}");
                }
            }
            if ($attendu['sans_note'] ?? false) {
                $this->assertSame([], array_filter($r['lignes'], fn ($x) => $x['note'] !== null), "{$anonymat} : aucune note attendue");
            }
        }
    }

    private function ligne(array $lignes, string $code, string $evaluation): array
    {
        foreach ($lignes as $l) {
            if ($l['code'] === $code && $l['evaluation'] === $evaluation) {
                return $l;
            }
        }
        $this->fail("Ligne {$code} / {$evaluation} introuvable");
    }
}
