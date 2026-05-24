# 🏥 HospiNet - Système Moderne de Gestion Hospitalière

**Version 1.0.0** | **Statut**: ✅ Opérationnel | **Dernière mise à jour**: 2025-11-17

## 📋 Vue d'ensemble

HospiNet est une plateforme web moderne de gestion hospitalière développée en PHP 8.2 avec une architecture MVC personnalisée. Le système offre une interface conviviale et sécurisée pour gérer les patients, les médecins et l'ensemble des opérations hospitalières.

## 🎯 Fonctionnalités Principales

### ✅ Authentification Sécurisée
- **Connexion multi-rôles** (Employé, Patient, Admin, Médecin, etc.)
- **Hachage des mots de passe** avec bcrypt (coût 12)
- **Protection CSRF** - Tokens sur tous les formulaires
- **Rate limiting** - Limitation des tentatives (5/15 min par IP)
- **Cookies sécurisés** - HttpOnly, pas accessible au JavaScript
- **Session regeneration** - Changement d'ID à chaque connexion

### 📝 Gestion des Utilisateurs
- **Inscription patientèle** avec formulaire complet
- **Profils utilisateurs** détaillés dans la base de données
- **Récupération mot de passe** (TODO: intégration email)
- **Fonction "Se souvenir de moi"** avec tokens HMAC

### 🎨 Interface Utilisateur Moderne
- **Design responsive** - Mobile, tablet, desktop
- **Layout professionnel** inspiré des standards hospitaliers
- **Animations fluides** et transitions élégantes
- **Dégradés modernes** (vert/turquoise hospitalier)
- **Accessibilité** - Formulaires validés, contraste optimal

### 🔐 Sécurité Avancée
- **Validation des entrées** - Sanitisation complète
- **Protection XSS** - Echappement HTML
- **Protection SQL Injection** - Requêtes préparées PDO
- **Logging sécurité** - Enregistrement tentatives

## 🚀 Démarrage Rapide

### Prérequis
- PHP 8.0+
- MySQL 5.7+ ou MariaDB
- Apache 2.4+ avec mod_rewrite

### Installation

1. **Cloner ou télécharger le projet**
```bash
cd /path/to/hospinet
```

2. **Configurer la base de données**
```php
// config/database.php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hospinet');
define('DB_USER', 'root');
define('DB_PASS', '');
```

3. **Accéder l'application**
```
http://localhost/dashboard/Hospinet/
```

## 🔑 Identifiants de Test

**Administrateur:**
- Username: `admin`
- Mot de passe: `Admin@123456`
- Rôle: Admin

*Ou créez un nouveau compte via le formulaire d'inscription.*

## 📁 Structure du Projet

```
Hospinet/
├── app/
│   ├── Controllers/              # Logique métier
│   │   ├── AuthController.php    # Authentification
│   │   ├── BaseController.php    # Classe de base
│   │   ├── DashboardController.php
│   │   └── HomeController.php
│   ├── Models/                   # Accès base de données
│   │   ├── BaseModel.php
│   │   └── LoginModel.php
│   ├── Views/                    # Templates
│   │   ├── auth/                 # Pages authentification
│   │   ├── home/                 # Page d'accueil
│   │   ├── pages/                # Pages tableau de bord
│   │   └── layouts/              # Layouts HTML
│   └── Core/                     # Utilitaires
│       ├── Router.php            # Routage
│       ├── Request.php           # Requête HTTP
│       ├── Security.php          # Sécurité
│       └── autoloader.php        # Autoloader
├── config/
│   └── database.php              # Configuration BD
├── public/
│   └── assets/                   # CSS, JS, images
├── index.php                     # Point d'entrée
├── test-auth.php                 # Tests authentification
├── test-db.php                   # Tests base de données
└── IMPLEMENTATION_STATUS.md      # Détails implémentation
```

## 🔄 Flux Utilisateur

