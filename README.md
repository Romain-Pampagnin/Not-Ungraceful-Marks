<!-- ILLUSTRATION : logo du projet (par exemple assets/logo.png), à créer -->
<p align="center"><img alt="logo de Notes pas disgracieuses" src="assets/logo.png" width="450"></p>

# Notes pas disgracieuses

> *Un site web qui récupère automatiquement les relevés de notes provisoires de ma promotion, et les transforme en statistiques lisibles : moyenne, médiane, répartition des notes et position de chacun par rapport au reste de la promo.*

---
## Présentation du projet

**Not Ungraceful Marks** est un projet personnel développé pendant ma deuxième année de BUT informatique à l'IUT Robert Schuman.<br>

#### Problématique

Changement de locaux et soucis d'infrastructure rendant impossible la consultation en ligne de nos notes.

#### Solution actuellement mise en place

Après plusieurs mois, mise en place d'un système D :
- chaque étudiant.e récupère sur l'intranet de l'université son numéro d'anonymat (valable pour le semestre en cours)
- un dossier en ligne accessible à toute la promotion met à disposition les relevés de notes au format PDF
- chaque étudiant.e doit consulter le PDF correspondant à son numéro d'anonymat
- les PDF sont mis à jour lors d'ajout de nouvelles notes

#### Améliorations proposées

- fournir une interface ergonomique permettant à un.e étudiant.e de consulter ses notes, nécessitant simplment de fournir le numéro d'anonymat du relevé à consulter
- aggréger la totalité des notes du dossier en ligne dans une base de données
- effectuer des statistiques de base et rendre leur consultation fluide et intuitive

---
## Objectifs et contraintes

- approfondir mon apprentissage du framework Laravel
- extraire des données structurées depuis des documents PDF
- déployer une application avec Docker sur mon propre serveur
- traiter des données personnelles avec soin, en tenant compte du RGPD
- découvrir pour la première fois la conception et le développement assisté par Intelligence Artificielle

<br>

