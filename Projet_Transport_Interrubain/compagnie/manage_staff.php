<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que compagnie
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'compagnie') {
    header('Location: ../login_compagnie.php');
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

$conn = getPDO();

$message = '';
$message_type = '';

// Get company ID
$company_id = $_SESSION['company_id'] ?? null;
if (!$company_id) {
    header('Location: dashboard.php');
    exit;
}

// Traitement du formulaire d'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        // Suppression d'un employé
        try {
            $stmt = $conn->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ? AND id_compagnie = ?");
            $stmt->execute([$_POST['delete_id'], $company_id]);
            $message = 'Employé supprimé avec succès.';
            $message_type = 'success';
        } catch (Exception $e) {
            $message = 'Erreur lors de la suppression de l\'employé.';
            $message_type = 'error';
        }
    } else {
        // Ajout ou modification d'un employé
        $nom = trim($_POST['nom']);
        $email = trim($_POST['email']);
        $mot_de_passe = trim($_POST['mot_de_passe']);
        $role = $_POST['role'] ?? 'chauffeur';
        $statut = isset($_POST['statut']) ? 1 : 0;
        $id_utilisateur = !empty($_POST['id_utilisateur']) ? $_POST['id_utilisateur'] : null;
        
        if (empty($nom) || empty($email)) {
            $message = 'Veuillez renseigner tous les champs requis.';
            $message_type = 'error';
        } elseif (strlen($nom) < 2 || strlen($nom) > 50) {
            $message = 'Le nom doit contenir entre 2 et 50 caractères.';
            $message_type = 'error';
        } elseif (strpos($nom, '  ') !== false) {
            $message = 'Le nom ne doit pas contenir d\'espaces doubles.';
            $message_type = 'error';
        } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $nom)) {
            // Validate name format - only allow letters, spaces, hyphens and accented characters
            $message = "Caractères non autorisés. Seuls les lettres, espaces et tirets sont autorisés.";
            $message_type = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Format d\'email invalide.';
            $message_type = 'error';
        } else {
            try {
                if ($id_utilisateur) {
                    // Modification
                    if (!empty($mot_de_passe)) {
                        $hashedPassword = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("UPDATE utilisateur SET nom = ?, email = ?, mot_de_passe = ?, rôle = ?, statut = ? WHERE id_utilisateur = ? AND id_compagnie = ?");
                        $stmt->execute([$nom, $email, $hashedPassword, $role, $statut, $id_utilisateur, $company_id]);
                    } else {
                        $stmt = $conn->prepare("UPDATE utilisateur SET nom = ?, email = ?, rôle = ?, statut = ? WHERE id_utilisateur = ? AND id_compagnie = ?");
                        $stmt->execute([$nom, $email, $role, $statut, $id_utilisateur, $company_id]);
                    }
                    $message = 'Employé modifié avec succès.';
                } else {
                    // Ajout
                    if (empty($mot_de_passe)) {
                        $message = 'Le mot de passe est obligatoire pour un nouvel employé.';
                        $message_type = 'error';
                    } else {
                        // Vérifier si l'email existe déjà
                        $stmt = $conn->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ?");
                        $stmt->execute([$email]);
                        if ($stmt->fetch()) {
                            $message = 'Cet email est déjà utilisé.';
                            $message_type = 'error';
                        } else {
                            $hashedPassword = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                            $stmt = $conn->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, rôle, statut, id_compagnie) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$nom, $email, $hashedPassword, $role, $statut, $company_id]);
                            $message = 'Employé ajouté avec succès.';
                        }
                    }
                }
                $message_type = 'success';
            } catch (Exception $e) {
                $message = 'Erreur lors de l\'enregistrement de l\'employé.';
                $message_type = 'error';
            }
        }
    }
}

// Récupération des employés de la compagnie
$staff = [];
try {
    $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id_compagnie = ? AND rôle IN ('agent', 'chauffeur', 'secrétaire') ORDER BY nom");
    $stmt->execute([$company_id]);
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des employés.';
    $message_type = 'error';
}

