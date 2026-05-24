<?php

spl_autoload_register(function ($class) {
    // Préfixe du namespace du projet
    $prefix = 'App\\';

    // Répertoire de base pour le préfixe du namespace
    $base_dir = __DIR__ . '/../';

    // Est-ce que la classe utilise le préfixe du namespace ?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // Non, passer au prochain autoloader enregistré
        return;
    }

    // Obtenir le nom de la classe relative
    $relative_class = substr($class, $len);

    // Remplacer le préfixe du namespace par le répertoire de base, remplacer les séparateurs
    // de namespace par des séparateurs de répertoire, et ajouter .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    // Si le fichier existe, le charger
    if (file_exists($file)) {
        require $file;
    }
});