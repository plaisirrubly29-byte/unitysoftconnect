<?php
session_start();
require_once '../includes/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer l'ID du cours depuis l'URL
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($course_id <= 0) {
    header('Location: user_dashboard.php');
    exit();
}

// Vérifier si l'utilisateur est inscrit à ce cours et a payé
try {
    $stmt = $pdo->prepare("
        SELECT c.*, ce.enrollment_date, ce.payment_status 
        FROM courses c 
        JOIN course_enrollments ce ON c.id = ce.course_id 
        WHERE c.id = ? AND ce.user_id = ? AND ce.payment_status = 'completed'
    ");
    $stmt->execute([$course_id, $user_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        die("Vous n'êtes pas autorisé à accéder à ce cours ou le paiement n'est pas confirmé.");
    }
} catch (Exception $e) {
    die("Erreur lors de la vérification de l'inscription : " . $e->getMessage());
}

// Récupérer les chapitres du cours
try {
    $stmt = $pdo->prepare("
        SELECT * FROM course_chapters 
        WHERE course_id = ? AND is_active = 1
        ORDER BY chapter_number, sort_order
    ");
    $stmt->execute([$course_id]);
    $chapters = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des chapitres du cours : " . $e->getMessage();
    $chapters = [];
}

// Récupérer le contenu de chaque chapitre
$chapterContents = [];
foreach ($chapters as $chapter) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM course_contents 
            WHERE chapter_id = ? 
            ORDER BY sort_order ASC, created_at ASC
        ");
        $stmt->execute([$chapter['id']]);
        $chapterContents[$chapter['id']] = $stmt->fetchAll();
    } catch (Exception $e) {
        $chapterContents[$chapter['id']] = [];
    }
}

// Récupérer les quiz de chaque chapitre
$chapterQuizzes = [];
foreach ($chapters as $chapter) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM course_quizzes 
            WHERE chapter_id = ? AND is_active = 1
            ORDER BY created_at DESC
        ");
        $stmt->execute([$chapter['id']]);
        $chapterQuizzes[$chapter['id']] = $stmt->fetchAll();
    } catch (Exception $e) {
        $chapterQuizzes[$chapter['id']] = [];
    }
}

