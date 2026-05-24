<?php
require_once __DIR__ . '/app/config/Database.php';

$error_message = '';
$success_message = '';

// Get list of companies for the dropdown
$companies = [];
try {
    $conn = getPDO();
    $stmt = $conn->query("SELECT id_compagnie, nom FROM compagnie ORDER BY nom");
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // If we can't fetch companies, we'll continue without them
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'] ?? 'passager';
    $company_id = $_POST['company_id'] ?? null;
    
    // Validation
    if (empty($nom)) {
        $error_message = 'Veuillez renseigner votre nom.';
    } elseif (empty($email)) {
        $error_message = 'Veuillez renseigner votre adresse email.';
    } elseif (empty($password)) {
        $error_message = 'Veuillez renseigner un mot de passe.';
    } elseif (empty($confirm_password)) {
        $error_message = 'Veuillez confirmer votre mot de passe.';
    } elseif (strlen($nom) < 2 || strlen($nom) > 50) {
        $error_message = 'Le nom doit contenir entre 2 et 50 caractères.';
    } elseif (strpos($nom, '  ') !== false) {
        $error_message = 'Le nom ne doit pas contenir d\'espaces doubles.';
    } elseif (!preg_match("/^[A-Za-zÀ-ÿ\s-]+$/u", $nom)) {
        // Validate full name format - only allow letters, spaces, hyphens and accented characters
        $error_message = "Caractères non autorisés. Seuls les lettres, espaces et tirets sont autorisés.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Format d\'email invalide.';
    } elseif (strlen($password) < 8) {
        $error_message = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (strpos($password, ' ') !== false) {
        $error_message = 'Le mot de passe ne doit pas contenir d\'espaces.';
    } elseif (!preg_match('/[a-zA-Z]/', $password)) {
        $error_message = 'Le mot de passe doit contenir au moins 1 lettre.';
    } elseif (!preg_match('/\d/', $password)) {
        $error_message = 'Le mot de passe doit contenir au moins 1 chiffre.';
    } elseif (strtolower($password) === strtolower($email)) {
        $error_message = 'Le mot de passe ne doit pas être identique à l\'email.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Les mots de passe ne correspondent pas.';
    } elseif (($role === 'agent' || $role === 'chauffeur') && empty($company_id)) {
        $error_message = 'Veuillez sélectionner une compagnie pour le rôle d\'agent ou de chauffeur.';
    } else {
        try {
            $conn = getPDO();
            
            // Vérifier si l'email existe déjà
            $stmt = $conn->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error_message = 'Cette adresse email est déjà utilisée.';
            } else {
                // Validate company exists if provided
                if ($company_id) {
                    $stmt = $conn->prepare("SELECT id_compagnie FROM compagnie WHERE id_compagnie = ?");
                    $stmt->execute([$company_id]);
                    if (!$stmt->fetch()) {
                        $error_message = 'La compagnie sélectionnée n\'existe pas.';
                    }
                }
                
                if (empty($error_message)) {
                    // Créer le compte utilisateur
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $statut = 1; // Compte actif par défaut
                    
                    // Insert user with company association if provided
                    if ($company_id && ($role === 'agent' || $role === 'chauffeur')) {
                        $stmt = $conn->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, rôle, statut, id_compagnie) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$nom, $email, $hashed_password, $role, $statut, $company_id]);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, rôle, statut) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$nom, $email, $hashed_password, $role, $statut]);
                    }
                    
                    $success_message = 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.';
                }
            }
        } catch (Exception $e) {
            $error_message = 'Une erreur est survenue lors de la création du compte. Veuillez réessayer.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Création de compte - TransInter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        .logo {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo img {
            height: 80px;
        }
        h1 {
            text-align: center;
            color: #003366;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group select {
            height: 40px;
        }
        .btn {
            width: 100%;
            padding: 12px;
            background-color: #FF6B00;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        .btn:hover {
            background-color: #E65100;
        }
        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
        }
        .links {
            text-align: center;
            margin-top: 20px;
        }
        .links a {
            color: #003366;
            text-decoration: none;
            margin: 0 10px;
        }
        .links a:hover {
            text-decoration: underline;
        }
        .password-container {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            user-select: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="TransInter Logo">
        </div>
        <h1>Création de compte</h1>
        
        <?php if ($error_message): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="success-message">
                <?php echo htmlspecialchars($success_message); ?>
                <p><a href="/">Cliquez ici pour vous connecter</a></p>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label for="nom">Nom complet *</label>
                    <input type="text" id="nom" name="nom" required placeholder="Entrez votre nom complet" value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Adresse email *</label>
                    <input type="email" id="email" name="email" required placeholder="exemple@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe *</label>
                    <input type="password" id="password" name="password" required placeholder="Au moins 8 caractères">
                    <small style="color: #666; display: block; margin-top: 5px;">
                        Le mot de passe doit contenir au moins 8 caractères, dont une majuscule, une minuscule, un chiffre et un caractère spécial.
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <div class="form-group">
                    <label for="role">Je suis :</label>
                    <select id="role" name="role">
                        <option value="passager" <?php echo (($_POST['role'] ?? '') === 'passager') ? 'selected' : ''; ?>>Un passager (voyageur)</option>
                        <option value="agent" <?php echo (($_POST['role'] ?? '') === 'agent') ? 'selected' : ''; ?>>Un agent de compagnie</option>
                        <option value="chauffeur" <?php echo (($_POST['role'] ?? '') === 'chauffeur') ? 'selected' : ''; ?>>Un chauffeur</option>
                    </select>
                </div>
                
                <div class="form-group" id="company_field" style="display: none;">
                    <label for="company_id">Compagnie *</label>
                    <select id="company_id" name="company_id">
                        <option value="">Sélectionnez votre compagnie</option>
                        <?php foreach ($companies as $company): ?>
                            <option value="<?php echo $company['id_compagnie']; ?>" <?php echo (($_POST['company_id'] ?? '') == $company['id_compagnie']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($company['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn">Créer mon compte</button>
            </form>
            
            <div class="features-info">
                <h3>Pourquoi créer un compte ?</h3>
                <ul>
                    <li>📱 Réserver des voyages facilement depuis votre smartphone</li>
                    <li>💺 Choisir votre siège préféré lors de la réservation</li>
                    <li>📊 Suivre l'évolution de vos voyages en temps réel</li>
                    <li>📋 Gérer toutes vos réservations en un seul endroit</li>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="links">
            <a href="/">Connexion</a>
            <a href="browse_trips.php">Parcourir les trajets</a>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role');
    const companyField = document.getElementById('company_field');
    
    roleSelect.addEventListener('change', function() {
        if (this.value === 'agent' || this.value === 'chauffeur') {
            companyField.style.display = 'block';
        } else {
            companyField.style.display = 'none';
        }
    });
});
</script>
</body>
</html>