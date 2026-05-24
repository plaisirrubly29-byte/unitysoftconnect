<?php
namespace App\Models;
abstract class BaseModel {
    protected \PDO $pdo;
    public function __construct() { $this->pdo = \getPDO(); }
    
    /**
     * Méthode statique pour obtenir la connexion PDO
     * Utile pour les contrôleurs qui ont besoin d'accéder à la BD directement
     */
    public static function getConnection(): \PDO {
        return \getPDO();
    }
}
