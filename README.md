# Notes de la promo — Laravel

Récupère les relevés de notes PDF (ZGestion) d'un dossier Seafile, les enregistre
en base et affiche :

- **les statistiques de la promo** par UE, matière ou évaluation (moyenne, médiane,
  quartiles, min, max, écart-type, part ≥ 10, histogramme) ;
- **le relevé d'un étudiant** à partir de son numéro d'anonymat, comparé à tout
  son semestre ;
- **la composition des UE** : chaque matière est rattachée aux UE où elle compte,
  avec son coefficient (fichier `config/ue.php`).

Chaque statistique ne porte que sur les étudiants notés pour cet élément : les
effectifs varient d'une évaluation à l'autre. ABI compte 0 ; ABJ, dispenses et
notes en attente sont exclus.

## Installation

Ces fichiers se déposent dans un projet Laravel neuf (11 ou plus récent).

```bash
laravel new notes-promo        # ou : composer create-project laravel/laravel notes-promo
cd notes-promo
# copier le contenu de ce dossier à la racine du projet (les fichiers s'ajoutent ;
# routes/web.php et routes/console.php sont remplacés)
```

1. Enregistrer le fournisseur de services dans `bootstrap/providers.php` :
   ```php
   return [
       App\Providers\AppServiceProvider::class,
       App\Providers\NotesServiceProvider::class,
   ];
   ```
2. Ajouter les variables de `.env.example.notes` à votre `.env` et les remplir.
3. Installer `pdftotext` sur le serveur : `sudo apt install poppler-utils`
   (macOS : `brew install poppler`).
4. Créer les tables, puis lancer une première synchronisation :
   ```bash
   php artisan migrate
   php artisan notes:sync
   php artisan serve
   ```

## Déploiement (Docker Compose + Caddy)

L'image (`Dockerfile`, basée sur FrankenPHP) contient PHP 8.5, `pdftotext` et le
code ; elle sert `public/` en HTTP sur `127.0.0.1:8080`. Le Caddy du serveur
gère le domaine et le HTTPS. Deux conteneurs : `web` (le site, qui applique les
migrations au démarrage) et `planificateur` (synchronisation Seafile planifiée).
La base SQLite, les sessions et les caches sont dans le volume `donnees`.

Sur le serveur :

```bash
git clone … /srv/notes && cd /srv/notes      # ou copie du dossier (sans .env, vendor, database.sqlite)
cp .env.production.example .env && chmod 600 .env
docker compose run --rm --no-deps web php artisan key:generate --show   # → APP_KEY
# remplir .env (APP_KEY, APP_URL, Seafile, Brevo, ACCES_ADRESSES)
docker compose up -d --build
docker compose exec planificateur php artisan notes:sync                  # premier import
```

Dans le Caddyfile du serveur :

```
notes.ton-domaine.fr {
	reverse_proxy 127.0.0.1:8080
}
```

Si Caddy tourne lui-même dans Docker, `127.0.0.1` ne désigne pas le serveur :
mettre les deux projets sur un même réseau Docker et utiliser
`reverse_proxy web:8080` (et retirer la ligne `ports` de `compose.yaml`).

Laravel fait confiance aux en-têtes `X-Forwarded-*` (adresse du visiteur,
HTTPS), car le port n'est joignable que depuis le serveur. Avec Cloudflare,
laisser l'enregistrement du site en « DNS only » (nuage gris) : sinon Caddy ne
voit que les adresses de Cloudflare.

Mise à jour du code : `git pull && docker compose up -d --build`.
Sauvegarde : `docker compose cp web:/app/storage/database.sqlite ./sauvegarde.sqlite`.
Journaux : `docker compose logs -f`.

## Mise à jour des notes

`php artisan notes:sync` interroge l'API Seafile, compare chaque PDF à
l'empreinte enregistrée (taille + date de modification, ou identifiant du
fichier en mode compte) et ne retélécharge que les relevés nouveaux ou modifiés.
Un relevé modifié remplace entièrement ses anciennes notes.
`php artisan notes:sync --force` réimporte tout.

La commande est planifiée dans `routes/console.php` (toutes les 15 minutes par
défaut, variable `SEAFILE_SYNC_CRON`). Sur le serveur, il faut la tâche cron
habituelle de Laravel :

```
* * * * * cd /chemin/du/projet && php artisan schedule:run >> /dev/null 2>&1
```

Chaque passage est journalisé dans la table `synchronisations` ; la date du
dernier passage s'affiche en haut du site et sert à invalider le cache des
statistiques.

## Arborescence

