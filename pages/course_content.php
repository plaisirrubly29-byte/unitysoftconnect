<?php
/**
 * Page pour afficher les contenus détaillés d'un cours
 */

require_once '../includes/db.php';

// Récupérer l'ID du cours depuis l'URL
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Vérifier si le cours existe
$course = null;
if ($course_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        $course = $stmt->fetch();
    } catch (Exception $e) {
        $error = "Erreur lors de la récupération du cours : " . $e->getMessage();
    }
}

if (!$course) {
    header("Location: courses.php");
    exit();
}

// Récupérer tous les contenus du cours
$courseContents = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM course_contents WHERE course_id = ? ORDER BY chapter_number, sort_order");
    $stmt->execute([$course_id]);
    $courseContents = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des contenus : " . $e->getMessage();
}

// Regrouper les contenus par chapitre
$chapters = [];
foreach ($courseContents as $content) {
    $chapterNumber = $content['chapter_number'];
    if (!isset($chapters[$chapterNumber])) {
        $chapters[$chapterNumber] = [
            'title' => 'Chapitre ' . $chapterNumber,
            'contents' => []
        ];
    }
    $chapters[$chapterNumber]['contents'][] = $content;
}

// Si aucun chapitre n'est défini, créer un chapitre par défaut
if (empty($chapters) && !empty($courseContents)) {
    $chapters[1] = [
        'title' => 'Contenu du cours',
        'contents' => $courseContents
    ];
}

$page_title = $course['title'];
$path_prefix = '../';
include '../includes/header.php';
?>

<style>
.course-content-container {
    max-width: 1200px;
    margin: 0 auto;
}

.chapter-section {
    margin-bottom: 2rem;
    padding: 1.5rem;
    border-radius: 8px;
    background-color: #f8f9fa;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.content-item {
    margin-bottom: 1.5rem;
    padding: 1rem;
    border-radius: 6px;
    background-color: white;
    border-left: 4px solid #007bff;
}

.video-container {
    position: relative;
    padding-bottom: 56.25%; /* 16:9 Aspect Ratio */
    height: 0;
    overflow: hidden;
    border-radius: 8px;
}

.video-container iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}

.image-container {
    text-align: center;
    margin: 1rem 0;
}

