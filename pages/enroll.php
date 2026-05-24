<?php
session_start();
$path_prefix = '../';
require_once $path_prefix . 'includes/db.php';
require_once $path_prefix . 'auth/oauth_config.php';

// Vérifier si l'utilisateur n'est pas connecté et qu'il n'y a pas de token de paiement en cours
if (!isset($_SESSION['user_id']) && !isset($_GET['token']) && !isset($_GET['session_id']) && !isset($_GET['transactionId']) && !isset($_GET['orderId'])) {
    // Enregistrer le cours cible dans la session
    $course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
    if ($course_id > 0) {
        $_SESSION['redirect_course_id'] = $course_id;
    }
    
    // Rediriger vers la page d'accueil avec un message
    header('Location: ' . $path_prefix . 'index.php?login_required=1');
    exit;
}

$paypal_env = getenv('PAYPAL_ENV') ?: 'sandbox';
$paypal_client_id = getenv('PAYPAL_CLIENT_ID') ?: (defined('PAYPAL_CLIENT_ID') ? PAYPAL_CLIENT_ID : 'VOTRE_PAYPAL_CLIENT_ID');
$paypal_client_secret = getenv('PAYPAL_CLIENT_SECRET') ?: (defined('PAYPAL_CLIENT_SECRET') ? PAYPAL_CLIENT_SECRET : 'VOTRE_PAYPAL_CLIENT_SECRET');
$paypal_api = $paypal_env === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
$moncash_env = getenv('MONCASH_ENV') ?: 'sandbox';
$moncash_client_id = getenv('MONCASH_CLIENT_ID') ?: (defined('MONCASH_CLIENT_ID') ? MONCASH_CLIENT_ID : 'VOTRE_MONCASH_CLIENT_ID');
$moncash_client_secret = getenv('MONCASH_CLIENT_SECRET') ?: (defined('MONCASH_CLIENT_SECRET') ? MONCASH_CLIENT_SECRET : 'VOTRE_MONCASH_CLIENT_SECRET');
$moncash_business_key = getenv('MONCASH_BUSINESS_KEY') ?: (defined('MONCASH_BUSINESS_KEY') ? MONCASH_BUSINESS_KEY : null);
$moncash_rest = $moncash_env === 'live' ? 'https://moncashbutton.digicelgroup.com/Api' : 'https://sandbox.moncashbutton.digicelgroup.com/Api';
$moncash_gateway = $moncash_env === 'live' ? 'https://moncashbutton.digicelgroup.com/Moncash-middleware' : 'https://sandbox.moncashbutton.digicel.com/Moncash-middleware';
$stripe_public = getenv('STRIPE_PUBLIC_KEY') ?: (defined('STRIPE_PUBLIC_KEY') ? STRIPE_PUBLIC_KEY : null);
$stripe_secret = getenv('STRIPE_SECRET_KEY') ?: (defined('STRIPE_SECRET_KEY') ? STRIPE_SECRET_KEY : null);
$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
if ($driver === 'sqlite') {
    $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        course_id INTEGER NOT NULL,
        status TEXT DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        course_id INTEGER NOT NULL,
        enrollment_id INTEGER NOT NULL,
        amount INTEGER NOT NULL,
        currency TEXT NOT NULL,
        method TEXT NOT NULL,
        reference TEXT NOT NULL,
        status TEXT DEFAULT 'paid',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} else {
    $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        course_id INT NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        course_id INT NOT NULL,
        enrollment_id INT NOT NULL,
        amount INT NOT NULL,
        currency VARCHAR(10) NOT NULL,
        method VARCHAR(50) NOT NULL,
        reference VARCHAR(100) NOT NULL,
        status VARCHAR(20) DEFAULT 'paid',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$course = null;
if ($course_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
}
$enrolled = false;
$message = '';
if ($course && isset($_GET['token'])) {
    if (isset($_SESSION['user_id'])) {
        $orderId = $_GET['token'];
        $token = paypal_token($paypal_client_id, $paypal_client_secret, $paypal_api);
        if ($token) {
            $capture = paypal_capture_order($token, $paypal_api, $orderId);
            if (isset($capture['status']) && ($capture['status'] === 'COMPLETED' || $capture['status'] === 'APPROVED')) {
                $check = $pdo->prepare("SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1");
                $check->execute([$_SESSION['user_id'], $course['id']]);
                $existing = $check->fetch();
                if ($existing && $existing['status'] === 'active') {
                    $enrolled = true;
                    $message = 'Paiement confirmé. Inscription déjà active.';
                } else {
                    if ($existing) {
                        $enrollment_id = $existing['id'];
                    } else {
                        $insEnroll = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'pending')");
                        $insEnroll->execute([$_SESSION['user_id'], $course['id']]);
                        $enrollment_id = $pdo->lastInsertId();
                    }
                    $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
                    $insPay = $pdo->prepare("INSERT INTO payments (user_id, course_id, enrollment_id, amount, currency, method, reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')");
                    $insPay->execute([$_SESSION['user_id'], $course['id'], $enrollment_id, $amount, 'USD', 'PayPal', $orderId]);
                    $upd = $pdo->prepare("UPDATE enrollments SET status = 'active' WHERE id = ?");
                    $upd->execute([$enrollment_id]);
                    $enrolled = true;
                    $message = 'Paiement PayPal confirmé. Inscription réussie.';
                }
            } else {
                $message = 'Paiement PayPal non confirmé.';
            }
        } else {
            $message = 'Échec d’authentification PayPal.';
        }
    } else {
        $message = 'Veuillez vous connecter pour finaliser le paiement.';
    }
}
if ($course && isset($_GET['session_id'])) {
    session_start();
    if (isset($_SESSION['user_id']) && $stripe_secret) {
        $sid = $_GET['session_id'];
        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sid));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $stripe_secret]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $res = curl_exec($ch);
        curl_close($ch);
        $j = json_decode($res, true);
        if (isset($j['payment_status']) && $j['payment_status'] === 'paid') {
            $check = $pdo->prepare("SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1");
            $check->execute([$_SESSION['user_id'], $course['id']]);
            $existing = $check->fetch();
            if ($existing && $existing['status'] === 'active') {
                $enrolled = true;
                $message = 'Paiement confirmé. Inscription déjà active.';
            } else {
                if ($existing) {
                    $enrollment_id = $existing['id'];
                } else {
                    $insEnroll = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'pending')");
                    $insEnroll->execute([$_SESSION['user_id'], $course['id']]);
                    $enrollment_id = $pdo->lastInsertId();
                }
                $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
                $insPay = $pdo->prepare("INSERT INTO payments (user_id, course_id, enrollment_id, amount, currency, method, reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')");
                $insPay->execute([$_SESSION['user_id'], $course['id'], $enrollment_id, $amount, 'USD', 'Card', $sid]);
                $upd = $pdo->prepare("UPDATE enrollments SET status = 'active' WHERE id = ?");
                $upd->execute([$enrollment_id]);
                $enrolled = true;
                $message = 'Paiement carte confirmé. Inscription réussie.';
            }
        } else {
            $message = 'Paiement carte non confirmé.';
        }
    } else {
        $message = 'Veuillez vous connecter pour finaliser le paiement carte.';
    }
}
    if ($course && (isset($_GET['transactionId']) || isset($_GET['orderId']))) {
        session_start();
        if (isset($_SESSION['user_id'])) {
        $tokenCh = curl_init();
        curl_setopt($tokenCh, CURLOPT_URL, $moncash_rest . '/v1/Authorize');
        curl_setopt($tokenCh, CURLOPT_HTTPHEADER, ['Content-Type: application/json','Accept: application/json']);
        curl_setopt($tokenCh, CURLOPT_USERPWD, $moncash_client_id . ':' . $moncash_client_secret);
        curl_setopt($tokenCh, CURLOPT_POST, true);
        curl_setopt($tokenCh, CURLOPT_RETURNTRANSFER, true);
        $tokenRes = curl_exec($tokenCh);
        curl_close($tokenCh);
        $tokJson = json_decode($tokenRes, true);
        $bearer = isset($tokJson['access_token']) ? $tokJson['access_token'] : null;
        if ($bearer) {
            $payload = [];
            $endpoint = '';
            if (isset($_GET['transactionId'])) {
                $endpoint = '/v1/RetrieveTransactionPayment';
                $payload = ['transactionId' => $_GET['transactionId']];
            } else {
                $endpoint = '/v1/RetrieveOrderPayment';
                $payload = ['orderId' => $_GET['orderId']];
            }
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $moncash_rest . $endpoint);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json','Authorization: Bearer ' . $bearer,'Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $res = curl_exec($ch);
            curl_close($ch);
            $j = json_decode($res, true);
            if (isset($j['payment']['message']) && strtolower($j['payment']['message']) === 'successful') {
                $check = $pdo->prepare("SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1");
                $check->execute([$_SESSION['user_id'], $course['id']]);
                $existing = $check->fetch();
                if ($existing && $existing['status'] === 'active') {
                    $enrolled = true;
                    $message = 'Paiement confirmé. Inscription déjà active.';
                } else {
                    if ($existing) {
                        $enrollment_id = $existing['id'];
                    } else {
                        $insEnroll = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'pending')");
                        $insEnroll->execute([$_SESSION['user_id'], $course['id']]);
                        $enrollment_id = $pdo->lastInsertId();
                    }
                    $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
                    $ref = isset($j['payment']['transaction_id']) ? $j['payment']['transaction_id'] : (isset($j['payment']['reference']) ? $j['payment']['reference'] : 'moncash');
                    $insPay = $pdo->prepare("INSERT INTO payments (user_id, course_id, enrollment_id, amount, currency, method, reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')");
                    $insPay->execute([$_SESSION['user_id'], $course['id'], $enrollment_id, $amount, 'HTG', 'MonCash', $ref]);
                    $upd = $pdo->prepare("UPDATE enrollments SET status = 'active' WHERE id = ?");
                    $upd->execute([$enrollment_id]);
                    $enrolled = true;
                    $message = 'Paiement MonCash confirmé. Inscription réussie.';
                }
            } else {
                $message = 'Paiement MonCash non confirmé.';
            }
        } else {
            $message = 'Authentification MonCash échouée.';
        }
    } else {
        $message = 'Veuillez vous connecter pour finaliser le paiement.';
    }
}
function paypal_token($client_id, $client_secret, $api_base) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_base . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json','Accept-Language: en_US']);
    curl_setopt($ch, CURLOPT_USERPWD, $client_id . ':' . $client_secret);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);
    $json = json_decode($res, true);
    return isset($json['access_token']) ? $json['access_token'] : null;
}
function paypal_create_order($token, $api_base, $amount_usd, $description) {
    $payload = json_encode([
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'amount' => ['currency_code' => 'USD','value' => number_format($amount_usd,2,'.','')],
            'description' => $description
        ]],
        'application_context' => [
            'return_url' => null,
            'cancel_url' => null,
            'user_action' => 'PAY_NOW',
            'landing_page' => 'LOGIN'
        ]
    ]);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_base . '/v2/checkout/orders');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json','Authorization: Bearer ' . $token]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true);
}
function paypal_capture_order($token, $api_base, $order_id) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_base . '/v2/checkout/orders/' . urlencode($order_id) . '/capture');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json','Authorization: Bearer ' . $token]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    session_start();
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if ($course && isset($data['action']) && $data['action'] === 'paypal_create') {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false]);
            exit;
        }
        if (!$paypal_client_id || $paypal_client_id === 'VOTRE_PAYPAL_CLIENT_ID' || !$paypal_client_secret || $paypal_client_secret === 'VOTRE_PAYPAL_CLIENT_SECRET') {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'paypal_config_missing']);
            exit;
        }
        $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
        $usd = $amount > 0 ? round($amount / 130, 2) : 0;
        if ($usd <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false]);
            exit;
        }
        $token = paypal_token($paypal_client_id, $paypal_client_secret, $paypal_api);
        if (!$token) {
            http_response_code(500);
            echo json_encode(['ok' => false]);
            exit;
        }
        $landing = isset($data['landing']) && in_array($data['landing'], ['LOGIN','BILLING','NO_PREFERENCE'], true) ? $data['landing'] : 'LOGIN';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost:8000';
        $returnUrl = $scheme . '://' . $host . '/pages/enroll.php?course_id=' . (int)$course['id'];
        $cancelUrl = $returnUrl . '&cancel=1';
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'amount' => ['currency_code' => 'USD','value' => number_format($usd,2,'.','')],
                'description' => $course['title']
            ]],
            'application_context' => [
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
                'user_action' => 'PAY_NOW',
                'landing_page' => $landing
            ]
        ];
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $paypal_api . '/v2/checkout/orders');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json','Authorization: Bearer ' . $token]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $res = curl_exec($ch);
        curl_close($ch);
        $order = json_decode($res, true);
        if (isset($order['id'])) {
            $approve = null;
            if (isset($order['links']) && is_array($order['links'])) {
                foreach ($order['links'] as $lnk) {
                    if (isset($lnk['rel']) && $lnk['rel'] === 'approve') { $approve = $lnk['href']; break; }
                }
            }
            echo json_encode(['ok' => true, 'orderID' => $order['id'], 'approve' => $approve]);
            exit;
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'paypal_create_failed']);
        exit;
    }
    if ($course && isset($data['action']) && $data['action'] === 'paypal_capture' && isset($data['orderID'])) {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'not_authenticated']);
            exit;
        }
        $token = paypal_token($paypal_client_id, $paypal_client_secret, $paypal_api);
        if (!$token) {
            http_response_code(500);
            echo json_encode(['ok' => false]);
            exit;
        }
        $capture = paypal_capture_order($token, $paypal_api, $data['orderID']);
        if (!isset($capture['status']) || ($capture['status'] !== 'COMPLETED' && $capture['status'] !== 'APPROVED')) {
            http_response_code(400);
            echo json_encode(['ok' => false]);
            exit;
        }
        $check = $pdo->prepare("SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1");
        $check->execute([$_SESSION['user_id'], $course['id']]);
        $existing = $check->fetch();
        if ($existing && $existing['status'] === 'active') {
            echo json_encode(['ok' => true, 'status' => 'already_active']);
            exit;
        }
        if ($existing) {
            $enrollment_id = $existing['id'];
        } else {
            $insEnroll = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'pending')");
            $insEnroll->execute([$_SESSION['user_id'], $course['id']]);
            $enrollment_id = $pdo->lastInsertId();
        }
        $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
        $currency = 'USD';
        $insPay = $pdo->prepare("INSERT INTO payments (user_id, course_id, enrollment_id, amount, currency, method, reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')");
        $insPay->execute([$_SESSION['user_id'], $course['id'], $enrollment_id, $amount, $currency, 'PayPal', $data['orderID']]);
        $upd = $pdo->prepare("UPDATE enrollments SET status = 'active' WHERE id = ?");
        $upd->execute([$enrollment_id]);
        echo json_encode(['ok' => true, 'status' => 'activated']);
        exit;
    }
    if ($course && isset($data['action']) && $data['action'] === 'moncash_create') {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'not_authenticated']);
            exit;
        }
        $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
        if ($amount <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'invalid_amount']);
            exit;
        }
        $tokenCh = curl_init();
        curl_setopt($tokenCh, CURLOPT_URL, $moncash_rest . '/v1/Authorize');
        curl_setopt($tokenCh, CURLOPT_HTTPHEADER, ['Content-Type: application/json','Accept: application/json']);
        curl_setopt($tokenCh, CURLOPT_USERPWD, $moncash_client_id . ':' . $moncash_client_secret);
        curl_setopt($tokenCh, CURLOPT_POST, true);
        curl_setopt($tokenCh, CURLOPT_RETURNTRANSFER, true);
        $tokenRes = curl_exec($tokenCh);
        curl_close($tokenCh);
        $tokJson = json_decode($tokenRes, true);
        $bearer = isset($tokJson['access_token']) ? $tokJson['access_token'] : null;
        if (!$bearer) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'moncash_authorize_failed']);
            exit;
        }
        $orderId = 'C' . $course['id'] . 'U' . $_SESSION['user_id'] . 'T' . time();
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost:8000';
        $returnUrl = $scheme . '://' . $host . '/pages/enroll.php?course_id=' . (int)$course['id'];
        $cancelUrl = $returnUrl . '&cancel=1';
        if (!$moncash_business_key) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'moncash_business_key_missing']);
            exit;
        }
        $payload = json_encode([
            'orderId' => $orderId,
            'amount' => $amount,
            'currency' => 'HTG',
            'businessKey' => $moncash_business_key,
            'returnUrl' => $returnUrl,
            'cancelUrl' => $cancelUrl
        ]);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $moncash_rest . '/v1/CreatePayment');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json','Authorization: Bearer ' . $bearer,'Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $res = curl_exec($ch);
        curl_close($ch);
        $j = json_decode($res, true);
        if (isset($j['redirectUri']) && $j['redirectUri']) {
            echo json_encode(['ok' => true, 'redirect' => $j['redirectUri']]);
            exit;
        }
        if (isset($j['payment_url']) && $j['payment_url']) {
            echo json_encode(['ok' => true, 'redirect' => $j['payment_url']]);
            exit;
        }
        if (isset($j['payment_token']['token'])) {
            $redirectUrl = $moncash_gateway . '/Payment/Redirect?token=' . urlencode($j['payment_token']['token']);
            echo json_encode(['ok' => true, 'redirect' => $redirectUrl]);
            exit;
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'moncash_create_failed']);
        exit;
    }
    if ($course && isset($data['action']) && $data['action'] === 'stripe_intent_create') {
        session_start();
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'not_authenticated']);
            exit;
        }
        if (!$stripe_secret) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'stripe_config_missing']);
            exit;
        }
        $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
        $usd = $amount > 0 ? round($amount / 130, 2) : 0;
        if ($usd <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'invalid_amount']);
            exit;
        }
        $params = http_build_query([
            'amount' => (int)round($usd * 100),
            'currency' => 'usd',
            'description' => $course['title'],
            'payment_method_types[]' => 'card'
        ]);
        $ch = curl_init('https://api.stripe.com/v1/payment_intents');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $stripe_secret]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $res = curl_exec($ch);
        curl_close($ch);
        $j = json_decode($res, true);
        if (isset($j['client_secret'])) {
            echo json_encode(['ok' => true, 'client_secret' => $j['client_secret'], 'payment_intent_id' => isset($j['id']) ? $j['id'] : null]);
            exit;
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'stripe_create_failed']);
        exit;
    }
    if ($course && isset($data['action']) && $data['action'] === 'stripe_intent_finalize' && isset($data['payment_intent_id'])) {
        session_start();
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'not_authenticated']);
            exit;
        }
        if (!$stripe_secret) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'stripe_config_missing']);
            exit;
        }
        $pi = urlencode($data['payment_intent_id']);
        $ch = curl_init('https://api.stripe.com/v1/payment_intents/' . $pi);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $stripe_secret]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $res = curl_exec($ch);
        curl_close($ch);
        $j = json_decode($res, true);
        if (isset($j['status']) && $j['status'] === 'succeeded') {
            $check = $pdo->prepare("SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1");
            $check->execute([$_SESSION['user_id'], $course['id']]);
            $existing = $check->fetch();
            if ($existing && $existing['status'] === 'active') {
                echo json_encode(['ok' => true, 'status' => 'already_active']);
                exit;
            }
            if ($existing) {
                $enrollment_id = $existing['id'];
            } else {
                $insEnroll = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'pending')");
                $insEnroll->execute([$_SESSION['user_id'], $course['id']]);
                $enrollment_id = $pdo->lastInsertId();
            }
            $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
            $insPay = $pdo->prepare("INSERT INTO payments (user_id, course_id, enrollment_id, amount, currency, method, reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')");
            $insPay->execute([$_SESSION['user_id'], $course['id'], $enrollment_id, $amount, 'USD', 'Card', $data['payment_intent_id']]);
            $upd = $pdo->prepare("UPDATE enrollments SET status = 'active' WHERE id = ?");
            $upd->execute([$enrollment_id]);
            echo json_encode(['ok' => true, 'status' => 'activated']);
            exit;
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'stripe_payment_not_succeeded']);
        exit;
    }
    if ($course && isset($data['action']) && $data['action'] === 'stripe_create') {
        session_start();
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'not_authenticated']);
            exit;
        }
        if (!$stripe_secret) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'stripe_config_missing']);
            exit;
        }
        $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
        $usd = $amount > 0 ? round($amount / 130, 2) : 0;
        if ($usd <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'invalid_amount']);
            exit;
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost:8000';
        $success = $scheme . '://' . $host . '/pages/enroll.php?course_id=' . (int)$course['id'] . '&session_id={CHECKOUT_SESSION_ID}';
        $cancel = $scheme . '://' . $host . '/pages/enroll.php?course_id=' . (int)$course['id'] . '&cancel=1';
        $params = http_build_query([
            'mode' => 'payment',
            'success_url' => $success,
            'cancel_url' => $cancel,
            'line_items[0][price_data][currency]' => 'USD',
            'line_items[0][price_data][product_data][name]' => $course['title'],
            'line_items[0][price_data][unit_amount]' => (int)round($usd * 100),
            'line_items[0][quantity]' => 1
        ]);
        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $stripe_secret]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $res = curl_exec($ch);
        curl_close($ch);
        $j = json_decode($res, true);
        if (isset($j['url'])) {
            echo json_encode(['ok' => true, 'redirect' => $j['url']]);
            exit;
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'stripe_create_failed']);
        exit;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $course) {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        $message = 'Veuillez vous connecter pour vous inscrire au cours.';
    } else {
        $method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
        $reference = isset($_POST['payment_reference']) ? trim($_POST['payment_reference']) : '';
        $allowed = ['MonCash','Carte bancaire','PayPal'];
        if (!in_array($method, $allowed, true) || $reference === '') {
            $message = 'Méthode de paiement ou référence invalide.';
        } else {
            $check = $pdo->prepare("SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1");
            $check->execute([$_SESSION['user_id'], $course['id']]);
            $existing = $check->fetch();
            if ($existing && $existing['status'] === 'active') {
                $enrolled = true;
                $message = 'Vous êtes déjà inscrit à ce cours.';
            } else {
                if ($existing) {
                    $enrollment_id = $existing['id'];
                } else {
                    $insEnroll = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'pending')");
                    $insEnroll->execute([$_SESSION['user_id'], $course['id']]);
                    $enrollment_id = $pdo->lastInsertId();
                }
                $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
                $currency = 'HTG';
                $insPay = $pdo->prepare("INSERT INTO payments (user_id, course_id, enrollment_id, amount, currency, method, reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')");
                $insPay->execute([$_SESSION['user_id'], $course['id'], $enrollment_id, $amount, $currency, $method, $reference]);
                $upd = $pdo->prepare("UPDATE enrollments SET status = 'active' WHERE id = ?");
                $upd->execute([$enrollment_id]);
                $enrolled = true;
                $message = 'Paiement confirmé. Inscription réussie.';
            }
        }
    }
}
$page_title = 'Inscription au cours';
include $path_prefix . 'includes/header.php';
?>
<script src="https://www.paypal.com/sdk/js?client-id=<?php echo htmlspecialchars($paypal_client_id); ?>&currency=USD&components=buttons,funding-eligibility&enable-funding=card"></script>
<script src="https://js.stripe.com/v3"></script>
<main>
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-12 col-lg-8 mx-auto">
                    <?php if (!$course): ?>
                        <div class="alert alert-danger">Cours introuvable.</div>
                        <a href="<?php echo $path_prefix; ?>pages/courses.php" class="btn btn-primary">Voir les cours</a>
                    <?php else: ?>
                        <div class="card border-0 shadow-sm">
                            <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" referrerpolicy="no-referrer" crossorigin="anonymous" onerror="this.src='/favicon.ico'">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-dark"><?php echo htmlspecialchars($course['category']); ?></span>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($course['level']); ?></span>
                                </div>
                                <h3 class="h4 mb-2"><?php echo htmlspecialchars($course['title']); ?></h3>
                                <p class="text-muted"><?php echo htmlspecialchars($course['description']); ?></p>
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="h5 text-primary mb-0"><?php echo is_numeric($course['price_htg']) ? number_format($course['price_htg'],0,' ',' ') . ' HTG' : htmlspecialchars($course['price_htg']); ?></div>
                                    <div class="small text-muted">En ligne ou en présentiel</div>
                                </div>
                                <?php if ($message): ?>
                                    <div class="alert <?php echo $enrolled ? 'alert-success' : 'alert-warning'; ?>"><?php echo htmlspecialchars($message); ?></div>
                                <?php endif; ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>Total à payer</div>
                                        <div class="h6 mb-0">
                                            <?php
                                                $amountHtg = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
                                                $amountUsd = $amountHtg > 0 ? round($amountHtg / 130, 2) : 0;
                                                echo ($amountHtg > 0 ? number_format($amountHtg,0,' ',' ') . ' HTG' : htmlspecialchars($course['price_htg'])) . ' • ' . $amountUsd . ' USD';
                                            ?>
                                        </div>
                                    </div>
                                </div>
                                <ul class="nav nav-pills mb-3" id="paymentTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="tab-paypal" data-bs-toggle="pill" data-bs-target="#pane-paypal" type="button" role="tab">PayPal</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="tab-card" data-bs-toggle="pill" data-bs-target="#pane-card" type="button" role="tab">Carte bancaire</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="tab-moncash" data-bs-toggle="pill" data-bs-target="#pane-moncash" type="button" role="tab">MonCash</button>
                                    </li>
                                </ul>
                                <div class="tab-content">
                                    <div class="tab-pane fade show active" id="pane-paypal" role="tabpanel" aria-labelledby="tab-paypal">
                                        <div class="d-grid mb-2">
                                            <button id="paypalRedirectBtn" class="btn btn-modern-cta">Continuer vers PayPal</button>
                                        </div>
                                        <div id="paypal-button-container"></div>
                                    </div>
                                    <div class="tab-pane fade" id="pane-card" role="tabpanel" aria-labelledby="tab-card">
                                        <div id="stripeAlert" class="mb-2"><?php if (!$stripe_secret) { echo '<div class="alert alert-warning">Configuration Stripe manquante.</div>'; } ?></div>
                                        <div class="mb-2">
                                            <input type="text" id="cardName" class="form-control mb-2" placeholder="Nom sur la carte">
                                            <input type="email" id="cardEmail" class="form-control mb-2" placeholder="Email">
                                            <div id="card-element" class="form-control"></div>
                                        </div>
                                        <div class="d-grid">
                                            <button id="cardPayBtn" class="btn btn-modern-cta" <?php echo !$stripe_secret ? 'disabled' : ''; ?>>Payer maintenant</button>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pane-moncash" role="tabpanel" aria-labelledby="tab-moncash">
                                        <div id="moncashAlert" class="mb-2"></div>
                                        <div class="d-grid">
                                            <button id="moncashPayBtn" class="btn btn-outline-danger">Payer avec MonCash</button>
                                        </div>
                                    </div>
                                </div>
                                <form method="POST" style="display:none"></form>
                                <div class="mt-3 d-flex gap-2">
                                    <a class="btn btn-outline-secondary" href="<?php echo $path_prefix; ?>pages/courses.php">Retour aux cours</a>
                                    <a class="btn btn-outline-primary" href="<?php echo $path_prefix; ?>dashboard.php">Aller au tableau de bord</a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<main>
