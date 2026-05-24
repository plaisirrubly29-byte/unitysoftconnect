<?php
$path_prefix = '../';
require_once $path_prefix . 'includes/db.php';
require_once $path_prefix . 'auth/oauth_config.php';

$paypal_env = getenv('PAYPAL_ENV') ?: 'sandbox';
$paypal_client_id = getenv('PAYPAL_CLIENT_ID') ?: (defined('PAYPAL_CLIENT_ID') ? PAYPAL_CLIENT_ID : 'VOTRE_PAYPAL_CLIENT_ID');
$paypal_client_secret = getenv('PAYPAL_CLIENT_SECRET') ?: (defined('PAYPAL_CLIENT_SECRET') ? PAYPAL_CLIENT_SECRET : 'VOTRE_PAYPAL_CLIENT_SECRET');
$paypal_api = $paypal_env === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';

$moncash_env = getenv('MONCASH_ENV') ?: 'sandbox';
$moncash_client_id = getenv('MONCASH_CLIENT_ID') ?: (defined('MONCASH_CLIENT_ID') ? MONCASH_CLIENT_ID : 'VOTRE_MONCASH_CLIENT_ID');
$moncash_client_secret = getenv('MONCASH_CLIENT_SECRET') ?: (defined('MONCASH_CLIENT_SECRET') ? MONCASH_CLIENT_SECRET : 'VOTRE_MONCASH_CLIENT_SECRET');
$moncash_business_key = getenv('MONCASH_BUSINESS_KEY') ?: (defined('MONCASH_BUSINESS_KEY') ? MONCASH_BUSINESS_KEY : null);
$moncash_rest = $moncash_env === 'live' ? 'https://moncashbutton.digicelgroup.com/Api' : 'https://sandbox.moncashbutton.digicelgroup.com/Api';
$moncash_gateway = $moncash_env === 'live' ? 'https://moncashbutton.digicelgroup.com/Moncash-middleware' : 'https://sandbox.moncashbutton.digicelgroup.com/Moncash-middleware';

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
    $stmt = $pdo->prepare("SELECT id, title, category, price_htg, level, image_url, popular, description, instructor, duration, language, certificate, curriculum FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
}

// Vérifier si l'utilisateur est connecté, sinon le rediriger vers la page de connexion
session_start();
if (!$course || !isset($_SESSION['user_id'])) {
    // Stocker l'ID du cours dans la session pour redirection après connexion
    if ($course) {
        $_SESSION['redirect_course_id'] = $course_id;
    }
    header("Location: " . $path_prefix . "auth/login.php");
    exit();
}

$enrolled = false;
$message = '';

$page_title = 'Détails du cours - ' . ($course ? $course['title'] : 'Cours');
include $path_prefix . 'includes/header.php';
?>

<script src="https://www.paypal.com/sdk/js?client-id=<?php echo htmlspecialchars($paypal_client_id); ?>&currency=USD&components=buttons,funding-eligibility&enable-funding=card"></script>
<script src="https://js.stripe.com/v3"></script>

