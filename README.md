# Plateforme de Gestion des Contrats (Contract Management) avec Analyse des Risques

**Projet n°64 — Master 2 CCA — École Supérieure Polytechnique de Dakar (ESP / UCAD)**
**Domaine : Droit — Contrats**
**Stack technique : XAMPP (Apache + MySQL/MariaDB + PHP 8+) — PHP orienté objet, PDO, Bootstrap 5**

---

## 1. Présentation

Cette plateforme web permet de centraliser la gestion des contrats d'une organisation (clients,
fournisseurs, partenaires) et d'en analyser les risques associés (financiers, juridiques,
opérationnels, de conformité, de réputation). Elle répond point par point au cahier des charges
du cours d'Audit des Systèmes d'Information.

### Fonctionnalités livrées

| Exigence du cahier des charges | Où la trouver |
|---|---|
| Authentification sécurisée (`password_hash`) | `login_process.php`, `modules/utilisateurs/ajouter.php` |
| Gestion de 3 rôles (Admin, Avancé, Standard) | `config/config.php` (constantes ROLE_*), `includes/auth_check.php` |
| CRUD complet par entité | `modules/contrats/`, `modules/clients/`, `modules/risques/`, `modules/utilisateurs/` |
| Tableau de bord + graphiques dynamiques (Chart.js) | `dashboard.php` |
| Recherche & filtres multi-critères | Formulaires GET en haut de chaque `liste.php` |
| Pagination (≥ 20 résultats/page) | `includes/functions.php` → `paginer()` / `afficherPagination()` |
| Validation client (JS) + serveur (PHP) | `assets/js/validation.js` + blocs de validation dans chaque `ajouter.php` / `modifier.php` |
| Requêtes préparées PDO (anti injection SQL) | Toutes les requêtes du projet, sans exception |
| Anti-XSS (`htmlspecialchars`) | Fonction `e()` dans `includes/functions.php`, utilisée à chaque affichage |
| Export PDF d'un état officiel | `modules/contrats/export_pdf.php` (via `vendor/simplepdf/SimplePDF.php`) |
| Export CSV | `modules/contrats/export_csv.php` |
| Interface responsive | Bootstrap 5 + `assets/css/style.css` |
| Envoi d'email automatique | `modules/risques/ajouter.php` (alerte si score de risque ≥ 15/25) |
| Sessions sécurisées + expiration + déconnexion | `config/config.php` (timeout 15 min) + `logout.php` |
| Journal d'audit horodaté | Fonction `journaliser()`, table `journal_audit`, consultable via `modules/audit/liste.php` |

---

## 2. Installation (XAMPP)

### Étape 1 — Copier le projet dans htdocs

1. Installez XAMPP si ce n'est pas déjà fait : https://www.apachefriends.org
2. Décompressez l'archive ZIP fournie.
3. Copiez le dossier **`gestion_contrats`** entier dans :
   - Windows : `C:\xampp\htdocs\`
   - macOS : `/Applications/XAMPP/htdocs/`
   - Linux : `/opt/lampp/htdocs/`

Vous devez obtenir : `C:\xampp\htdocs\gestion_contrats\index.php`

### Étape 2 — Démarrer les services

Ouvrez le panneau de contrôle XAMPP et démarrez :
- **Apache**
- **MySQL**

### Étape 3 — Créer la base de données

1. Ouvrez votre navigateur sur : `http://localhost/phpmyadmin`
2. Cliquez sur l'onglet **SQL** (ou **Importer**)
3. Ouvrez le fichier `sql/schema.sql` du projet, copiez tout son contenu, collez-le dans
   l'éditeur SQL de phpMyAdmin, puis cliquez sur **Exécuter**.
   - (Vous pouvez aussi utiliser directement le bouton **Importer** de phpMyAdmin et sélectionner
     le fichier `schema.sql`.)
4. Le script :
   - Supprime puis recrée la base `gestion_contrats`
   - Crée les 9 tables liées par clés étrangères
   - Insère des données de démonstration réalistes (rôles, utilisateurs, clients, contrats, risques)

### Étape 4 — Vérifier la configuration de connexion

Le fichier `config/database.php` utilise les paramètres XAMPP par défaut :
```php
host = "localhost"
db_name = "gestion_contrats"
username = "root"
password = ""   // vide par défaut sous XAMPP
```
Si votre installation XAMPP a un mot de passe root personnalisé, modifiez cette ligne dans
`config/database.php`.

### Étape 5 — Lancer l'application

Ouvrez votre navigateur sur :
```
http://localhost/gestion_contrats/
```

Vous arrivez sur la page de connexion.

---

## 3. Comptes de test

Tous les comptes de démonstration utilisent le mot de passe : **`Password123!`**

