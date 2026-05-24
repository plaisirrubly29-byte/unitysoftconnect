<?php
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getPDO();
    
    // Create Etablissement table
    $createEtablissementSQL = "
        CREATE TABLE IF NOT EXISTS Etablissement (
            id_etablissement INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            adresse VARCHAR(255),
            telephone VARCHAR(20),
            email VARCHAR(100),
            type ENUM('Hopital','Centre de Sante') NOT NULL,
            statut ENUM('Actif','Suspendu') DEFAULT 'Actif',
            date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
            date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $pdo->exec($createEtablissementSQL);
    echo "Table Etablissement créée avec succès.\n";
    
    // Add id_etablissement column to Login table if it doesn't exist
    try {
        $checkColumnSQL = "SHOW COLUMNS FROM Login LIKE 'id_etablissement'";
        $stmt = $pdo->query($checkColumnSQL);
        
        if (!$stmt->fetch()) {
            $alterLoginSQL = "
                ALTER TABLE Login 
                ADD COLUMN id_etablissement INT NULL,
                ADD CONSTRAINT fk_login_etablissement 
                FOREIGN KEY (id_etablissement) 
                REFERENCES Etablissement(id_etablissement) 
                ON DELETE SET NULL ON UPDATE CASCADE;
            ";
            $pdo->exec($alterLoginSQL);
            echo "Colonne id_etablissement ajoutée à la table Login.\n";
        } else {
            echo "La colonne id_etablissement existe déjà dans la table Login.\n";
        }
    } catch (Exception $e) {
        echo "Erreur lors de la modification de la table Login : " . $e->getMessage() . "\n";
    }
    
    // Insert some sample establishments
    $checkEtablissementSQL = "SELECT COUNT(*) as count FROM Etablissement";
    $stmt = $pdo->query($checkEtablissementSQL);
    $result = $stmt->fetch();
    
    if ($result['count'] == 0) {
        $insertEtablissementsSQL = "
            INSERT INTO Etablissement (nom, adresse, telephone, email, type) VALUES
            ('Hôpital Central de Casablanca', '123 Avenue Mohammed V, Casablanca', '0522-123456', 'contact@hopital-casablanca.ma', 'Hopital'),
            ('Centre de Santé Quartier des Hôpitaux', '45 Rue des Hôpitaux, Casablanca', '0522-654321', 'info@cs-hospitaliers.ma', 'Centre de Sante'),
            ('Hôpital Provincial de Marrakech', '789 Boulevard Mohammed VI, Marrakech', '0524-112233', 'admin@hopital-marrakech.ma', 'Hopital');
        ";
        $pdo->exec($insertEtablissementsSQL);
        echo "Établissements d'exemple insérés.\n";
    } else {
        echo "Les établissements existent déjà.\n";
    }
    
    echo "Migrations exécutées avec succès !\n";
    
} catch (Exception $e) {
    echo "Erreur lors de l'exécution des migrations : " . $e->getMessage() . "\n";
}
