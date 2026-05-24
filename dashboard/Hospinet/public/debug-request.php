<?php
session_start();
echo "<h1>Debug Request</h1>";
echo "<h2>SERVER Variables</h2><pre>";
echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "\n";
echo "QUERY_STRING: " . ($_SERVER['QUERY_STRING'] ?? 'N/A') . "\n";
echo "REQUEST_METHOD: " . ($_SERVER['REQUEST_METHOD'] ?? 'N/A') . "\n";
echo "</pre>";

echo "<h2>\$_GET</h2><pre>";
print_r($_GET);
echo "</pre>";

echo "<h2>\$_POST</h2><pre>";
print_r($_POST);
echo "</pre>";

echo "<h2>Test Form</h2>";
echo "<form method='GET' action='/hospinet/debug-request.php'>";
echo "<select name='role'>";
echo "<option value=''>Tous</option>";
echo "<option value='Admin'>Admin</option>";
echo "<option value='Medecin'>Médecin</option>";
echo "</select>";
echo "<select name='statut'>";
echo "<option value=''>Tous</option>";
echo "<option value='Actif'>Actif</option>";
echo "<option value='Suspendu'>Suspendu</option>";
echo "</select>";
echo "<button type='submit'>Test GET</button>";
echo "</form>";
