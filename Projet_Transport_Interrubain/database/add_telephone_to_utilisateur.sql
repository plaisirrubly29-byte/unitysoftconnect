-- Migration script to add telephone field to utilisateur table
-- Date: <?php echo date('Y-m-d H:i:s'); ?>

<?php
// Check if telephone column exists
$stmt = $conn->prepare("SHOW COLUMNS FROM utilisateur LIKE 'telephone'");
$stmt->execute();
$columnExists = $stmt->fetch();

if (!$columnExists) {
    try {
        // Add telephone column
        $conn->exec("ALTER TABLE utilisateur ADD COLUMN telephone VARCHAR(20) NULL DEFAULT NULL COMMENT 'Numéro de téléphone de l\'utilisateur'");
        echo "<p style='color: green;'>✓ Colonne 'telephone' ajoutée avec succès à la table utilisateur</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Erreur lors de l'ajout de la colonne 'telephone': " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ La colonne 'telephone' existe déjà dans la table utilisateur</p>";
}

// Verify the column was added
try {
    $stmt = $conn->prepare("DESCRIBE utilisateur");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('telephone', $columns)) {
        echo "<p style='color: green;'>✓ Vérification réussie : la colonne 'telephone' est présente dans la table</p>";
    } else {
        echo "<p style='color: red;'>✗ Échec de vérification : la colonne 'telephone' n'a pas été trouvée</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur lors de la vérification : " . $e->getMessage() . "</p>";
}
?>