# Documentation technique

Installation, configuration et fonctionnement interne du site. Pour la présentation
du projet, voir le [README](../README.md).

---
## Installation en local

Prérequis : PHP 8.4.1 ou plus récent, Composer, et `pdftotext` (paquet `poppler-utils`
sous Debian/Ubuntu, `poppler` sous macOS).

```bash
git clone https://github.com/Romain-Pampagnin/Not-Ungraceful-Marks.git
cd Not-Ungraceful-Marks
composer install
cp .env.production.example .env
```

Dans `.env`, ajouter `APP_ENV=local` et `APP_DEBUG=true`, puis renseigner les accès
Seafile (voir plus bas). Pour ne pas envoyer de vrais e-mails, mettre
`MAIL_MAILER=log` : les e-mails sont alors écrits dans `storage/logs/laravel.log`.

```bash
php artisan key:generate
php artisan migrate          # crée la base SQLite database/database.sqlite
php artisan notes:sync       # premier import des relevés
php artisan serve            # http://localhost:8000
```

Tests : `php artisan test`.

---
## Configuration (`.env`)

Le modèle complet est dans [`.env.production.example`](../.env.production.example).

| Variable | Rôle |
|---|---|
| `SEAFILE_MODE` | `repo` (bibliothèque d'un compte, avec jeton d'API) ou `share_link` (lien de partage public `/d/…`) |
| `SEAFILE_URL` | adresse du serveur Seafile |
| `SEAFILE_REPO_ID`, `SEAFILE_API_TOKEN` | mode `repo` : identifiant de la bibliothèque et jeton du compte |
| `SEAFILE_SHARE_TOKEN` | mode `share_link` : la partie `<jeton>` du lien `/d/<jeton>/` |
| `SEAFILE_PATH` | sous-dossier contenant les PDF (`/` pour la racine) |
| `SEAFILE_SYNC_CRON`, `SEAFILE_SYNC_TIMEZONE` | planning de synchronisation (par défaut : toutes les heures de 7 h à 23 h, heure de Paris) |
| `ACCES_DOMAINES` | domaines d'adresse autorisés à demander un lien de connexion |
| `ACCES_ADRESSES` | liste des adresses autorisées, séparées par des virgules (vide : tout le domaine) |
| `ACCES_LIEN_MINUTES` | durée de validité d'un lien de connexion |
| `MAIL_*` | serveur SMTP pour les liens de connexion et les alertes |
| `NOTES_PORT`, `NOTES_STOCKAGE` | Docker Compose : port local et dossier des données sur le serveur |

Obtenir un jeton d'API Seafile quand l'interface ne propose pas de le générer :

```bash
curl -d "username=identifiant" -d "password=mot_de_passe" https://seafile.exemple.fr/api2/auth-token/
```

---
## Déploiement (Docker Compose + Caddy)

L'image ([`Dockerfile`](../Dockerfile), basée sur FrankenPHP) contient PHP 8.5,
`pdftotext` et le code. Elle sert `public/` en HTTP sur `127.0.0.1:NOTES_PORT` ; le
Caddy du serveur gère le domaine et le HTTPS. Deux conteneurs :

- `web` : le site, qui applique les migrations au démarrage ;
- `planificateur` : la synchronisation Seafile planifiée (`schedule:work`).

La base SQLite, les sessions et les caches sont dans `NOTES_STOCKAGE` (un dossier du
serveur, à créer avant le premier démarrage), ou à défaut dans le volume Docker
`donnees`. Le conteneur tourne avec l'utilisateur d'identifiant 1000.

```bash
git clone https://github.com/Romain-Pampagnin/Not-Ungraceful-Marks.git && cd Not-Ungraceful-Marks
cp .env.production.example .env && chmod 600 .env
docker compose run --rm --no-deps web php artisan key:generate --show   # → APP_KEY
# remplir .env (APP_KEY, APP_URL, NOTES_PORT, Seafile, SMTP, ACCES_ADRESSES)
docker compose up -d --build
docker compose exec planificateur php artisan notes:sync                  # premier import
```

Caddyfile du serveur :

```
notes.exemple.fr {
	reverse_proxy 127.0.0.1:8080
}
```

Si Caddy tourne lui-même dans Docker, `127.0.0.1` ne désigne pas le serveur : mettre
les deux projets sur un même réseau Docker, utiliser `reverse_proxy web:8080` et
retirer la ligne `ports` de `compose.yaml`.

Laravel fait confiance aux en-têtes `X-Forwarded-*` (adresse du visiteur, HTTPS), car
le port n'est joignable que depuis le serveur. Avec Cloudflare, laisser
l'enregistrement du site en « DNS only » : sinon Caddy ne voit que les adresses de
Cloudflare. Si le sous-domaine porte aussi des enregistrements pour l'envoi d'e-mails
(TXT, DKIM), il lui faut son propre enregistrement A : un enregistrement générique
`*.domaine` ne s'applique pas à un nom qui existe déjà.

- Mise à jour : `git pull && docker compose up -d --build`
- Sauvegarde : copier `NOTES_STOCKAGE/database.sqlite`
- Journaux : `docker compose logs -f`

---
## Synchronisation des notes

