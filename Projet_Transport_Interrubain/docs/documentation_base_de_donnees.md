# Documentation Complète de la Base de Données TransInter

## Sommaire
1. [Introduction](#introduction)
2. [Structure Générale](#structure-générale)
3. [Détails des Tables](#détails-des-tables)
4. [Diagramme des Relations](#diagramme-des-relations)
5. [Contraintes et Règles Métier](#contraintes-et-règles-métier)

## Introduction

Cette documentation décrit la structure complète de la base de données TransInter, un système de gestion de transport interurbain. La base de données contient 14 tables qui gèrent les utilisateurs, les compagnies, les véhicules, les trajets, les horaires, les réservations et les paiements.

## Structure Générale

La base de données TransInter est composée des tables suivantes :

1. **utilisateur** - Gestion des comptes utilisateurs
2. **compagnie** - Informations sur les compagnies de transport
3. **vehicule** - Détails des véhicules
4. **trajet** - Trajets proposés par les compagnies
5. **horaire** - Horaires des trajets
6. **planification** - Planification des départs
7. **affectation** - Liaison entre véhicules et trajets
8. **poste_siege** - Places dans les véhicules
9. **reservation** - Réservations des passagers
10. **paiement** - Paiements des réservations
11. **annulation** - Annulations de réservations
12. **ticket** - Tickets de voyage
13. **ville** - Référentiel des villes (optionnel)
14. **notification** - Notifications aux utilisateurs

## Détails des Tables

### 1. Table utilisateur

Gère tous les comptes utilisateurs du système.

**Colonnes :**
- `id_utilisateur` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `nom` (VARCHAR(100), NOT NULL) - Nom de l'utilisateur
- `email` (VARCHAR(100), UNIQUE, NOT NULL) - Email (unique)
- `mot_de_passe` (VARCHAR(255), NOT NULL) - Mot de passe haché
- `rôle` (ENUM('passager', 'agent', 'admin', 'chauffeur', 'secrétaire'), NOT NULL) - Rôle de l'utilisateur
- `statut` (BOOLEAN, DEFAULT TRUE) - Statut du compte (actif/inactif)
- `id_compagnie` (INT, NULL) - Lien vers la compagnie (pour agents, chauffeurs, secrétaires)

**Clés étrangères :**
- `id_compagnie` → `compagnie(id_compagnie)` (ON DELETE SET NULL, ON UPDATE CASCADE)

### 2. Table compagnie

Stocke les informations sur les compagnies de transport.

**Colonnes :**
- `id_compagnie` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `nom` (VARCHAR(100), NOT NULL) - Nom de la compagnie
- `adresse` (VARCHAR(150), NOT NULL) - Adresse physique
- `telephone` (VARCHAR(20), NOT NULL) - Numéro de téléphone
- `email` (VARCHAR(100), NOT NULL) - Email de contact
- `trajet_globale` (VARCHAR(150), NOT NULL) - Description des trajets
- `numero_licence` (VARCHAR(50), NULL) - Numéro de licence

### 3. Table vehicule

Contient les informations sur les véhicules de transport.

**Colonnes :**
- `id_vehicule` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `type` (VARCHAR(50), NOT NULL) - Type de véhicule (bus, minibus, etc.)
- `capacite` (INT, NOT NULL) - Nombre de places
- `immatriculation` (VARCHAR(50), UNIQUE, NOT NULL) - Immatriculation du véhicule

### 4. Table trajet

Définit les trajets proposés par les compagnies.

**Colonnes :**
- `id_trajet` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_compagnie` (INT, NOT NULL) - Compagnie proposant le trajet
- `ville_depart` (VARCHAR(100), NOT NULL) - Ville de départ
- `ville_arrivee` (VARCHAR(100), NOT NULL) - Ville d'arrivée
- `prix` (DECIMAL(10,2), NOT NULL) - Prix du trajet en HTG

**Clés étrangères :**
- `id_compagnie` → `compagnie(id_compagnie)` (ON DELETE CASCADE, ON UPDATE CASCADE)

### 5. Table horaire

Gère les horaires pour chaque trajet.

**Colonnes :**
- `id_horaire` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_trajet` (INT, NOT NULL) - Trajet concerné
- `heure_depart` (TIME, NOT NULL) - Heure de départ
- `heure_arrivee` (TIME, NOT NULL) - Heure d'arrivée
- `date` (DATE, NOT NULL) - Date du trajet

**Clés étrangères :**
- `id_trajet` → `trajet(id_trajet)` (ON DELETE CASCADE, ON UPDATE CASCADE)

### 6. Table planification

Gère la planification des départs.

**Colonnes :**
- `id_planification` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_trajet` (INT, NOT NULL) - Trajet planifié
- `id_horaire` (INT, NOT NULL) - Horaire associé
- `statut` (ENUM('prévu', 'annulé', 'terminé'), DEFAULT 'prévu') - Statut de la planification

**Clés étrangères :**
- `id_trajet` → `trajet(id_trajet)` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `id_horaire` → `horaire(id_horaire)` (ON DELETE CASCADE, ON UPDATE CASCADE)

### 7. Table affectation

Lie les véhicules aux trajets.

**Colonnes :**
- `id_affectation` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_vehicule` (INT, NOT NULL) - Véhicule affecté
- `id_trajet` (INT, NOT NULL) - Trajet concerné
- `date_affectation` (DATE, NOT NULL) - Date de l'affectation

**Clés étrangères :**
- `id_vehicule` → `vehicule(id_vehicule)` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `id_trajet` → `trajet(id_trajet)` (ON DELETE CASCADE, ON UPDATE CASCADE)

### 8. Table poste_siege

Gère les places dans les véhicules.

**Colonnes :**
- `id_siege` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_vehicule` (INT, NOT NULL) - Véhicule contenant le siège
- `numero_siege` (INT, NOT NULL) - Numéro du siège
- `statut` (ENUM('libre', 'réservé', 'occupé'), DEFAULT 'libre') - Statut du siège

**Clés étrangères :**
- `id_vehicule` → `vehicule(id_vehicule)` (ON DELETE CASCADE, ON UPDATE CASCADE)

### 9. Table reservation

Gère les réservations des passagers.

**Colonnes :**
- `id_reservation` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_utilisateur` (INT, NOT NULL) - Passager ayant fait la réservation
- `id_trajet` (INT, NOT NULL) - Trajet réservé
- `id_siege` (INT, NOT NULL) - Siège réservé
- `id_secretaire` (INT, NULL) - Secrétaire ayant effectué la réservation (si applicable)
- `date_reservation` (DATE, DEFAULT CURRENT_DATE) - Date de la réservation

**Clés étrangères :**
- `id_utilisateur` → `utilisateur(id_utilisateur)` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `id_trajet` → `trajet(id_trajet)` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `id_siege` → `poste_siege(id_siege)` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `id_secretaire` → `utilisateur(id_utilisateur)` (ON DELETE SET NULL, ON UPDATE CASCADE)

### 10. Table paiement

Enregistre les paiements des réservations.

**Colonnes :**
- `id_paiement` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_reservation` (INT, NOT NULL) - Réservation payée
- `montant` (DECIMAL(10,2), NOT NULL) - Montant du paiement
- `mode_paiement` (ENUM('espèce', 'carte', 'mobile'), NOT NULL) - Mode de paiement
- `date_paiement` (DATE, DEFAULT CURRENT_DATE) - Date du paiement

**Clés étrangères :**
- `id_reservation` → `reservation(id_reservation)` (ON DELETE CASCADE, ON UPDATE CASCADE)

### 11. Table annulation

Gère les annulations de réservations.

**Colonnes :**
- `id_annulation` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_reservation` (INT, NOT NULL) - Réservation annulée
- `motif` (TEXT) - Raison de l'annulation
- `date_annulation` (DATE, DEFAULT CURRENT_DATE) - Date de l'annulation

**Clés étrangères :**
- `id_reservation` → `reservation(id_reservation)` (ON DELETE CASCADE, ON UPDATE CASCADE)

### 12. Table ticket

Stocke les tickets de voyage.

**Colonnes :**
- `id_ticket` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_reservation` (INT, NOT NULL) - Réservation associée
- `code_qr` (VARCHAR(255), UNIQUE, NOT NULL) - Code QR du ticket
- `date_emission` (DATE, DEFAULT CURRENT_DATE) - Date d'émission du ticket

**Clés étrangères :**
- `id_reservation` → `reservation(id_reservation)` (ON DELETE CASCADE, ON UPDATE CASCADE)

### 13. Table ville

Référentiel des villes (optionnel).

**Colonnes :**
- `id_ville` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `nom_ville` (VARCHAR(100), NOT NULL) - Nom de la ville
- `pays` (VARCHAR(100)) - Pays de la ville

### 14. Table notification

Gère les notifications aux utilisateurs.

**Colonnes :**
- `id_notification` (INT, PRIMARY KEY, AUTO_INCREMENT) - Identifiant unique
- `id_utilisateur` (INT, NOT NULL) - Destinataire de la notification
- `contenu` (TEXT, NOT NULL) - Contenu de la notification
- `date_envoi` (DATETIME, DEFAULT CURRENT_TIMESTAMP) - Date d'envoi
- `statut` (ENUM('lu', 'non lu'), DEFAULT 'non lu') - Statut de lecture

**Clés étrangères :**
- `id_utilisateur` → `utilisateur(id_utilisateur)` (ON DELETE CASCADE, ON UPDATE CASCADE)

## Diagramme des Relations

```mermaid
graph TD
    A[utilisateur] -->|id_compagnie| B(compagnie)
    C[vehicule] -->|id_vehicule| D(poste_siege)
    B -->|id_compagnie| E(trajet)
    E -->|id_trajet| F(horaire)
    E -->|id_trajet| G(planification)
    F -->|id_horaire| G
    C -->|id_vehicule| H(affectation)
    E -->|id_trajet| H
    A -->|id_utilisateur| I(reservation)
    E -->|id_trajet| I
    D -->|id_siege| I
    A -->|id_secretaire| I
    A -->|id_utilisateur| J(notification)
    I -->|id_reservation| K(paiement)
    I -->|id_reservation| L(annulation)
    I -->|id_reservation| M(ticket)
    
    style A fill:#e1f5fe
    style B fill:#f3e5f5
    style C fill:#e8f5e8
    style D fill:#fff3e0
    style E fill:#f3e5f5
    style F fill:#f1f8e9
    style G fill:#fce4ec
    style H fill:#e0f2f1
    style I fill:#fff8e1
    style J fill:#e8eaf6
    style K fill:#efebe9
    style L fill:#fafafa
    style M fill:#e0f7fa
```

## Contraintes et Règles Métier

### Règles de Validation
1. **Capacité des véhicules** : Un véhicule ne peut pas avoir plus de 60 places
2. **Unicité des emails** : Chaque email utilisateur doit être unique
3. **Unicité des immatriculations** : Chaque immatriculation de véhicule doit être unique
4. **Unicité des codes QR** : Chaque code QR de ticket doit être unique

### Règles d'Affectation
1. **Bus-Route** : Un bus ne peut être affecté qu'à un seul trajet à la fois
2. **Multiple Buses per Route** : Plusieurs bus peuvent être affectés à un même trajet
3. **Sièges** : Les sièges sont créés automatiquement lors de l'affectation d'un bus à un trajet

### Règles de Réservation
1. **Un siège par réservation** : Une réservation concerne un seul siège
2. **Statut des sièges** : Un siège réservé ne peut être réservé par un autre passager
3. **Rôles** : Seuls les passagers peuvent faire des réservations (directement ou via un secrétaire)

### Règles de Paiement
1. **Paiement obligatoire** : Chaque réservation doit avoir un paiement associé
2. **Montant** : Le montant du paiement doit correspondre au prix du trajet

Cette documentation fournit une vue complète de la structure de la base de données TransInter et de ses relations complexes.