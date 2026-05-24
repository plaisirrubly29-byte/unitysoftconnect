<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/certificate_helpers.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer l'ID du certificat depuis l'URL
$certificate_id = isset($_GET['certificate_id']) ? (int)$_GET['certificate_id'] : 0;

if ($certificate_id <= 0) {
    header('Location: user_dashboard.php');
    exit();
}

// Récupérer les détails du certificat
try {
    $stmt = $pdo->prepare("
        SELECT cc.*, c.title as course_title, c.description as course_description, 
               u.first_name, u.last_name, u.email
        FROM course_certificates cc
        JOIN courses c ON cc.course_id = c.id
        JOIN users u ON cc.user_id = u.id
        WHERE cc.id = ? AND cc.user_id = ?
    ");
    $stmt->execute([$certificate_id, $user_id]);
    $certificate = $stmt->fetch();
    
    if (!$certificate) {
        die("Certificat non trouvé.");
    }
} catch (Exception $e) {
    die("Erreur lors de la récupération du certificat : " . $e->getMessage());
}

// Obtenir les informations des signatures
$instructorSignature = getSignatureInfo($pdo, 'instructor');
$ceoSignature = getSignatureInfo($pdo, 'ceo');

$page_title = 'Certificat - ' . $certificate['course_title'];
$path_prefix = '../';
include '../includes/header.php';
?>

<style>
    .certificate-container {
        max-width: 800px;
        margin: 2rem auto;
        padding: 2rem;
        background: linear-gradient(135deg, #f5f7fa 0%, #e4edf9 100%);
        border: 20px solid #d4af37;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        font-family: 'Times New Roman', serif;
        position: relative;
        overflow: hidden;
    }
    
    .certificate-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-image: 
            radial-gradient(circle at 20% 50%, rgba(212, 175, 55, 0.1) 0%, transparent 50%),
            radial-gradient(circle at 80% 50%, rgba(212, 175, 55, 0.1) 0%, transparent 50%);
        pointer-events: none;
    }
    
    .certificate-header {
        text-align: center;
        margin-bottom: 2rem;
        position: relative;
        z-index: 1;
    }
    
    .certificate-title {
        font-size: 2.5rem;
        color: #2c3e50;
        font-weight: bold;
        margin: 0 0 1rem 0;
        text-transform: uppercase;
        letter-spacing: 3px;
    }
    
    .certificate-subtitle {
        font-size: 1.2rem;
        color: #7f8c8d;
        font-weight: normal;
        margin: 0;
    }
    
    .certificate-body {
        text-align: center;
        margin: 2rem 0;
        position: relative;
        z-index: 1;
    }
    
    .certificate-recipient {
        font-size: 1.8rem;
        color: #2c3e50;
        font-weight: bold;
        margin: 1rem 0;
    }
    
    .certificate-course {
        font-size: 1.5rem;
        color: #34495e;
        margin: 1rem 0;
    }
    
    .certificate-details {
        font-size: 1.1rem;
        color: #555;
        margin: 2rem 0;
        line-height: 1.6;
    }
    
    .certificate-signatures {
        display: flex;
        justify-content: space-around;
        margin-top: 3rem;
        padding-top: 2rem;
        border-top: 1px solid #ddd;
        position: relative;
        z-index: 1;
    }
    
    .signature-box {
        text-align: center;
        width: 45%;
    }
    
    .signature-line {
        border-top: 1px solid #333;
        margin: 2rem auto;
        width: 80%;
    }
    
    .signature-name {
        font-weight: bold;
        color: #2c3e50;
    }
    
    .signature-title {
        font-size: 0.9rem;
        color: #7f8c8d;
        margin-top: 0.2rem;
    }
    
    .certificate-code {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 5px;
        margin: 1rem 0;
        font-family: monospace;
        font-size: 1.2rem;
        color: #2c3e50;
        border: 1px solid #dee2e6;
    }
    
    .certificate-date {
        font-style: italic;
        color: #7f8c8d;
        margin-top: 1rem;
    }
    
    .certificate-footer {
        text-align: center;
        margin-top: 2rem;
        color: #7f8c8d;
        font-size: 0.9rem;
        position: relative;
        z-index: 1;
    }
    
    @media print {
        body {
            background: white;
            padding: 0;
            margin: 0;
        }
        
        .certificate-container {
            border: 20px solid #d4af37;
            box-shadow: none;
            margin: 0;
            padding: 2rem;
        }
        
        .btn-print {
            display: none;
        }
    }
</style>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard/user_dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="course_detail.php?course_id=<?php echo $certificate['course_id']; ?>">Cours</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Certificat</li>
                </ol>
            </nav>
            
            <div class="text-center mb-4">
                <button class="btn btn-primary btn-lg btn-print" onclick="window.print()">
                    <i class="fas fa-print me-2"></i>Imprimer le certificat
                </button>
            </div>
            
            <div class="certificate-container">
                <div class="certificate-header">
                    <h1 class="certificate-title">Certificat de réussite</h1>
                    <p class="certificate-subtitle">UnitySoftConnect</p>
                </div>
                
                <div class="certificate-body">
                    <p>Ce certificat est décerné à</p>
                    <div class="certificate-recipient">
                        <?php echo htmlspecialchars($certificate['first_name'] . ' ' . $certificate['last_name']); ?>
                    </div>
                    
                    <p>En reconnaissance de sa réussite dans le cours</p>
                    <div class="certificate-course">
                        <?php echo htmlspecialchars($certificate['course_title']); ?>
                    </div>
                    
                    <?php if (!empty($certificate['course_description'])): ?>
                        <p class="certificate-details">
                            <?php echo htmlspecialchars(substr($certificate['course_description'], 0, 200)); ?><?php echo strlen($certificate['course_description']) > 200 ? '...' : ''; ?>
                        </p>
                    <?php endif; ?>
                    
                    <div class="certificate-details">
                        <p>Terminé le <?php echo date('d/m/Y', strtotime($certificate['completion_date'])); ?></p>
                        <p>Avec un score moyen de <?php echo $certificate['quiz_score']; ?>%</p>
                    </div>
                    
                    <div class="certificate-code">
                        Code du certificat : <?php echo $certificate['certificate_code']; ?>
                    </div>
                    
                    <div class="certificate-signatures">
                        <?php if ($instructorSignature): ?>
                            <div class="signature-box">
                                <div class="signature-line"></div>
                                <div class="signature-name"><?php echo htmlspecialchars($instructorSignature['signature_name']); ?></div>
                                <div class="signature-title"><?php echo htmlspecialchars($instructorSignature['signature_title']); ?></div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($ceoSignature): ?>
                            <div class="signature-box">
                                <div class="signature-line"></div>
                                <div class="signature-name"><?php echo htmlspecialchars($ceoSignature['signature_name']); ?></div>
                                <div class="signature-title"><?php echo htmlspecialchars($ceoSignature['signature_title']); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="certificate-footer">
                    <p>Ce certificat est authentique et vérifiable via le code fourni</p>
                    <p>UnitySoftConnect - <?php echo date('Y'); ?></p>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <button class="btn btn-primary btn-lg btn-print" onclick="window.print()">
                    <i class="fas fa-print me-2"></i>Imprimer le certificat
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>