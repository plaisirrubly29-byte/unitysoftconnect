<?php
// Script pour insérer des données de test pour les hôpitaux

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
    
    // Supprimer les données existantes pour éviter les doublons
    $pdo->exec("DELETE FROM Etablissement WHERE nom LIKE '%Test%' OR nom LIKE '%Hôpital%'");
    
    // Insérer des données de test
    $stmt = $pdo->prepare("
        INSERT INTO Etablissement 
        (nom, type, adresse, ville, region, code_postal, telephone, email, site_web, 
         nombre_lits, nombre_services, nombre_personnel, services_specialises, directeur_nom, 
         coordonnees_geographiques, pharmacie_hospitaliere, code_ministere_sante, statut) 
        VALUES 
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        "Hôpital Général de Test",
        "Hopital",
        "123 Avenue des Champs-Élysées",
        "Paris",
        "Île-de-France",
        "75008",
        "+33 1 23 45 67 89",
        "contact@hopital-test.fr",
        "https://www.hopital-test.fr",
        250,
        15,
        850,
        "Cardiologie, Pédiatrie, Chirurgie, Maternité",
        "Dr. Jean Dupont",
        "48.8698,2.3071",
        1, // pharmacie_hospitaliere = true
        "HTEST001",
        "Actif"
    ]);
    
    $stmt->execute([
        "Clinique Spécialisée du Sud",
        "Clinique_Specialisee",
        "45 Rue de la Santé",
        "Lyon",
        "Auvergne-Rhône-Alpes",
        "69003",
        "+33 4 37 45 67 89",
        "info@clinique-sud.fr",
        "https://www.clinique-sud.fr",
        120,
        8,
        320,
        "Oncologie, Neurologie, Radiologie",
        "Pr. Marie Curie",
        "45.7640,4.8357",
        0, // pharmacie_hospitaliere = false
        "CTEST002",
        "Actif"
    ]);
    
    echo "Données de test insérées avec succès.\n";
    
    // Afficher les données insérées pour vérification
    $result = $pdo->query("SELECT * FROM Etablissement WHERE nom LIKE '%Test%' OR nom LIKE '%Hôpital%'");
    $etablissements = $result->fetchAll();
    
    echo "\nÉtablissements insérés:\n";
    foreach ($etablissements as $etablissement) {
        echo "- " . $etablissement['nom'] . " (" . $etablissement['ville'] . ")\n";
        echo "  Type: " . $etablissement['type'] . "\n";
        echo "  Adresse: " . $etablissement['adresse'] . "\n";
        echo "  Téléphone: " . $etablissement['telephone'] . "\n";
        echo "  Email: " . $etablissement['email'] . "\n";
        echo "  Site web: " . $etablissement['site_web'] . "\n";
        echo "  Nombre de lits: " . $etablissement['nombre_lits'] . "\n";
        echo "  Nombre de services: " . $etablissement['nombre_services'] . "\n";
        echo "  Directeur: " . $etablissement['directeur_nom'] . "\n";
        echo "  Coordonnées: " . $etablissement['coordonnees_geographiques'] . "\n";
        echo "  Pharmacie: " . ($etablissement['pharmacie_hospitaliere'] ? 'Oui' : 'Non') . "\n";
        echo "  Statut: " . $etablissement['statut'] . "\n\n";
    }
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}