$page_title = $course['title'] . ' | UnitySoftConnect';
$path_prefix = '../';
include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="user_dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($course['title']); ?></li>
                </ol>
            </nav>
            
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h1><?php echo htmlspecialchars($course['title']); ?></h1>
                            <p class="lead"><?php echo htmlspecialchars($course['description']); ?></p>
                            
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge bg-dark"><?php echo htmlspecialchars($course['category']); ?></span>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($course['level']); ?></span>
                                <?php if (!empty($course['language'])): ?>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($course['language']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($course['duration'])): ?>
                                    <span class="badge bg-warning"><?php echo htmlspecialchars($course['duration']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($course['certificate']) && $course['certificate'] == 1): ?>
                                    <span class="badge bg-success">Certificat inclus</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($course['instructor'])): ?>
                                <p class="mb-1">
                                    <i class="fas fa-user-tie me-2"></i>
                                    <strong>Instructeur :</strong> <?php echo htmlspecialchars($course['instructor']); ?>
                                </p>
                            <?php endif; ?>
                            
                            <p class="mb-1">
                                <i class="fas fa-calendar-alt me-2"></i>
                                <strong>Inscrit le :</strong> <?php echo date('d/m/Y', strtotime($course['enrollment_date'])); ?>
                            </p>
                            
                            <?php if (!empty($course['price_htg'])): ?>
                                <p class="mb-0">
                                    <i class="fas fa-tag me-2"></i>
                                    <strong>Prix payé :</strong> <?php echo number_format($course['price_htg'], 0, ',', ' '); ?> HTG
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <img src="<?php echo htmlspecialchars($course['image_url']); ?>" 
                                 class="img-fluid rounded" 
                                 alt="<?php echo htmlspecialchars($course['title']); ?>"
                                 referrerpolicy="no-referrer" 
                                 crossorigin="anonymous" 
                                 onerror="this.src='/favicon.ico'">
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <h2>Contenu du cours</h2>
            
            <?php if (empty($chapters)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-book fa-3x text-muted mb-3"></i>
                    <h4>Aucun chapitre disponible pour ce cours</h4>
                    <p class="text-muted">Le contenu de ce cours sera bientôt disponible. Revenez plus tard.</p>
                </div>
            <?php else: ?>
                <div class="accordion" id="courseChaptersAccordion">
                    <?php foreach ($chapters as $chapterIndex => $chapter): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="chapterHeading<?php echo $chapter['id']; ?>">
                                <button class="accordion-button <?php echo $chapterIndex > 0 ? 'collapsed' : ''; ?>" 
                                        type="button" 
                                        data-bs-toggle="collapse" 
                                        data-bs-target="#chapterCollapse<?php echo $chapter['id']; ?>" 
                                        aria-expanded="<?php echo $chapterIndex === 0 ? 'true' : 'false'; ?>" 
                                        aria-controls="chapterCollapse<?php echo $chapter['id']; ?>">
                                    <span class="me-2">
                                        <i class="fas fa-folder text-warning"></i>
                                    </span>
                                    Chapitre <?php echo htmlspecialchars($chapter['chapter_number']); ?> : <?php echo htmlspecialchars($chapter['chapter_title']); ?>
                                    <?php if (!empty($chapter['chapter_description'])): ?>
                                        <small class="text-muted ms-2">- <?php echo htmlspecialchars($chapter['chapter_description']); ?></small>
                                    <?php endif; ?>
                                </button>
                            </h2>
                            <div id="chapterCollapse<?php echo $chapter['id']; ?>" 
                                 class="accordion-collapse collapse <?php echo $chapterIndex === 0 ? 'show' : ''; ?>" 
                                 aria-labelledby="chapterHeading<?php echo $chapter['id']; ?>" 
                                 data-bs-parent="#courseChaptersAccordion">
                                <div class="accordion-body">
                                    <?php if (!empty($chapter['chapter_description'])): ?>
                                        <p class="mb-3"><?php echo htmlspecialchars($chapter['chapter_description']); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $contents = $chapterContents[$chapter['id']] ?? [];
                                    if (empty($contents)): 
                                    ?>
                                        <div class="text-center py-3">
                                            <i class="fas fa-file-alt text-muted me-2"></i>
                                            <span class="text-muted">Aucun contenu disponible pour ce chapitre</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="accordion" id="chapterContentsAccordion<?php echo $chapter['id']; ?>">
                                            <?php foreach ($contents as $contentIndex => $content): ?>
                                                <div class="accordion-item">
                                                    <h2 class="accordion-header" id="contentHeading<?php echo $content['id']; ?>">
                                                        <button class="accordion-button collapsed" 
                                                                type="button" 
                                                                data-bs-toggle="collapse" 
                                                                data-bs-target="#contentCollapse<?php echo $content['id']; ?>" 
                                                                aria-expanded="false" 
                                                                aria-controls="contentCollapse<?php echo $content['id']; ?>">
                                                            <span class="me-2">
                                                                <?php 
                                                                switch($content['content_type']) {
                                                                    case 'video':
                                                                        echo '<i class="fas fa-video text-danger"></i>';
                                                                        break;
                                                                    case 'text':
                                                                        echo '<i class="fas fa-file-alt text-primary"></i>';
                                                                        break;
                                                                    case 'image':
                                                                        echo '<i class="fas fa-image text-success"></i>';
                                                                        break;
                                                                    case 'link':
                                                                        echo '<i class="fas fa-link text-info"></i>';
                                                                        break;
                                                                    case 'pdf':
                                                                        echo '<i class="fas fa-file-pdf text-danger"></i>';
                                                                        break;
                                                                    default:
                                                                        echo '<i class="fas fa-file text-secondary"></i>';
                                                                }
                                                                ?>
                                                            </span>
                                                            <?php echo htmlspecialchars($content['chapter_title']); ?>
                                                        </button>
                                                    </h2>
                                                    <div id="contentCollapse<?php echo $content['id']; ?>" 
                                                         class="accordion-collapse collapse" 
                                                         aria-labelledby="contentHeading<?php echo $content['id']; ?>" 
                                                         data-bs-parent="#chapterContentsAccordion<?php echo $chapter['id']; ?>">
                                                        <div class="accordion-body">
                                                            <?php if (!empty($content['description'])): ?>
                                                                <p><?php echo nl2br(htmlspecialchars($content['description'])); ?></p>
                                                            <?php endif; ?>
                                                            
                                                            <?php if ($content['content_type'] === 'video' && !empty($content['content'])): ?>
                                                                <div class="ratio ratio-16x9">
                                                                    <?php 
                                                                        // Fonction pour traiter les vidéos et permettre la lecture automatique
                                                                        $video_content = $content['content'];
                                                                        
                                                                        // Vérifier si c'est une URL YouTube
                                                                        if (strpos($video_content, 'youtube.com') !== false || strpos($video_content, 'youtu.be') !== false) {
                                                                            // Extraire l'ID de la vidéo YouTube
                                                                            if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\n\?#\s]+)/', $video_content, $matches)) {
                                                                                $video_id = $matches[1];
                                                                                echo '<iframe src="https://www.youtube.com/embed/' . $video_id . '?autoplay=1&mute=1" class="w-100" height="315" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                                                                            } else {
                                                                                echo $video_content;
                                                                            }
                                                                        } 
                                                                        // Vérifier si c'est une URL Vimeo
                                                                        elseif (strpos($video_content, 'vimeo.com') !== false) {
                                                                            // Extraire l'ID de la vidéo Vimeo
                                                                            if (preg_match('/vimeo\.com\/([0-9]+)/', $video_content, $matches)) {
                                                                                $video_id = $matches[1];
                                                                                echo '<iframe src="https://player.vimeo.com/video/' . $video_id . '?autoplay=1&muted=1" class="w-100" height="315" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe>';
                                                                            } else {
                                                                                echo $video_content;
                                                                            }
                                                                        } 
                                                                        // Autres sources vidéo
                                                                        else {
                                                                            // Si c'est une URL de vidéo directe, on la traite comme une vidéo
                                                                            if (preg_match('/\.(mp4|webm|ogg|avi|mov|wmv|flv|mkv)$/i', $video_content)) {
                                                                                echo '<video controls autoplay muted class="w-100" height="315">
                                                                                        <source src="' . htmlspecialchars($video_content) . '" type="video/mp4">
                                                                                        Votre navigateur ne supporte pas la lecture de vidéos.
                                                                                      </video>';
                                                                            } else {
                                                                                // Si c'est du HTML direct, on l'affiche tel quel
                                                                                echo $video_content;
                                                                            }
                                                                        }
                                                                    ?>
                                                                </div>
                                                            <?php elseif ($content['content_type'] === 'image' && !empty($content['content'])): ?>
                                                                <div class="image-container">
                                                                    <img src="<?php echo htmlspecialchars($content['content']); ?>" 
                                                                         class="img-fluid rounded img-thumbnail" 
                                                                         alt="<?php echo htmlspecialchars($content['chapter_title']); ?>"
                                                                         referrerpolicy="no-referrer" 
                                                                         crossorigin="anonymous" 
                                                                         onerror="this.src='/favicon.ico'"
                                                                         style="cursor: pointer;"
                                                                         data-bs-toggle="modal" 
                                                                         data-bs-target="#imageModal<?php echo $content['id']; ?>">
                                                                </div>
                                                                
                                                                <!-- Modal pour l'image agrandie -->
                                                                <div class="modal fade" id="imageModal<?php echo $content['id']; ?>" tabindex="-1" aria-labelledby="imageModalLabel<?php echo $content['id']; ?>" aria-hidden="true">
                                                                    <div class="modal-dialog modal-xl">
                                                                        <div class="modal-content">
                                                                            <div class="modal-header">
                                                                                <h5 class="modal-title" id="imageModalLabel<?php echo $content['id']; ?>"><?php echo htmlspecialchars($content['chapter_title']); ?></h5>
                                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                                            </div>
                                                                            <div class="modal-body text-center">
                                                                                <img src="<?php echo htmlspecialchars($content['content']); ?>" 
                                                                                     class="img-fluid" 
                                                                                     alt="<?php echo htmlspecialchars($content['chapter_title']); ?>"
                                                                                     referrerpolicy="no-referrer" 
                                                                                     crossorigin="anonymous" 
                                                                                     onerror="this.src='/favicon.ico'">
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            <?php elseif (($content['content_type'] === 'text' || $content['content_type'] === 'link' || $content['content_type'] === 'pdf') && !empty($content['content'])): ?>
                                                                <?php if ($content['content_type'] === 'link'): ?>
                                                                    <p><a href="<?php echo htmlspecialchars($content['content']); ?>" target="_blank" class="btn btn-primary">
                                                                        <i class="fas fa-external-link-alt me-1"></i>Accéder au lien
                                                                    </a></p>
                                                                <?php elseif ($content['content_type'] === 'pdf'): ?>
                                                                    <div class="pdf-container">
                                                                        <iframe src="<?php echo htmlspecialchars($content['content']); ?>" 
                                                                                width="100%" 
                                                                                height="600px" 
                                                                                type="application/pdf" 
                                                                                title="Document PDF: <?php echo htmlspecialchars($content['chapter_title']); ?>">
                                                                            <p>Votre navigateur ne supporte pas l'affichage de PDF. <a href="<?php echo htmlspecialchars($content['content']); ?>" target="_blank">Télécharger le PDF</a></p>
                                                                        </iframe>
                                                                        <div class="mt-2">
                                                                            <button class="btn btn-sm btn-outline-primary" onclick="speakPDFText('<?php echo addslashes(htmlspecialchars($content['chapter_title'])); ?>')">
                                                                                <i class="fas fa-volume-up me-1"></i>Écouter le contenu
                                                                            </button>
                                                                            <a href="<?php echo htmlspecialchars($content['content']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                                                <i class="fas fa-download me-1"></i>Télécharger
                                                                            </a>
                                                                        </div>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <div class="bg-light p-3 rounded">
                                                                        <?php echo nl2br(htmlspecialchars($content['content'])); ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    // Afficher les quiz du chapitre
                                    $quizzes = $chapterQuizzes[$chapter['id']] ?? [];
                                    if (!empty($quizzes)): 
                                    ?>
                                        <hr class="my-4">
                                        <h5><i class="fas fa-question-circle text-warning me-2"></i>Quiz du chapitre</h5>
                                        <div class="row">
                                            <?php foreach ($quizzes as $quiz): ?>
                                                <div class="col-md-6 mb-3">
                                                    <div class="card h-100">
                                                        <div class="card-body">
                                                            <h6 class="card-title"><?php echo htmlspecialchars($quiz['title']); ?></h6>
                                                            <?php if (!empty($quiz['description'])): ?>
                                                                <p class="card-text small"><?php echo htmlspecialchars(substr($quiz['description'], 0, 100)); ?><?php echo strlen($quiz['description']) > 100 ? '...' : ''; ?></p>
                                                            <?php endif; ?>
                                                            <a href="take_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-primary">Passer le quiz</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php 
            // Récupérer les quiz du cours qui ne sont pas assignés à un chapitre
            try {
                $stmt = $pdo->prepare("SELECT * FROM course_quizzes WHERE course_id = ? AND chapter_id IS NULL AND is_active = 1 ORDER BY created_at DESC");
                $stmt->execute([$course_id]);
                $unassignedQuizzes = $stmt->fetchAll();
                
                if (!empty($unassignedQuizzes)):
            ?>
                <hr class="my-5">
                <h2>Quiz supplémentaires</h2>
                <div class="row">
                    <?php foreach ($unassignedQuizzes as $quiz): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($quiz['title']); ?></h5>
                                    <?php if (!empty($quiz['description'])): ?>
                                        <p class="card-text"><?php echo htmlspecialchars(substr($quiz['description'], 0, 100)); ?><?php echo strlen($quiz['description']) > 100 ? '...' : ''; ?></p>
                                    <?php endif; ?>
                                    <a href="take_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-primary">Passer le quiz</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php 
                endif;
            } catch (Exception $e) {
                // Ne rien afficher en cas d'erreur
            }
            ?>
            
            <?php 
            // Vérifier si l'utilisateur a un certificat pour ce cours
            require_once '../includes/certificate_helpers.php';
            $hasCertificate = false;
            try {
                $stmt = $pdo->prepare("SELECT id FROM course_certificates WHERE user_id = ? AND course_id = ?");
                $stmt->execute([$user_id, $course_id]);
                $certRow = $stmt->fetch();
                $hasCertificate = $certRow !== false;
                
                if ($hasCertificate) {
                    // Récupérer les détails du certificat pour l'affichage
                    $stmt = $pdo->prepare("SELECT id FROM course_certificates WHERE user_id = ? AND course_id = ?");
                    $stmt->execute([$user_id, $course_id]);
                    $certificate = $stmt->fetch();
                }
            } catch (Exception $e) {
                // Ne rien faire en cas d'erreur
            }
            
            // Vérifier si l'utilisateur a terminé le cours
            $isCompleted = isCourseCompleted($pdo, $user_id, $course_id);
            
            if ($isCompleted && !$hasCertificate):
            ?>
                <hr class="my-5">
                <div class="text-center">
                    <h2>Félicitations !</h2>
                    <p>Vous avez complété ce cours avec succès.</p>
                    <a href="generate_certificate.php?course_id=<?php echo $course_id; ?>" class="btn btn-success btn-lg">
                        <i class="fas fa-certificate me-2"></i>Générer mon certificat
                    </a>
                </div>
            <?php elseif ($hasCertificate): ?>
                <hr class="my-5">
                <div class="text-center">
                    <h2>Certificat délivré</h2>
                    <p>Vous avez déjà obtenu votre certificat pour ce cours.</p>
                    <a href="view_certificate.php?certificate_id=<?php echo $certificate['id']; ?>" class="btn btn-primary btn-lg">
                        <i class="fas fa-eye me-2"></i>Voir mon certificat
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>