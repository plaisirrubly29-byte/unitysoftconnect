<?php
namespace App\Controllers;

use App\Core\Security;

class BaseController {
    
    /**
     * Chemin de base de l'application (configurable via APP_BASE)
     */
    protected function basePath(): string {
        $base = $_ENV['APP_BASE'] ?? getenv('APP_BASE');
        if ($base !== false && $base !== null) {
            return $base === '/' ? '' : $base;
        }

        // Auto-détection du chemin de base
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $dir = dirname($scriptName);
        $dir = str_replace('\\', '/', $dir);
        $dir = rtrim($dir, '/');

        // Si le script est dans public/ mais que l'URL ne l'inclut pas (grâce au rewrite),
        // on retire /public du chemin de base
        if (substr($dir, -7) === '/public') {
            $parentDir = substr($dir, 0, -7);
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            // Si l'URL contient explicitement /public, on le garde
            // Sinon on suppose qu'on utilise la réécriture depuis la racine
            if (strpos($requestUri, $dir) !== 0 && strpos($requestUri, $parentDir) === 0) {
                return $parentDir;
            }
        }

        return $dir;
    }
    
    /**
     * Rendre une vue avec un layout optionnel
     */
    protected function render(string $view, array $params = [], string $layout = 'default'): void {
        // Ajouter le chemin de base aux paramètres pour utilisation dans les vues
        $params['basePath'] = $this->basePath();
        
        // Définir les CSS supplémentaires par défaut si non définis
        if (!isset($params['additionalCss'])) { $params['additionalCss'] = []; }
        
        extract($params, EXTR_SKIP);
        $viewFile = __DIR__ . '/../Views/' . $view . '.php';
        
        if ($layout === 'auth') {
            // Layout spécifique pour les pages d'authentification
            $layoutFile = __DIR__ . '/../Views/layouts/auth_layout.php';
            $authPage = basename($view); // Récupère le nom du fichier sans le chemin
            ob_start();
            if (file_exists($viewFile)) require $viewFile;
            $pageContent = ob_get_clean();
            if (file_exists($layoutFile)) require $layoutFile;
        } else {
            // Layout standard
            $layoutHeader = __DIR__ . '/../Views/layouts/header.php';
            $layoutFooter = __DIR__ . '/../Views/layouts/footer.php';
            if (file_exists($layoutHeader)) require $layoutHeader;
            if (file_exists($viewFile)) require $viewFile;
            if (file_exists($layoutFooter)) require $layoutFooter;
        }
    }
    
    /**
     * Construire une URL complète avec le chemin de base
     */
    protected function url(string $path): string { 
        $basePath = $this->basePath();
        $path = '/' . ltrim($path, '/');
        return rtrim($basePath, '/') . $path;
    }
    
    /**
     * Rediriger vers une URL avec le chemin de base
     */
    protected function redirect(string $url): void { 
        // Si l'URL est déjà absolue (commence par http), l'utiliser telle quelle
        if (strpos($url, 'http') === 0) {
            error_log("BaseController: Redirecting to absolute URL " . $url);
            header('Location: ' . $url);
            exit;
        }
        
        // Si l'URL commence par /, ajouter le chemin de base
        $base = $this->basePath();
        error_log("BaseController: Current basePath is " . $base);
        error_log("BaseController: Original redirect URL is " . $url);
        
        if ($base && strpos($url, '/') === 0 && strpos($url, $base) !== 0) {
            $url = rtrim($base, '/') . $url;
            error_log("BaseController: Modified redirect URL is " . $url);
        }
        
        error_log("BaseController: Final redirect URL is " . $url);
        error_log("BaseController: REQUEST_URI is " . ($_SERVER['REQUEST_URI'] ?? 'NOT SET'));
        error_log("BaseController: SCRIPT_NAME is " . ($_SERVER['SCRIPT_NAME'] ?? 'NOT SET'));
        
        header('Location: ' . $url);
        exit;
    }
    
    /**
     * Retourner une réponse JSON
     */
    protected function json(array $data, int $statusCode = 200): void {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }
    
    /**
     * Vérifier si l'utilisateur est connecté
     */
    protected function isAuthenticated(): bool {
        return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
    }
    
    /**
     * Obtenir l'utilisateur connecté
     */
    protected function getAuthUser(): ?array {
        return $_SESSION['user'] ?? null;
    }
    
    /**
     * Obtenir l'établissement de l'utilisateur connecté (si applicable)
     */
    protected function getAuthEtablissementId(): ?int {
        $user = $this->getAuthUser();
        if (!$user) return null;

        // Si l'ID est déjà en session, on l'utilise
        if (isset($user['id_etablissement']) && $user['id_etablissement'] > 0) {
            return (int)$user['id_etablissement'];
        }

        // Si l'ID est absent de la session mais que l'utilisateur est connecté,
        // on tente de le récupérer depuis la base de données (pour les sessions anciennes)
        try {
            $pdo = \App\Models\BaseModel::getConnection();
            $stmt = $pdo->prepare("SELECT id_etablissement FROM login WHERE id_login = :id LIMIT 1");
            $stmt->execute(['id' => $user['id']]);
            $id = $stmt->fetchColumn();
            
            if ($id) {
                // Mettre à jour la session pour les prochains appels
                $_SESSION['user']['id_etablissement'] = (int)$id;
                return (int)$id;
            }
        } catch (\Exception $e) {
            error_log("BaseController: Erreur lors de la récupération de l'ID d'établissement: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Vérifier si l'utilisateur est un administrateur local (restreint à un établissement)
     */
    protected function isLocalAdmin(): bool {
        $user = $this->getAuthUser();
        if (!$this->isAuthenticated() || !Security::isAdmin($user['role'])) {
            return false;
        }
        
        // S'assurer que l'ID d'établissement est récupéré (depuis session ou DB)
        $etabId = $this->getAuthEtablissementId();
        return !empty($etabId);
    }

    /**
     * Rediriger si non authentifié
     */
    protected function requireAuth(): void {
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
        }
    }

    /**
     * Rendre une vue avec le nouveau layout moderne pour l'authentification
     */
    protected function renderModernAuth(string $view, array $params = [], string $pageTitle = 'HospiNet'): void {
        // Ajouter le chemin de base et le titre aux paramètres
        $params['basePath'] = $this->basePath();
        $params['pageTitle'] = $pageTitle;
        if (!isset($params['csrf_token'])) {
            $params['csrf_token'] = Security::generateCsrfToken();
        }
        
        extract($params, EXTR_SKIP);
        
        // D'abord, capturer le contenu de la vue
        $viewFile = __DIR__ . '/../Views/' . $view . '.php';
        if (!file_exists($viewFile)) {
            echo "Erreur: Vue non trouvée ($view)";
            return;
        }
        
        ob_start();
        require $viewFile;
        $pageContent = ob_get_clean();
        
        // Garder la session ouverte pour conserver les tokens CSRF
        
        // Ensuite, inclure le layout moderne qui affichera le contenu
        $layoutFile = __DIR__ . '/../Views/layouts/auth_modern_layout.php';
        if (file_exists($layoutFile)) {
            require $layoutFile;
        }
    }
}

