<?php
namespace App\Controllers;

use App\Models\LoginModel;
use App\Models\BaseModel;
use App\Core\Security;
use App\Core\Request;

class AuthController extends BaseController {

    public function showLoginForm(Request $request = null) {
        // Si déjà connecté, rediriger vers le dashboard
        if ($this->isAuthenticated()) {
            error_log("showLoginForm() - User is authenticated, redirecting to dashboard");
            error_log("showLoginForm() - Session data: " . json_encode($_SESSION['user'] ?? []));
            $this->redirect('/dashboard');
            return;
        }
        
        error_log("showLoginForm() - User is NOT authenticated, showing login form");

        // Vérifier que la session est active
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
            error_log("showLoginForm() - Session started manually");
        }
        
        // Générer un token CSRF et le passer au template
        $csrfToken = Security::generateCsrfToken();
        
        error_log("showLoginForm() - Generated CSRF token: " . substr($csrfToken, 0, 20) . "...");
        error_log("showLoginForm() - Session ID: " . session_id());
        error_log("showLoginForm() - Session status: " . session_status());

        // Afficher le formulaire de connexion avec le nouveau layout
        $this->renderModernAuth('auth/login_modern', [
            'csrf_token' => $csrfToken
        ], 'Connexion - HospiNet');
    }

    public function login(Request $request = null) {
        // LOG: Enregistrer chaque appel à login()
        error_log("=== AuthController::login() appelée à " . date('Y-m-d H:i:s') . " ===");
        error_log("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
        error_log("POST keys: " . implode(', ', array_keys($_POST)));
        error_log("SESSION ID: " . session_id());
        error_log("SESSION csrf_token (first 20 chars): " . substr($_SESSION['csrf_token'] ?? 'NOT SET', 0, 20));
        error_log("POST csrf_token (first 20 chars): " . substr($_POST['csrf_token'] ?? 'NOT SET', 0, 20));
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            error_log("POST détecté - Validation CSRF...");
            $csrfToken = $_POST['csrf_token'] ?? '';
            error_log("POST csrf_token length: " . strlen($csrfToken));
            error_log("SESSION csrf_token length: " . (isset($_SESSION['csrf_token']) ? strlen($_SESSION['csrf_token']) : 0));
            $isValid = Security::validateCsrfToken($csrfToken);
            error_log("CSRF validation result: " . ($isValid ? 'VALID' : 'INVALID'));
            
            if (!$isValid) {
                error_log("CSRF FAILED - Rendering error page");
                $this->renderModernAuth('auth/login_modern', [
                    'error' => 'Erreur de sécurité. Veuillez réessayer.'
                ], 'Connexion - HospiNet');
                return;
            }

            // Récupérer et valider les entrées
            $userType = $_POST['user_type'] ?? 'employee';
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $rememberMe = isset($_POST['remember_me']);

            // Déterminer l'identifiant selon le type d'utilisateur
            $identifier = $userType === 'employee' ? $username : $email;

            // Vérifier le rate limiting par IP
            $clientIp = Security::getClientIp();
            if (!Security::checkRateLimit('login_' . $clientIp, 5, 900)) {
                Security::logAuthAttempt($identifier, false, 'Rate limit exceeded');
                $this->renderModernAuth('auth/login_modern', [
                    'error' => 'Trop de tentatives. Veuillez réessayer dans 15 minutes.'
                ], 'Connexion - HospiNet');
                return;
            }

            // Valider les champs requis
            if (empty($identifier) || empty($password)) {
                Security::logAuthAttempt($identifier, false, 'Missing fields');
                $this->renderModernAuth('auth/login_modern', [
                    'error' => 'Veuillez remplir tous les champs.'
                ], 'Connexion - HospiNet');
                return;
            }

            // Valider l'email si c'est un email
            if ($userType === 'patient' && !Security::validateEmail($email)) {
                Security::logAuthAttempt($email, false, 'Invalid email format');
                $this->renderModernAuth('auth/login_modern', [
                    'error' => 'Format d\'email invalide.'
                ], 'Connexion - HospiNet');
                return;
            }

            // Chercher l'utilisateur
            $loginModel = new LoginModel();
            $user = $loginModel->findByUsernameOrEmail($identifier);

            if (!$user) {
                Security::logAuthAttempt($identifier, false, 'User not found');
                // Message générique pour la sécurité
                $this->renderModernAuth('auth/login_modern', [
                    'error' => 'Identifiant ou mot de passe incorrect.'
                ], 'Connexion - HospiNet');
                return;
            }

            // Vérifier le mot de passe
            if (!Security::verifyPassword($password, $user['password_hash'])) {
                Security::logAuthAttempt($identifier, false, 'Wrong password');
                $this->renderModernAuth('auth/login_modern', [
                    'error' => 'Identifiant ou mot de passe incorrect.'
                ], 'Connexion - HospiNet');
                return;
            }

            // Vérifier si le compte est actif
            if ($user['statut'] !== 'Actif') {
                Security::logAuthAttempt($identifier, false, 'Account inactive');
                $this->renderModernAuth('auth/login_modern', [
                    'error' => 'Votre compte est inactif ou suspendu. Contactez l\'administrateur.'
                ], 'Connexion - HospiNet');
                return;
            }

            // Vérifier le rôle de l'utilisateur
            if (($userType === 'employee' && strtolower($user['role']) === 'patient') ||
                ($userType === 'patient' && strtolower($user['role']) !== 'patient')) {
                Security::logAuthAttempt($identifier, false, 'Role mismatch');
                $this->renderModernAuth('auth/login_modern', [
                    'error' => "Le type d'utilisateur sélectionné ne correspond pas à votre compte. Veuillez choisir le bon type."
                ], 'Connexion - HospiNet');
                return;
            }

            // ========== TOUS LES TESTS SONT PASSÉS - CRÉER LA SESSION ==========

            // Connexion réussie
            Security::logAuthAttempt($identifier, true, 'Successful login');

            // Régénérer l'ID de session pour la sécurité
            session_regenerate_id(true);

            // Stocker les informations de l'utilisateur en session
            $_SESSION['user'] = [
                'id' => $user['id_login'],
                'username' => $user['username'],
                'email' => $user['email'] ?? '',
                'role' => $user['role'],
                'id_etablissement' => $user['id_etablissement'] ?? null,
                'login_time' => time(),
                'ip' => Security::getClientIp(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ];
            
            // LOG DEBUG : Vérifier l'établissement en session
            error_log("AuthController: User logged in - Username: " . $user['username'] . ", Role: " . $user['role'] . ", id_etablissement: " . ($user['id_etablissement'] ?? 'NULL'));

            // Gérer "Se souvenir de moi"
            if ($rememberMe) {
                $rememberToken = Security::generateRememberToken($user['id_login']);
                setcookie(
                    'remember_token',
                    $rememberToken,
                    time() + (30 * 24 * 60 * 60), // 30 jours
                    '/',
                    $_SERVER['HTTP_HOST'] ?? 'localhost',
                    isset($_SERVER['HTTPS']),
                    true // HttpOnly
                );
            }

            // Réinitialiser le rate limit
            Security::resetRateLimit('login_' . $clientIp);

            // VÉRIFIER SI C'EST LA PREMIÈRE CONNEXION
            if (isset($user['premier_connexion']) && $user['premier_connexion'] == 1) {
                error_log("AuthController: First login detected for user ID " . $user['id_login'] . ", redirecting to change password");
                $_SESSION['first_login'] = true;
                $this->redirect('/auth/change-first-password');
                return;
            }

            // ========== REDIRECTION AVANT TOUT OUTPUT ==========
            // NE PAS AFFICHER DE HTML AVANT CETTE REDIRECTION!
            // Rediriger selon le rôle de l'utilisateur
            $userRole = strtolower($user['role'] ?? 'patient');
            error_log("AuthController: Login successful for user ID " . $user['id_login'] . ", role: $userRole");
            
            if ($userRole === 'patient') {
                // Les patients vont vers leurs dossiers médicaux
                error_log("AuthController: Redirecting patient to /my-records");
                $this->redirect('/my-records');
            } else {
                // Les autres utilisateurs (Admin, Médecin, Infirmier, etc.) vont au dashboard
                error_log("AuthController: Redirecting $userRole to /dashboard");
                $this->redirect('/dashboard');
            }

        } else {
            $this->showLoginForm();
        }
    }

    /**
     * Afficher le formulaire d'inscription
     */
    public function showRegisterForm(Request $request = null) {
        Security::generateCsrfToken();
        
        // Si déjà connecté, rediriger vers le dashboard
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
        }

        $prefillEmail = $_GET['prefill_email'] ?? '';
        $prefillFirst = $_GET['first_name'] ?? '';
        $prefillLast = $_GET['last_name'] ?? '';
        if ((empty($prefillEmail) || empty($prefillFirst) || empty($prefillLast)) && isset($_SESSION['social_prefill'])) {
            $prefillEmail = $prefillEmail ?: ($_SESSION['social_prefill']['email'] ?? '');
            $prefillFirst = $prefillFirst ?: ($_SESSION['social_prefill']['first_name'] ?? '');
            $prefillLast = $prefillLast ?: ($_SESSION['social_prefill']['last_name'] ?? '');
        }
        $source = $_GET['source'] ?? '';
        $message = $_GET['message'] ?? '';

        $params = [
            'prefill_email' => $prefillEmail,
            'prefill_first_name' => $prefillFirst,
            'prefill_last_name' => $prefillLast,
        ];
        if ($message) { $params['info'] = $message; }
        elseif ($source) { $params['info'] = "Compte introuvable via $source. Veuillez créer un compte."; }

        $this->renderModernAuth('auth/register_modern', $params, 'S\'inscrire - HospiNet');
    }

    /**
     * Traiter l'inscription d'un nouvel utilisateur
     */
    public function register(Request $request = null) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $this->renderModernAuth('auth/register_modern', [
                    'error' => 'Erreur de sécurité. Veuillez réessayer.'
                ], 'S\'inscrire - HospiNet');
                return;
            }

            // Récupérer et nettoyer les entrées
            $firstName = Security::sanitizeInput($_POST['first_name'] ?? '');
            $lastName = Security::sanitizeInput($_POST['last_name'] ?? '');
            $email = Security::sanitizeInput($_POST['email'] ?? '');
            $phone = Security::sanitizeInput($_POST['phone'] ?? '');
            $dateOfBirth = $_POST['date_of_birth'] ?? '';
            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? '';
            $termsAccepted = isset($_POST['terms_accepted']);

            // Validation des données
            $errors = [];

            if (empty($firstName)) {
                $errors[] = 'Le prénom est requis.';
            }
            if (empty($lastName)) {
                $errors[] = 'Le nom est requis.';
            }
            if (empty($email) || !Security::validateEmail($email)) {
                $errors[] = 'Une adresse email valide est requise.';
            }
            if (empty($phone)) {
                $errors[] = 'Le numéro de téléphone est requis.';
            } elseif (!Security::validatePhoneNumber($phone)) {
                $errors[] = 'Le numéro de téléphone doit contenir entre 8 et 11 chiffres. Si 11 chiffres, il doit commencer par 509 suivi de 31-39, 40-49, 55 ou 56.';
            }
            if (empty($dateOfBirth)) {
                $errors[] = 'La date de naissance est requise.';
            }
            if (empty($password) || strlen($password) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }
            if ($password !== $passwordConfirm) {
                $errors[] = 'Les mots de passe ne correspondent pas.';
            }
            if (!$termsAccepted) {
                $errors[] = 'Vous devez accepter les conditions d\'utilisation.';
            }

            // Afficher les erreurs
            if (!empty($errors)) {
                $this->renderModernAuth('auth/register_modern', [
                    'error' => implode(' ', $errors)
                ], 'S\'inscrire - HospiNet');
                return;
            }

            // Vérifier si l'email existe déjà
            $loginModel = new LoginModel();
            if ($loginModel->emailExists($email)) {
                $this->renderModernAuth('auth/register_modern', [
                    'error' => 'Cette adresse email est déjà utilisée. <a href="' . $this->url('/login') . '">Se connecter</a>'
                ], 'S\'inscrire - HospiNet');
                return;
            }

            // Générer un nom d'utilisateur unique à partir de l'email
            $username = strtolower(explode('@', $email)[0]);
            $baseUsername = $username;
            $counter = 1;

            while ($loginModel->usernameExists($username)) {
                $username = $baseUsername . $counter;
                $counter++;
            }

            // Hasher le mot de passe
            $passwordHash = Security::hashPassword($password);

            // Créer l'utilisateur dans la base de données
            $newUserId = $loginModel->createPatientLogin(
                $username,
                $passwordHash,
                $email,
                $lastName,
                $firstName,
                $phone,
                $dateOfBirth
            );

            if (!$newUserId) {
                $this->renderModernAuth('auth/register_modern', [
                    'error' => 'Erreur lors de la création du compte. Veuillez réessayer.'
                ], 'S\'inscrire - HospiNet');
                return;
            }

            Security::logAuthAttempt($email, true, 'Patient registration successful');

            // Afficher un message de succès
            $this->renderModernAuth('auth/register_modern', [
                'success' => 'Compte créé avec succès ! Vous pouvez maintenant vous connecter avec votre email et votre mot de passe.'
            ], 'S\'inscrire - HospiNet');

        } else {
            $this->showRegisterForm();
        }
    }

    public function logout(Request $request = null) {
        // Nettoyer la session
        session_start();
        
        if (isset($_SESSION['user'])) {
            Security::logAuthAttempt($_SESSION['user']['username'], true, 'Logout');
        }

        // Supprimer le cookie de souvenance
        setcookie('remember_token', '', time() - 3600, '/', $_SERVER['HTTP_HOST'] ?? 'localhost', isset($_SERVER['HTTPS']), true);

        // Détruire la session
        $_SESSION = [];
        session_destroy();

        // Rediriger vers la page de connexion
        $this->redirect('/login');
    }

    /**
     * Page de récupération de mot de passe
     */
    public function showForgotPasswordForm(Request $request = null) {
        Security::generateCsrfToken();
        
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
        }

        $this->renderModernAuth('auth/forgot_password_modern', [], 'Récupération de Mot de Passe - HospiNet');
    }

    /**
     * Traiter la récupération de mot de passe
     */
    public function handleForgotPassword(Request $request = null) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $this->renderModernAuth('auth/forgot_password_modern', [
                    'error' => 'Erreur de sécurité. Veuillez réessayer.'
                ], 'Récupération de Mot de Passe - HospiNet');
                return;
            }

            $identifier = trim($_POST['identifier'] ?? '');

            if (empty($identifier)) {
                $this->renderModernAuth('auth/forgot_password_modern', [
                    'error' => 'Veuillez entrer votre adresse email ou nom d\'utilisateur.'
                ], 'Récupération de Mot de Passe - HospiNet');
                return;
            }

            // Chercher l'utilisateur
            $loginModel = new LoginModel();
            $user = $loginModel->findByUsernameOrEmail($identifier);

            // Toujours montrer un message positif pour la sécurité
            $this->renderModernAuth('auth/forgot_password_modern', [
                'success' => 'Si ce compte existe, vous recevrez un email avec les instructions de réinitialisation.'
            ], 'Récupération de Mot de Passe - HospiNet');

            // Envoyer l'email si l'utilisateur existe (en arrière-plan)
            if ($user && !empty($user['email'])) {
                $this->sendPasswordResetEmail($user);
            }
        } else {
            $this->showForgotPasswordForm();
        }
    }

    /**
     * Envoyer un email de réinitialisation de mot de passe
     */
    private function sendPasswordResetEmail(array $user): void {
        $resetToken = bin2hex(random_bytes(32));
        $tokenHash = hash_hmac('sha256', $resetToken, $_ENV['APP_KEY'] ?? 'default-secret-key');
        $loginModel = new \App\Models\LoginModel();
        $loginModel->createResetToken((int)$user['id_login'], $tokenHash, 3600);
        $appBase = rtrim($_ENV['APP_BASE'] ?? '', '/') ?: '';
        $baseUrl = ($_ENV['APP_URL'] ?? 'http://localhost') . $appBase . '/reset-password';
        $resetLink = $baseUrl . '?token=' . urlencode($resetToken) . '&uid=' . urlencode($user['id_login']);
        $subject = 'Réinitialisation du mot de passe HospiNet';
        $from = $_ENV['MAIL_FROM'] ?? ('no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $fromName = $_ENV['MAIL_FROM_NAME'] ?? 'HospiNet';
        $headers = "From: {$fromName} <{$from}>\r\n";
        $headers .= "Reply-To: {$from}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        if (!empty($_ENV['SMTP_HOST'])) { @ini_set('SMTP', $_ENV['SMTP_HOST']); }
        if (!empty($_ENV['SMTP_PORT'])) { @ini_set('smtp_port', (string)$_ENV['SMTP_PORT']); }
        if (!empty($_ENV['SMTP_FROM'])) { @ini_set('sendmail_from', $_ENV['SMTP_FROM']); }
        $htmlMessage = '<p>Bonjour ' . htmlspecialchars($user['username'] ?? ($user['email'] ?? '')) . ',</p>' .
            '<p>Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous pour choisir un nouveau mot de passe :</p>' .
            '<p><a href="' . htmlspecialchars($resetLink) . '" target="_blank">Réinitialiser mon mot de passe</a></p>' .
            '<p>Ce lien est valable 1 heure. Si vous n\'avez pas demandé cette opération, ignorez cet email.</p>';
        $sent = @mail($user['email'], $subject, $htmlMessage, $headers);
        error_log('Reset link for ' . $user['email'] . ': ' . $resetLink . ' | sent=' . ($sent ? '1' : '0'));
        $appEnv = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?? '';
        if ($appEnv === 'local' || ($_SERVER['SERVER_NAME'] ?? '') === 'localhost') {
            echo '<div style="background:#fffbe6;border:2px solid #ffe58f;padding:16px;margin:24px 0;color:#333;font-size:16px;">';
            echo '<strong>Lien de réinitialisation (test) :</strong><br><a href="' . htmlspecialchars($resetLink) . '" target="_blank">' . htmlspecialchars($resetLink) . '</a>';
            echo '</div>';
        }
    }

    /**
     * Afficher et traiter la réinitialisation du mot de passe
     */
    public function showResetPasswordForm(Request $request = null) {
        $csrfToken = Security::generateCsrfToken();
        $error = null;
        $success = null;
        $uid = $_GET['uid'] ?? '';
        $token = $_GET['token'] ?? '';

        // Si POST, traiter la soumission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $csrfTokenPost = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfTokenPost)) {
                $error = 'Erreur de sécurité. Veuillez réessayer.';
            } else {
                $uid = $_POST['uid'] ?? '';
                $token = $_POST['token'] ?? '';
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';
                if (empty($newPassword) || empty($confirmPassword)) {
                    $error = 'Veuillez remplir tous les champs.';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = 'Les mots de passe ne correspondent pas.';
                } elseif (strlen($newPassword) < 6) {
                    $error = 'Le mot de passe doit contenir au moins 6 caractères.';
                } else {
                    $loginModel = new \App\Models\LoginModel();
                    $record = $loginModel->findResetToken((int)$uid);
                    $calcHash = hash_hmac('sha256', $token, $_ENV['APP_KEY'] ?? 'default-secret-key');
                    if (!$record) {
                        $error = 'Lien de réinitialisation invalide ou expiré.';
                    } else {
                        $expired = strtotime($record['expires_at']) < time();
                        $used = !empty($record['used_at']);
                        if ($expired || $used || $record['token_hash'] !== $calcHash) {
                            $error = 'Lien de réinitialisation invalide ou expiré.';
                        } else {
                            $loginModel->updatePassword($uid, $newPassword);
                            $loginModel->markResetTokenUsedById((int)$record['id']);
                            $success = 'Votre mot de passe a été réinitialisé avec succès.';
                        }
                    }
                }
            }
        }
        $this->renderModernAuth('auth/reset_password_modern', [
            'csrf_token' => $csrfToken,
            'error' => $error,
            'success' => $success
        ], 'Réinitialisation du mot de passe');
    }

    // --- Social Authentication ---

    public function googleRedirect(Request $request = null) {
        error_log('Google Auth: Redirect function started');
        $clientId = $_ENV['GOOGLE_CLIENT_ID'] ?? '';
        $redirectUri = $_ENV['GOOGLE_REDIRECT_URI'] ?? '';
        
        error_log('Google Auth: Client ID: ' . ($clientId ? 'SET' : 'NOT SET'));
        error_log('Google Auth: Redirect URI: ' . $redirectUri);
        
        if (empty($clientId) || $clientId === 'your_google_client_id') {
             error_log('Google Auth: Missing or default Google Client ID');
             die('Veuillez configurer GOOGLE_CLIENT_ID dans le fichier .env');
        }

        // Générer un state pour la sécurité
        $state = bin2hex(random_bytes(32));
        $_SESSION['oauth_state'] = $state;
        
        error_log('Google Auth: Generated state: ' . $state);

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'email profile openid',
            'access_type' => 'online',
            'prompt' => 'select_account',
            'state' => $state
        ];
        
        $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
        error_log('Google Auth: Redirecting to: ' . $url);
        $this->redirect($url);
    }

    public function googleCallback(Request $request = null) {
        error_log('Google Auth: Callback function started');
        error_log('Google Auth: REQUEST_URI: ' . ($_SERVER['REQUEST_URI'] ?? 'NOT SET'));
        error_log('Google Auth: GET parameters: ' . print_r($_GET, true));
        
        $code = $_GET['code'] ?? '';
        if (empty($code)) {
            error_log('Google Auth: No code provided in callback');
            $this->redirect('/login');
            return;
        }
        
        error_log('Google Auth: Code received: ' . substr($code, 0, 10) . '...');

        $clientId = $_ENV['GOOGLE_CLIENT_ID'] ?? '';
        $clientSecret = $_ENV['GOOGLE_CLIENT_SECRET'] ?? '';
        $redirectUri = $_ENV['GOOGLE_REDIRECT_URI'] ?? '';
        
        error_log('Google Auth: Client ID: ' . ($clientId ? 'SET' : 'NOT SET'));
        error_log('Google Auth: Redirect URI: ' . $redirectUri);

        // Exchange code for token
        $tokenUrl = 'https://oauth2.googleapis.com/token';
        $postData = [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code'
        ];

        $response = $this->httpPost($tokenUrl, $postData);
        $data = json_decode($response, true);
        
        if (empty($data['id_token'])) {
             error_log('Google Auth Error: ' . ($data['error_description'] ?? 'Unknown error'));
             error_log('Google Auth: Full response data: ' . print_r($data, true));
             $this->renderModernAuth('auth/login_modern', ['error' => 'Erreur lors de la connexion Google.'], 'Connexion - HospiNet');
             return;
        }

        // Verify ID token (simple verification: call tokeninfo)
        $tokenInfoUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . $data['id_token'];
        $tokenInfoResponse = file_get_contents($tokenInfoUrl);
        $tokenInfo = json_decode($tokenInfoResponse, true);
        
        error_log('Google Auth: Token info email: ' . ($tokenInfo['email'] ?? 'NO EMAIL'));

        if (empty($tokenInfo['email'])) {
             $this->renderModernAuth('auth/login_modern', ['error' => 'Impossible de récupérer l\'email Google.'], 'Connexion - HospiNet');
             return;
        }

        // Also check aud matches client_id
        if (($tokenInfo['aud'] ?? '') !== $clientId) {
            $this->renderModernAuth('auth/login_modern', ['error' => 'Token Google invalide (aud mismatch).'], 'Connexion - HospiNet');
            return;
        }

        $firstName = '';
        $lastName = '';
        if (!empty($data['access_token'])) {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => 'Authorization: Bearer ' . $data['access_token']
                ]
            ]);
            $userinfoJson = @file_get_contents('https://www.googleapis.com/oauth2/v3/userinfo', false, $ctx);
            if ($userinfoJson !== false) {
                $userinfo = json_decode($userinfoJson, true);
                $firstName = $userinfo['given_name'] ?? '';
                $lastName = $userinfo['family_name'] ?? '';
            }
        }
        if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
        $_SESSION['social_prefill'] = [
            'email' => $tokenInfo['email'],
            'first_name' => $firstName,
            'last_name' => $lastName,
            'provider' => 'Google'
        ];

        error_log('Google Auth: Calling loginSocialUser with email: ' . $tokenInfo['email']);
        error_log('Google Auth: First name from Google: ' . $firstName);
        error_log('Google Auth: Last name from Google: ' . $lastName);
        
        $this->loginSocialUser($tokenInfo['email'], 'Google');
    }

    public function appleRedirect(Request $request = null) {
        error_log('Apple Auth: Redirect function started');
        $clientId = $_ENV['APPLE_CLIENT_ID'] ?? '';
        $redirectUri = $_ENV['APPLE_REDIRECT_URI'] ?? '';
        
        error_log('Apple Auth: Client ID: ' . ($clientId ? 'SET' : 'NOT SET'));
        error_log('Apple Auth: Redirect URI: ' . $redirectUri);
        
        if (empty($clientId) || $clientId === 'your_apple_client_id') {
             error_log('Apple Auth: Missing or default Apple Client ID');
             die('Veuillez configurer APPLE_CLIENT_ID dans le fichier .env');
        }

        // Générer un state pour la sécurité
        $state = bin2hex(random_bytes(32));
        $_SESSION['oauth_state'] = $state;
        
        error_log('Apple Auth: Generated state: ' . $state);

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code id_token',
            'scope' => 'name email',
            'response_mode' => 'form_post',
            'state' => $state
        ];
        
        $url = 'https://appleid.apple.com/auth/authorize?' . http_build_query($params);
        error_log('Apple Auth: Redirecting to: ' . $url);
        $this->redirect($url);
    }

    public function appleCallback(Request $request = null) {
        error_log('Apple Auth: Callback function started');
        error_log('Apple Auth: POST parameters: ' . print_r($_POST, true));
            
        // Apple sends data via POST
        $idToken = $_POST['id_token'] ?? '';
        $state = $_POST['state'] ?? '';
            
        error_log('Apple Auth: ID Token received: ' . (empty($idToken) ? 'EMPTY' : 'SET'));
        error_log('Apple Auth: State received: ' . $state);
        error_log('Apple Auth: Session state: ' . ($_SESSION['oauth_state'] ?? 'NOT SET'));
            
        // Vérifier le state pour la sécurité
        if (empty($state) || !isset($_SESSION['oauth_state']) || $state !== $_SESSION['oauth_state']) {
            error_log('Apple Auth: State validation failed');
            error_log('Apple Auth: Expected: ' . ($_SESSION['oauth_state'] ?? 'NULL') . ', Got: ' . $state);
            $this->renderModernAuth('auth/login_modern', ['error' => 'État OAuth invalide.'], 'Connexion - HospiNet');
            return;
        }
            
        // Supprimer le state de la session après vérification
        unset($_SESSION['oauth_state']);
            
        if (empty($idToken)) {
            // Check if there is an error
            if (isset($_POST['error'])) {
                 error_log('Apple Auth: Error from Apple: ' . $_POST['error']);
                 $this->renderModernAuth('auth/login_modern', ['error' => 'Apple Auth Error: ' . $_POST['error']], 'Connexion - HospiNet');
                 return;
            }
            error_log('Apple Auth: No ID token provided');
            $this->redirect('/login');
            return;
        }
    
        // Decode JWT to get email
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            error_log('Apple Auth: Invalid JWT format');
            $this->renderModernAuth('auth/login_modern', ['error' => 'Token Apple invalide.'], 'Connexion - HospiNet');
            return;
        }
            
        $base64Url = $parts[1];
        $base64 = strtr($base64Url, '-_', '+/');
        $jsonPayload = base64_decode(str_pad($base64, strlen($base64) % 4, '=', STR_PAD_RIGHT));
        $payload = json_decode($jsonPayload, true);
            
        error_log('Apple Auth: Decoded payload: ' . print_r($payload, true));
            
        if (empty($payload['email'])) {
             error_log('Apple Auth: No email in payload');
             $this->renderModernAuth('auth/login_modern', ['error' => 'Impossible de récupérer l\'email Apple.'], 'Connexion - HospiNet');
             return;
        }
    
        // Vérifier également que le client_id correspond
        if (empty($payload['aud']) || $payload['aud'] !== ($_ENV['APPLE_CLIENT_ID'] ?? '')) {
            error_log('Apple Auth: Audience validation failed');
            error_log('Apple Auth: Expected audience: ' . ($_ENV['APPLE_CLIENT_ID'] ?? 'NOT SET') . ', Got: ' . ($payload['aud'] ?? 'NOT SET'));
            $this->renderModernAuth('auth/login_modern', ['error' => 'Token Apple invalide (audience incorrecte).'], 'Connexion - HospiNet');
            return;
        }
    
        error_log('Apple Auth: Calling loginSocialUser with email: ' . $payload['email']);
            
        $this->loginSocialUser($payload['email'], 'Apple');
    }

    private function loginSocialUser($email, $provider) {
        error_log('Social Auth: loginSocialUser function started with email: ' . $email);
        error_log('Social Auth: Provider: ' . $provider);
        
        try {
            error_log('Social Auth: Creating LoginModel instance');
            $loginModel = new LoginModel();
            error_log('Social Auth: Calling findByEmail with: ' . $email);
            $user = $loginModel->findByEmail($email);
            
            if ($user) {
                error_log('Social Auth: User found in database, checking status');
                if ($user['statut'] !== 'Actif') {
                     error_log('Social Auth: User account is inactive');
                     $this->renderModernAuth('auth/login_modern', ['error' => 'Votre compte est inactif.'], 'Connexion - HospiNet');
                     return;
                }
    
                error_log('Social Auth: Regenerating session ID');
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => $user['id_login'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'id_etablissement' => $user['id_etablissement'] ?? null,
                    'login_time' => time(),
                    'ip' => Security::getClientIp(),
                    'provider' => $provider
                ];
                
                Security::logAuthAttempt($email, true, "Successful login via $provider");
                error_log('Social Auth: User authenticated successfully, redirecting to /dashboard');
                $this->redirect('/dashboard');
            } else {
                 error_log('Social Auth: No user found with email: ' . $email . ', creating new account');
                 
                 // Vérifier si l'email existe déjà dans la base de données pour éviter les erreurs de contrainte
                 error_log('Social Auth: Checking if email exists in database');
                 if ($loginModel->emailExists($email)) {
                     error_log('Social Auth: Email already exists in database: ' . $email);
                     $this->renderModernAuth('auth/login_modern', ['error' => 'Un compte existe déjà avec cette adresse email. Veuillez vous connecter.'], 'Connexion - HospiNet');
                     return;
                 }
                 
                 // Extraire le prénom et nom du tableau de session social_prefill s'ils existent
                 error_log('Social Auth: Extracting names from social_prefill');
                 $firstName = $_SESSION['social_prefill']['first_name'] ?? '';
                 $lastName = $_SESSION['social_prefill']['last_name'] ?? '';
                 
                 error_log('Social Auth: First name from session: ' . $firstName);
                 error_log('Social Auth: Last name from session: ' . $lastName);
                 
                 // Si les noms ne sont pas disponibles, extraire du nom d'utilisateur
                 if (empty($firstName) && empty($lastName)) {
                     error_log('Social Auth: Names not available in session, extracting from email');
                     $nameParts = explode('@', $email);
                     $username = $nameParts[0];
                     $nameParts = explode('.', $username);
                     if (count($nameParts) >= 2) {
                         $firstName = ucfirst(strtolower($nameParts[0]));
                         $lastName = ucfirst(strtolower($nameParts[1]));
                     } else {
                         $firstName = ucfirst(strtolower($username));
                         $lastName = 'Utilisateur';
                     }
                 }
                 
                 // Générer un nom d'utilisateur unique
                 error_log('Social Auth: Generating unique username');
                 $username = strtolower(explode('@', $email)[0]);
                 $baseUsername = $username;
                 $counter = 1;
                 
                 while ($loginModel->usernameExists($username)) {
                     error_log('Social Auth: Username exists, trying next: ' . $username . $counter);
                     $username = $baseUsername . $counter;
                     $counter++;
                 }
                 
                 // Générer un mot de passe aléatoire pour le compte social
                 error_log('Social Auth: Generating random password');
                 $password = bin2hex(random_bytes(16)); // Mot de passe aléatoire pour les comptes sociaux
                 $passwordHash = Security::hashPassword($password);
                 
                 error_log('Social Auth: Calling createPatientLogin with email: ' . $email . ', username: ' . $username . ', firstName: ' . $firstName . ', lastName: ' . $lastName);
                 
                 // Créer le compte utilisateur
                 $newUserId = $loginModel->createPatientLogin(
                     $username,
                     $passwordHash,
                     $email,
                     $lastName,
                     $firstName,
                     '', // Téléphone
                     '' // Date de naissance
                 );
                 
                 if ($newUserId) {
                     error_log('Social Auth: User created successfully with ID: ' . $newUserId);
                     // Connecter automatiquement l'utilisateur nouvellement créé
                     error_log('Social Auth: Regenerating session ID after user creation');
                     session_regenerate_id(true);
                     $_SESSION['user'] = [
                         'id' => $newUserId,
                         'username' => $username,
                         'email' => $email,
                         'role' => 'patient',
                         'login_time' => time(),
                         'ip' => Security::getClientIp(),
                         'provider' => $provider
                     ];
                     
                     Security::logAuthAttempt($email, true, "Successful registration and login via $provider");
                     error_log('Social Auth: New user created and authenticated successfully, redirecting to /dashboard');
                     $this->redirect('/dashboard');
                 } else {
                     error_log('Social Auth: Failed to create new user account');
                     error_log('Social Auth: Username: ' . $username . ', Email: ' . $email . ', FirstName: ' . $firstName . ', LastName: ' . $lastName);
                     
                     // Vérifier si l'utilisateur existe déjà
                     $existingUser = $loginModel->findByEmail($email);
                     if ($existingUser) {
                         error_log('Social Auth: User already exists with email: ' . $email);
                         $this->renderModernAuth('auth/login_modern', ['error' => 'Un compte existe déjà avec cette adresse email. Veuillez vous connecter.'], 'Connexion - HospiNet');
                     } else {
                         $this->renderModernAuth('auth/login_modern', ['error' => 'Erreur lors de la création du compte. Veuillez réessayer.'], 'Connexion - HospiNet');
                     }
                     return;
                 }
            }
        } catch (\Exception $e) {
            error_log('Social Auth: Exception dans loginSocialUser: ' . $e->getMessage());
            error_log('Social Auth: Trace complète: ' . $e->getTraceAsString());
            $this->renderModernAuth('auth/login_modern', ['error' => 'Erreur lors de l\'authentification. Veuillez réessayer.'], 'Connexion - HospiNet');
            return;
        }
    }

    private function httpPost($url, $data) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }

    /**
     * Afficher le formulaire de changement de mot de passe obligatoire (première connexion)
     */
    public function showChangeFirstPasswordForm(Request $request = null): void {
        // Vérifier que l'utilisateur est connecté
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier que c'est bien une première connexion
        if (!isset($_SESSION['first_login']) || $_SESSION['first_login'] !== true) {
            $this->redirect('/dashboard');
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        // Afficher le formulaire
        $this->renderModernAuth('auth/change_password_first', [
            'csrf_token' => $csrfToken
        ], 'Changement de mot de passe - HospiNet');
    }

    /**
     * Traiter le changement de mot de passe obligatoire (première connexion)
     */
    public function changeFirstPassword(Request $request = null): void {
        // Vérifier que l'utilisateur est connecté
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier que c'est bien une première connexion
        if (!isset($_SESSION['first_login']) || $_SESSION['first_login'] !== true) {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $this->renderModernAuth('auth/change_password_first', [
                    'error' => 'Erreur de sécurité. Veuillez réessayer.',
                    'csrf_token' => Security::generateCsrfToken()
                ], 'Changement de mot de passe - HospiNet');
                return;
            }

            // Récupérer les données
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            // Validation
            $errors = [];
            
            if (empty($currentPassword)) {
                $errors[] = 'Le mot de passe actuel est requis.';
            }
            
            if (empty($newPassword)) {
                $errors[] = 'Le nouveau mot de passe est requis.';
            } elseif (strlen($newPassword) < 8) {
                $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            } elseif (!preg_match('/[A-Z]/', $newPassword)) {
                $errors[] = 'Le mot de passe doit contenir au moins une lettre majuscule.';
            } elseif (!preg_match('/[a-z]/', $newPassword)) {
                $errors[] = 'Le mot de passe doit contenir au moins une lettre minuscule.';
            } elseif (!preg_match('/[0-9]/', $newPassword)) {
                $errors[] = 'Le mot de passe doit contenir au moins un chiffre.';
            } elseif (!preg_match('/[!@#$%^&*]/', $newPassword)) {
                $errors[] = 'Le mot de passe doit contenir au moins un caractère spécial (!@#$%^&*).';
            }
            
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'Les nouveaux mots de passe ne correspondent pas.';
            }
            
            if ($currentPassword === $newPassword) {
                $errors[] = 'Le nouveau mot de passe doit être différent de l\'ancien.';
            }

            if (!empty($errors)) {
                $this->renderModernAuth('auth/change_password_first', [
                    'error' => implode(' ', $errors),
                    'csrf_token' => Security::generateCsrfToken()
                ], 'Changement de mot de passe - HospiNet');
                return;
            }

            try {
                // Vérifier le mot de passe actuel
                $loginModel = new LoginModel();
                $user = $loginModel->findById($_SESSION['user']['id']);

                if (!$user || !Security::verifyPassword($currentPassword, $user['password_hash'])) {
                    $this->renderModernAuth('auth/change_password_first', [
                        'error' => 'Le mot de passe actuel est incorrect.',
                        'csrf_token' => Security::generateCsrfToken()
                    ], 'Changement de mot de passe - HospiNet');
                    return;
                }

                // Mettre à jour le mot de passe et le flag premier_connexion
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("
                    UPDATE login 
                    SET password_hash = :password_hash, 
                        premier_connexion = FALSE,
                        date_modification = NOW()
                    WHERE id_login = :id_login
                ");
                
                $passwordHash = Security::hashPassword($newPassword);
                $success = $stmt->execute([
                    'password_hash' => $passwordHash,
                    'id_login' => $_SESSION['user']['id']
                ]);

                if ($success) {
                    // Supprimer le flag de première connexion de la session
                    unset($_SESSION['first_login']);
                    
                    // Message de succès
                    $_SESSION['success_message'] = 'Votre mot de passe a été changé avec succès. Bienvenue sur HospiNet !';
                    
                    // Rediriger selon le rôle de l'utilisateur
                    $userRole = strtolower($_SESSION['user']['role'] ?? 'patient');
                    
                    if ($userRole === 'patient') {
                        // Les patients vont vers leurs dossiers
                        $this->redirect('/my-records');
                    } else {
                        // Les autres utilisateurs (Admin, Médecin, Infirmier, etc.) vont au dashboard
                        $this->redirect('/dashboard');
                    }
                } else {
                    throw new \Exception('Erreur lors de la mise à jour du mot de passe.');
                }
            } catch (\Exception $e) {
                error_log("Erreur lors du changement de mot de passe: " . $e->getMessage());
                $this->renderModernAuth('auth/change_password_first', [
                    'error' => 'Erreur lors du changement de mot de passe. Veuillez réessayer.',
                    'csrf_token' => Security::generateCsrfToken()
                ], 'Changement de mot de passe - HospiNet');
            }
        } else {
            $this->showChangeFirstPasswordForm($request);
        }
    }
}