`php artisan notes:sync` interroge l'API Seafile, compare chaque PDF à l'empreinte
enregistrée (identifiant du fichier en mode `repo`, taille et date en mode
`share_link`) et ne retélécharge que les relevés nouveaux ou modifiés. Un relevé
modifié remplace entièrement ses anciennes notes. `--force` réimporte tout.

Chaque passage est journalisé dans la table `synchronisations` ; la date du dernier
passage s'affiche en haut du site et sert à invalider le cache des statistiques.

Le lecteur ([`BulletinParser`](../app/Services/Bulletin/BulletinParser.php)) utilise
`pdftotext -bbox` pour récupérer chaque mot avec sa position, puis reconstitue les
lignes et les colonnes du tableau (Résultat, Précisions, Note, Rang). Il repose sur la
mise en page actuelle des relevés ZGestion.

---
## Modèle de données

| Table | Rôle |
|---|---|
| `etudiants` | un numéro d'anonymat |
| `releves` | un PDF importé : étudiant, année, semestre, parcours, empreinte Seafile |
| `elements` | ce qui est noté : `ue`, `matiere`, `sous_moyenne` (Écrit…), `evaluation` (avec coefficient et matière parente) ; date d'annonce |
| `notes` | une valeur par relevé et par élément, avec statut, rang et effectif officiels |
| `synchronisations` | journal des passages sur Seafile |
| `abonnements` | adresses inscrites aux alertes de nouvelles notes |

Chaque statistique ne porte que sur les étudiants notés pour l'élément concerné : les
effectifs varient d'une évaluation à l'autre. ABI compte 0 ; ABJ, dispenses et notes
en attente sont exclus.

---
## Correspondance matières / UE

[`config/ue.php`](../config/ue.php) reprend le tableau des coefficients (S3 et S4) :
pour chaque matière, son coefficient dans chaque UE. Les codes du tableau sont
rapprochés de ceux des relevés sans tenir compte des espaces ni des accents
(`S3.01` = « SAÉ 3.1A », `S4.A.01` = « SAÉ 4.1A », `PPP` = « PPP3 »). Une matière
absente du tableau n'est rattachée à aucune UE. Les tests vérifient que chaque UE
totalise 100.

---
## Accès et confidentialité

- **Connexion par lien e-mail** : on saisit une adresse d'un domaine autorisé
  (`ACCES_DOMAINES`), éventuellement restreinte à une liste (`ACCES_ADRESSES`). Le lien
  reçu est à usage unique et mène à un bouton « Me connecter » : les antivirus de
  messagerie ouvrent les liens, un clic direct consommerait le jeton. Aucun compte
  n'est créé ; l'adresse est gardée dans la session (7 jours).
- **Numéro d'anonymat** : envoyé en POST puis gardé en session, il n'apparaît ni dans
  les adresses, ni dans l'historique, ni dans les journaux du serveur. Les envois sont
  limités à 30 par minute et par adresse IP.
- **Indexation** : `robots.txt`, en-tête `X-Robots-Tag` et balise `meta robots`.
- **Aucun service tiers côté navigateur** : la police Inter (licence OFL) est servie
  depuis `public/fonts/`.

---
## Alertes de nouvelles notes

Une note (évaluation, ou matière notée sans évaluation détaillée) est considérée comme
publiée quand elle figure dans plus de la moitié des relevés de son semestre. La
vérification a lieu après chaque `notes:sync` ; chaque note n'est annoncée qu'une fois
(`elements.annoncee_le`). Au tout premier passage, les notes déjà publiées sont
enregistrées sans envoyer d'e-mail. Seules les adresses abonnées et encore autorisées
reçoivent l'alerte ; décocher la case efface l'adresse.

---
## Base de démonstration

Pour montrer le site sans données réelles (démonstrations, captures d'écran) :

```bash
php artisan notes:demo            # crée database/demo.sqlite (--force pour la régénérer)
```

La commande crée une base SQLite séparée, remplie d'une promo fictive : 60 étudiants
aux numéros `A900001` à `A900060`, sur la maquette du S3 (UE, matières, coefficients de
`config/ue.php`). Les notes sont tirées au hasard, mais toujours de la même façon :
deux générations donnent la même base. Certaines évaluations sont encore « en
attente ». `A900001` est un bon élève, pratique pour les captures du relevé. La
commande refuse d'écraser la base principale.

Pour l'utiliser, ajouter `NOTES_DEMO=true` dans `.env`, puis lancer
`php artisan serve` ; retirer la ligne pour revenir à la vraie base. La connexion
fonctionne comme d'habitude (adresse présente dans `ACCES_ADRESSES`) ; avec
`MAIL_MAILER=log`, le lien de connexion est écrit dans `storage/logs/laravel.log`.

---
## Tests et relevés de référence

`php artisan test` lance les tests unitaires (statistiques, correspondance des UE,
lecteur PDF) et fonctionnels (connexion, relevé, alertes). Les tests du lecteur
s'appuient sur de vrais relevés qui ne sont pas publiés : voir
[`tests/Fixtures/README.md`](../tests/Fixtures/README.md). Sans eux, ces tests sont
ignorés.