<?php include $path_prefix . 'includes/footer.php'; ?>
<?php if ($course): ?>
<script>
    (function() {
        var amountUsd = <?php
            $amount = is_numeric($course['price_htg']) ? (int)$course['price_htg'] : 0;
            $usd = $amount > 0 ? round($amount / 130, 2) : 0;
            echo json_encode($usd);
        ?>;
        var courseTitle = <?php echo json_encode($course ? $course['title'] : 'Cours'); ?>;
        var stripePublic = <?php echo json_encode($stripe_public); ?>;
        function renderClientButtons(containerSelector, fundingSource) {
            var container = document.querySelector(containerSelector);
            if (container) { container.innerHTML = ''; }
            paypal.Buttons({
                fundingSource: fundingSource || undefined,
                createOrder: function(data, actions) {
                    return actions.order.create({
                        purchase_units: [{
                            amount: { value: amountUsd, currency_code: 'USD' },
                            description: courseTitle
                        }],
                        application_context: { user_action: 'PAY_NOW' }
                    });
                },
                onApprove: function(data, actions) {
                    return actions.order.capture().then(function(orderData) {
                        return fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'paypal_capture', orderID: orderData.id })
                        }).then(function(res) { return res.json(); })
                        .then(function(json) {
                            if (json && json.ok) { window.location.reload(); } else { alert('Erreur de confirmation de paiement.'); }
                        });
                    });
                }
            }).render(containerSelector);
        }
        if (window.paypal && amountUsd > 0) {
            paypal.Buttons({
                createOrder: function() {
                    return fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'paypal_create', landing: 'LOGIN' })
                    }).then(function(res){ return res.json(); }).then(function(json){ return json.orderID; });
                },
                onApprove: function(data, actions) {
                    return fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'paypal_capture', orderID: data.orderID })
                    }).then(function(res) { return res.json(); })
                    .then(function(json) {
                        if (json && json.ok) { window.location.reload(); } else { alert('Erreur de confirmation de paiement.'); }
                    });
                }
            }).render('#paypal-button-container');
            paypal.Buttons({
                fundingSource: paypal.FUNDING.CARD,
                createOrder: function() {
                    return fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'paypal_create', landing: 'BILLING' })
                    }).then(function(res){ return res.json(); }).then(function(json){ return json.orderID; });
                },
                onApprove: function(data) {
                    return fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'paypal_capture', orderID: data.orderID })
                    }).then(function(res) { return res.json(); })
                    .then(function(json) { if (json && json.ok) { window.location.reload(); } else { alert('Erreur de confirmation de paiement.'); } });
                }
            }).render('#paypal-card-container');
        }
        var pb = document.getElementById('paypalRedirectBtn');
        if (pb) {
            pb.addEventListener('click', function() {
                fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'paypal_create', landing: 'LOGIN' })
                }).then(function(res){ return res.json(); })
                .then(function(json){
                    if (json && json.ok && json.approve) {
                        window.location.href = json.approve;
                    } else {
                        if (json && json.error === 'paypal_config_missing') {
                            alert('Configuration PayPal manquante (client_id/secret). Veuillez renseigner vos clés PayPal sandbox.');
                        } else {
                            var tab = document.getElementById('tab-paypal');
                            if (tab && window.bootstrap) { new bootstrap.Tab(tab).show(); }
                            renderClientButtons('#paypal-button-container');
                            alert('Impossible de démarrer le paiement PayPal via redirection. Veuillez utiliser le bouton PayPal ci-dessous.');
                        }
                    }
                });
            });
        }
        var cardPayBtn = document.getElementById('cardPayBtn');
        var stripeAlert = document.getElementById('stripeAlert');
        function setStripeAlert(msg) {
            if (stripeAlert) { stripeAlert.innerHTML = '<div class="alert alert-warning">' + msg + '</div>'; } else { alert(msg); }
        }
        if (window.Stripe && stripePublic) {
            var stripe = Stripe(stripePublic);
            var elements = stripe.elements();
            var card = elements.create('card');
            var cardElement = document.getElementById('card-element');
            if (cardElement) { card.mount('#card-element'); }
            if (cardPayBtn) {
                cardPayBtn.addEventListener('click', function() {
                    cardPayBtn.disabled = true;
                    fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'stripe_intent_create' })
                    }).then(function(res){
                        if (!res.ok) return res.json().then(function(j){ throw j; });
                        return res.json();
                    }).then(function(json){
                        if (!(json && json.ok && json.client_secret)) { throw { error: 'stripe_create_failed' }; }
                        var name = document.getElementById('cardName') ? document.getElementById('cardName').value : '';
                        var email = document.getElementById('cardEmail') ? document.getElementById('cardEmail').value : '';
                        return stripe.confirmCardPayment(json.client_secret, {
                            payment_method: { card: card, billing_details: { name: name, email: email } }
                        });
                    }).then(function(result){
                        if (result.error) {
                            setStripeAlert('Carte refusée ou invalide.');
                        } else if (result.paymentIntent && result.paymentIntent.status === 'succeeded') {
                            return fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ action: 'stripe_intent_finalize', payment_intent_id: result.paymentIntent.id })
                            }).then(function(res){ return res.json(); })
                            .then(function(json){ if (json && json.ok) { window.location.reload(); } else { setStripeAlert('Erreur de confirmation.'); } });
                        } else {
                            setStripeAlert('Paiement non confirmé.');
                        }
                    }).catch(function(err){
                        if (err && err.error === 'stripe_config_missing') setStripeAlert('Configuration Stripe manquante.');
                        else if (err && err.error === 'invalid_amount') setStripeAlert('Montant invalide.');
                        else if (err && err.error === 'not_authenticated') setStripeAlert('Veuillez vous connecter.');
                        else setStripeAlert('Erreur de paiement.');
                    }).finally(function(){ cardPayBtn.disabled = false; });
                });
            }
        } else {
            if (cardPayBtn) { cardPayBtn.disabled = true; }
        }
        var mb = document.getElementById('moncashPayBtn');
        var moncashAlert = document.getElementById('moncashAlert');
        function showMoncashError(msg) {
            if (moncashAlert) {
                moncashAlert.innerHTML = '<div class="alert alert-warning">' + msg + '</div>';
            } else {
                alert(msg);
            }
        }
        if (mb) {
            mb.addEventListener('click', function() {
                mb.disabled = true;
                fetch('<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'moncash_create' })
                }).then(function(res){
                    if (!res.ok) return res.json().then(function(j){ throw j; });
                    return res.json();
                })
                .then(function(json){
                    if (json && json.ok && json.redirect) {
                        window.location.href = json.redirect;
                    } else {
                        showMoncashError('Impossible de démarrer le paiement MonCash.');
                    }
                })
                .catch(function(err){
                    if (err && err.error === 'not_authenticated') {
                        showMoncashError('Veuillez vous connecter pour lancer le paiement MonCash.');
                    } else if (err && err.error === 'invalid_amount') {
                        showMoncashError('Montant de paiement invalide pour MonCash.');
                    } else if (err && err.error === 'moncash_authorize_failed') {
                        showMoncashError('Configuration MonCash manquante (client_id/secret).');
                    } else if (err && err.error === 'moncash_create_failed') {
                        showMoncashError('Création du paiement MonCash a échoué.');
                    } else {
                        showMoncashError('Une erreur est survenue lors du démarrage du paiement MonCash.');
                    }
                })
                .finally(function(){ mb.disabled = false; });
            });
        }
    })();
</script>
<?php endif; ?>
