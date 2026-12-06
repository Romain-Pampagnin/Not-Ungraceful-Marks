<p align="center"><img alt="logo de Not Ungraceful Marks" src="readme_img/readme_logo.png" width="800"></p>

# Not Ungraceful Marks

> *Un site web né de la frustration provoquée par un accès aux notes d'abord impossible, puis complexe et peu ergonomique.*

---
## Présentation du projet

**Not Ungraceful Marks** est un projet personnel développé pendant ma deuxième année de BUT informatique à l'IUT Robert Schuman.<br>
Le site récupère automatiquement les relevés de notes provisoires de ma promotion, et les transforme en statistiques lisibles : moyenne, médiane, répartition des notes et position de chacun par rapport au reste de la promo.

#### Problématique

Changement de locaux et soucis d'infrastructure rendant impossible la consultation en ligne de nos notes.

#### Solution actuellement mise en place

Après plusieurs mois, mise en place d'un système D :
- Chaque étudiant.e récupère sur l'intranet de l'université son numéro d'anonymat (valable pour le semestre en cours).
- Un dossier en ligne accessible à toute la promotion met à disposition les relevés de notes au format PDF.
- Chaque étudiant.e doit consulter le PDF correspondant à son numéro d'anonymat.
- Les PDF sont mis à jour lors d'ajout de nouvelles notes.

#### Améliorations proposées

- Proposer une interface ergonomique permettant à un.e étudiant.e de consulter ses notes, nécessitant simplement de fournir le numéro d'anonymat du relevé à consulter.
- Agréger la totalité des notes du dossier en ligne dans une base de données.
- Calculer des statistiques de base et rendre leur consultation fluide et intuitive.
- Visualiser les statistiques de la promotion complète, et le positionnement d'un.e étudiant.e au sein de la promotion.

---
## Objectifs et contraintes

- Développer un site internet en utilisant le framework Laravel.
- Analyser, évaluer et formaliser les besoins utilisateur.
- Déployer une application avec Docker sur mon propre serveur.
- Traiter des données personnelles avec soin, en tenant compte du RGPD.
- Découvrir pour la première fois la conception et le développement entièrement assistés par intelligence artificielle.

<br>

