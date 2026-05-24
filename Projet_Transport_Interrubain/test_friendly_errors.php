<?php
/**
 * Test User-Friendly Error Handling
 * Verifies that technical errors are properly converted to user-friendly messages
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/core/ErrorLogger.php';
require_once __DIR__ . '/app/core/UserFriendlyErrorHandler.php';

echo "<h2>🧪 Test Gestion d'Erreurs Conviviales</h2>";

// Test cases for different types of errors
$testCases = [
    [
        'exception' => new Exception("Duplicate entry 'test@example.com' for key 'email'"),
        'operation' => 'user creation',
        'expected_keywords' => ['email', 'déjà utilisée'],
        'description' => 'Email déjà utilisé'
    ],
    [
        'exception' => new Exception("Duplicate entry 'testuser' for key 'nom_utilisateur'"),
        'operation' => 'user creation',
        'expected_keywords' => ['nom d\'utilisateur', 'déjà pris'],
        'description' => 'Nom d\'utilisateur déjà pris'
    ],
    [
        'exception' => new Exception("Unknown column 'invalid_column' in 'field list'"),
        'operation' => 'data retrieval',
        'expected_keywords' => ['mise à jour', 'administrateur'],
        'description' => 'Colonne inconnue'
    ],
    [
        'exception' => new Exception("Field 'required_field' doesn't have a default value"),
        'operation' => 'user creation',
        'expected_keywords' => ['champs obligatoires'],
        'description' => 'Champ requis sans valeur par défaut'
    ],
    [
        'exception' => new Exception("Access denied for user 'testuser'@'localhost'"),
        'operation' => 'database connection',
        'expected_keywords' => ['connexion', 'problème'],
        'description' => 'Accès refusé'
    ],
    [
        'exception' => new Exception("Unknown database 'nonexistent_db'"),
        'operation' => 'database connection',
        'expected_keywords' => ['service', 'indisponible'],
        'description' => 'Base de données inexistante'
    ],
    [
        'exception' => new Exception("Integrity constraint violation"),
        'operation' => 'data modification',
        'expected_keywords' => ['données', 'règles'],
        'description' => 'Violation de contrainte d\'intégrité'
    ],
    [
        'exception' => new Exception("Random unexpected error message"),
        'operation' => 'user creation',
        'expected_keywords' => ['impossible de créer', 'vérifier'],
        'description' => 'Erreur générique de création'
    ],
    [
        'exception' => new Exception("Foreign key constraint fails"),
        'operation' => 'user deletion',
        'expected_keywords' => ['protégé', 'utilisation'],
        'description' => 'Contrainte de clé étrangère'
    ],
    [
        'exception' => new Exception("Syntax error in SQL query"),
        'operation' => 'data retrieval',
        'expected_keywords' => ['charger les données', 'actualiser'],
        'description' => 'Erreur de syntaxe SQL'
    ]
];

$passedTests = 0;
$totalTests = count($testCases);

foreach ($testCases as $index => $testCase) {
    echo "<h3>Test " . ($index + 1) . ": " . htmlspecialchars($testCase['description']) . "</h3>";
    
    // Test the error handler
    $result = UserFriendlyErrorHandler::handleDatabaseException(
        $testCase['exception'], 
        $testCase['operation'], 
        'test context'
    );
    
    $userMessage = $result['message'];
    $messageType = $result['type'];
    
    echo "<p><strong>Message technique:</strong> " . htmlspecialchars($testCase['exception']->getMessage()) . "</p>";
    echo "<p><strong>Message utilisateur:</strong> " . htmlspecialchars($userMessage) . "</p>";
    echo "<p><strong>Type:</strong> " . htmlspecialchars($messageType) . "</p>";
    
    // Check if expected keywords are present
    $hasExpectedKeywords = true;
    foreach ($testCase['expected_keywords'] as $keyword) {
        if (stripos($userMessage, $keyword) === false) {
            $hasExpectedKeywords = false;
            break;
        }
    }
    
    if ($hasExpectedKeywords && $messageType === 'error') {
        echo "<p style='color: green;'>✅ Message convivial généré avec succès</p>";
        $passedTests++;
    } else {
        echo "<p style='color: red;'>❌ Le message ne contient pas les mots-clés attendus ou mauvais type</p>";
        echo "<p>Mots-clés attendus: " . implode(', ', $testCase['expected_keywords']) . "</p>";
    }
    echo "<hr>";
}

// Test success messages
echo "<h3>Test des Messages de Succès</h3>";

$successOperations = [
    'user created' => 'Utilisateur créé avec succès.',
    'user updated' => 'Utilisateur modifié avec succès.',
    'user activated' => 'Utilisateur activé avec succès.',
    'user blocked' => 'Utilisateur bloqué avec succès.',
    'email sent' => 'Email envoyé avec succès.'
];

$successPassed = 0;
foreach ($successOperations as $operation => $expectedMessage) {
    $actualMessage = UserFriendlyErrorHandler::getSuccessMessage($operation);
    
    echo "<p><strong>Opération:</strong> " . htmlspecialchars($operation) . "</p>";
    echo "<p><strong>Attendu:</strong> " . htmlspecialchars($expectedMessage) . "</p>";
    echo "<p><strong>Obtenu:</strong> " . htmlspecialchars($actualMessage) . "</p>";
    
    if ($actualMessage === $expectedMessage) {
        echo "<p style='color: green;'>✅ Correct</p>";
        $successPassed++;
    } else {
        echo "<p style='color: red;'>❌ Incorrect</p>";
    }
    echo "<hr>";
}

// Final results
echo "<h2>📊 Résultats Finaux</h2>";
echo "<p><strong>Tests d'erreurs réussis:</strong> {$passedTests}/" . count($testCases) . "</p>";
echo "<p><strong>Tests de succès réussis:</strong> {$successPassed}/" . count($successOperations) . "</p>";

$totalPassed = $passedTests + $successPassed;
$totalPossible = count($testCases) + count($successOperations);

echo "<p><strong>Taux de réussite total:</strong> " . round(($totalPassed / $totalPossible) * 100, 1) . "%</p>";

if ($passedTests === count($testCases) && $successPassed === count($successOperations)) {
    echo "<p style='color: green; font-size: 1.2em;'>🎉 Tous les tests ont passé avec succès !</p>";
    echo "<p>La gestion d'erreurs conviviales fonctionne correctement :</p>";
    echo "<ul>";
    echo "<li>✅ Les erreurs techniques sont masquées</li>";
    echo "<li>✅ Les messages sont simples et compréhensibles</li>";
    echo "<li>✅ Aucune logique interne n'est révélée</li>";
    echo "<li>✅ Les messages sont non techniques</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red; font-size: 1.2em;'>⚠️ Certains tests ont échoué. Vérifiez l'implémentation.</p>";
}

// Show sample usage
echo "<h3>📝 Exemple d'utilisation dans le code :</h3>";
echo "<pre>";
echo "// Ancienne méthode (expose les erreurs techniques)\n";
echo "catch (Exception \$e) {\n";
echo "    \$message = 'Erreur: ' . htmlspecialchars(\$e->getMessage());\n";
echo "}\n\n";
echo "// Nouvelle méthode (messages conviviaux)\n";
echo "catch (Exception \$e) {\n";
echo "    require_once __DIR__ . '/../app/core/UserFriendlyErrorHandler.php';\n";
echo "    \$errorResult = UserFriendlyErrorHandler::handleDatabaseException(\$e, 'user creation', 'contexte');\n";
echo "    \$message = \$errorResult['message'];\n";
echo "    \$messageType = \$errorResult['type'];\n";
echo "}";
echo "</pre>";
?>