<?php
namespace App\Core;
class Request {
    public array $server; public array $get; public array $post; public array $cookies; public array $files;
    public function __construct(array $server, array $get, array $post, array $cookies, array $files) {
        $this->server=$server; $this->get=$get; $this->post=$post; $this->cookies=$cookies; $this->files=$files;
    }
    public function method(): string { return $this->server['REQUEST_METHOD'] ?? 'GET'; }
    
    public function path(): string {
        $path = $this->server['REQUEST_URI'] ?? '/';
        
        // Retirer les paramètres de query string
        $qpos = strpos($path, '?');
        if ($qpos !== false) {
            $path = substr($path, 0, $qpos);
        }
        
        // Retirer le chemin de base si présent (insensible à la casse)
        $pathLower = strtolower($path);
        // Détection dynamique du répertoire script (ex: /dashboard/Hospinet/public)
        $scriptDir = dirname($this->server['SCRIPT_NAME'] ?? '') ?: '';
        $scriptDir = rtrim(str_replace('\\', '/', $scriptDir), '/');
        $dynamicCandidates = [];
        if ($scriptDir && $scriptDir !== '/') {
            $dynamicCandidates[] = $scriptDir;
            // Si le script est dans public, ajouter aussi le dossier parent comme candidat
            if (substr($scriptDir, -7) === '/public') {
                $dynamicCandidates[] = substr($scriptDir, 0, -7);
            }
        }
        $candidates = array_merge($dynamicCandidates, [
            '/dashboard/Hospinet/public',
            '/dashboard/Hospinet',
            '/dashboard/hospinet/public',
            '/dashboard/hospinet',
            '/hospinet/public',
            '/hospinet',
            '/public'
        ]);
        foreach ($candidates as $candidate) {
            if (strpos($pathLower, strtolower($candidate)) === 0) {
                $path = substr($path, strlen($candidate));
                break;
            }
        }

        $path = preg_replace('#/index\.php(/|$)#i', '/', $path);
        $path = preg_replace('#/{2,}#', '/', $path);
        
        // Nettoyer le chemin
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }
        
        return $path;
    }
}
