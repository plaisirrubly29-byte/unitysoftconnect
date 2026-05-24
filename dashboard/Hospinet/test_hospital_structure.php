<?php
// Script pour insérer des données de test pour la structure hospitalière

// Configuration locale par défaut pour MySQL local
$host = '127.0.0.1';
$port = '3306';
$dbname = 'HospiNet';
$username = 'root'; // Utilisateur par défaut pour MySQL local
$password = ''; // Mot de passe vide par défaut pour MySQL local
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

    echo "Connexion à la base de données locale réussie.\n";
    
    // Récupérer un établissement existant pour les tests (ou en créer un si nécessaire)
    $etablissement = $pdo->query("SELECT id_etablissement FROM Etablissement LIMIT 1")->fetch();
    
    if (!$etablissement) {
        // Créer un établissement de test s'il n'existe pas
        $stmt = $pdo->prepare("
            INSERT INTO Etablissement 
            (nom, type, adresse, ville, region, code_postal, telephone, email, site_web, 
             nombre_lits, nombre_services, nombre_personnel, services_specialises, directeur_nom, 
             coordonnees_geographiques, pharmacie_hospitaliere, code_ministere_sante, statut) 
            VALUES 
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            "Hôpital de Test Structure",
            "Hopital",
            "123 Avenue Test Structure",
            "Paris",
            "Île-de-France",
            "75008",
            "+33 1 00 00 00 00",
            "test-structure@hopital.fr",
            "https://www.hopital-test-structure.fr",
            100,
            5,
            50,
            "Médecine, Pédiatrie",
            "Dr. Test Structure",
            "48.8698,2.3071",
            1, // pharmacie_hospitaliere = true
            "HTEST002",
            "Actif"
        ]);
        
        $etablissementId = $pdo->lastInsertId();
        echo "Établissement de test créé avec ID: $etablissementId\n";
    } else {
        $etablissementId = $etablissement['id_etablissement'];
        echo "Utilisation de l'établissement existant avec ID: $etablissementId\n";
    }
    
    // Supprimer les données existantes pour cet établissement pour éviter les doublons
    $pdo->exec("DELETE FROM Infrastructures WHERE id_etablissement = $etablissementId");
    $pdo->exec("DELETE FROM Services_Medicaux WHERE id_etablissement = $etablissementId");
    $pdo->exec("DELETE FROM Personnel_Hospitalier WHERE id_etablissement = $etablissementId");
    
    // Insérer des infrastructures de test
    $stmt = $pdo->prepare("
        INSERT INTO Infrastructures 
        (id_etablissement, nom_infrastructure, type_infrastructure, capacite, responsable, statut) 
        VALUES 
        (?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$etablissementId, "Service des Urgences", "Urgences", 50, "Dr. Urgence", "Actif"]);
    $stmt->execute([$etablissementId, "Bloc Opératoire A", "Bloc_Operatoire", 10, "Chef de Bloc", "Actif"]);
    $stmt->execute([$etablissementId, "Laboratoire d'Analyses", "Laboratoire", 20, "Dr. Laboratoire", "Actif"]);
    $stmt->execute([$etablissementId, "Pharmacie Centrale", "Pharmacie", 5, "Pharmacien Chef", "Actif"]);
    
    echo "Infrastructures insérées avec succès.\n";
    
    // Insérer des services médicaux de test
    $stmt = $pdo->prepare("
        INSERT INTO Services_Medicaux 
        (id_etablissement, nom_service, type_service, capacite_lits, nombre_personnel, responsable, statut) 
        VALUES 
        (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$etablissementId, "Service de Médecine Interne", "Medecine", 30, 15, "Pr. Médecine", "Actif"]);
    $stmt->execute([$etablissementId, "Service de Chirurgie Générale", "Chirurgie", 25, 20, "Pr. Chirurgie", "Actif"]);
    $stmt->execute([$etablissementId, "Service de Pédiatrie", "Pediatrie", 15, 12, "Dr. Pédiatrie", "Actif"]);
    $stmt->execute([$etablissementId, "Clinique Cardiologique", "Clinique_Specialisee", 10, 8, "Pr. Cardiologie", "Actif"]);
    
    echo "Services médicaux insérés avec succès.\n";
    
    // Insérer du personnel hospitalier de test
    $stmt = $pdo->prepare("
        INSERT INTO Personnel_Hospitalier 
        (id_etablissement, nom, prenom, fonction, categorie, specialite, departement, date_embauche, statut) 
        VALUES 
        (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    // Personnel Soignant
    $stmt->execute([$etablissementId, "Dupont", "Jean", "Médecin Généraliste", "Soignant", "Medecin", "Médecine Interne", "2023-01-15", "Actif"]);
    $stmt->execute([$etablissementId, "Martin", "Sophie", "Infirmière Cheffe", "Soignant", "Infirmier", "Médecine Interne", "2023-02-20", "Actif"]);
    $stmt->execute([$etablissementId, "Leroy", "Pierre", "Aide-soignant", "Soignant", "Aide_soignant", "Pédiatrie", "2023-03-10", "Actif"]);
    $stmt->execute([$etablissementId, "Moreau", "Marie", "Sage-femme", "Soignant", "Sage_femme", "Gynécologie", "2023-04-05", "Actif"]);
    $stmt->execute([$etablissementId, "Petit", "Claude", "Pharmacien", "Soignant", "Pharmacien", "Pharmacie", "2023-05-12", "Actif"]);
    
    // Personnel Administratif
    $stmt->execute([$etablissementId, "Bernard", "Alain", "Directeur Général", "Administratif", "Direction_generale", "Direction", "2023-01-01", "Actif"]);
    $stmt->execute([$etablissementId, "Dubois", "Isabelle", "Secrétaire Médicale", "Administratif", "Secretaire_medical", "Accueil", "2023-02-01", "Actif"]);
    $stmt->execute([$etablissementId, "Thomas", "Luc", "Cadre Administratif", "Administratif", "Cadre_administratif", "Administration", "2023-03-01", "Actif"]);
    
    // Personnel Technique et Logistique
    $stmt->execute([$etablissementId, "Robert", "Michel", "Agent de Service Hospitalier", "Technique_Logistique", "Agent_service_hospitalier", "Nettoyage", "2023-04-01", "Actif"]);
    $stmt->execute([$etablissementId, "Richard", "Anne", "Technicien Biomédical", "Technique_Logistique", "Technicien_biomedical", "Maintenance", "2023-05-01", "Actif"]);
    $stmt->execute([$etablissementId, "Durand", "Paul", "Cuisinier", "Technique_Logistique", "Cuisinier", "Restauration", "2023-06-01", "Actif"]);
    $stmt->execute([$etablissementId, "Lefevre", "Julie", "Agent de Sécurité", "Technique_Logistique", "Agent_securite", "Sécurité", "2023-07-01", "Actif"]);
    
    echo "Personnel hospitalier inséré avec succès.\n";
    
    // Afficher les données insérées pour vérification
    echo "\nDonnées insérées pour l'établissement ID: $etablissementId\n";
    
    // Afficher les infrastructures
    $result = $pdo->query("SELECT * FROM Infrastructures WHERE id_etablissement = $etablissementId");
    $infrastructures = $result->fetchAll();
    echo "\nInfrastructures:\n";
    foreach ($infrastructures as $infrastructure) {
        echo "- " . $infrastructure['nom_infrastructure'] . " (" . $infrastructure['type_infrastructure'] . ")\n";
    }
    
    // Afficher les services médicaux
    $result = $pdo->query("SELECT * FROM Services_Medicaux WHERE id_etablissement = $etablissementId");
    $services = $result->fetchAll();
    echo "\nServices Médicaux:\n";
    foreach ($services as $service) {
        echo "- " . $service['nom_service'] . " (" . $service['type_service'] . ")\n";
    }
    
    // Afficher le personnel par catégorie
    $result = $pdo->query("SELECT * FROM Personnel_Hospitalier WHERE id_etablissement = $etablissementId ORDER BY categorie, nom");
    $personnels = $result->fetchAll();
    echo "\nPersonnel Hospitalier:\n";
    $currentCategorie = '';
    foreach ($personnels as $personnel) {
        if ($personnel['categorie'] !== $currentCategorie) {
            $currentCategorie = $personnel['categorie'];
            echo "\nCatégorie: $currentCategorie\n";
        }
        echo "- " . $personnel['prenom'] . " " . $personnel['nom'] . " (" . $personnel['specialite'] . ")\n";
    }
    
    echo "\nTest de structure hospitalière terminé avec succès.\n";
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}