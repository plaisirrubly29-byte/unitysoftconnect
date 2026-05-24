<?php
require_once '../includes/db.php';
require_once 'oauth_config.php';

session_start();

if (isset($_GET['code'])) {
    $code = $_GET['code'];

    // 1. Échanger le code contre un token d'accès
    $token_url = 'https://oauth2.googleapis.com/token';
    $post_data = [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URL,
        'grant_type' => 'authorization_code'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Désactiver la vérification SSL pour le dev local si nécessaire (à éviter en prod)
    // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code != 200) {
        die('Erreur lors de la récupération du token Google. Réponse: ' . $response);
    }

    $token_data = json_decode($response, true);
    if (!isset($token_data['access_token'])) {
        die('Token d\'accès manquant.');
    }

    $access_token = $token_data['access_token'];

    // 2. Récupérer les informations de l'utilisateur
    $user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $user_info_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $user_info = json_decode($response, true);

    if (isset($user_info['email'])) {
        $email = $user_info['email'];
        $google_id = $user_info['id'];
        $name = $user_info['name'];
        $picture = isset($user_info['picture']) ? $user_info['picture'] : '';

        // 3. Vérifier si l'utilisateur existe déjà
        $stmt = $pdo->prepare("SELECT *, is_admin FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Utilisateur existant : mettre à jour les infos Google si nécessaire
            if (empty($user['oauth_uid'])) {
                $update = $pdo->prepare("UPDATE users SET oauth_provider = 'google', oauth_uid = ?, avatar = ? WHERE id = ?");
                $update->execute([$google_id, $picture, $user['id']]);
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['avatar'] = $user['avatar'] ?? $picture;
            $_SESSION['is_admin'] = $user['is_admin'];
        } else {
            // Nouvel utilisateur : créer le compte
            $insert = $pdo->prepare("INSERT INTO users (first_name, last_name, email, oauth_provider, oauth_uid, avatar, is_admin) VALUES (?, ?, ?, 'google', ?, ?, 0)");
            // Diviser le nom en prénom et nom
            $name_parts = explode(' ', $name, 2);
            $first_name = $name_parts[0];
            $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
            $insert->execute([$first_name, $last_name, $email, $google_id, $picture]);
            
            $_SESSION['user_id'] = $pdo->lastInsertId();
            // S'assurer que le nom d'utilisateur n'est pas vide
            $_SESSION['username'] = trim($first_name . ' ' . $last_name) ?: 'Utilisateur';
            // Utiliser les 5 premières lettres du prénom + 3 chiffres aléatoires
            $short_first_name = substr(trim($first_name), 0, 5);
            $_SESSION['first_name'] = $short_first_name . rand(100, 999);
            $_SESSION['avatar'] = $picture;
            $_SESSION['is_admin'] = 0; // Par défaut, les nouveaux utilisateurs ne sont pas admins
        }

        // Rediriger vers le dashboard admin si l'utilisateur est admin
        if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) {
            header('Location: ../admin/dashboard.php');
            exit;
        }

        // Rediriger vers la page d'inscription au cours si un cours spécifique était demandé
        if (isset($_SESSION['redirect_course_id'])) {
            $redirect_course_id = $_SESSION['redirect_course_id'];
            unset($_SESSION['redirect_course_id']);
            header('Location: ../pages/course_enrollment.php?course_id=' . $redirect_course_id);
        } else {
            // Rediriger vers la page d'accueil ou dashboard
            header('Location: ../index.php');
        }
        exit;
    } else {
        die('Impossible de récupérer les informations utilisateur.');
    }
} else {
    header('Location: ../index.php');
    exit;
}
