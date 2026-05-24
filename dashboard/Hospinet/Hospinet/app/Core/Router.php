<?php
namespace App\Core;
class Router {
    protected Request $request; 
    protected array $routes = ['GET'=>[],'POST'=>[]];
    
    public function __construct(Request $request) { 
        $this->request = $request; 
    }
    
    public function get(string $path, string $action): void { 
        $this->routes['GET'][$this->normalize($path)] = $action; 
    }
    
    public function post(string $path, string $action): void { 
        $this->routes['POST'][$this->normalize($path)] = $action; 
    }
    
    protected function normalize(string $path): string { 
        // Supprimer les slashs multiples
        $path = preg_replace('#/+#', '/', $path);
        // Supprimer le slash de fin sauf pour la racine
        $path = rtrim($path, '/');
        return $path === '' ? '/' : $path; 
    }
    
    public function dispatch(): void {
        $method = $this->request->method(); 
        $path = $this->normalize($this->request->path());
        $action = null;
        $params = [];
        $debug = isset($_GET['debug']) || (($_ENV['APP_DEBUG'] ?? 'false') === 'true');
        
        // Chercher une correspondance exacte d'abord
        if (isset($this->routes[$method][$path])) {
            $action = $this->routes[$method][$path];
        } else {
            // Chercher une correspondance avec pattern
            foreach ($this->routes[$method] as $route => $routeAction) {
                // Convertir la route en expression régulière
                // Remplacer les parenthèses par des groupes de capture
                $pattern = preg_quote($route, '#');
                $pattern = preg_replace('#\\\\\(([^)]+)\\\\\)#', '(\d+)', $pattern);
                $pattern = '#^' . $pattern . '$#';
                
                if (preg_match($pattern, $path, $matches)) {
                    $action = $routeAction;
                    array_shift($matches); // Retirer le match complet
                    $params = $matches;
                    break;
                }
            }
        }
        
        if (!$action) { 
            http_response_code(404);
            if ($debug) {
                $routesList = array_keys($this->routes[$method] ?? []);
                $reqUri = $this->request->server['REQUEST_URI'] ?? '';
                $scriptName = $this->request->server['SCRIPT_NAME'] ?? '';
                $docRoot = $this->request->server['DOCUMENT_ROOT'] ?? '';
                    echo "<h2>404 - Route non trouvée</h2>";
                    echo "<p>URI demandée : <strong>$reqUri</strong></p>";
                    echo "<p>Script : <strong>$scriptName</strong></p>";
                    echo "<p>Méthode : <strong>$method</strong></p>";
                    echo "<p>Routes disponibles :</p><pre>" . print_r($routesList, true) . "</pre>";
                    echo '<hr><h3>Debug POST/GET/SESSION</h3>';
                    echo '<pre>POST: ' . print_r($_POST, true) . '</pre>';
                    echo '<pre>GET: ' . print_r($_GET, true) . '</pre>';
                    echo '<pre>SESSION: ' . print_r($_SESSION, true) . '</pre>';
                    exit;
                echo "<p><strong>Computed Path:</strong> <code>" . htmlspecialchars($path) . "</code></p>";
                echo "<p><strong>SCRIPT_NAME:</strong> <code>" . htmlspecialchars($scriptName) . "</code></p>";
                echo "<p><strong>DOCUMENT_ROOT:</strong> <code>" . htmlspecialchars($docRoot) . "</code></p>";
                echo "<p><strong>Registered routes for method:</strong></p>";
                echo "<ul>";
                foreach ($routesList as $r) {
                    echo "<li><code>" . htmlspecialchars($r) . "</code></li>";
                }
                echo "</ul>";
                echo "<p>Ajoutez <code>?debug=1</code> à l'URL pour afficher cette page de diagnostic.</p>";
                echo "</body></html>";
            } else {
                echo "404 - Page non trouvée (Path: " . htmlspecialchars($path) . ", Method: " . htmlspecialchars($method) . ")";
            }
            error_log("404 - Page non trouvée - Path: " . $path . ", Method: " . $method);
            return; 
        }
        
        [$class, $methodName] = explode('@', $action);
        
        error_log("Route trouvée - Class: " . $class . ", Method: " . $methodName);
        
        // Si la classe contient déjà le namespace, ne pas l'ajouter
        if (strpos($class, '\\') === false) {
            $class = 'App\\Controllers\\' . $class;
        }
        
        if (!class_exists($class)) { 
            http_response_code(500); 
            echo "Erreur serveur: controller introuvable"; 
            error_log("Controller introuvable: " . $class);
            return; 
        }
        
        $controller = new $class();
        
        if (!method_exists($controller, $methodName)) { 
            http_response_code(500); 
            echo "Erreur serveur: méthode introuvable"; 
            error_log("Méthode introuvable: " . $methodName . " dans le controller " . $class);
            return; 
        }
        
        // Appeler la méthode avec les paramètres
        if (!empty($params)) {
            $controller->{$methodName}($this->request, ...$params);
        } else {
            $controller->{$methodName}($this->request);
        }
    }
}
