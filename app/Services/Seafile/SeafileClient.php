<?php

namespace App\Services\Seafile;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

/**
 * Accès en lecture au dossier Seafile qui contient les relevés.
 */
class SeafileClient
{
    public function __construct(private array $config) {}

    /**
     * Liste les PDF du dossier configuré.
     *
     * @return list<SeafileFichier>
     */
    public function listerPdf(): array
    {
        $fichiers = match ($this->config['mode']) {
            'share_link' => $this->listerLienPartage(),
            'repo' => $this->listerBibliotheque(),
            default => throw new InvalidArgumentException('SEAFILE_MODE doit valoir share_link ou repo'),
        };

        return array_values(array_filter(
            $fichiers,
            fn (SeafileFichier $f) => str_ends_with(mb_strtolower($f->nom), '.pdf')
        ));
    }

    /** Télécharge un fichier vers $destination (chemin local). */
    public function telecharger(SeafileFichier $fichier, string $destination): void
    {
        if ($this->config['mode'] === 'share_link') {
            $url = sprintf('%s/d/%s/files/', $this->config['url'], $this->config['share_token']);
            $this->http()->sink($destination)
                ->get($url, ['p' => $fichier->chemin, 'dl' => 1])
                ->throw();

            return;
        }

        // Mode bibliothèque : l'API renvoie d'abord une URL de téléchargement temporaire
        $lien = $this->http()->acceptJson()
            ->get($this->urlBibliotheque('file/'), ['p' => $fichier->chemin])
            ->throw()
            ->json();

        if (! is_string($lien)) {
            throw new RuntimeException("Pas d'URL de téléchargement pour {$fichier->chemin}");
        }

        $this->http()->sink($destination)->get($lien)->throw();
    }

    /** @return list<SeafileFichier> */
    private function listerLienPartage(): array
    {
        $url = sprintf('%s/api/v2.1/share-links/%s/dirents/', $this->config['url'], $this->config['share_token']);
        $entrees = $this->http()->acceptJson()->get($url, ['path' => $this->config['path']])->throw()->json('dirent_list', []);

        $fichiers = [];
        foreach ($entrees as $e) {
            if (! empty($e['is_dir'])) {
                continue;
            }
            $fichiers[] = new SeafileFichier(
                chemin: $e['file_path'] ?? rtrim($this->config['path'], '/').'/'.$e['file_name'],
                nom: $e['file_name'],
                empreinte: sha1(($e['size'] ?? '').'|'.($e['last_modified'] ?? '')),
            );
        }

        return $fichiers;
    }

    /** @return list<SeafileFichier> */
    private function listerBibliotheque(): array
    {
        $entrees = $this->http()->acceptJson()
            ->get($this->urlBibliotheque('dir/'), ['p' => $this->config['path'], 't' => 'f'])
            ->throw()
            ->json();

        $fichiers = [];
        foreach ($entrees as $e) {
            if (($e['type'] ?? 'file') !== 'file') {
                continue;
            }
            $fichiers[] = new SeafileFichier(
                chemin: rtrim($this->config['path'], '/').'/'.$e['name'],
                nom: $e['name'],
                empreinte: $e['id'] ?? sha1(($e['size'] ?? '').'|'.($e['mtime'] ?? '')), // id = empreinte du contenu
            );
        }

        return $fichiers;
    }

    private function urlBibliotheque(string $suffixe): string
    {
        return sprintf('%s/api2/repos/%s/%s', $this->config['url'], $this->config['repo_id'], $suffixe);
    }

    private function http(): PendingRequest
    {
        $requete = Http::timeout($this->config['timeout'])->retry(2, 500);

        if ($this->config['mode'] === 'repo') {
            $requete = $requete->withHeaders(['Authorization' => 'Token '.$this->config['api_token']]);
        }

        return $requete;
    }
}
