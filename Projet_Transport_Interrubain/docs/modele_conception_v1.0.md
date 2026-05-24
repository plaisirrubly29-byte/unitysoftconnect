# 📘 **Modèle de Conception – Version 1.0**

**Projet : TransInter**

**Date : 03 novembre 2025**

**Identifiant du document : MC-TRANSINTER-01**

**Auteurs : LOUIS Rosemond & DELNE Wuidsson**

**Organisation : Nerds TransInter**

---

## **Historique des révisions**

| Date       | Version | Description                              | Auteur                         |
| ---------- | ------- | ---------------------------------------- | ------------------------------ |
| 03/11/2025 | 1.0     | Première version du modèle de conception | Louis Rosemond, Wuidsson Delne |

---

## **Table des matières**

1. Introduction
   1.1. But
   1.2. Portée
   1.3. Définitions, acronymes et abréviations
   1.4. Références
   1.5. Vue d'ensemble

2. Diagrammes de séquence
   2.1. CU00 – Authentifier
     • Scénario principal (succès avec contrôle de tentatives)
   2.2. CU01 – Ajouter une compagnie
     • Scénario principal (succès)
   2.3. CU03 – Ajouter un utilisateur
     • Scénario principal (succès)

3. Diagramme de classes
   • Liste des classes et leurs attributs
   • Associations et multiplicités

---

## **1. Introduction**

### **1.1. But**

Ce document présente le **modèle de conception** du projet **TransInter**, une application de gestion de transport interurbain.

Il décrit :

* les **interactions système** à travers des **diagrammes de séquence** (comportement du système),

* les **structures logicielles** via des **diagrammes de classes UML** (architecture du code et des entités).

---

### **1.2. Portée**

Le modèle couvre les **fonctionnalités de base** de la première itération :

* Authentification des utilisateurs,

* Ajout de compagnies de transport,

* Ajout d'utilisateurs liés à une compagnie,

* Planification des trajets.

Il sert de **référence technique** pour le développement et les tests du système TransInter.

---

### **1.3. Définitions, acronymes et abréviations**

| Terme         | Définition                                              |
| ------------- | ------------------------------------------------------- |
| **CU**        | Cas d'Utilisation                                       |
| **DSS**       | Diagramme de Séquence Système                           |
| **RUP**       | Rational Unified Process                                |
| **Agent**     | Employé autorisé à gérer les compagnies et utilisateurs |
| **Passager**  | Utilisateur final qui réserve un billet                 |
| **Chauffeur** | Conducteur assigné à un trajet                          |

---

### **1.4. Références**

* Spécification des Cas d'Utilisation – Itération 1
* Diagrammes UML – Modèle du Domaine
* Script SQL – Base TransInter v1.0
* Glossaire du projet TransInter

---

### **1.5. Vue d'ensemble**

Le document contient :

* Des **diagrammes de séquence** pour les opérations clés du système (authentification, ajout, gestion),

* Un **diagramme de classes** présentant les entités métier, leurs attributs, et leurs relations.

---

## **2. Diagrammes de Séquence (explication textuelle)**

### **2.1. CU00 – Authentifier**

**Objectif :** permettre à un utilisateur de se connecter de manière sécurisée.

#### **Scénario principal (succès avec contrôle de tentatives)**

1. L'utilisateur accède à la page de connexion.
2. Le système affiche le formulaire d'authentification.
3. L'utilisateur saisit son email et mot de passe.
4. Il clique sur **« Se connecter »**.
5. Le système vérifie la complétude des champs.
6. Le système cherche l'email dans la base.
7. Le mot de passe est comparé avec celui enregistré.
8. Si les identifiants sont valides :
   * Le système vérifie que le compte est **actif**.
   * Une **session** est créée.
   * L'utilisateur est **redirigé vers son tableau de bord**.
   * Un **message de bienvenue** s'affiche.
9. Si les identifiants sont invalides :
   * Le système **incrémente le compteur d'échecs**.
   * Si le nombre de tentatives < 3 → affiche un message d'erreur.
   * Si le nombre de tentatives = 3 → le compte est **bloqué** et un message d'échec s'affiche.

---

### **2.2. CU01 – Ajouter une compagnie**

**Objectif :** permettre à l'administrateur d'enregistrer une nouvelle compagnie.

#### **Scénario principal (succès)**

1. L'administrateur ouvre la page de gestion des compagnies.
2. Il clique sur **« Ajouter une compagnie »**.
3. Il saisit les informations :
   - Nom de la compagnie
   - Adresse
   - Téléphone
   - Email
   - Trajet global (zone ou itinéraire principal couvert)
4. Le système **valide** les champs.
5. Le système **enregistre** les données et affiche une **confirmation**.

---

### **2.3. CU03 – Ajouter un utilisateur**

**Objectif :** permettre à un agent de créer un nouveau compte utilisateur.

#### **Scénario principal (succès)**

1. L'agent accède à la section **gestion des utilisateurs**.
2. Il clique sur **« Ajouter un utilisateur »**.
3. Il saisit :
   - Nom
   - Email
   - Mot de passe
   - Rôle (admin, compagnie, passager)
   - Compagnie associée
4. Le système **valide les données**.
5. Le système **enregistre** l'utilisateur dans la base.
6. Une **confirmation** s'affiche.

---

## **3. Diagramme de Classes (description textuelle)**

Le **diagramme UML** comprend les principales entités du système TransInter.

### **Classes et Attributs**

#### **Utilisateur**

* id_utilisateur
* nom
* email
* mot_de_passe
* rôle (admin, compagnie)
* statut (actif/inactif)
* id_compagnie (clé étrangère)

#### **Compagnie**

* id_compagnie
* nom
* adresse
* téléphone
* email
* trajet_global

#### **Véhicule**

* id_vehicule
* type
* capacité
* immatriculation
* id_compagnie

#### **Trajet**

* id_trajet
* ville_depart
* ville_arrivee
* prix
* id_compagnie

#### **Horaire**

* id_horaire
* date
* heure_depart
* heure_arrivee
* id_trajet

#### **Planification**

* id_planification
* id_trajet
* id_horaire
* statut

#### **Affectation**

* id_affectation
* id_vehicule
* id_trajet
* date_affectation

---

### **Associations et Multiplicités**

* **Utilisateur → Compagnie** : 0..1
* **Compagnie → Utilisateurs** : 1 → *
* **Compagnie → Trajets** : 1 → *
* **Trajet → Horaires** : 1 → *
* **Planification → Trajet** : 1 → 1
* **Planification → Horaire** : 1 → 1
* **Véhicule → Affectations** : 1 → *
* **Affectation → Trajet** : 1 → 1
* **Affectation → Véhicule** : 1 → 1

---

## **Résumé global**

Le document de conception TransInter définit :

* Les **fonctionnalités essentielles** (connexion, gestion des compagnies, utilisateurs, trajets),

* Les **interactions utilisateur-système**,

* Le **modèle de données UML** décrivant les entités principales et leurs relations.

Ce modèle sert de **base technique** pour le développement de l'application TransInter — une plateforme centralisée de gestion du transport interurbain.