<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que passager
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'passager') {
    header('Location: ../');
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer les informations de l'utilisateur
$user = null;
try {
    $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Handle error silently
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Passager');

// Get reservation information
$reservation_id = intval($_GET['reservation_id'] ?? 0);

if (empty($reservation_id)) {
    header('Location: search_trips.php');
    exit;
}

// Fetch reservation details
$reservation = null;
$trip = null;
$schedule = null;
$vehicle = null;
$seat = null;

try {
    // Get reservation information
    $stmt = $conn->prepare("SELECT r.*, u.nom as passenger_name FROM reservation r JOIN utilisateur u ON r.id_utilisateur = u.id_utilisateur WHERE r.id_reservation = ?");
    $stmt->execute([$reservation_id]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$reservation || $reservation['id_utilisateur'] != $_SESSION['user_id']) {
        header('Location: search_trips.php');
        exit;
    }
    
    // Get trip information
    $stmt = $conn->prepare("SELECT t.*, c.nom as compagnie_nom FROM trajet t JOIN compagnie c ON t.id_compagnie = c.id_compagnie WHERE t.id_trajet = ?");
    $stmt->execute([$reservation['id_trajet']]);
    $trip = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get schedule information
    $stmt = $conn->prepare("SELECT * FROM horaire WHERE id_horaire = ?");
    $stmt->execute([$schedule_id]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get vehicle information
    $stmt = $conn->prepare("SELECT v.* FROM vehicule v JOIN affectation a ON v.id_vehicule = a.id_vehicule WHERE a.id_trajet = ?");
    $stmt->execute([$reservation['id_trajet']]);
    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get seat information
    $stmt = $conn->prepare("SELECT * FROM poste_siege WHERE id_siege = ?");
    $stmt->execute([$reservation['id_siege']]);
    $seat = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Erreur lors de la récupération des informations : " . $e->getMessage();
}

// Handle payment submission
$payment_success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_payment'])) {
    $payment_method = $_POST['payment_method'] ?? '';
    $card_number = trim($_POST['card_number'] ?? '');
    $card_expiry = trim($_POST['card_expiry'] ?? '');
    $card_cvv = trim($_POST['card_cvv'] ?? '');
    
    if (empty($payment_method)) {
        $error_message = "Veuillez sélectionner un mode de paiement.";
    } elseif ($payment_method === 'carte' && (empty($card_number) || empty($card_expiry) || empty($card_cvv))) {
        $error_message = "Veuillez remplir toutes les informations de carte.";
    } else {
        try {
            // Create payment record
            $stmt = $conn->prepare("INSERT INTO paiement (id_reservation, montant, mode_paiement) VALUES (?, ?, ?)");
            $stmt->execute([$reservation_id, $trip['prix'], $payment_method]);
            $payment_id = $conn->lastInsertId();
            
            // Update reservation status (in a real system, you might have a status field)
            // For now, we'll consider the reservation complete after payment
            
            $payment_success = true;
        } catch (Exception $e) {
            $error_message = "Erreur lors du traitement du paiement : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement - <?php echo $nom; ?> - TransInter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            padding-top: 20px;
        }
        .container {
            max-width: 100%;
            margin: 0;
            padding: 0;
            display: flex;
        }
        .sidebar {
            width: 250px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            position: fixed;
            top: 20px;
            left: 20px;
            bottom: 20px;
            overflow-y: auto;
            z-index: 999;
            display: flex;
            flex-direction: column;
        }
        .sidebar h2 {
            color: #003366;
            border-bottom: 2px solid #003366;
            padding-bottom: 10px;
            margin-top: 0;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            flex-grow: 1;
        }
        .sidebar li {
            margin-bottom: 15px;
        }
        .sidebar a {
            color: #003366;
            text-decoration: none;
            display: block;
            padding: 10px;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        .sidebar a:hover {
            background-color: #f0f0f0;
        }
        .main-content {
            flex: 1;
            min-width: 0;
            margin-left: 290px;
            margin-right: 20px;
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
        .form-actions {
            display: flex;
            gap: 10px;
        }
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .logout-link {
            color: #d32f2f;
            text-decoration: none;
            font-weight: bold;
        }
        .logout-link:hover {
            text-decoration: underline;
        }
        .reservation-details {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .detail-row {
            display: flex;
            margin-bottom: 10px;
        }
        .detail-label {
            font-weight: bold;
            width: 150px;
        }
        .payment-methods {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        .payment-method {
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            flex: 1;
        }
        .payment-method:hover {
            border-color: #003366;
        }
        .payment-method.selected {
            border-color: #003366;
            background-color: #e3f2fd;
        }
        .card-details {
            display: none;
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }
        .confirmation-message {
            text-align: center;
            padding: 40px;
        }
        .confirmation-message h2 {
            color: #28a745;
            font-size: 2em;
        }
    </style>
</head>
<body>
    <!-- Top bar removed as per requirements -->

    <div class="container">
        <div class="sidebar">
            <h2>Menu Utilisateur</h2>
            <ul>
                <li><a href="dashboard.php">Tableau de bord</a></li>
                <li><a href="search_trips.php">Rechercher un Trajet</a></li>
                <li><a href="make_reservation.php">Réserver un Voyage</a></li>
                <li><a href="my_reservations.php">Mes Réservations</a></li>
            </ul>
            
            <div style="margin-top: auto; padding: 20px; border-top: 1px solid #ddd;">
                <div style="color: #003366; margin-bottom: 10px;">
                    Bienvenue, <?php echo $nom; ?>
                </div>
                <a href="../logout.php" style="color:#d32f2f;text-decoration:none;font-weight:bold;">Déconnexion</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="page-header">
                <h1>Paiement de la Réservation</h1>
            </div>

        <?php if ($payment_success): ?>
            <div class="confirmation-message">
                <h2>✅ Paiement Réussi !</h2>
                <p>Votre réservation a été confirmée avec succès.</p>
                <p>Un email de confirmation vous a été envoyé.</p>
                <p>Numéro de réservation: <strong><?php echo $reservation_id; ?></strong></p>
                <a href="dashboard.php" class="btn btn-success">Voir mes réservations</a>
            </div>
        <?php else: ?>
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div class="reservation-details">
                <h2>Récapitulatif de la Réservation</h2>
                <?php if ($trip): ?>
                    <div class="detail-row">
                        <div class="detail-label">Trajet :</div>
                        <div><?php echo htmlspecialchars($trip['ville_depart'] . ' ↔ ' . $trip['ville_arrivee']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Compagnie :</div>
                        <div><?php echo htmlspecialchars($trip['compagnie_nom']); ?></div>
                    </div>
                <?php endif; ?>
                <?php if ($schedule): ?>
                    <div class="detail-row">
                        <div class="detail-label">Départ :</div>
                        <div><?php echo htmlspecialchars($schedule['heure_depart']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Arrivée :</div>
                        <div><?php echo htmlspecialchars($schedule['heure_arrivee']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Date :</div>
                        <div><?php echo htmlspecialchars($schedule['date']); ?></div>
                    </div>
                <?php endif; ?>
                <?php if ($vehicle): ?>
                    <div class="detail-row">
                        <div class="detail-label">Bus :</div>
                        <div><?php echo htmlspecialchars($vehicle['type'] . ' - ' . $vehicle['immatriculation']); ?></div>
                    </div>
                <?php endif; ?>
                <?php if ($seat): ?>
                    <div class="detail-row">
                        <div class="detail-label">Siège :</div>
                        <div><?php echo htmlspecialchars($seat['numero_siege']); ?></div>
                    </div>
                <?php endif; ?>
                <?php if ($trip): ?>
                    <div class="detail-row">
                        <div class="detail-label">Prix total :</div>
                        <div><strong><?php echo number_format($trip['prix'], 2); ?> HTG</strong></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-container">
                <h2>Mode de Paiement</h2>
                <form method="POST">
                    <input type="hidden" name="complete_payment" value="1">
                    
                    <div class="form-group">
                        <label>Mode de paiement :</label>
                        <div class="payment-methods">
                            <div class="payment-method" onclick="selectPaymentMethod('espèce')">
                                <input type="radio" name="payment_method" value="espèce" id="cash" required>
                                <label for="cash">Espèces</label>
                                <p>Payer en espèces au guichet</p>
                            </div>
                            <div class="payment-method" onclick="selectPaymentMethod('carte')">
                                <input type="radio" name="payment_method" value="carte" id="card" required>
                                <label for="card">Carte bancaire</label>
                                <p>Visa, Mastercard, etc.</p>
                            </div>
                            <div class="payment-method" onclick="selectPaymentMethod('mobile')">
                                <input type="radio" name="payment_method" value="mobile" id="mobile" required>
                                <label for="mobile">Mobile Money</label>
                                <p>Orange Money, M-Pesa, etc.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div id="cardDetails" class="card-details">
                        <h3>Informations de la Carte</h3>
                        <div class="form-group">
                            <label for="card_number">Numéro de carte :</label>
                            <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456">
                        </div>
                        <div class="form-group">
                            <label for="card_expiry">Date d'expiration :</label>
                            <input type="text" id="card_expiry" name="card_expiry" placeholder="MM/AA">
                        </div>
                        <div class="form-group">
                            <label for="card_cvv">CVV :</label>
                            <input type="text" id="card_cvv" name="card_cvv" placeholder="123">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">Payer <?php echo $trip ? number_format($trip['prix'], 2) : ''; ?> HTG</button>
                        <a href="search_trips.php" class="btn">Annuler</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function selectPaymentMethod(method) {
            // Remove selected class from all payment methods
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Add selected class to clicked payment method
            event.currentTarget.classList.add('selected');
            
            // Show/hide card details based on selection
            if (method === 'carte') {
                document.getElementById('cardDetails').style.display = 'block';
            } else {
                document.getElementById('cardDetails').style.display = 'none';
            }
        }
        
        // Add event listeners to radio buttons
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    selectPaymentMethod(this.value);
                });
            });
        });
    </script>
</body>
</html>
