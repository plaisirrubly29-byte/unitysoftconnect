<?php
/**
 * Test Forbidden Values Validation
 * Validates empty fields, spaces only, inconsistent data, and out-of-scope data
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/core/UserFriendlyErrorHandler.php';

echo "<h2>🚫 Test Validation des Valeurs Interdites</h2>";

// Test cases covering all forbidden value types
$testCases = [
    // Empty fields tests
    [
        'data' => ['nom' => '', 'email' => 'test@example.com'],
        'required' => ['nom', 'email'],
        'expected_valid' => false,
        'expected_errors' => ['obligatoire'],
        'description' => 'Champ obligatoire vide'
    ],
    [
        'data' => ['nom' => null, 'prenom' => 'Jean'],
        'required' => ['nom'],
        'expected_valid' => false,
        'expected_errors' => ['obligatoire'],
        'description' => 'Champ obligatoire null'
    ],
    
    // Spaces only tests
    [
        'data' => ['nom' => '   ', 'prenom' => 'Paul'],
        'required' => ['nom'],
        'expected_valid' => false,
        'expected_errors' => ['espace'],
        'description' => 'Champ avec espaces seulement'
    ],
    [
        'data' => ['description' => '    ', 'titre' => 'Test'],
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['espace'],
        'description' => 'Champ non-obligatoire avec espaces seulement'
    ],
    
    // Inconsistent data tests
    [
        'data' => ['email' => 'invalid-email'],
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['email invalide'],
        'description' => 'Format email invalide'
    ],
    [
        'data' => ['telephone' => '12'], // Too short
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['téléphone incomplet'],
        'description' => 'Numéro de téléphone incomplet'
    ],
    [
        'data' => ['date' => 'invalid-date'],
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['date invalide'],
        'description' => 'Format de date invalide'
    ],
    [
        'data' => ['prix' => 'not-a-number'],
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['nombre valide'],
        'description' => 'Champ numérique avec texte'
    ],
    [
        'data' => ['age' => '-5'],
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['négatif'],
        'description' => 'Valeur numérique négative'
    ],
    
    // Business scope tests
    [
        'data' => ['ville_depart' => 'New York'],
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['Haïti'],
        'description' => 'Ville de départ hors Haïti'
    ],
    [
        'data' => ['ville_arrivee' => 'Miami'],
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['Haïti'],
        'description' => 'Ville d\'arrivée hors Haïti'
    ],
    [
        'data' => ['prix' => '50'], // Too low for intercity transport
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['prix est trop bas'],
        'description' => 'Prix trop bas pour transport interurbain'
    ],
    [
        'data' => ['prix' => '10000'], // Too high
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['limite autorisée'],
        'description' => 'Prix dépasse la limite autorisée'
    ],
    [
        'data' => ['age' => '15'], // Minor without accompaniment warning
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['mineurs doivent être accompagnés'],
        'description' => 'Mineur non accompagné'
    ],
    [
        'data' => ['age' => '150'], // Unrealistic age
        'required' => [],
        'expected_valid' => false,
        'expected_errors' => ['âge semble incorrect'],
        'description' => 'Âge irréaliste'
    ],
    
    // Valid data tests
    [
        'data' => [
            'nom' => 'Dupont',
            'prenom' => 'Jean',
            'email' => 'jean.dupont@example.com',
            'telephone' => '+509 12 34 56 78',
            'ville_depart' => 'Port-au-Prince',
            'ville_arrivee' => 'Cap-Haïtien',
            'prix' => '1200',
            'age' => '25'
        ],
        'required' => ['nom', 'email'],
        'expected_valid' => true,
        'expected_errors' => [],
        'description' => 'Données complètes et valides'
    ],
    [
        'data' => [
            'titre' => 'Test',
            'description' => 'Description valide avec espaces normaux'
        ],
        'required' => [],
        'expected_valid' => true,
        'expected_errors' => [],
        'description' => 'Données optionnelles valides'
    ]
];

$passedTests = 0;
$totalTests = count($testCases);

foreach ($testCases as $index => $testCase) {
    echo "<h3>Test " . ($index + 1) . ": " . htmlspecialchars($testCase['description']) . "</h3>";
    
    // Perform validation
    $result = UserFriendlyErrorHandler::validateFormData(
        $testCase['data'],
        $testCase['required']
    );
    
    $isValid = $result['valid'];
    $errors = $result['errors'];
    
    // Display test data
    echo "<p><strong>Données testées:</strong></p>";
    echo "<ul>";
    foreach ($testCase['data'] as $field => $value) {
        $displayValue = ($value === null) ? 'NULL' : "'" . htmlspecialchars($value) . "'";
        echo "<li><strong>$field:</strong> $displayValue</li>";
    }
    echo "</ul>";
    
    echo "<p><strong>Résultat attendu:</strong> " . ($testCase['expected_valid'] ? '✅ VALIDE' : '❌ INVALIDE') . "</p>";
    echo "<p><strong>Résultat obtenu:</strong> " . ($isValid ? '✅ VALIDE' : '❌ INVALIDE') . "</p>";
    
    if (!empty($errors)) {
        echo "<p><strong>Erreurs détectées:</strong></p><ul>";
        foreach ($errors as $error) {
            echo "<li>" . htmlspecialchars($error) . "</li>";
        }
        echo "</ul>";
    }
    
    // Check if test passed
    $testPassed = ($isValid === $testCase['expected_valid']);
    
    // Additional check for error content if expecting invalid data
    if (!$testCase['expected_valid'] && !empty($testCase['expected_errors'])) {
        $hasExpectedErrorContent = false;
        foreach ($testCase['expected_errors'] as $expectedErrorKeyword) {
            foreach ($errors as $actualError) {
                if (stripos($actualError, $expectedErrorKeyword) !== false) {
                    $hasExpectedErrorContent = true;
                    break 2;
                }
            }
        }
        $testPassed = $testPassed && $hasExpectedErrorContent;
    }
    
    if ($testPassed) {
        echo "<p style='color: green;'>✅ Test réussi</p>";
        $passedTests++;
    } else {
        echo "<p style='color: red;'>❌ Test échoué</p>";
        if (!empty($testCase['expected_errors'])) {
            echo "<p>Erreurs attendues: " . implode(', ', $testCase['expected_errors']) . "</p>";
        }
    }
    echo "<hr>";
}

// Final results
echo "<h2>📊 Résultats Finaux</h2>";
echo "<p><strong>Tests réussis:</strong> {$passedTests}/{$totalTests}</p>";
echo "<p><strong>Taux de réussite:</strong> " . round(($passedTests / $totalTests) * 100, 1) . "%</p>";

if ($passedTests === $totalTests) {
    echo "<p style='color: green; font-size: 1.2em;'>🎉 Tous les tests ont passé avec succès !</p>";
    echo "<p>La validation des valeurs interdites fonctionne correctement :</p>";
    echo "<ul>";
    echo "<li>✅ Champs vides détectés</li>";
    echo "<li>✅ Espaces seuls identifiés</li>";
    echo "<li>✅ Données incohérentes bloquées</li>";
    echo "<li>✅ Données hors périmètre métier refusées</li>";
    echo "</ul>";
    
    // Demonstrate usage examples
    echo "<h3>📝 Exemples d'utilisation :</h3>";
    
    echo "<h4>1. Validation de formulaire simple :</h4>";
    echo "<pre>";
    echo "// Données du formulaire\n";
    echo "\$formData = [\n";
    echo "    'nom' => \$_POST['nom'],\n";
    echo "    'email' => \$_POST['email'],\n";
    echo "    'telephone' => \$_POST['telephone']\n";
    echo "];\n\n";
    echo "// Champs obligatoires\n";
    echo "\$requiredFields = ['nom', 'email'];\n\n";
    echo "// Validation\n";
    echo "\$validationResult = UserFriendlyErrorHandler::validateFormData(\$formData, \$requiredFields);\n\n";
    echo "if (!\$validationResult['valid']) {\n";
    echo "    \$errorMessage = UserFriendlyErrorHandler::formatValidationErrors(\$validationResult['errors']);\n";
    echo "    // Afficher l'erreur à l'utilisateur\n";
    echo "}\n";
    echo "</pre>";
    
    echo "<h4>2. Validation avec règles métier personnalisées :</h4>";
    echo "<pre>";
    echo "\$businessRules = [\n";
    echo "    [\n";
    echo "        'field' => 'prix',\n";
    echo "        'condition' => ['min' => 100, 'max' => 5000],\n";
    echo "        'message' => 'Le prix doit être entre 100 et 5000 HTG'\n";
    echo "    ],\n";
    echo "    [\n";
    echo "        'field' => 'age',\n";
    echo "        'condition' => function(\$value) { return \$value >= 18; },\n";
    echo "        'message' => 'L\\'âge minimum est 18 ans'\n";
    echo "    ]\n";
    echo "];\n\n";
    echo "\$validationResult = UserFriendlyErrorHandler::validateFormData(\n";
    echo "    \$formData, \n";
    echo "    \$requiredFields,\n";
    echo "    \$businessRules\n";
    echo ");";
    echo "</pre>";
    
} else {
    echo "<p style='color: red; font-size: 1.2em;'>⚠️ Certains tests ont échoué. Vérifiez l'implémentation.</p>";
}

?>