| Rôle | Email | Accès |
|---|---|---|
| Administrateur | `admin@gestioncontrats.sn` | Accès total (contrats, risques, clients, utilisateurs, journal d'audit) |
| Utilisateur avancé | `avance@gestioncontrats.sn` | Création/modification des contrats, clients, risques (pas de suppression, pas de gestion des utilisateurs) |
| Utilisateur standard | `standard@gestioncontrats.sn` | Consultation seule des contrats, clients, risques |

---

## 4. Structure du projet

```
gestion_contrats/
├── config/
│   ├── database.php        → connexion PDO sécurisée
│   └── config.php          → sessions, constantes de rôles, pagination
├── includes/
│   ├── auth_check.php      → garde d'authentification + verifierRole()
│   ├── functions.php       → e(), journaliser(), paginer(), envoyerEmail()...
│   ├── header.php / sidebar.php / footer.php
├── assets/
│   ├── css/style.css       → charte graphique (bleu marine / teal)
│   └── js/ main.js, validation.js
├── vendor/simplepdf/
│   └── SimplePDF.php       → générateur PDF pur PHP (sans dépendance externe)
├── modules/
│   ├── contrats/           → liste, ajouter, modifier, supprimer, voir, export_pdf, export_csv
│   ├── clients/            → liste, ajouter, modifier, supprimer
│   ├── risques/            → liste, ajouter, modifier, supprimer
│   ├── utilisateurs/       → liste, ajouter, modifier, supprimer (admin uniquement)
│   └── audit/liste.php     → consultation du journal d'audit (admin uniquement)
├── uploads/                → dossier réservé aux futurs documents joints
├── sql/schema.sql          → script de création + données de démo
├── index.php               → page de connexion
├── login_process.php       → traitement de l'authentification
├── logout.php               → déconnexion explicite
├── dashboard.php            → tableau de bord (KPI + graphiques Chart.js)
└── README.md                → ce fichier
```

---

## 5. Modèle Conceptuel de Données (résumé)

9 tables liées par clés étrangères :

- **roles** (1,N) → **utilisateurs**
- **utilisateurs** (1,N) → **contrats** (en tant que responsable), **risques** (évaluateur),
  **documents_contrats** (uploader), **journal_audit**
- **clients** (1,N) → **contrats**
- **types_contrats** (1,N) → **contrats**
- **contrats** (1,N) → **risques**, **documents_contrats**, **notifications**

Détail complet des attributs : voir les commentaires dans `sql/schema.sql`.

---

## 6. Points de sécurité implémentés (pertinents pour l'audit SI)

- **Mots de passe** : hachage bcrypt via `password_hash()` / vérification via `password_verify()`.
- **Injections SQL** : 100% des requêtes utilisent des requêtes préparées PDO avec liaison de
  paramètres (`PDO::ATTR_EMULATE_PREPARES => false` pour forcer les vraies requêtes préparées
  natives du serveur MySQL).
- **XSS** : toute donnée affichée passe par la fonction `e()` (wrapper de `htmlspecialchars`).
- **Sessions** : `session.cookie_httponly`, `session.use_strict_mode`, régénération de l'ID de
  session à la connexion (anti session-fixation), expiration automatique après 15 minutes
  d'inactivité, destruction complète à la déconnexion.
- **Séparation des tâches** : seul le rôle Administrateur peut supprimer des enregistrements ou
  gérer les comptes utilisateurs — cohérent avec un principe de contrôle interne audité.
- **Journal d'audit** : toute action sensible (connexion, échec de connexion, création,
  modification, suppression, export) est horodatée avec l'utilisateur, l'IP et le détail de
  l'action dans la table `journal_audit`.

---

## 7. Notes sur l'envoi d'email

La fonction `envoyerEmail()` (`includes/functions.php`) utilise la fonction native `mail()` de
PHP. **Sous Windows/XAMPP, `mail()` ne fonctionne pas nativement** sans configuration
supplémentaire (il faut un serveur SMTP relais). Deux options :

1. **Pour la démonstration/soutenance** : le code s'exécute sans erreur même si l'email ne part
   pas réellement (le résultat est journalisé dans la table `notifications` et dans le journal
   d'audit, ce qui suffit à démontrer le mécanisme).
2. **Pour un envoi réel** : configurez XAMPP avec `sendmail.ini` + un compte SMTP (ex. Gmail avec
   mot de passe d'application), ou remplacez `envoyerEmail()` par la librairie **PHPMailer**
   (installable via Composer : `composer require phpmailer/phpmailer`), qui gère nativement
   l'authentification SMTP.

Déclencheur actuel : lors de la création d'un risque dont le score (probabilité × impact) est
**≥ 15/25**, un email d'alerte est automatiquement envoyé à tous les administrateurs actifs.

---

## 8. Génération du PDF

Le cahier des charges impose l'export PDF sans imposer TCPDF/FPDF/DOMPDF nommément (« TCPDF, FPDF
ou DOMPDF »). Pour éviter toute dépendance Composer/Internet sur le poste de l'étudiant, ce projet
embarque un générateur PDF minimaliste et autonome (`vendor/simplepdf/SimplePDF.php`) qui produit
un vrai fichier PDF valide (fiche contrat + tableau des risques). Si vous préférez utiliser TCPDF,
FPDF ou DOMPDF pour aller plus loin (multi-pages, images, styles avancés), il suffit de :
```bash
composer require setasign/fpdf
```
puis d'adapter `modules/contrats/export_pdf.php` en conséquence.

---

## 9. Prochaines étapes suggérées pour compléter le rendu

Le cahier des charges demande également, en plus du code :
- Un **manuel utilisateur PDF (15-20 pages)** avec captures d'écran de chaque module
- Un **document technique** (MCD détaillé, architecture, conventions de code)
- Un **dépôt Git public** avec historique de commits régulier
- Une **vidéo de présentation** de 8 à 15 minutes

Le code de cette plateforme constitue la base fonctionnelle nécessaire à la réalisation de ces
livrables complémentaires.
