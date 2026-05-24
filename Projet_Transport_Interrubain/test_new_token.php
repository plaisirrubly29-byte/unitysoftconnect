<?php
/**
 * Test New Password Reset Token
 */
echo "<h2>🔍 Testing New Password Reset Token</h2>";

$testToken = 'eb12d7597c58adb771fc744b44fa73d2b2459fd232d4f308d5cd5ad12604bc826170f1cb6aa644b04c0275cdc3a97c3e8e67';

echo "<h3>Token Analysis:</h3>";
echo "<p><strong>Status:</strong> " . (strlen($testToken) == 128 ? '✅ Valid length (128 chars)' : '❌ Invalid length') . "</p>";
echo "<p><strong>Token:</strong></p>";
echo "<textarea style='width: 100%; height: 80px; font-family: monospace;'>" . htmlspecialchars($testToken) . "</textarea>";

echo "<h3>Direct Test Link:</h3>";
echo "<p><a href='https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token=" . urlencode($testToken) . "' target='_blank' style='font-size: 1.2em; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>Click to Test Reset Link</a></p>";

echo "<h3>Expected Results:</h3>";
echo "<ul>";
echo "<li>✅ Valid token: Shows password reset form</li>";
echo "<li>❌ Invalid token: Shows 'lien invalide ou expiré' message</li>";
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Click the test link above</li>";
echo "<li>If form appears, enter new password</li>";
echo "<li>Complete reset process</li>";
echo "<li>Test login with new credentials</li>";
echo "</ol>";

echo "<p style='color: green; font-weight: bold;'>🔄 Ready to test - click the link above!</p>";
?>