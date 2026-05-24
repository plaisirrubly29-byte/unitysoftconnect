<?php
/**
 * Modèle Utilisateur selon spécifications officielles
 * 
 * Structure :
 * - Id_utilisateur (PK)
 * - Nom
 * - Prenom
 * - Email
 * - Mot_de_passe
 * - Date_inscription
 * - Statut_compte
 * 
 * Relations :
 * - Patient (1:1)
 * - Authentification (1:N)
 */
namespace App\Models;

class UserModel extends BaseModel {
    protected string $table = 'utilisateur';

    public function countAll(): int {
        $stmt = $this->pdo->query("SELECT COUNT(*) as c FROM `{$this->table}`");
        $row = $stmt->fetch();
        return (int) ($row['c'] ?? 0);
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_utilisateur = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
    
    public function findByEmail(string $email): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
    
    public function findByStatus(string $statut): array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE statut_compte = :statut");
        $stmt->execute(['statut' => $statut]);
        return $stmt->fetchAll();
    }

    public function findAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM `{$this->table}`");
        return $stmt->fetchAll();
    }

    public function create(array $data): bool {
        // Validation des champs obligatoires
        $requiredFields = ['nom', 'prenom', 'email', 'mot_de_passe'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Le champ $field est obligatoire");
            }
        }
        
        // Hash du mot de passe
        if (isset($data['mot_de_passe'])) {
            $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_DEFAULT);
        }
        
        // Valeurs par défaut
        $data['date_inscription'] = $data['date_inscription'] ?? date('Y-m-d H:i:s');
        $data['statut_compte'] = $data['statut_compte'] ?? 'actif';
        
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO `{$this->table}` ($columns) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool {
        // Hash du mot de passe si présent
        if (isset($data['mot_de_passe']) && !empty($data['mot_de_passe'])) {
            $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_DEFAULT);
        } elseif (isset($data['mot_de_passe'])) {
            // Si mot_de_passe est vide, on le retire de la mise à jour
            unset($data['mot_de_passe']);
        }
        
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "`$key` = :$key";
        }
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $set) . " WHERE id_utilisateur = :id_utilisateur";
        $data['id_utilisateur'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id_utilisateur = :id");
        return $stmt->execute(['id' => $id]);
    }
}