| Informations           |                                                                                                                                                                                                                       |
|------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Durée de développement | entre 6 et 7 heures                                                                                                                                                      |
| Taille de l'équipe     | projet développé seul, code écrit en totalité par Claude Code                                                                                                                                      |
| Technologies utilisées | langages : PHP, SQL, HTML, CSS, JavaScript <br>frameworks et bibliothèques : Laravel 13, Blade <br>outils : SQLite, pdftotext (Poppler), Docker Compose, FrankenPHP, Caddy, API Seafile, Brevo (envoi d'e-mails), Claude Code |

<br>

<!-- ILLUSTRATION : GIF de démonstration (connexion, statistiques de la promo, puis « Mon relevé »).
     Toutes les captures : base de démonstration (php artisan notes:demo, NOTES_DEMO=true), numéro A900001 -->
<p align="center"><img alt="démonstration du site" src="assets/demo.gif" width="800px"></p>

---
## Description des fonctionnalités

### Récupération automatique des relevés

Le site interroge le dossier en ligne toutes les heures, de 7 h à 23 h. Il compare chaque PDF à l'empreinte enregistrée lors du passage précédent et ne télécharge que les relevés nouveaux ou modifiés. Un relevé modifié remplace entièrement ses anciennes notes, puisque les relevés sont provisoires et évoluent au fil du semestre.<br>
L'heure du dernier passage est affichée en haut du site.

### Lecture des relevés PDF

Les relevés sont générés par le logiciel de scolarité ZGestion et ne contiennent que du texte mis en page. L'outil `pdftotext` extrait chaque mot avec sa position sur la page, et le programme reconstitue les lignes et les colonnes du tableau pour retrouver, pour chaque évaluation : la note, le coefficient, le rang officiel et les mentions particulières (absence justifiée ou non, dispense, note en attente…).

<!-- ILLUSTRATION : extrait d'un relevé PDF à côté du résultat dans le site (données floutées) -->

### Statistiques de la promo

Pour chaque UE, matière ou évaluation, le site affiche le nombre de notes, la moyenne, la médiane, les quartiles, le minimum, le maximum, l'écart-type et la part des notes supérieures ou égales à 10.<br>
Une barre résume la répartition de chaque ligne sur 20. En cliquant sur une ligne, on ouvre un histogramme détaillé, avec une tranche par point. Les tableaux peuvent être triés par colonne et filtrés par code ou intitulé.

<!-- ILLUSTRATION : page « Statistiques de la promo », avec l'histogramme d'une ligne ouvert -->

### Mon relevé

L'étudiant saisit son numéro d'anonymat et voit chacune de ses notes face à celles de la promo : moyenne, médiane, écart à la moyenne, part de la promo devant laquelle il se situe, et position sur la barre de répartition.

<!-- ILLUSTRATION : page « Mon relevé » -->

### Composition des UE

Une note d'UE dépend de plusieurs matières, chacune avec son propre coefficient. À partir du tableau des coefficients fourni par le département, le site rattache chaque matière aux UE où elle compte. Chaque UE est suivie des matières qui la composent, et chaque matière porte des étiquettes `UE 3.2 ×17` qui indiquent son poids. Pour chaque UE, le site indique aussi quelle part des coefficients a déjà été notée.

<!-- ILLUSTRATION : bloc d'une UE avec ses matières et leurs coefficients -->

### Alertes de nouvelles notes

Depuis l'onglet « Mon relevé », chacun peut demander à recevoir un e-mail quand une nouvelle note est publiée. Une note est considérée comme publiée quand elle apparaît dans plus de la moitié des relevés de la promo. Chaque note n'est annoncée qu'une fois.

<!-- ILLUSTRATION : case à cocher, puis e-mail reçu -->

### Connexion par lien e-mail

Le site n'a pas de mot de passe : on saisit son adresse universitaire et on reçoit un lien de connexion à usage unique. Seules les adresses que j'ai autorisées peuvent se connecter.

### Thème clair et sombre

Un bouton du bandeau permet de passer du thème clair au thème sombre. Le choix est mémorisé dans le navigateur.

<!-- ILLUSTRATION : la même page en thème clair et en thème sombre -->

---
## Confidentialité

Les relevés contiennent des données personnelles, même s'ils ne portent que des numéros d'anonymat. J'ai donc fait plusieurs choix pour les protéger :
- aucun relevé ni aucune note ne figure dans ce dépôt : les tests du lecteur PDF s'appuient sur des fichiers conservés hors de git
- le site n'est accessible qu'aux adresses autorisées et n'est pas indexé par les moteurs de recherche
- le numéro d'anonymat n'apparaît jamais dans les adresses des pages, ni dans les journaux du serveur
- aucun compte n'est créé : l'adresse e-mail n'est conservée que pour les personnes qui activent les alertes, et elle est effacée dès qu'elles les désactivent
- le site ne fait appel à aucun service tiers depuis le navigateur (la police est hébergée sur le serveur)
- les captures d'écran de ce README sont réalisées sur une base de démonstration, remplie de notes fictives générées par la commande `php artisan notes:demo`

<!-- À COMPLÉTER : préciser le cadre d'utilisation actuel (par exemple « usage personnel, en attente de l'accord de l'IUT pour l'ouvrir à la promo ») -->

---
## Installer le programme

Le site a été conçu pour les relevés de ma promotion : il a besoin d'un accès au dossier Seafile qui les contient, et sa lecture des PDF repose sur la mise en page des relevés ZGestion.<br>
Pour le déployer avec Docker :

- prérequis : Docker et Docker Compose, et un reverse proxy pour le HTTPS (Caddy, par exemple)
- cloner le dépôt dans un terminal : `git clone https://github.com/Romain-Pampagnin/Not-Ungraceful-Marks.git`
- se déplacer dans le répertoire : `cd Not-Ungraceful-Marks`
- créer le fichier de configuration : `cp .env.production.example .env`, puis le remplir
- lancer le site : `docker compose up -d --build`

L'installation en local, la configuration détaillée et le déploiement sont décrits dans la [documentation technique](docs/TECHNIQUE.md).

---
## Architecture du projet

