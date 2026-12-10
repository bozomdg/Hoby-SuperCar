# SuperCAR — Site web de concession automobile (PHP / MySQL)

> **Note à destination du modèle d'IA qui lira ce fichier** : ce document est le plan à suivre pour rédiger le **rapport de projet** de SuperCAR. La section 1 te donne le contexte factuel du projet (à utiliser tel quel, ne rien inventer). La section 2 te donne le plan détaillé du rapport avec, pour chaque partie, les informations et les fichiers du dépôt à exploiter. Le rapport doit être rédigé **en français**, dans un style professionnel et formel, sans mentionner ce README ni l'existence de l'IA.

---

## 1. Contexte factuel du projet (base de travail — ne pas inventer au-delà)

### 1.1 Le projet
**SuperCAR** est un site web dynamique de concession automobile (véhicules d'occasion haut de gamme : Mercedes, BMW, Audi, Range Rover…) développé dans le cadre d'un projet académique. Il comporte deux espaces :

- **Espace public (dossier `UI/`)** : vitrine du site pour les visiteurs et clients.
- **Espace administration (dossier `Admin/`)** : back-office pour la gestion du contenu et des demandes.

### 1.2 Technologies et environnement
| Élément | Détail |
|---|---|
| Langage serveur | PHP 8.3 (procédural, sans framework) |
| Base de données | MySQL 8.4 (dump : `supercar.sql`) |
| Serveur local | WAMP / Apache (`C:\wamp64\www\SuperCAR`) |
| Accès BD | MySQLi procédural (`UI/connex.php` : `localhost`, `root`, sans mot de passe, base `supercar`) |
| Front-end | HTML5, CSS3 écrit à la main (variables CSS), Bootstrap 5 (CDN), JavaScript vanilla, police DM Sans (Google Fonts), icônes Material Icons **auto-hébergées** (`assets/fonts/` + `assets/css/material-icons.css`) |
| Sessions | `includes/session_config.php` : deux sessions nommées séparées (`SUPERCAR_ADMIN_SESSION` / `SUPERCAR_CLIENT_SESSION`) pour isoler l'admin du client |
| Conception | MCD réalisé avec **Looping** (`schema de donnée/Supercar.loo`), maquettes sous PowerPoint (`maquette/Maquettes Site Web SuperCar.pptx`), répartition des tâches dans `Liste répartition des tâches SuperCar.xlsx` |

### 1.3 Base de données (10 tables)
- **`utilisateurs`** : clients et profils (nom, prénom, email, téléphone, adresse, `date_inscription`…)
- **`login`** : authentification (email, mot de passe **haché**, `role` = `client` ou `admin`)
- **`voitures`** : véhicules (marque, modèle, année, prix en MUR — roupie mauricienne, kilométrage, carburant, transmission, `status` = `disponible`/`indisponible`, image…)
- **`demande_d_essai`** : demandes d'essai (date/heure souhaitées, modèle, `statut` = `En cours` / `Confirmé` / `Terminé` / `Refusé`, `date_demande`) — liée à un utilisateur et une voiture
- **`contact`** : messages des clients (sujet, message, `date_envoi`, `lu` 0/1)
- **`service`** : services proposés par la concession
- **`historique_maintenance`** : historique d'entretien par véhicule
- **`accueil_slides`**, **`accueil_brands`**, **`accueil_features`** : contenu dynamique de la page d'accueil (carrousel, marques, arguments) modifiable par l'admin
- **Trigger `apres_demande_essai`** : passe automatiquement la voiture en `indisponible` après chaque nouvelle demande d'essai (limitation connue : rien ne la repasse en `disponible` après un essai terminé/refusé — à citer comme perspective d'amélioration)