```
┌─────────────────────────────────────┐
│     Page d'Accueil (home)           │
│  - Présentation services            │
│  - CTA: "Se Connecter" / "S'inscrire"
└─────────────────────────────────────┘
            ↓
    ┌───────┴────────┐
    ↓                ↓
┌─────────────┐  ┌──────────────┐
│  Connexion  │  │  Inscription │
│  moderne    │  │  Patient     │
│  + Entête   │  │              │
│  + Footer   │  │              │
└─────────────┘  └──────────────┘
    ↓                ↓
    │   Création BD  │
    │   automatique  │
    └───────┬────────┘
            ↓
    ┌─────────────────┐
    │  Tableau Bord   │
    │  (Dashboard)    │
    │  [Protégé]      │
    └─────────────────┘
```

## 🔧 Configuration Serveur

### Apache - .htaccess
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /dashboard/Hospinet/
    
    # Ne pas réécrire les fichiers/dossiers existants
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    
    # Tous les autres chemins vers index.php
    RewriteRule ^ index.php [QSA,L]
</IfModule>
```

## 📊 Tables Base de Données

### login
- Authentification utilisateurs
- Hashes mots de passe
- Rôles et statuts

### utilisateur
- Profils utilisateurs
- Données personnelles
- Informations de contact
- Données médicales

### patient
- Enregistrement patients
- Liens avec utilisateur

### medecin
- Profils médecins
- Spécialités

### personnel
- Staff hospitalier

## 🔐 Fonctionnalités Sécurité

| Sécurité | Implémentation | Statut |
|----------|----------------|--------|
| CSRF Protection | Tokens générés/validés | ✅ |
| Password Hashing | Bcrypt coût 12 | ✅ |
| SQL Injection | Requêtes préparées | ✅ |
| XSS Protection | Échappement HTML | ✅ |
| Rate Limiting | 5 tentatives/15min | ✅ |
| Session Security | Regeneration ID | ✅ |
| Input Validation | Sanitisation complète | ✅ |
| Logging | Tentatives authentification | ✅ |

## 📱 Responsive Design

- ✅ Mobile First
- ✅ Tablettes
- ✅ Écrans larges
- ✅ Bootstrap 5.3
- ✅ Font Awesome 6.4

## 🎓 Apprentissage

### Points Clés du Projet

1. **Architecture MVC** - Séparation concerns
2. **Routage personnalisé** - Router dynamique
3. **PDO & Requêtes** - Base de données sécurisée
4. **Sécurité web** - CSRF, XSS, SQLi
5. **Authentification** - Sessions & Cookies
6. **Design responsive** - Bootstrap & CSS moderne
7. **Namespaces PHP** - Autoloader PSR-4

## 📚 Références Techniques

- **PHP 8.2** - Langage backend
- **MySQL/PDO** - Base de données
- **Bootstrap 5.3** - Framework CSS
- **Font Awesome 6.4** - Icônes
- **Apache 2.4** - Serveur web

## 🛠️ Pages Utiles

| Page | URL | Description |
|------|-----|-------------|
| Accueil | `/` | Page d'accueil publique |
| Connexion | `/login` | Formulaire de connexion |
| Inscription | `/register` | Formulaire d'inscription |
| Dashboard | `/dashboard` | Tableau de bord (protégé) |
| Déconnexion | `/logout` | Déconnexion et session cleanup |
| Test Auth | `/test-auth.php` | Vérification authentification |
| Test BD | `/test-db.php` | Vérification base de données |

## 📞 Support & Développement

### Pour Tester
1. Visitez `test-auth.php` pour diagnostiquer
2. Consultez les logs Apache: `C:\xampp\apache\logs\error.log`
3. Vérifiez la connexion BD avec `test-db.php`

### Pour Déboguer
- Activez les erreurs PHP
- Vérifiez les logs sécurité
- Testez avec les identifiants fournis

## 📝 Changelog

### v1.0.0 (2025-11-17) ✅
- ✅ Architecture MVC complète
- ✅ Authentification multi-rôles
- ✅ Interface moderne avec entête/footer
- ✅ Inscription patients automatique
- ✅ Sécurité avancée (CSRF, Rate Limit, Bcrypt)
- ✅ Base de données HospiNet intégrée
- ✅ Design responsive professionnel

## 🎉 Conclusion

HospiNet est une plateforme prête à la production pour la gestion hospitalière. Elle combine sécurité robuste, interface moderne et architecture scalable. Les fonctionnalités peuvent être étendues facilement grâce à la structure MVC.
