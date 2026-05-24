<?php
/**
 * Script pour mettre à jour la base de données avec la table des inscriptions aux cours
 */

require_once 'includes/db.php';

echo "Mise à jour de la base de données pour les inscriptions aux cours...\n";

try {
    // Créer la table course_enrollments pour stocker les inscriptions aux cours
    $query = "CREATE TABLE IF NOT EXISTS course_enrollments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        course_id INTEGER NOT NULL,
        enrollment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        payment_status TEXT DEFAULT 'pending', -- pending, completed, failed, refunded
        payment_amount INTEGER, -- Montant en HTG
        payment_method TEXT, -- moncash, paypal, stripe, etc.
        transaction_id TEXT,
        admin_added INTEGER DEFAULT 0, -- 1 si ajouté par un administrateur
        admin_id INTEGER, -- ID de l'administrateur qui a ajouté l'utilisateur
        notes TEXT,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        UNIQUE(user_id, course_id)
    )";
    $pdo->exec($query);
    
    echo "✅ Table 'course_enrollments' créée avec succès\n";
    
    // Ajouter une colonne 'participant_count' à la table courses si elle n'existe pas
    // Note: Cette colonne sera calculée dynamiquement, mais on peut l'ajouter pour optimisation
    try {
        $query = "ALTER TABLE courses ADD COLUMN participant_count INTEGER DEFAULT 0";
        $pdo->exec($query);
        echo "✅ Colonne 'participant_count' ajoutée à la table 'courses'\n";
    } catch (Exception $e) {
        // La colonne existe probablement déjà
        echo "ℹ️  Colonne 'participant_count' existe déjà dans la table 'courses'\n";
    }
    
    echo "✅ Base de données mise à jour avec succès !\n";
    
} catch (Exception $e) {
    echo "❌ Erreur lors de la mise à jour : " . $e->getMessage() . "\n";
}
?>