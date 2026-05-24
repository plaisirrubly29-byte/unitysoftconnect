<?php
// Script pour tester la création d'établissement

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
    
    // Supprimer les données de test existantes pour éviter les doublons
    $pdo->exec("DELETE FROM Etablissement WHERE nom LIKE '%Test Création%'");
    
    // Tester l'insertion d'un établissement avec tous les champs requis
    $stmt = $pdo->prepare("
        INSERT INTO Etablissement 
        (nom, adresse, ville, region, code_postal, telephone, email, site_web, type, 
         directeur_nom, nombre_lits, nombre_services, nombre_personnel, coordonnees_geographiques, 
         pharmacie_hospitaliere, services_specialises, statut) 
        VALUES 
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        "Hôpital de Test Création",
        "123 Avenue de la Réussite",
        "Testville",
        "Région Test",
        "12345",
        "+33 1 23 45 67 89",
        "contact@test-creation.fr",
        "https://www.test-creation.fr",
        "Hopital",
        "Dr. Test Création",
        150,
        8,
        120,
        "48.8566,2.3522",
        1, // pharmacie_hospitaliere = true
        "Médecine, Pédiatrie, Chirurgie",
        "Actif"
    ]);
    
    $etablissementId = $pdo->lastInsertId();
    echo "Établissement créé avec succès avec ID: $etablissementId\n";
    
    // Vérifier que l'établissement a été correctement inséré
    $result = $pdo->query("SELECT * FROM Etablissement WHERE id_etablissement = $etablissementId");
    $etablissement = $result->fetch();
    
    if ($etablissement) {
        echo "\nDétails de l'établissement créé:\n";
        echo "- Nom: " . $etablissement['nom'] . "\n";
        echo "- Type: " . $etablissement['type'] . "\n";
        echo "- Ville: " . $etablissement['ville'] . "\n";
        echo "- Région: " . $etablissement['region'] . "\n";
        echo "- Code postal: " . $etablissement['code_postal'] . "\n";
        echo "- Téléphone: " . $etablissement['telephone'] . "\n";
        echo "- Email: " . $etablissement['email'] . "\n";
        echo "- Site web: " . $etablissement['site_web'] . "\n";
        echo "- Nombre de lits: " . $etablissement['nombre_lits'] . "\n";
        echo "- Nombre de services: " . $etablissement['nombre_services'] . "\n";
        echo "- Directeur: " . $etablissement['directeur_nom'] . "\n";
        echo "- Coordonnées: " . $etablissement['coordonnees_geographiques'] . "\n";
        echo "- Pharmacie: " . ($etablissement['pharmacie_hospitaliere'] ? 'Oui' : 'Non') . "\n";
        echo "- Services spécialisés: " . $etablissement['services_specialises'] . "\n";
        echo "- Statut: " . $etablissement['statut'] . "\n";
        
        echo "\n✅ Test de création d'établissement réussi !\n";
    } else {
        echo "\n❌ Erreur: L'établissement n'a pas été trouvé dans la base de données.\n";
    }
    
} catch (Exception $e) {
    echo "Erreur lors de la création de l'établissement: " . $e->getMessage() . "\n";
    
    // Afficher les détails techniques pour le débogage
    echo "\nDétails techniques:\n";
    try {
        $errorInfo = $pdo->errorInfo();
        echo "Erreur PDO: " . print_r($errorInfo, true) . "\n";
    } catch (Exception $pdoErr) {
        echo "Impossible d'obtenir les détails de l'erreur PDO: " . $pdoErr->getMessage() . "\n";
    }
}