Seuls les dossiers propres au projet sont détaillés ; les autres sont ceux d'un projet Laravel classique.

```
.
├── app
│   ├── Console/Commands
│   │   ├── CreerDemo.php               # commande « notes:demo » : base de démonstration fictive
│   │   └── SynchroniserNotes.php       # commande « notes:sync » : synchronisation, puis alertes
│   ├── Http
│   │   ├── Controllers                 # pages : connexion, statistiques, relevé, alertes
│   │   └── Middleware                  # accès réservé, blocage de l'indexation
│   ├── Mail                            # e-mails : lien de connexion, nouvelles notes
│   ├── Models                          # Etudiant, Releve, Element, Note, Synchronisation, Abonnement
│   └── Services
│       ├── Annonces/AnnonceNotes.php   # détection des notes nouvellement publiées
│       ├── Bulletin                    # lecture des relevés PDF et enregistrement en base
│       ├── Seafile                     # API Seafile et détection des PDF modifiés
│       └── Stats                       # statistiques et composition des UE
├── config
│   ├── acces.php                       # domaines et adresses autorisés
│   ├── seafile.php                     # accès à Seafile et planning de synchronisation
│   └── ue.php                          # coefficients des matières dans chaque UE
├── database/migrations                 # structure de la base de données
├── docker
│   ├── Caddyfile                       # serveur web interne au conteneur
│   └── entrypoint.sh                   # préparation au démarrage du conteneur
├── docs
│   └── TECHNIQUE.md                    # documentation technique
├── public
│   ├── css/notes.css                   # style (thèmes clair et sombre)
│   ├── fonts                           # police Inter, hébergée localement
│   └── js/notes.js                     # histogrammes, tri, filtre, changement de thème
├── resources/views                     # pages et e-mails (gabarits Blade)
├── routes
│   ├── console.php                     # planification de la synchronisation
│   └── web.php                         # pages du site
├── tests                               # tests unitaires et fonctionnels
├── .env.production.example             # modèle de configuration
├── compose.yaml                        # conteneurs « web » et « planificateur »
└── Dockerfile                          # image de production (FrankenPHP)
```

---
## Limites et axes d'amélioration

- la lecture des PDF dépend de la mise en page des relevés ZGestion : un changement de format demanderait d'adapter le lecteur
- les relevés sont récupérés avec mon propre compte Seafile ; un lien de partage dédié serait plus propre
- le tableau des coefficients des UE est saisi à la main, semestre par semestre
- les autorisations d'accès se gèrent en modifiant un fichier de configuration sur le serveur ; une page d'administration serait plus pratique
- les e-mails d'alerte sont génériques : pour y indiquer la note de chacun, il faudrait relier une adresse e-mail à un numéro d'anonymat, ce que j'ai voulu éviter

<!-- À COMPLÉTER : autres limites ou idées d'évolution -->

---
## Retour d'expérience

<!-- À COMPLÉTER : ton retour d'expérience. Pistes :
     - ce que ce projet t'a apporté par rapport aux SAE (projet personnel, besoin réel, utilisateurs réels)
     - ce que tu as appris : Laravel, lecture de PDF, Docker, Caddy, DNS, envoi d'e-mails, RGPD
     - la façon dont tu as travaillé avec un assistant IA : ce que tu lui as confié, ce que tu as dû comprendre, vérifier ou décider toi-même
     - les difficultés rencontrées (par exemple le déploiement : clé d'application manquante, enregistrement DNS)
-->

---
## Crédits et licence

- IUT Robert Schuman, département informatique : relevés de notes et tableau des coefficients (non inclus dans ce dépôt)
- [Laravel](https://laravel.com) et [FrankenPHP](https://frankenphp.dev) : frameworks et serveur d'application
- Police [Inter](https://rsms.me/inter/) : distribuée sous licence SIL Open Font License, voir [public/fonts/Inter-OFL.txt](public/fonts/Inter-OFL.txt)
- Claude Code (Anthropic) : assistance au développement

Distribué sous licence MIT. Voir le fichier [LICENSE](LICENSE) pour plus d'informations.

© 2026 Romain Pampagnin