```
app/
  Console/Commands/SynchroniserNotes.php   commande « notes:sync »
  Http/Controllers/PromotionController.php statistiques de la promo
  Http/Controllers/ReleveController.php    relevé d'un étudiant
  Models/                                  Etudiant, Releve, Element, Note, Synchronisation
  Providers/NotesServiceProvider.php       injection des services, données du bandeau
  Services/Seafile/SeafileClient.php       API Seafile (lien de partage ou compte)
  Services/Seafile/SynchronisationNotes.php détection des PDF modifiés + import
  Services/Bulletin/BulletinParser.php     lecture d'un relevé PDF (pdftotext -bbox)
  Services/Bulletin/BulletinImporter.php   enregistrement en base
  Services/Stats/Statistiques.php          calculs + cache
  Services/Stats/CompositionUe.php         rattachement matières ↔ UE
  Support/Format.php                       formatage des nombres pour les vues
config/seafile.php
config/ue.php                              coefficients des matières par UE
database/migrations/                       5 tables
public/css/notes.css, public/js/notes.js   style, histogrammes, tri, filtre
resources/views/                           layouts, promotion, releve, partials
routes/web.php, routes/console.php
tests/Unit/                                tests du lecteur PDF et des statistiques
```

## Modèle de données

| Table | Rôle |
|---|---|
| `etudiants` | un numéro d'anonymat |
| `releves` | un PDF importé : étudiant, année, semestre, parcours, empreinte Seafile |
| `elements` | ce qui est noté : `ue`, `matiere`, `sous_moyenne` (Écrit…), `evaluation` (avec coefficient et matière parente) |
| `notes` | une valeur par relevé et par élément, avec statut, rang et effectif officiels |
| `synchronisations` | journal des passages sur Seafile |

## Correspondance matières / UE

`config/ue.php` reprend le tableau des coefficients (S3 et S4) : pour chaque
matière, le coefficient qu'elle a dans chaque UE. Les codes du tableau sont
rapprochés de ceux des relevés sans tenir compte des espaces ni des accents :
`S3.01` = « SAÉ 3.1A », `S4.A.01` = « SAÉ 4.1A », `PPP` = « PPP3 ».
Une matière absente du tableau (Portfolio en S3, SAE libre) n'est rattachée à
aucune UE. Les tests vérifient que chaque UE totalise 100.

## Accès réservé

Toutes les pages demandent une connexion. On saisit une adresse d'un domaine
autorisé (`ACCES_DOMAINES`, par défaut `etu.unistra.fr`) et on reçoit un lien à
usage unique, valable `ACCES_LIEN_MINUTES` minutes. Le lien mène à un bouton
« Me connecter » (les antivirus de messagerie ouvrent les liens : un clic direct
consommerait le jeton). Aucun compte n'est créé : l'adresse n'est gardée que dans
la session (`SESSION_LIFETIME`, 7 jours).

Pour l'envoi des e-mails, renseigner `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`,
`MAIL_USERNAME`, `MAIL_PASSWORD` et `MAIL_FROM_ADDRESS` dans `.env`. En local,
`MAIL_MAILER=log` écrit les e-mails dans `storage/logs/laravel.log`.

Le numéro d'anonymat est envoyé en POST puis gardé en session : il n'apparaît
ni dans les adresses, ni dans l'historique, ni dans les journaux du serveur.
Les moteurs de recherche sont tenus à l'écart (`robots.txt`, en-tête
`X-Robots-Tag`, balise `meta robots`). La police Inter (licence OFL) est servie
depuis `public/fonts/`, sans appel à un service extérieur.

## Alertes de nouvelles notes

Dans l'onglet « Mon relevé », une case permet de recevoir un e-mail quand une
nouvelle note est publiée. Une note (évaluation, ou matière notée sans évaluation
détaillée) est considérée comme publiée quand elle figure dans plus de la moitié
des relevés de son semestre. La vérification a lieu après chaque `notes:sync` ;
chaque note n'est annoncée qu'une fois (`elements.annoncee_le`). Au tout premier
passage, les notes déjà publiées sont enregistrées sans envoyer d'e-mail.

Seules les adresses abonnées (table `abonnements`) et encore autorisées
(`ACCES_ADRESSES`) reçoivent l'e-mail ; décocher la case efface l'adresse.
Le code se trouve dans `app/Services/Annonces/AnnonceNotes.php`.

## Points d'attention

- **Confidentialité** : toute personne connectée (donc tout étudiant de
  l'université, pas seulement la promo) peut afficher un relevé si elle connaît
  le numéro d'anonymat, comme dans le dossier Seafile. Les envois de numéro sont
  limités à 30 par minute et par adresse IP pour freiner les essais au hasard.
- **Fixtures de test** : les tests du lecteur PDF utilisent
  `tests/Fixtures/*.bbox.html`, de vrais relevés qui ne sont pas publiés avec le
  dépôt. Sans ces fichiers, ces tests sont ignorés.
- **Format des PDF** : le lecteur repose sur la mise en page ZGestion actuelle
  (colonnes Résultat / Précisions / Note / Rang, filigrane en grand). Si le format
  change, les tests unitaires le signaleront.
