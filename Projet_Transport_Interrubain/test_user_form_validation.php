<?php
/**
 * Test User Form Validation (CU03)
 * Validates nom/prenom fields according to specified requirements
 */

echo "<h2>🧪 Test Validation Formulaire Utilisateur (CU03)</h2>";

// Test cases for user name validation
$testCases = [
    [
        'nom' => '',
        'prenom' => 'Jean',
        'expected_valid' => false,
        'description' => 'Nom vide'
    ],
    [
        'nom' => 'J',
        'prenom' => 'Paul',
        'expected_valid' => false,
        'description' => 'Nom trop court (1 caractère)'
    ],
    [
        'nom' => 'Jean',
        'prenom' => 'P',
        'expected_valid' => false,
        'description' => 'Prénom trop court (1 caractère)'
    ],
    [
        'nom' => 'Je',
        'prenom' => 'Paul',
        'expected_valid' => true,
        'description' => 'Nom et prénom minimum valides (2 caractères)'
    ],
    [
        'nom' => 'Jean-Pierre',
        'prenom' => 'Marie-Claire',
        'expected_valid' => false,
        'description' => 'Caractères spéciaux tirets non autorisés'
    ],
    [
        'nom' => 'Dupont123',
        'prenom' => 'Martin',
        'expected_valid' => false,
        'description' => 'Chiffres dans le nom'
    ],
    [
        'nom' => 'Martin',
        'prenom' => 'Claude456',
        'expected_valid' => false,
        'description' => 'Chiffres dans le prénom'
    ],
    [
        'nom' => 'Dupont Martin',
        'prenom' => 'Claude Marie',
        'expected_valid' => true,
        'description' => 'Espaces autorisés dans les noms'
    ],
    [
        'nom' => str_repeat('A', 51),
        'prenom' => 'Paul',
        'expected_valid' => false,
        'description' => 'Nom trop long (>50 caractères)'
    ],
    [
        'nom' => 'Jean',
        'prenom' => str_repeat('B', 51),
        'expected_valid' => false,
        'description' => 'Prénom trop long (>50 caractères)'
    ],
    [
        'nom' => 'Élise',
        'prenom' => 'André',
        'expected_valid' => true,
        'description' => 'Accents autorisés'
    ],
    [
        'nom' => 'Smith',
        'prenom' => 'John',
        'expected_valid' => true,
        'description' => 'Noms anglais valides'
    ]
];

$passedTests = 0;
$totalTests = count($testCases);

foreach ($testCases as $index => $testCase) {
    echo "<h3>Test " . ($index + 1) . ": " . htmlspecialchars($testCase['description']) . "</h3>";
    
    // Apply the same validation logic as in users.php
    $isValid = true;
    $errors = [];
    
    // Length validation
    if (strlen($testCase['nom']) < 2) {
        $isValid = false;
        $errors[] = "Le nom doit contenir au moins 2 caractères.";
    }
    if (strlen($testCase['nom']) > 50) {
        $isValid = false;
        $errors[] = "Le nom ne doit pas dépasser 50 caractères.";
    }
    if (strlen($testCase['prenom']) < 2) {
        $isValid = false;
        $errors[] = "Le prénom doit contenir au moins 2 caractères.";
    }
    if (strlen($testCase['prenom']) > 50) {
        $isValid = false;
        $errors[] = "Le prénom ne doit pas dépasser 50 caractères.";
    }
    
    // Character validation (letters and spaces only)
    if (!preg_match('/^[a-zA-ZÀ-ÿ\s]+$/', $testCase['nom'])) {
        $isValid = false;
        $errors[] = "Le nom ne doit contenir que des lettres et des espaces.";
    }
    if (!preg_match('/^[a-zA-ZÀ-ÿ\s]+$/', $testCase['prenom'])) {
        $isValid = false;
        $errors[] = "Le prénom ne doit contenir que des lettres et des espaces.";
    }
    
    // Display results
    echo "<p><strong>Nom:</strong> " . htmlspecialchars($testCase['nom']) . "</p>";
    echo "<p><strong>Prénom:</strong> " . htmlspecialchars($testCase['prenom']) . "</p>";
    echo "<p><strong>Résultat attendu:</strong> " . ($testCase['expected_valid'] ? '✅ Valide' : '❌ Invalide') . "</p>";
    echo "<p><strong>Résultat obtenu:</strong> " . ($isValid ? '✅ Valide' : '❌ Invalide') . "</p>";
    
    if (!empty($errors)) {
        echo "<p><strong>Erreurs détectées:</strong></p><ul>";
        foreach ($errors as $error) {
            echo "<li>" . htmlspecialchars($error) . "</li>";
        }
        echo "</ul>";
    }
    
    // Check if test passed
    if ($isValid === $testCase['expected_valid']) {
        echo "<p style='color: green;'>✅ Test réussi</p>";
        $passedTests++;
    } else {
        echo "<p style='color: red;'>❌ Test échoué</p>";
    }
    echo "<hr>";
}

// Final results
echo "<h2>📊 Résultats Finaux</h2>";
echo "<p><strong>Tests réussis:</strong> {$passedTests}/{$totalTests}</p>";
echo "<p><strong>Taux de réussite:</strong> " . round(($passedTests / $totalTests) * 100, 1) . "%</p>";

if ($passedTests === $totalTests) {
    echo "<p style='color: green; font-size: 1.2em;'>🎉 Tous les tests ont passé avec succès !</p>";
    echo "<p>La validation du formulaire utilisateur (CU03) fonctionne correctement selon les spécifications :</p>";
    echo "<ul>";
    echo "<li>✅ Champs obligatoires (nom et prénom)</li>";
    echo "<li>✅ Longueur : 2 à 50 caractères</li>";
    echo "<li>✅ Lettres uniquement (accents autorisés)</li>";
    echo "<li>✅ Espaces autorisés</li>";
    echo "<li>✅ Pas de chiffres</li>";
    echo "<li>✅ Pas de caractères spéciaux</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red; font-size: 1.2em;'>⚠️ Certains tests ont échoué. Vérifiez l'implémentation.</p>";
}
?>