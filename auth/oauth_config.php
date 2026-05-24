<?php
// Configuration OAuth
// Remplacez ces valeurs par vos propres clés API
// Pour Google : https://console.cloud.google.com/
// Pour Facebook : https://developers.facebook.com/
// Pour Apple : https://developer.apple.com/

// Google
define('GOOGLE_CLIENT_ID', 'VOTRE_GOOGLE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', 'VOTRE_GOOGLE_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URL', 'http://localhost:8000/auth/google_callback.php');

// Facebook
define('FACEBOOK_APP_ID', 'VOTRE_FACEBOOK_APP_ID');
define('FACEBOOK_APP_SECRET', 'VOTRE_FACEBOOK_APP_SECRET');
define('FACEBOOK_REDIRECT_URL', 'http://localhost:8000/auth/facebook_callback.php');

// Apple (Complexe, nécessite souvent une librairie spécifique pour JWT)
define('APPLE_CLIENT_ID', 'VOTRE_APPLE_CLIENT_ID');
define('APPLE_REDIRECT_URL', 'http://localhost:8000/auth/apple_callback.php');
define('PAYPAL_CLIENT_ID', 'VOTRE_PAYPAL_CLIENT_ID');
define('PAYPAL_CLIENT_SECRET', 'VOTRE_PAYPAL_CLIENT_SECRET');
define('MONCASH_CLIENT_ID', 'demo_client_123456');
define('MONCASH_CLIENT_SECRET', 'demo_secret_ABC987654');
define('MONCASH_BUSINESS_KEY', 'demo_business_001');
define('STRIPE_PUBLIC_KEY', 'pk_test_XXXXXXXXXXXXXXXXXXXXXXXX');
define('STRIPE_SECRET_KEY', 'VOTRE_STRIPE_SECRET_KEY');