.image-container img {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.script-container {
    background-color: #f8f9fa;
    border-radius: 6px;
    padding: 1rem;
    font-family: 'Courier New', monospace;
    font-size: 0.9rem;
    overflow-x: auto;
}

.link-container {
    padding: 1rem;
    background-color: #e9f7fe;
    border-radius: 6px;
    border-left: 4px solid #007bff;
}

.comment-form {
    background-color: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    margin-top: 2rem;
}

.comment-list {
    margin-top: 2rem;
}

.comment-item {
    padding: 1rem;
    border-bottom: 1px solid #eee;
}

.comment-author {
    font-weight: bold;
    color: #007bff;
}

.comment-date {
    font-size: 0.8rem;
    color: #6c757d;
}

.comment-rating {
    color: #ffc107;
}

/* Responsive design */
@media (max-width: 768px) {
    .course-content-container {
        padding: 0 1rem;
    }
    
    .chapter-section {
        padding: 1rem;
    }
    
    .content-item {
        padding: 0.75rem;
    }
    
    .video-container {
        margin-bottom: 1rem;
    }
}
</style>

<div class="course-content-container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../index.php">Accueil</a></li>
            <li class="breadcrumb-item"><a href="courses.php">Cours</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($course['title']); ?></li>
        </ol>
    </nav>
    
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                        <div>
                            <h1 class="h3 mb-2"><?php echo htmlspecialchars($course['title']); ?></h1>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge bg-primary"><?php echo htmlspecialchars($course['category']); ?></span>
                                <span class="badge bg-<?php 
                                    echo $course['level'] == 'Débutant' ? 'success' : 
                                         ($course['level'] == 'Intermédiaire' ? 'warning' : 'danger'); 
                                ?>"><?php echo htmlspecialchars($course['level']); ?></span>
                                <span class="badge bg-info"><?php echo htmlspecialchars($course['duration']); ?></span>
                                <?php if ($course['certificate']): ?>
                                    <span class="badge bg-success">Certificat inclus</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-md-end">
                            <h3 class="text-primary mb-0"><?php echo number_format($course['price_htg'], 0, ',', ' '); ?> HTG</h3>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-lg-8">
                            <h4>Description du cours</h4>
                            <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                            
                            <?php if (!empty($course['requirements'])): ?>
                                <h4>Prérequis</h4>
                                <p><?php echo nl2br(htmlspecialchars($course['requirements'])); ?></p>
                            <?php endif; ?>
                            
                            <?php if (!empty($course['learning_outcomes'])): ?>
                                <h4>Objectifs d'apprentissage</h4>
                                <p><?php echo nl2br(htmlspecialchars($course['learning_outcomes'])); ?></p>
                            <?php endif; ?>
                            
                            <hr>
                            
                            <h2 class="h4 mb-4">Contenu du cours</h2>
                            
                            <?php if (empty($chapters)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Ce cours n'a pas encore de contenu détaillé. Revenez bientôt !
                                </div>
                            <?php else: ?>
                                <?php foreach ($chapters as $chapterNumber => $chapter): ?>
                                    <div class="chapter-section">
                                        <h3 class="h5 mb-3"><?php echo htmlspecialchars($chapter['title']); ?></h3>
                                        
                                        <?php foreach ($chapter['contents'] as $content): ?>
                                            <div class="content-item">
                                                <h4 class="h6 mb-2"><?php echo htmlspecialchars($content['chapter_title']); ?></h4>
                                                
                                                <?php if (!empty($content['description'])): ?>
                                                    <p class="text-muted mb-2"><?php echo nl2br(htmlspecialchars($content['description'])); ?></p>
                                                <?php endif; ?>
                                                
                                                <?php switch($content['content_type']):
                                                    case 'video': ?>
                                                        <div class="video-container mb-2">
                                                            <?php if (strpos($content['content'], 'youtube.com') !== false || strpos($content['content'], 'youtu.be') !== false): ?>
                                                                <?php
                                                                // Extraire l'ID de la vidéo YouTube
                                                                $videoId = '';
                                                                if (strpos($content['content'], 'youtube.com') !== false) {
                                                                    parse_str(parse_url($content['content'], PHP_URL_QUERY), $queryParams);
                                                                    $videoId = $queryParams['v'] ?? '';
                                                                } elseif (strpos($content['content'], 'youtu.be') !== false) {
                                                                    $videoId = substr(parse_url($content['content'], PHP_URL_PATH), 1);
                                                                }
                                                                ?>
                                                                <iframe src="https://www.youtube.com/embed/<?php echo htmlspecialchars($videoId); ?>" 
                                                                        frameborder="0" 
                                                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                                                        allowfullscreen></iframe>
                                                            <?php elseif (strpos($content['content'], 'vimeo.com') !== false): ?>
                                                                <?php
                                                                // Extraire l'ID de la vidéo Vimeo
                                                                $videoId = substr(parse_url($content['content'], PHP_URL_PATH), 1);
                                                                ?>
                                                                <iframe src="https://player.vimeo.com/video/<?php echo htmlspecialchars($videoId); ?>" 
                                                                        frameborder="0" 
                                                                        allow="autoplay; fullscreen; picture-in-picture" 
                                                                        allowfullscreen></iframe>
                                                            <?php else: ?>
                                                                <p>Lien vidéo non reconnu : <a href="<?php echo htmlspecialchars($content['content']); ?>" target="_blank"><?php echo htmlspecialchars($content['content']); ?></a></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php break;
                                                    
                                                    case 'image': ?>
                                                        <div class="image-container">
                                                            <img src="<?php echo htmlspecialchars($content['content']); ?>" 
                                                                 alt="<?php echo htmlspecialchars($content['chapter_title']); ?>" 
                                                                 class="img-fluid" 
                                                                 referrerpolicy="no-referrer" 
                                                                 crossorigin="anonymous" 
                                                                 onerror="this.src='../favicon.ico'">
                                                        </div>
                                                    <?php break;
                                                    
                                                    case 'text': ?>
                                                        <div class="text-content">
                                                            <?php echo nl2br(htmlspecialchars($content['content'])); ?>
                                                        </div>
                                                    <?php break;
                                                    
                                                    case 'script': ?>
                                                        <div class="script-container">
                                                            <pre><?php echo htmlspecialchars($content['content']); ?></pre>
                                                        </div>
                                                    <?php break;
                                                    
                                                    case 'link': ?>
                                                        <div class="link-container">
                                                            <i class="fas fa-external-link-alt me-2"></i>
                                                            <a href="<?php echo htmlspecialchars($content['content']); ?>" target="_blank" rel="noopener noreferrer">
                                                                <?php echo !empty($content['description']) ? htmlspecialchars($content['description']) : htmlspecialchars($content['content']); ?>
                                                            </a>
                                                        </div>
                                                    <?php break;
                                                    
                                                    case 'pdf': ?>
                                                        <div class="link-container">
                                                            <i class="fas fa-file-pdf me-2"></i>
                                                            <a href="<?php echo htmlspecialchars($content['content']); ?>" target="_blank" rel="noopener noreferrer">
                                                                Télécharger le document PDF
                                                            </a>
                                                        </div>
                                                    <?php break;
                                                    
                                                    default: ?>
                                                        <p>Contenu non reconnu : <?php echo htmlspecialchars($content['content']); ?></p>
                                                <?php endswitch; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm sticky-top" style="top: 20px;">
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <img src="<?php echo htmlspecialchars($course['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($course['title']); ?>" 
                                             class="img-fluid rounded" 
                                             referrerpolicy="no-referrer" 
                                             crossorigin="anonymous" 
                                             onerror="this.src='../favicon.ico'"
                                             style="max-height: 200px; object-fit: cover;">
                                    </div>
                                    
                                    <h5 class="card-title">Informations sur le cours</h5>
                                    <ul class="list-unstyled">
                                        <li class="mb-2"><i class="fas fa-user me-2 text-muted"></i><strong>Instructeur :</strong> <?php echo htmlspecialchars($course['instructor']); ?></li>
                                        <li class="mb-2"><i class="fas fa-clock me-2 text-muted"></i><strong>Durée :</strong> <?php echo htmlspecialchars($course['duration']); ?></li>
                                        <li class="mb-2"><i class="fas fa-language me-2 text-muted"></i><strong>Langue :</strong> <?php echo htmlspecialchars($course['language']); ?></li>
                                        <li class="mb-2"><i class="fas fa-certificate me-2 text-muted"></i><strong>Certificat :</strong> <?php echo $course['certificate'] ? 'Inclus' : 'Non inclus'; ?></li>
                                    </ul>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="enroll.php?course_id=<?php echo $course_id; ?>" class="btn btn-primary btn-lg">
                                            <i class="fas fa-user-plus me-2"></i>S'inscrire au cours
                                        </a>
                                        <a href="#" class="btn btn-outline-secondary">
                                            <i class="fas fa-heart me-2"></i>Ajouter aux favoris
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>