<div class="container py-5 mt-5">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo $path_prefix; ?>index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="<?php echo $path_prefix; ?>pages/courses.php">Cours</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo $course ? htmlspecialchars($course['title']) : 'Détails du cours'; ?></li>
                </ol>
            </nav>
        </div>
    </div>
    
    <?php if (!$course): ?>
        <div class="row">
            <div class="col-12">
                <div class="alert alert-danger">Cours introuvable.</div>
                <a href="<?php echo $path_prefix; ?>pages/courses.php" class="btn btn-primary">Voir les cours</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <!-- Détails du cours -->
            <div class="col-12 col-lg-8 mb-4">
                <div class="card enrollment-card border-0 shadow-sm">
                    <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" referrerpolicy="no-referrer" crossorigin="anonymous" onerror="this.src='/favicon.ico'">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-dark"><?php echo htmlspecialchars($course['category']); ?></span>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($course['level']); ?></span>
                        </div>
                        
                        <h1 class="h3 mb-3"><?php echo htmlspecialchars($course['title']); ?></h1>
                        
                        <div class="course-details mb-4">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <h6 class="text-muted mb-1">Professeur</h6>
                                    <p><?php echo htmlspecialchars($course['instructor']); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6 class="text-muted mb-1">Durée</h6>
                                    <p><?php echo htmlspecialchars($course['duration']); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6 class="text-muted mb-1">Langue</h6>
                                    <p><?php echo htmlspecialchars($course['language']); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6 class="text-muted mb-1">Certificat</h6>
                                    <p><?php echo $course['certificate'] ? 'Inclus' : 'Non inclus'; ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <h5 class="mb-3">Description</h5>
                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                        
                        <div class="mb-3">
                            <a href="course_content.php?course_id=<?php echo (int)$course['id']; ?>" class="btn btn-info">
                                <i class="fas fa-file-alt me-2"></i>Voir le contenu détaillé du cours
                            </a>
                        </div>
                        
                        <h5 class="mt-4 mb-3">Contenu du cours</h5>
                        <div class="course-content">
                            <?php echo $course['curriculum'] ? nl2br(htmlspecialchars($course['curriculum'])) : 'Contenu à venir'; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Formulaire d'inscription -->
            <div class="col-12 col-lg-4">
                <div class="card enrollment-card border-0 shadow-sm sticky-top" style="top: 100px;">
                    <div class="card-body">
                        <h3 class="h5 mb-3">Inscription au cours</h3>
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="h4 text-primary mb-0"><?php echo is_numeric($course['price_htg']) ? number_format($course['price_htg'],0,' ',' ') . ' HTG' : htmlspecialchars($course['price_htg']); ?></div>
                        </div>
                        
                        <?php
                            if ($isEnrolled) {
                                $enrolled = true;
                                $message = $message ?: 'Vous êtes déjà inscrit à ce cours.';
                            }
                        ?>
                        <?php if ($message): ?>
                            <div class="alert <?php echo $enrolled ? 'alert-success' : 'alert-warning'; ?>"><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>
                        
                        <?php if (!$isEnrolled): ?>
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
                        <?php endif; ?>
                        
                        <!-- Bouton d'acceptation pour partager les informations -->
                        <?php if (!$isEnrolled): ?>
                        <div class="mb-3" id="acceptSection">
                            <div class="alert alert-info">
                                <p class="mb-2"><strong>Conditions d'inscription :</strong></p>
                                <ul class="mb-3 small">
                                    <li>En vous inscrivant, vous acceptez de partager vos informations de connexion avec le cours</li>
                                    <li>Vous recevrez un accès immédiat au contenu du cours après paiement</li>
                                    <li>Le cours sera disponible dans votre tableau de bord</li>
                                </ul>
                                <button id="acceptAndProceed" class="btn btn-modern-cta w-100">Accepter et procéder au paiement</button>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Section de paiement (initialement cachée) -->
                        <?php if (!$isEnrolled): ?>
                        <div id="paymentSection" style="display: none;">
                            <h5 class="mb-3">Choisissez votre méthode de paiement</h5>
                            
                            <!-- Tabs de paiement -->
                            <ul class="nav nav-tabs mb-3" id="paymentTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="moncash-tab" data-bs-toggle="tab" data-bs-target="#moncash" type="button" role="tab">MonCash</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="paypal-tab" data-bs-toggle="tab" data-bs-target="#paypal" type="button" role="tab">PayPal</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="stripe-tab" data-bs-toggle="tab" data-bs-target="#stripe" type="button" role="tab">Carte Bancaire</button>
                                </li>
                            </ul>
                            
                            <!-- Contenu des tabs -->
                            <div class="tab-content" id="paymentTabContent">
                                <!-- MonCash Tab -->
                                <div class="tab-pane fade show active" id="moncash" role="tabpanel">
                                    <form id="moncashForm">
                                        <div class="mb-3">
                                            <label for="moncashPhone" class="form-label">Numéro de téléphone MonCash</label>
                                            <input type="tel" class="form-control" id="moncashPhone" placeholder="+509 XX XXX XXX" required>
                                        </div>
                                        <button type="submit" class="btn btn-warning w-100">Payer avec MonCash</button>
                                    </form>
                                </div>
                                
                                <!-- PayPal Tab -->
                                <div class="tab-pane fade" id="paypal" role="tabpanel">
                                    <div id="paypal-button-container"></div>
                                </div>
                                
                                <!-- Stripe Tab -->
                                <div class="tab-pane fade" id="stripe" role="tabpanel">
                                    <form id="stripeForm">
                                        <div class="mb-3">
                                            <label for="cardNumber" class="form-label">Numéro de carte</label>
                                            <input type="text" class="form-control" id="cardNumber" placeholder="1234 5678 9012 3456" required>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="expiryDate" class="form-label">Date d'expiration</label>
                                                <input type="text" class="form-control" id="expiryDate" placeholder="MM/AA" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="cvv" class="form-label">CVV</label>
                                                <input type="text" class="form-control" id="cvv" placeholder="123" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">Payer avec Stripe</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="d-grid gap-2">
                            <a href="<?php echo $path_prefix; ?>dashboard/course_detail.php?course_id=<?php echo (int)$course['id']; ?>" class="btn btn-success">Accéder au cours</a>
                            <a href="<?php echo $path_prefix; ?>dashboard/user_dashboard.php" class="btn btn-outline-primary">Voir mon tableau de bord</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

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
                        return fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'paypal_capture', orderID: orderData.id })
                        }).then(function(res) { return res.json(); })
                        .then(function(json) {
                            if (json && json.ok) { window.location.href = '<?php echo $path_prefix; ?>dashboard.php'; } else { alert('Erreur de confirmation de paiement.'); }
                        });
                    });
                }
            }).render(containerSelector);
        }
        
        if (window.paypal && amountUsd > 0) {
            paypal.Buttons({
                createOrder: function() {
                    return fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'paypal_create', landing: 'LOGIN' })
                    }).then(function(res){ return res.json(); }).then(function(json){ return json.orderID; });
                },
                onApprove: function(data, actions) {
                    return fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'paypal_capture', orderID: data.orderID })
                    }).then(function(res) { return res.json(); })
                    .then(function(json) {
                        if (json && json.ok) { window.location.href = '<?php echo $path_prefix; ?>dashboard.php'; } else { alert('Erreur de confirmation de paiement.'); }
                    });
                }
            }).render('#paypal-button-container');
            
            paypal.Buttons({
                fundingSource: paypal.FUNDING.CARD,
                createOrder: function() {
                    return fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'paypal_create', landing: 'BILLING' })
                    }).then(function(res){ return res.json(); }).then(function(json){ return json.orderID; });
                },
                onApprove: function(data) {
                    return fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'paypal_capture', orderID: data.orderID })
                    }).then(function(res) { return res.json(); })
                    .then(function(json) { if (json && json.ok) { window.location.href = '<?php echo $path_prefix; ?>dashboard.php'; } else { alert('Erreur de confirmation de paiement.'); } });
                }
            }).render('#paypal-card-container');
        }
        
        var pb = document.getElementById('paypalRedirectBtn');
        if (pb) {
            pb.addEventListener('click', function() {
                fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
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
                    fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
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
                            return fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ action: 'stripe_intent_finalize', payment_intent_id: result.paymentIntent.id })
                            }).then(function(res){ return res.json(); })
                            .then(function(json){ if (json && json.ok) { window.location.href = '<?php echo $path_prefix; ?>dashboard.php'; } else { setStripeAlert('Erreur de confirmation.'); } });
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
        
        // Gestion du bouton d'acceptation
        var acceptBtn = document.getElementById('acceptAndProceed');
        if (acceptBtn) {
            acceptBtn.addEventListener('click', function() {
                // Cacher la section d'acceptation et afficher la section de paiement
                document.getElementById('acceptSection').style.display = 'none';
                document.getElementById('paymentSection').style.display = 'block';
            });
        }
        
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
                fetch('<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>', {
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
</body>
</html>