| Informations           |                                                                   |
|------------------------|-------------------------------------------------------------------|
| Durée de développement | entre 6 et 7 heures, en décembre 2026                             |
| Taille de l'équipe     | projet développé seul <br>code écrit en totalité par Claude Code  |
| Technologies utilisées | langages : PHP, SQL, HTML, CSS, JavaScript <br>frameworks et bibliothèques : Laravel 13, Blade <br>base de données : SQLite <br>outils : pdftotext (Poppler), Docker Compose, FrankenPHP, Caddy<br>services : API Seafile, Brevo (envoi d'e-mails) |

---
## Description des fonctionnalités

### Récupération automatique des relevés

- Le site interroge le dossier en ligne toutes les heures, de 7 h à 23 h, heure de Paris. 
- Il compare chaque PDF à l'empreinte enregistrée lors du passage précédent et ne télécharge que les relevés nouveaux ou modifiés. 
- Un relevé modifié remplace entièrement ses anciennes notes, puisque les relevés sont provisoires et évoluent au fil du semestre.
- L'heure du dernier passage est affichée en haut du site.

### Lecture des relevés PDF

- Les relevés sont générés par le logiciel de scolarité ZGestion et ne contiennent que du texte mis en page. 
- L'outil `pdftotext` extrait chaque mot avec sa position sur la page.
- Le programme reconstitue les lignes et les colonnes du tableau pour retrouver, pour chaque évaluation : la note, le coefficient, le rang officiel et les mentions particulières (absence justifiée ou non, dispense, note en attente…).

### Statistiques de la promo

- Pour chaque UE, matière ou évaluation, le site affiche le nombre de notes, la moyenne, la médiane, les quartiles, le minimum, le maximum, l'écart-type et la part des notes supérieures ou égales à 10.
- Une barre résume la répartition de chaque ligne sur 20. 
- En cliquant sur une ligne, on ouvre un histogramme détaillé, avec une tranche par point. Les tableaux peuvent être triés par colonne et filtrés par code ou intitulé.

<p align="center"><img alt="Onglet statistiques de la promo avec détails de certaines matières" src="readme_img/stats_promo_matieres2.png" width="800px"></p>
<details>
<summary>Autres captures d'écran pour cette fonctionnalité</summary>
<p align="center"><i>Liste complète par matière</i></p>
<p align="center"><img alt="Onglet statistiques de la promo sans détail" src="readme_img/stats_promo_matieres.png" width="800px"></p>

<p align="center"><i>Liste complète par matière, incluant les matières ne comportant pas encore de note</i></p>
<p align="center"><img alt="Onglet statistiques de la promo en incluant les matières sans note" src="readme_img/stats_promo_matieres3.png" width="800px"></p>

<p align="center"><i>Aperçu du mode sombre</i></p>
<p align="center"><img alt="Onglet statistiques de la promo en mode sombre" src="readme_img/stats_promo_sombre.png" width="800px"></p>
</details>
<br>

### Mon relevé

L'étudiant.e saisit son numéro d'anonymat et voit chacune de ses notes et le comparatif par rapport à celles de la promo : moyenne, médiane, écart à la moyenne, part de la promo devant laquelle il/elle se situe, et position sur la barre de répartition.

<p align="center"><img alt="Onglet mon relevé en mode sombre" src="readme_img/releve_sombre.png" width="800px"></p>

### Composition des UE

Une note d'UE dépend de plusieurs matières, chacune avec son propre coefficient. À partir du tableau des coefficients fourni par le département, le site rattache chaque matière aux UE où elle compte. Chaque UE est suivie des matières qui la composent, et chaque matière porte des étiquettes `UE 3.2 ×17` qui indiquent son poids. Pour chaque UE, le site indique aussi quelle part des coefficients a déjà été notée.

<p align="center"><i>Liste des UE, permettant d'accéder aux matières les composant</i></p>
<p align="center"><img alt="Composition de chaque UE" src="readme_img/stats_promo_ue.png" width="800px"></p>
<p align="center"><i>Pour chaque matière, les UE dans lesquelles elle intervient sont listées</i></p>
<p align="center"><img alt="Coefficients des matières au sein des UE" src="readme_img/stats_promo_ue_detail.png" width="800px"></p>

### Alertes de nouvelles notes

- Depuis l'onglet « Mon relevé », chaque étudiant.e peut demander à recevoir un e-mail quand une nouvelle note est publiée. 
- Une note est considérée comme publiée quand elle apparaît dans plus de la moitié des relevés de la promo. 
- Chaque nouvelle note n'est annoncée qu'une fois.

<p align="center"><img alt="Option alerte nouvelle note non cochée" src="readme_img/releve_connect.png" width=400> 
<img alt="Option alerte nouvelle note cochée" src="readme_img/releve_connect2.png" width=400>
</p>

### Connexion par lien e-mail

- Le site ne stocke aucun mot de passe ni de compte : l'étudiant.e saisit son adresse universitaire pour recevoir un lien de connexion à usage unique.
- Seules des adresses en `@etu.unistra.fr` peuvent recevoir le lien de connexion.
- Ces adresses sont autorisées et ajoutées manuellement une par une, par l'administrateur.

<p align="center"><i>Écran d'accueil du site</i></p>
<p align="center"><img alt="Écran d'accueil du site, masquant les données derrière une authentification via lien de connexion par e-mail" src="readme_img/connexion.png" width="800px"></p>

### Thème clair et sombre

Un bouton du bandeau permet de passer du thème clair au thème sombre. Le choix est mémorisé dans le navigateur.

---
## Confidentialité

Les relevés contiennent des données personnelles, même s'ils ne portent que des numéros d'anonymat. J'ai donc fait plusieurs choix pour les protéger :
- Aucun relevé ni aucune note ne figure dans ce dépôt : les tests du lecteur PDF s'appuient sur des fichiers conservés hors de git.
- Le site n'est accessible qu'aux adresses autorisées et n'est pas indexé par les moteurs de recherche.
- Le numéro d'anonymat n'apparaît jamais dans les adresses des pages, ni dans les journaux du serveur.
- Aucun compte n'est créé : l'adresse e-mail n'est conservée que pour les personnes qui activent les alertes, et elle est effacée dès qu'elles les désactivent.
- Le site ne fait appel à aucun service tiers depuis le navigateur (la police est hébergée sur le serveur).
- Les adresses e-mail transitent par Brevo, qui fournit le service SMTP pour l'envoi des e-mails de connexion et de notification en cas de nouvelle note.
- Les captures d'écran de ce README sont réalisées sur une base de démonstration, remplie de notes fictives générées par la commande `php artisan notes:demo`.

Ces mesures ont été conçues avec l'IA et discutées avec des professeurs. Je ne les ai donc pas auditées moi-même (voir "Retour d'expérience").

Actuellement, le site est réservé à mon usage personnel, ainsi qu'à celui de quelques camarades de promotion. 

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
│   │   ├── CreerDemo.php                   # commande « notes:demo » : base de démonstration fictive
│   │   └── SynchroniserNotes.php           # commande « notes:sync » : synchronisation, puis alertes
│   ├── Http
│   │   ├── Controllers
│   │   │   ├── AbonnementController.php    # case « me prévenir des nouvelles notes »
│   │   │   ├── ConnexionController.php     # connexion par lien envoyé par e-mail
│   │   │   ├── PromotionController.php     # statistiques de la promo
│   │   │   └── ReleveController.php        # relevé d'un étudiant
│   │   └── Middleware
│   │       ├── EtudiantConnecte.php        # pages réservées aux adresses autorisées
│   │       └── SansIndexation.php          # blocage des moteurs de recherche
│   ├── Mail
│   │   ├── LienConnexion.php               # e-mail contenant le lien de connexion
│   │   └── NouvellesNotes.php              # e-mail d'alerte de nouvelles notes
│   ├── Models                              # Abonnement, Element, Etudiant, Note, Releve, Synchronisation
│   ├── Providers
│   │   └── NotesServiceProvider.php        # configuration des services du projet
│   ├── Services
│   │   ├── Annonces
│   │   │   └── AnnonceNotes.php            # détection des notes nouvellement publiées
│   │   ├── Bulletin
│   │   │   ├── BulletinImporter.php        # enregistrement d'un relevé en base
│   │   │   └── BulletinParser.php          # lecture d'un relevé PDF (pdftotext)
│   │   ├── Seafile
│   │   │   ├── SeafileClient.php           # appels à l'API Seafile
│   │   │   ├── SeafileFichier.php          # description d'un PDF du dossier Seafile
│   │   │   └── SynchronisationNotes.php    # détection des PDF nouveaux ou modifiés
│   │   └── Stats
│   │       ├── CompositionUe.php           # rattachement des matières aux UE
│   │       └── Statistiques.php            # moyenne, médiane, quartiles, écart-type…
│   └── Support
│       └── Format.php                      # affichage des nombres et des pourcentages
├── config
│   ├── acces.php                           # domaines et adresses autorisés à se connecter
│   ├── seafile.php                         # accès à Seafile et planning de synchronisation
│   ├── ue.php                              # coefficients des matières dans chaque UE
│   └── …                                   # configuration standard de Laravel
├── database
│   └── migrations                          # structure de la base de données (SQLite)
├── docker
│   ├── Caddyfile                           # serveur web interne au conteneur
│   └── entrypoint.sh                       # préparation au démarrage du conteneur
├── docs
│   └── TECHNIQUE.md                        # documentation technique
├── public
│   ├── css
│   │   └── notes.css                       # style du site (thèmes clair et sombre)
│   ├── fonts                               # police Inter, hébergée localement (licence OFL)
│   ├── js
│   │   └── notes.js                        # histogrammes, tri, filtre, changement de thème
│   ├── index.php                           # point d'entrée du site
│   └── robots.txt                          # interdit l'exploration par les moteurs de recherche
├── readme_img                              # captures d'écran de ce README (base de démonstration)
├── resources/views
│   ├── connexion                           # demande et confirmation du lien de connexion
│   ├── layouts                             # gabarit commun (bandeau, onglets, thème)
│   ├── mail                                # e-mails (versions HTML et texte)
│   ├── partials                            # éléments réutilisés : barres, histogrammes, étiquettes d'UE
│   ├── promotion                           # page « Statistiques de la promo »
│   └── releve                              # page « Mon relevé »
├── routes
│   ├── console.php                         # planification de la synchronisation
│   └── web.php                             # pages du site
├── tests
│   ├── Feature                             # tests fonctionnels : connexion, alertes, démonstration
│   ├── Fixtures
│   │   └── README.md                       # relevés de référence (non publiés)
│   └── Unit                                # tests unitaires : statistiques, UE, lecture des PDF
├── .env.production.example                 # modèle de configuration
├── compose.yaml                            # conteneurs « web » et « planificateur »
├── Dockerfile                              # image de production (FrankenPHP)
├── LICENSE
└── README.md
```

---
## Limites et axes d'amélioration

- La lecture des PDF dépend de la mise en page des relevés ZGestion : un changement de format demanderait d'adapter le lecteur.
- Le tableau des coefficients des UE est saisi à la main, semestre par semestre.
- Les autorisations d'accès se gèrent en modifiant un fichier de configuration sur le serveur ; une page d'administration serait plus pratique.
- Les e-mails d'alerte sont génériques : pour y indiquer la note de chacun, il faudrait relier une adresse e-mail à un numéro d'anonymat, ce que j'ai voulu éviter.
- L'actualisation heure par heure est peut-être excessive : une actualisation quotidienne suffirait très probablemen (ce qui est l'avis des professeurs consultés sur ce projet).
- Le code et les tests n'ont pas été relus ni vérifiés par mes soins.

---
## Retour d'expérience

#### Usage de l'IA

Ce projet a été pour moi l'occasion d'expérimenter le "vibe coding". Je n'avais auparavant jamais utilisé d'intelligence artificielle autrement que pour de la résolution de bugs ou pour effectuer des tâches répétitives et chronophages. <br>
Sur ce projet, j'avais les principales fonctionnalités en tête, et je me suis contenté de les expliquer, le plus précisément possible, au modèle d'IA utilisé. Mon objectif était de déployer le site le plus vite possible, tout en économisant mon temps pour pouvoir me consacrer à mes révisions et à mes SAE en cours.<br>
Je n'ai pas proposé d'architecture pour la base de données, j'ai simplement fourni mon propre relevé de notes ainsi que les tableaux de répartition des UE et des coefficients à l'IA.<br>
Concernant la partie graphique (notamment la visualisation des statistiques), j'ai laissé l'IA proposer un modèle de base, que je lui ai fait modifier jusqu'à ce qu'il corresponde à ce que j'attendais.<br>
J'ai été impressionné par la vitesse de mise en oeuvre et la fluidité de développement dont l'IA fait preuve. C'était grisant de voir les fonctionnalités être ajoutées au fur et à mesure, et de voir le site se construire à vue d'oeil. <br>
Sur mes précédents projets (SAE, projets tutorés ou personnels), j'avais tout réalisé à la main, et je n'avais pas encore conscience de la puissance de l'IA et du changement de paradigme en cours au sein du métier de développeur. Il m'apparaît de façon claire qu'une part croissante de mon futur métier sera orientée vers l'aspect fonctionnel et la relation avec le client, plutôt que vers l'aspect uniquement technique.

#### Décisions et cahier des charges

J'ai calqué les besoins utilisateur sur les miens, et sur ceux que mes camarades de promotion pouvaient avoir. Le site visait au départ toute ma promotion. Par souci de respect du RGPD, j'en ai finalement limité l'accès à un petit groupe de moins de 10 personnes. Les règles d'accès ont été élaborées au fil du développement, en échangeant avec Claude Code, y compris sur la partie légale. J'ai choisi le modèle actuel à partir de ses réponses et de ses propositions. J'ai ensuite évalué ce modèle avec des professeurs de ma formation, que j'ai consultés de mon propre chef.<br>
J'ai fait moi-même le choix de la fréquence de synchronisation. Elle s'est révélée excessive : en échangeant avec des professeurs, il est apparu qu'une actualisation par jour suffisait.<br>
J'ai réalisé moi-même les étapes concrètes de la mise en ligne (configuration du SMTP, configuration du DNS, déploiement sur mon serveur privé), sur les conseils de l'IA. La conception, le code, la base de données et l'interface ont été produits par Claude Code.

#### Limites du vibe coding

La collaboration avec l'IA s'est très bien passée : j'ai surtout apporté des corrections, principalement sur l'aspect visuel, et aucun problème bloquant n'est apparu. Cela ne prouve pas pour autant que le projet est correct : je n'ai relu ni le code ni les tests, et je n'ai pas vérifié moi-même les mesures de confidentialité décrites plus haut.<br>
Je ne suis pas en mesure aujourd'hui de corriger un bug seul, ni d'expliquer précisément le fonctionnement de certaines fonctionnalités. Par exemple, si le format des relevés changeait, je devrais transmettre les nouveaux relevés à Claude Code pour adapter le lecteur de PDF. Je dépends donc de l'outil pour maintenir le site.<br>
Avec du recul, j'aurais dû relire au moins les parties critiques (gestion des accès, journaux, envoi des e-mails), lancer les tests et me faire expliquer le code. Je ne l'ai pas fait par manque de temps, et je ne suis pas certain de le faire sur ce projet. En attendant, l'accès reste limité à un petit groupe de camarades.

#### RGPD et confidentialité

Il s'agit de mon premier projet "ouvert", qui dépasse le cadre strictement personnel et qui gère des données ne m'appartenant pas.<br> 
J'ai appliqué les notions enseignées au BUT concernant les données personnelles et les aspects légaux autant que possible, mais j'ai été confronté à mon manque d'expérience pratique sur ce sujet. Ce projet aura été l'occasion de prendre conscience, de façon concrète, de l'importance des principes abordés en cours, et de les appliquer en respectant le privacy by design tout au long du développement et de la mise en production.<br>
J'ai consulté plusieurs professeurs pour être certain des limites légales et de mon périmètre d'action, ce qui a donné lieu à des échanges très intéressants.

---
## Crédits et licence

- IUT Robert Schuman, département informatique : relevés de notes et tableau des coefficients (non inclus dans ce dépôt).
- [Laravel](https://laravel.com) et [FrankenPHP](https://frankenphp.dev) : frameworks et serveur d'application.
- Police [Inter](https://rsms.me/inter/) : distribuée sous licence SIL Open Font License, voir [public/fonts/Inter-OFL.txt](public/fonts/Inter-OFL.txt).
- Claude Code (Anthropic) : rédaction du code.
- Dépendances : SQLite, Poppler (pdftotext).
- Service tiers : Brevo.

Distribué sous licence MIT. Voir le fichier [LICENSE](LICENSE) pour plus d'informations.

© 2026 Romain Pampagnin
