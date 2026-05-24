<?php
require_once __DIR__ . '/app/config/Database.php';
require_once __DIR__ . '/app/core/EmailNotification.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = trim($_POST['company_name']);
    $contact_person = trim($_POST['contact_person']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validation
    if (empty($company_name)) {
        $error_message = 'Veuillez renseigner le nom de la compagnie.';
    } elseif (empty($contact_person)) {
        $error_message = 'Veuillez renseigner le nom du contact.';
    } elseif (empty($email)) {
        $error_message = 'Veuillez renseigner l\'adresse email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Format d\'email invalide.';
    } elseif (empty($phone)) {
        $error_message = 'Veuillez renseigner le numéro de téléphone.';
    } elseif (empty($address)) {
        $error_message = 'Veuillez renseigner l\'adresse.';
    } else {
        try {
            $conn = getPDO();
            
            // Check if request already exists
            $stmt = $conn->prepare("SELECT id FROM company_registration_requests WHERE email = ? OR company_name = ?");
            $stmt->execute([$email, $company_name]);
            
            if ($stmt->fetch()) {
                $error_message = 'Une demande pour cette compagnie ou cet email existe déjà.';
            } else {
                // Insert the request
                $stmt = $conn->prepare("INSERT INTO company_registration_requests (company_name, contact_person, email, phone, address, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$company_name, $contact_person, $email, $phone, $address]);
                
                $success_message = 'Votre demande a été soumise avec succès. Nous vous contacterons bientôt.';
                
                // Send email notification to admin
                EmailNotification::sendCompanyRegistrationRequestNotification([
                    'company_name' => $company_name,
                    'contact_person' => $contact_person,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address
                ]);
            }
        } catch (Exception $e) {
            $error_message = 'Une erreur est survenue lors de la soumission de votre demande. Veuillez réessayer.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande d'inscription - Compagnie - TransInter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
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
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group textarea {
            height: 100px;
            resize: vertical;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img src="./app/core/Images/logo1.png" alt="TransInter">
        </div>
        
        <h1>Demande d'inscription pour une Compagnie</h1>
        
        <?php if ($error_message): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <?php if (!$success_message): ?>
            <form method="POST">
                <div class="form-group">
                    <label for="company_name">Nom de la Compagnie :</label>
                    <input type="text" id="company_name" name="company_name" required value="<?php echo htmlspecialchars($_POST['company_name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="contact_person">Personne de Contact :</label>
                    <input type="text" id="contact_person" name="contact_person" required value="<?php echo htmlspecialchars($_POST['contact_person'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Adresse Email :</label>
                    <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="phone">Numéro de Téléphone :</label>
                    <input type="text" id="phone" name="phone" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="address">Adresse :</label>
                    <textarea id="address" name="address" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn">Soumettre la Demande</button>
            </form>
        <?php endif; ?>
        
        <div class="links">
            <a href="/Projet_Transport_Interrubain/">Retour à l'accueil</a>
            <a href="/Projet_Transport_Interrubain/login_compagnie.php">Connexion Compagnie</a>
        </div>
    </div>
</body>
</html>