# Modification de la structure de la table utilisateur

## Objectif
Adapter la structure de la table `utilisateur` pour qu'elle corresponde exactement aux champs du formulaire "ajouter utilisateur".

## Modifications apportées

### 1. Colonnes ajoutées
- `prenom` (VARCHAR(100) NULL) - Prénom de l'utilisateur
- `nom_utilisateur` (VARCHAR(100) NULL) - Nom d'utilisateur (identifiant de connexion)
- `permissions_admin` (TEXT NULL) - Permissions d'accès pour les administrateurs (format JSON)

### 2. Structure finale de la table
```sql
CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NULL,
    nom_utilisateur VARCHAR(100) NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    rôle ENUM('admin', 'agent') NOT NULL DEFAULT 'agent',
    id_compagnie INT NULL,
    statut ENUM('actif', 'inactif', 'en_attente') DEFAULT 'en_attente',
    permissions_admin TEXT NULL,
    blocked_due_to_company TINYINT(1) DEFAULT 0,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_compagnie) REFERENCES compagnie(id_compagnie) ON DELETE SET NULL ON UPDATE CASCADE
);
```

### 3. Mise à jour des requêtes dans admin/users.php

**INSERT pour les agents :**
```php
$stmt = $conn->prepare("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, rôle, id_compagnie, statut) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$nom, $prenom, $email, $hashedPassword, $role, $companyId, $status]);
```

**INSERT pour les administrateurs :**
```php
$stmt = $conn->prepare("INSERT INTO utilisateur (nom, prenom, nom_utilisateur, email, mot_de_passe, rôle, id_compagnie, statut, permissions_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$nom, $prenom, $nomUtilisateur, $email, $hashedPassword, $role, $companyId, $status, $permissionsJson]);
```

**UPDATE pour les agents :**
```php
$stmt = $conn->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, email = ?, rôle = ?, id_compagnie = ?, statut = ? WHERE id_utilisateur = ?");
$stmt->execute([$nom, $prenom, $email, $role, $finalCompanyId, $status, $id]);
```

**UPDATE pour les administrateurs :**
```php
$stmt = $conn->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, nom_utilisateur = ?, email = ?, rôle = ?, id_compagnie = ?, statut = ?, permissions_admin = ? WHERE id_utilisateur = ?");
$stmt->execute([$nom, $prenom, $nomUtilisateur, $email, $role, $finalCompanyId, $status, $permissionsJson, $id]);
```

## Correspondance formulaire ↔ base de données

| Champ formulaire | Colonne BDD | Type | Obligatoire |
|------------------|-------------|------|-------------|
| Nom | nom | VARCHAR(100) | OUI |
| Prénom | prenom | VARCHAR(100) | OUI |
| Email | email | VARCHAR(100) | OUI |
| Nom Utilisateur | nom_utilisateur | VARCHAR(100) | OUI (admins) |
| Rôle | rôle | ENUM('admin','agent') | OUI |
| Compagnie | id_compagnie | INT | OUI (agents) |
| Statut | statut | ENUM | NON |
| Permissions | permissions_admin | TEXT (JSON) | OUI (admins) |

## Avantages de cette structure
1. ✅ Correspond exactement aux champs du formulaire
2. ✅ Permet de stocker toutes les informations saisies
3. ✅ Sépare clairement les identifiants de connexion (nom_utilisateur) du nom réel (nom)
4. ✅ Gère les permissions administrateurs de manière flexible
5. ✅ Maintient la compatibilité avec les relations existantes

## Scripts de migration
- `database/update_utilisateur_table_for_add_user_form.sql` - Script SQL complet
- `run_utilisateur_migration.php` - Script PHP d'exécution

La structure de la table est maintenant parfaitement alignée avec le formulaire d'ajout d'utilisateur.