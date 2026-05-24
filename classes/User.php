<?php
require_once '../config/database.php';

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $first_name;
    public $last_name;
    public $email;
    public $phone;
    public $password;
    public $interests;
    public $newsletter;
    public $email_verified;
    public $verification_token;
    public $reset_token;
    public $reset_token_expires;
    public $created_at;
    public $updated_at;
    public $last_login;
    public $status;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer un nouvel utilisateur
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET first_name=:first_name, 
                      last_name=:last_name, 
                      email=:email, 
                      phone=:phone, 
                      password=:password, 
                      interests=:interests, 
                      newsletter=:newsletter,
                      verification_token=:verification_token";

        $stmt = $this->conn->prepare($query);

        // Nettoyer les données
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->interests = htmlspecialchars(strip_tags($this->interests));

        // Hacher le mot de passe
        $password_hash = password_hash($this->password, PASSWORD_DEFAULT);

        // Générer un token de vérification
        $verification_token = bin2hex(random_bytes(32));

        // Lier les valeurs
        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":password", $password_hash);
        $stmt->bindParam(":interests", $this->interests);
        $stmt->bindParam(":newsletter", $this->newsletter);
        $stmt->bindParam(":verification_token", $verification_token);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            $this->verification_token = $verification_token;
            return true;
        }

        return false;
    }

    // Vérifier si l'email existe
    public function emailExists() {
        $query = "SELECT id, first_name, last_name, email, password, email_verified, status 
                  FROM " . $this->table_name . " 
                  WHERE email = :email LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $this->email);
        $stmt->execute();

        $num = $stmt->rowCount();

        if($num > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->first_name = $row['first_name'];
            $this->last_name = $row['last_name'];
            $this->email = $row['email'];
            $this->password = $row['password'];
            $this->email_verified = $row['email_verified'];
            $this->status = $row['status'];
            return true;
        }

        return false;
    }

    // Vérifier le mot de passe
    public function verifyPassword($password) {
        return password_verify($password, $this->password);
    }

    // Mettre à jour la dernière connexion
    public function updateLastLogin() {
        $query = "UPDATE " . $this->table_name . " 
                  SET last_login = CURRENT_TIMESTAMP 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        
        return $stmt->execute();
    }

    // Générer un token de réinitialisation
    public function generateResetToken() {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $query = "UPDATE " . $this->table_name . " 
                  SET reset_token = :token, 
                      reset_token_expires = :expires 
                  WHERE email = :email";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':expires', $expires);
        $stmt->bindParam(':email', $this->email);

        if($stmt->execute()) {
            return $token;
        }

        return false;
    }

    // Vérifier le token de réinitialisation
    public function verifyResetToken($token) {
        $query = "SELECT id, email, first_name, last_name 
                  FROM " . $this->table_name . " 
                  WHERE reset_token = :token 
                  AND reset_token_expires > NOW() 
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();

        $num = $stmt->rowCount();

        if($num > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->email = $row['email'];
            $this->first_name = $row['first_name'];
            $this->last_name = $row['last_name'];
            return true;
        }

        return false;
    }

    // Réinitialiser le mot de passe
    public function resetPassword($new_password) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $query = "UPDATE " . $this->table_name . " 
                  SET password = :password, 
                      reset_token = NULL, 
                      reset_token_expires = NULL 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':password', $password_hash);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Vérifier l'email
    public function verifyEmail($token) {
        $query = "UPDATE " . $this->table_name . " 
                  SET email_verified = 1, 
                      verification_token = NULL 
                  WHERE verification_token = :token";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);

        return $stmt->execute();
    }

    // Obtenir les informations de l'utilisateur par ID
    public function getUserById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        $num = $stmt->rowCount();

        if($num > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $this->id = $row['id'];
            $this->first_name = $row['first_name'];
            $this->last_name = $row['last_name'];
            $this->email = $row['email'];
            $this->phone = $row['phone'];
            $this->interests = $row['interests'];
            $this->newsletter = $row['newsletter'];
            $this->email_verified = $row['email_verified'];
            $this->created_at = $row['created_at'];
            $this->last_login = $row['last_login'];
            $this->status = $row['status'];
            
            return true;
        }

        return false;
    }

    // Enregistrer une tentative de connexion
    public function logLoginAttempt($ip_address, $success = false) {
        $query = "INSERT INTO login_attempts 
                  SET email = :email, 
                      ip_address = :ip_address, 
                      success = :success";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':ip_address', $ip_address);
        $stmt->bindParam(':success', $success);

        return $stmt->execute();
    }

    // Vérifier les tentatives de connexion récentes
    public function checkLoginAttempts($ip_address, $max_attempts = 5, $time_window = 15) {
        $query = "SELECT COUNT(*) as attempts 
                  FROM login_attempts 
                  WHERE (email = :email OR ip_address = :ip_address) 
                  AND success = 0 
                  AND attempted_at > DATE_SUB(NOW(), INTERVAL :time_window MINUTE)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':ip_address', $ip_address);
        $stmt->bindParam(':time_window', $time_window);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $row['attempts'] < $max_attempts;
    }
}
?>