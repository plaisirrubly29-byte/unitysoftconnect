<?php
namespace App\Models;

class LoginModel extends BaseModel {
    protected string $table = 'login';

    /**
     * Trouve un utilisateur par son nom d'utilisateur.
     *
     * @param string $username Le nom d'utilisateur à rechercher.
     * @return array|null Les données de l'utilisateur ou null si non trouvé.
     */
    public function findByUsername(string $username): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT l.*, u.nom, u.prenom, u.email, u.telephone, u.date_naissance
            FROM login l
            LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
            WHERE l.username = :username AND l.statut = 'Actif'
            LIMIT 1"
        );
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Trouve un utilisateur par son nom d'utilisateur OU son email.
     *
     * @param string $usernameOrEmail Le nom d'utilisateur ou l'email à rechercher.
     * @return array|null Les données de l'utilisateur ou null si non trouvé.
     */
    public function findByUsernameOrEmail(string $usernameOrEmail): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT l.*, u.nom, u.prenom, u.email, u.telephone, u.date_naissance
            FROM login l
            LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
            WHERE (l.username = :identifier1 OR u.email = :identifier2) 
            AND l.statut = 'Actif'
            LIMIT 1"
        );
        $stmt->execute(['identifier1' => $usernameOrEmail, 'identifier2' => $usernameOrEmail]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Trouve un utilisateur par son ID.
     *
     * @param int $id L'ID de l'utilisateur à rechercher.
     * @return array|null Les données de l'utilisateur ou null si non trouvé.
     */
    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT l.*, u.nom, u.prenom, u.email, u.telephone, u.date_naissance
            FROM login l
            LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
            WHERE l.id_login = :id AND l.statut = 'Actif'
            LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Trouve un utilisateur par son email.
     *
     * @param string $email L'email à rechercher.
     * @return array|null Les données de l'utilisateur ou null si non trouvé.
     */
    public function findByEmail(string $email): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT l.*, u.nom, u.prenom, u.email, u.telephone, u.date_naissance
            FROM login l
            LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
            WHERE u.email = :email AND l.statut = 'Actif'
            LIMIT 1"
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Obtenir tous les utilisateurs actifs.
     *
     * @return array Les utilisateurs actifs.
     */
    public function getActiveUsers(): array {
        $stmt = $this->pdo->prepare(
            "SELECT l.*, u.nom, u.prenom, u.email
            FROM login l
            LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
            WHERE l.statut = 'Actif'
            ORDER BY l.username ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll() ?? [];
    }

    /**
     * Créer un nouvel utilisateur de connexion (pour un patient)
     *
     * @param string $username Le nom d'utilisateur
     * @param string $passwordHash Le hash du mot de passe
     * @param string $email L'email de l'utilisateur
     * @param string $nom Le nom de famille
     * @param string $prenom Le prénom
     * @param string $telephone Le téléphone
     * @param string $dateNaissance La date de naissance (YYYY-MM-DD)
     * @return int|null L'ID du nouvel utilisateur de connexion ou null en cas d'erreur
     */
    public function createPatientLogin(
        string $username,
        string $passwordHash,
        string $email,
        string $nom,
        string $prenom,
        string $telephone,
        string $dateNaissance
    ): ?int {
        try {
            error_log("Tentative de création d'un patient: username=$username, email=$email, nom=$nom, prenom=$prenom");
                
            // D'abord créer l'utilisateur dans la table utilisateur
            $stmtUser = $this->pdo->prepare(
                "INSERT INTO utilisateur (nom, prenom, email, telephone, date_naissance, date_creation)
                VALUES (:nom, :prenom, :email, :telephone, :date_naissance, NOW())"
            );
            $resultUser = $stmtUser->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'date_naissance' => empty($dateNaissance) ? null : $dateNaissance
            ]);
                
            if (!$resultUser) {
                error_log("Échec de l'insertion dans la table utilisateur: " . print_r($stmtUser->errorInfo(), true));
                return null;
            }
    
            $idUtilisateur = $this->pdo->lastInsertId();
            error_log("Utilisateur créé avec ID: $idUtilisateur");
    
            // Ensuite créer la connexion dans la table login
            $stmtLogin = $this->pdo->prepare(
                "INSERT INTO login (username, password_hash, role, statut, id_utilisateur, date_creation)
                VALUES (:username, :password_hash, 'Patient', 'Actif', :id_utilisateur, NOW())"
            );
            $resultLogin = $stmtLogin->execute([
                'username' => $username,
                'password_hash' => $passwordHash,
                'id_utilisateur' => $idUtilisateur
            ]);
                
            if (!$resultLogin) {
                error_log("Échec de l'insertion dans la table login: " . print_r($stmtLogin->errorInfo(), true));
                return null;
            }
    
            $idLogin = (int)$this->pdo->lastInsertId();
            error_log("Login créé avec ID: $idLogin");
                
            // Créer un enregistrement dans la table Patient pour le nouvel utilisateur
            $stmtPatient = $this->pdo->prepare(
                "INSERT INTO Patient (id_utilisateur, date_enregistrement) 
                VALUES (:id_utilisateur, NOW())"
            );
            $resultPatient = $stmtPatient->execute([
                'id_utilisateur' => $idUtilisateur
            ]);
                
            if (!$resultPatient) {
                error_log("Échec de l'insertion dans la table Patient: " . print_r($stmtPatient->errorInfo(), true));
                return null;
            }
    
            error_log("Patient créé avec succès: utilisateur=$idUtilisateur, login=$idLogin");
            return $idLogin;
    
        } catch (\Exception $e) {
            error_log("Erreur lors de la création du patient: " . $e->getMessage());
            error_log("Trace complète: " . $e->getTraceAsString());
            return null;
        }
    }

    /**
     * Vérifier si un email existe déjà
     *
     * @param string $email L'email à vérifier
     * @return bool True si l'email existe, false sinon
     */
    public function emailExists(string $email): bool {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) as count FROM utilisateur WHERE email = :email"
        );
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }

    /**
     * Vérifier si un nom d'utilisateur existe déjà
     *
     * @param string $username Le nom d'utilisateur à vérifier
     * @return bool True si le nom d'utilisateur existe, false sinon
     */
    public function usernameExists(string $username): bool {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) as count FROM login WHERE username = :username"
        );
        $stmt->execute(['username' => $username]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }

    /**
     * Met à jour le mot de passe d'un utilisateur
     * @param int|string $id_login L'ID de connexion
     * @param string $newPassword Le nouveau mot de passe en clair
     * @return bool True si succès, false sinon
     */
    public function updatePassword($id_login, string $newPassword): bool {
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("UPDATE login SET password_hash = :password_hash WHERE id_login = :id_login");
        return $stmt->execute([
            'password_hash' => $passwordHash,
            'id_login' => $id_login
        ]);
    }

    /**
     * Crée un jeton de réinitialisation de mot de passe
     * @param int $id_login L'ID de connexion de l'utilisateur
     * @param string $tokenHash Le hash du jeton
     * @param int $expiresIn Durée de validité en secondes
     * @return bool True si succès, false sinon
     */
    public function createResetToken(int $id_login, string $tokenHash, int $expiresIn = 3600): bool {
        try {
            // Supprimer les anciens jetons pour cet utilisateur
            $stmt = $this->pdo->prepare("DELETE FROM password_reset_tokens WHERE id_login = :id_login");
            $stmt->execute(['id_login' => $id_login]);
            
            // Créer le nouveau jeton
            $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);
            $stmt = $this->pdo->prepare(
                "INSERT INTO password_reset_tokens (id_login, token_hash, expires_at) VALUES (:id_login, :token_hash, :expires_at)"
            );
            return $stmt->execute([
                'id_login' => $id_login,
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt
            ]);
        } catch (\Exception $e) {
            error_log("Erreur lors de la création du jeton de réinitialisation: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Trouve un jeton de réinitialisation par ID de connexion
     * @param int $id_login L'ID de connexion de l'utilisateur
     * @return array|null Données du jeton ou null si non trouvé
     */
    public function findResetToken(int $id_login): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM password_reset_tokens WHERE id_login = :id_login LIMIT 1"
        );
        $stmt->execute(['id_login' => $id_login]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Marque un jeton de réinitialisation comme utilisé
     * @param int $tokenId L'ID du jeton
     * @return bool True si succès, false sinon
     */
    public function markResetTokenUsedById(int $tokenId): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE password_reset_tokens SET used_at = NOW() WHERE id = :id"
        );
        return $stmt->execute(['id' => $tokenId]);
    }
}