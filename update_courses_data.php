<?php
/**
 * Script de mise à jour des données existantes dans la table courses
 * Met à jour les cours existants avec les valeurs par défaut pour les nouvelles colonnes
 */

require_once 'includes/db.php';

echo "Mise à jour des données existantes dans la table courses...\n";

try {
    // Mettre à jour tous les cours existants avec les valeurs par défaut pour les nouvelles colonnes
    $stmt = $pdo->prepare("UPDATE courses SET 
        instructor = COALESCE(instructor, 'Instructeur'),
        duration = COALESCE(duration, 'N/A'),
        language = COALESCE(language, 'Français'),
        certificate = COALESCE(certificate, 0)
        WHERE instructor IS NULL OR duration IS NULL OR language IS NULL OR certificate IS NULL");
    
    $result = $stmt->execute();
    
    $rowCount = $stmt->rowCount();
    echo "Mise à jour de $rowCount cours avec les valeurs par défaut.\n";
    
    // Vérifier s'il y a des cours sans curriculum et les mettre à jour
    $stmt = $pdo->prepare("UPDATE courses SET curriculum = '' WHERE curriculum IS NULL");
    $stmt->execute();
    
    $rowCount = $stmt->rowCount();
    echo "Mise à jour de $rowCount cours avec un curriculum vide.\n";
    
    echo "Mise à jour des données terminée avec succès.\n";
    
} catch (Exception $e) {
    echo "Erreur lors de la mise à jour des données : " . $e->getMessage() . "\n";
}
?>