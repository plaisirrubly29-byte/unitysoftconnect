<?php
echo "<h1>Test GET Parameters</h1>";
echo "<pre>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "QUERY_STRING: " . $_SERVER['QUERY_STRING'] . "\n";
echo "\$_GET:\n";
print_r($_GET);
echo "</pre>";

echo "<form method='GET'>";
echo "<select name='role'>";
echo "<option value=''>Tous</option>";
echo "<option value='Admin'>Admin</option>";
echo "<option value='Medecin'>Médecin</option>";
echo "</select>";
echo "<button type='submit'>Test</button>";
echo "</form>";