// Récupération d'un employé pour modification
$staffToEdit = null;
if (isset($_GET['edit'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ? AND id_compagnie = ?");
        $stmt->execute([$_GET['edit'], $company_id]);
        $staffToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $message = 'Erreur lors de la récupération de l\'employé.';
        $message_type = 'error';
    }
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Compagnie');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion du Personnel - <?php echo $nom; ?> - TransInter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
        }
        .top-bar {
            background-color: #003366;
            color: white;
            height: 80px;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .logo img {
            height: 60px;
        }
        .welcome {
            color: white;
            font-weight: bold;
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .page-header h1 {
            color: #003366;
            margin: 0;
        }
        .btn {
            display: inline-block;
            background: #003366;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover {
            background: #002244;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background: #e0a800;
        }
        .form-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 15px;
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
        .form-group input[type="checkbox"] {
            width: auto;
        }
        .form-actions {
            display: flex;
            gap: 10px;
        }
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .table th {
            background-color: #003366;
            color: white;
            font-weight: bold;
        }
        .table tr:hover {
            background-color: #f5f5f5;
        }
        .actions {
            display: flex;
            gap: 5px;
        }
        .status-active {
            color: #28a745;
            font-weight: bold;
        }
        .status-inactive {
            color: #dc3545;
            font-weight: bold;
        }
        .nav-link {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            margin: 0 5px;
            border-radius: 4px;
        }
        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .nav-link.active {
            background-color: #FF6B00;
        }
        .logout-link {
            color: #d32f2f;
            text-decoration: none;
            font-weight: bold;
        }
        .logout-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="logo">
            <img src="../app/core/Images/logo1.png" alt="TransInter">
        </div>
        <div class="welcome">
            Bienvenue, <?php echo $nom; ?>!
        </div>
        <div>
            <a href="dashboard.php" class="nav-link">Tableau de bord</a>
            <a href="../logout.php" class="logout-link">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1>Gestion du Personnel</h1>
            <a href="dashboard.php" class="btn">← Retour au tableau de bord</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2><?php echo $staffToEdit ? 'Modifier un Employé' : 'Ajouter un Employé'; ?></h2>
            <form method="POST">
                <?php if ($staffToEdit): ?>
                    <input type="hidden" name="id_utilisateur" value="<?php echo htmlspecialchars($staffToEdit['id_utilisateur']); ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="nom">Nom :</label>
                    <input type="text" id="nom" name="nom" value="<?php echo $staffToEdit ? htmlspecialchars($staffToEdit['nom']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email :</label>
                    <input type="email" id="email" name="email" value="<?php echo $staffToEdit ? htmlspecialchars($staffToEdit['email']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="mot_de_passe">
                        <?php echo $staffToEdit ? 'Nouveau mot de passe (laisser vide pour ne pas changer) :' : 'Mot de passe :'; ?>
                    </label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" <?php echo $staffToEdit ? '' : 'required'; ?>>
                </div>
                
                <div class="form-group">
                    <label for="role">Rôle :</label>
                    <select id="role" name="role" required>
                        <option value="agent" <?php echo ($staffToEdit && $staffToEdit['rôle'] === 'agent') ? 'selected' : ''; ?>>Agent</option>
                        <option value="secrétaire" <?php echo ($staffToEdit && $staffToEdit['rôle'] === 'secrétaire') ? 'selected' : ''; ?>>Secrétaire</option>
                        <option value="chauffeur" <?php echo ($staffToEdit && $staffToEdit['rôle'] === 'chauffeur') ? 'selected' : ''; ?>>Chauffeur</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="statut">
                        <input type="checkbox" id="statut" name="statut" value="1" <?php echo ($staffToEdit && $staffToEdit['statut']) ? 'checked' : 'checked'; ?>>
                        Compte actif
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success"><?php echo $staffToEdit ? 'Modifier' : 'Ajouter'; ?></button>
                    <?php if ($staffToEdit): ?>
                        <a href="manage_staff.php" class="btn">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="staff-list">
            <h2>Liste des Employés</h2>
            <?php if (count($staff) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff as $employee): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($employee['id_utilisateur']); ?></td>
                                <td><?php echo htmlspecialchars($employee['nom']); ?></td>
                                <td><?php echo htmlspecialchars($employee['email']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($employee['rôle'])); ?></td>
                                <td>
                                    <span class="<?php echo $employee['statut'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $employee['statut'] ? 'Actif' : 'Inactif'; ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="manage_staff.php?edit=<?php echo $employee['id_utilisateur']; ?>" class="btn btn-warning">Modifier</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet employé ?');">
                                        <input type="hidden" name="delete_id" value="<?php echo $employee['id_utilisateur']; ?>">
                                        <button type="submit" class="btn btn-danger">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucun employé trouvé.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
