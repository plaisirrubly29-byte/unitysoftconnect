# TransInter Platform

Plateforme de Transport Interurbain Moderne pour Haïti

## Structure du projet

```
Projet_Transport_Interrubain/
├── app/
│   ├── config/
│   │   ├── config.php          # Configuration centrale
│   │   └── Database.php        # Classe de connexion à la base de données
│   ├── controllers/
│   │   ├── BaseController.php  # Contrôleur de base
│   │   └── HomeController.php  # Contrôleur de la page d'accueil
│   ├── core/
│   │   ├── Router.php          # Routeur centralisé
│   │   ├── ErrorLogger.php     # Gestion des erreurs
│   │   └── Images/             # Images du site
│   └── views/
│       └── home.php            # Vue de la page d'accueil
├── public/
│   └── assets/
│       └── css/
│           └── main.css        # Fichier CSS unique
├── admin/                      # Interface administrateur
├── agent/                      # Interface agent
├── compagnie/                  # Interface compagnie
├── user/                       # Interface utilisateur
├── database/                   # Scripts de base de données
├── docs/                       # Documentation
├── logs/                       # Fichiers de log
├── .htaccess                   # Configuration Apache
├── index.php                   # Point d'entrée principal
└── register.php                # Page d'inscription
```

## Configuration

1. **Base de données** : Configurée dans `app/config/config.php`
   - Pour Hostinger : Utiliser `app/config/config_hostinger.php` comme modèle
   - Mettre à jour les identifiants de connexion (DB_HOST, DB_NAME, DB_USER, DB_PASS)
   - Vérifier que l'utilisateur MySQL a les droits nécessaires
2. **Routes** : Gérées par `app/core/Router.php`
3. **Styles** : Un seul fichier CSS dans `public/assets/css/main.css`
4. **Contrôleurs** : Organisation MVC avec contrôleurs dans `app/controllers/`
5. **Vues** : Fichiers de vue dans `app/views/`

## Compatibilité Hostinger

- Utilisation de chemins absolus pour les ressources
- Configuration .htaccess optimisée
- Gestion des sessions sécurisée
- Routage simplifié pour éviter les problèmes AJAX

## Fonctionnalités principales

- Système de connexion/inscription
- Recherche de trajets
- Gestion des compagnies de transport
- Interface administrateur
- Interface agent
- Interface passager

## Installation

1. Importer la base de données depuis le dossier `database/`
2. Mettre à jour les paramètres de connexion dans `app/config/config.php`
3. Pour Hostinger, utiliser le fichier `app/config/config_hostinger.php` comme modèle
4. Configurer les permissions des dossiers nécessaires
5. Accéder à l'application via le navigateur

## Sécurité

- Protection contre les attaques CSRF
- Validation des entrées utilisateur
- Hachage des mots de passe
- Gestion sécurisée des sessions