<?php
// Router for TransInter Platform

class Router {
    private $routes = [];
    
    public function addRoute($path, $callback) {
        $this->routes[$path] = $callback;
    }
    
    public function resolve($requestUri) {
        $basePath = '/Projet_Transport_Interrubain';
        $path = str_replace($basePath, '', $requestUri);
        $path = strtok($path, '?');
        
        // Default route
        if ($path === '/' || $path === '') {
            $path = '/';
        }
        
        if (array_key_exists($path, $this->routes)) {
            return call_user_func($this->routes[$path]);
        }
        
        // 404 fallback
        return $this->handle404();
    }
    
    private function handle404() {
        http_response_code(404);
        echo "<h1>Page non trouvée</h1>";
        echo "<p>La page que vous recherchez n'existe pas.</p>";
        exit();
    }
}
?>