### 1.4 Fonctionnalités réalisées
**Espace public :**
- Accueil dynamique (carrousel, marques, features pilotés en base) — `UI/index.php`
- Catalogue avec filtrage + page détail véhicule (fiche technique + historique maintenance + formulaire d'essai) — `UI/Voitures.php`, `UI/VoitureDetails.php`
- Réservation d'essai (insertion dans `demande_d_essai`, statut initial `En cours`) — `UI/reservation.php`
- Page services — `UI/service.php`
- Contact (insertion dans `contact` avec `date_envoi` + `lu`) — `UI/Contact.php`
- Inscription / connexion / déconnexion / profil client (suivi de ses demandes d'essai) — `UI/inscription.php`, `UI/login.php`, `UI/logout.php`, `UI/profile.php`
- Pages légales — `UI/Mlegales.php`, `UI/Confidentialite.php`

**Espace administration (accès protégé par session + rôle) :**
- Connexion admin dédiée — `Admin/login_admin.php`, `Admin/logout.php`
- **Tableau de bord** — `Admin/index_admin.php` + `Admin/index_admin.css` :
  - Bandeau « À traiter » (essais en cours, messages non lus, véhicules indisponibles sans essai actif) avec liens vers les pages de gestion
  - 4 cartes KPI enrichies (véhicules avec répartition dispo/indispo, clients, messages avec non lus, essais)
  - Agenda des 6 prochains essais, état de la flotte (donut CSS pur + valeur du parc + répartition par marque), activité des 14 derniers jours (histogramme CSS), derniers clients inscrits, actions rapides
  - Détection automatique de l'absence de migration SQL (bannière d'incitation, mode dégradé)
- Gestion CRUD : véhicules (`gestion_voiture.php`), services (`gestion_service.php`), contenu d'accueil (`gestion_index.php`), messages avec marquage lu/non lu (`gestion_contacts.php`), demandes d'essai avec changement de statut (`gestion_essais.php`), historique (`gestion_historique.php`)

**Fichiers de migration SQL** (dans `Admin/`) : `schema_migration_dashboard.sql` (colonnes `date_envoi`/`lu` sur `contact`, `date_demande` sur `demande_d_essai`, index) et `schema_migration_statuts.sql` (renommage des statuts : « En attente » → « En cours », « Annulé » → « Refusé »).

### 1.5 Points UX/design à valoriser dans le rapport
- Hiérarchie orientée action dans le dashboard (alertes avant totaux), information jamais portée par la couleur seule (icône + texte), états vides soignés
- Accessibilité : contrastes ≥ 4.5:1, focus visibles, libellés de formulaires
- Responsive : menu burger CSS pur (checkbox, sans JavaScript) sur le dashboard, grilles fluides, testé desktop et mobile (375 px)
- Icônes auto-hébergées : le site fonctionne sans accès internet (plus de dépendance au CDN Google Fonts)

---

## 2. Plan du rapport à rédiger

Structure attendue du rapport, section par section. Entre crochets : les sources à exploiter dans le dépôt et les consignes de contenu.

### Page de garde
Titre « SuperCAR — Conception et réalisation d'un site web dynamique de concession automobile », noms des membres de l'équipe [voir `Liste répartition des tâches SuperCar.xlsx` pour les noms et la répartition], année universitaire, logo [réutilisable : `images/` ou `LoopingImage.jpg`].

### Sommaire
Généré à partir des titres ci-dessous.

### 1. Introduction
- Contexte : marché de l'automobile d'occasion haut de gamme, besoin d'une vitrine en ligne gérable par la concession
- Problématique : centraliser la gestion des véhicules, des demandes d'essai et des messages clients dans un back-office simple
- Objectifs du projet et périmètre livré

### 2. Analyse des besoins
- **2.1 Acteurs** : visiteur (non connecté), client (connecté), administrateur
- **2.2 Besoins fonctionnels** : consulter le catalogue et les fiches véhicules, demander un essai, contacter la concession, créer un compte et suivre ses demandes ; côté admin : gérer véhicules/services/accueil, traiter essais et messages, suivre l'activité via un tableau de bord
- **2.3 Besoins non fonctionnels** : sécurité (mots de passe hachés, sessions séparées admin/client, requêtes paramétrées), ergonomie et responsive, performance (index SQL, pagination), autonomie de l'admin (contenu 100 % modifiable sans toucher au code)
- [Sources : pages `UI/` pour les besoins clients, `Admin/` pour les besoins admin]

### 3. Conception
- **3.1 Méthodologie** : démarche suivie (analyse → MCD → maquettes → développement → tests)
- **3.2 Modèle conceptuel de données (MCD)** : insérer le schéma Looping [`schema de donnée/LoopingImage.jpg`], expliquer les entités et associations
- **3.3 Modèle logique / relationnel** : dictionnaire de données des 10 tables [source : `supercar.sql` — décrire chaque table et ses clés étrangères], mentionner le trigger `apres_demande_essai` et les index de performance
- **3.4 Maquettes** : insérer les écrans clés [`maquette/Maquettes Site Web SuperCar.pptx`] et expliquer l'évolution entre maquette et produit final
- **3.5 Architecture** : architecture 3 tiers (navigateur / Apache-PHP / MySQL), organisation des dossiers (`UI/`, `Admin/`, `includes/`, `assets/`, `images/`), séparation des sessions admin et client [`includes/session_config.php`]

### 4. Réalisation
- **4.1 Environnement et outils** : WAMP, PHP 8.3, MySQL 8.4, phpMyAdmin, VS Code/éditeur, Looping, PowerPoint
- **4.2 Espace public** : décrire chaque page et son fonctionnement [sources : fichiers `UI/*.php` — Accueil dynamique, catalogue + filtres, fiche véhicule, réservation d'essai, contact, inscription/connexion, profil]
- **4.3 Espace administration** : décrire chaque module de gestion [sources : fichiers `Admin/*.php`] et le **tableau de bord** en détail (bandeau à traiter, KPI, agenda des essais, état de la flotte avec donut en CSS pur, activité 14 jours) — c'est la partie la plus aboutie, à mettre en valeur avec des captures d'écran
- **4.4 Sécurité mise en œuvre** : hachage des mots de passe [`password_hash`], requêtes préparées, contrôle de rôle sur chaque page admin, sessions nommées séparées
- **4.5 Choix techniques notables** : graphiques en CSS pur (aucune librairie JS), icônes Material auto-hébergées (fonctionnement hors ligne), menu burger sans JavaScript, migrations SQL versionnées dans `Admin/schema_migration_*.sql`

### 5. Tests et validation
- Tests de navigation sur chaque parcours (visiteur → inscription → demande d'essai ; admin → connexion → traitement d'une demande)
- Tests de la base (migration exécutée, statuts convertis, trigger vérifié)
- Tests responsive et rendu (desktop 1440 px / mobile 375 px)
- [Les captures d'écran sont à faire par l'étudiant sur le site en fonctionnement — prévoir des emplacements « Figure X : … »]

### 6. Difficultés rencontrées et solutions
Exemples à développer de manière générique : gestion de deux types d'utilisateurs (sessions séparées), automatisation du statut des véhicules via trigger SQL, encodage UTF-8 des migrations, affichage responsive d'un back-office dense.

### 7. Conclusion et perspectives
Bilan (objectifs atteints, compétences mobilisées) puis perspectives d'amélioration, dont au minimum :
- Corriger le trigger pour repasser les véhicules en `disponible` après un essai terminé/refusé
- Notifications par email (confirmation/refus d'essai)
- Migrations de schéma centralisées et versionnées
- Évolutions possibles : paiement en ligne, espace client enrichi, API REST, passage à un framework (Laravel/Symfony)

### Annexes
A. Dictionnaire de données complet — B. Extraits de code significatifs (trigger, requêtes du dashboard, session_config) — C. Captures d'écran — D. Contenu du dépôt

---

## 3. Consignes de rédaction pour le modèle d'IA
1. Rédiger **en français**, style rapport académique (ton formel, phrases complètes, pas de listes à puces excessives).
2. **Utiliser uniquement les faits de la section 1** ; si une information manque (noms des membres, établissement, dates précises), insérer un champ à compléter sous la forme `[À COMPLÉTER : …]`.
3. Décrire les fonctionnalités **à partir du code réel** du dépôt (relire les fichiers indiqués avant de rédiger chaque section).
4. Prévoir des emplacements numérotés pour les figures/captures (« Figure 1 : Page d'accueil… ») que l'étudiant remplira.
5. Longueur cible indicative : 20–30 pages hors annexes.
