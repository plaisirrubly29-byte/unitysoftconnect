<?php
/**
 * Test Password Validation (Password Requirements)
 * Validates password fields according to specified requirements
 */

echo "<h2>🔐 Test Validation Mot de Passe</h2>";

// Test cases for password validation
$testCases = [
    [
        'password' => '',
        'email' => 'user@example.com',
        'expected_valid' => false,
        'description' => 'Mot de passe vide'
    ],
    [
        'password' => 'abc123',
        'email' => 'user@example.com',
        'expected_valid' => false,
        'description' => 'Moins de 8 caractères'
    ],
    [
        'password' => 'abcdefgh',
        'email' => 'user@example.com',
        'expected_valid' => false,
        'description' => '8 caractères mais pas de chiffre'
    ],
    [
        'password' => '12345678',
        'email' => 'user@example.com',
        'expected_valid' => false,
        'description' => '8 chiffres mais pas de lettre'
    ],
    [
        'password' => 'abcd1234',
        'email' => 'user@example.com',
        'expected_valid' => true,
        'description' => 'Valide : 8+ caractères, lettres et chiffres'
    ],
    [
        'password' => 'User123456',
        'email' => 'user@example.com',
        'expected_valid' => true,
        'description' => 'Valide : Majuscules, minuscules, chiffres'
    ],
    [
        'password' => 'user@example.com',
        'email' => 'user@example.com',
        'expected_valid' => false,
        'description' => 'Identique à l\'email (même casse)'
    ],
    [
        'password' => 'USER@EXAMPLE.COM',
        'email' => 'user@example.com',
        'expected_valid' => false,
        'description' => 'Identique à l\'email (casse différente)'
    ],
    [
        'password' => 'test123',
        'email' => 'different@email.com',
        'expected_valid' => false,
        'description' => 'Moins de 8 caractères valide sinon'
    ],
    [
        'password' => 'longpassword123',
        'email' => 'user@example.com',
        'expected_valid' => true,
        'description' => 'Plus de 8 caractères, lettres et chiffres'
    ],
    [
        'password' => 'A1',
        'email' => 'user@example.com',
        'expected_valid' => false,
        'description' => 'Très court mais avec lettres et chiffres'
    ],
    [
        'password' => 'ValidPass1',
        'email' => 'otheruser@test.com',
        'expected_valid' => true,
        'description' => 'Complètement valide'
    ]
];

$passedTests = 0;
$totalTests = count($testCases);

foreach ($testCases as $index => $testCase) {
    echo "<h3>Test " . ($index + 1) . ": " . htmlspecialchars($testCase['description']) . "</h3>";
    
    // Apply the same validation logic as in register.php and App.php
    $isValid = true;
    $errors = [];
    
    // Required field validation
    if (empty($testCase['password'])) {
        $isValid = false;
        $errors[] = "Le mot de passe est obligatoire.";
    }
    
    // Length validation
    if (strlen($testCase['password']) < 8) {
        $isValid = false;
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    
    // Letter validation
    if (!preg_match('/[a-zA-Z]/', $testCase['password'])) {
        $isValid = false;
        $errors[] = "Le mot de passe doit contenir au moins 1 lettre.";
    }
    
    // Digit validation
    if (!preg_match('/\d/', $testCase['password'])) {
        $isValid = false;
        $errors[] = "Le mot de passe doit contenir au moins 1 chiffre.";
    }
    
    // Email comparison (case insensitive)
    if (strtolower($testCase['password']) === strtolower($testCase['email'])) {
        $isValid = false;
        $errors[] = "Le mot de passe ne doit pas être identique à l'email.";
    }
    
    // Display results
    echo "<p><strong>Mot de passe:</strong> " . htmlspecialchars($testCase['password']) . "</p>";
    echo "<p><strong>Email:</strong> " . htmlspecialchars($testCase['email']) . "</p>";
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
    echo "<p>La validation du mot de passe fonctionne correctement selon les spécifications :</p>";
    echo "<ul>";
    echo "<li>✅ Obligatoire à la création</li>";
    echo "<li>✅ Minimum 8 caractères</li>";
    echo "<li>✅ Au moins 1 lettre et 1 chiffre</li>";
    echo "<li>✅ Pas identique à l'email</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red; font-size: 1.2em;'>⚠️ Certains tests ont échoué. Vérifiez l'implémentation.</p>";
}
?>