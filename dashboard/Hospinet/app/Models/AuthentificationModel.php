<?php
/**
 * Modèle Authentification selon spécifications officielles
 * 
 * Structure :
 * - Id_authentification (PK)
 * - Id_utilisateur (FK) ← REFERENCES Utilisateur
 * - Id_role (FK) ← REFERENCES Role
 * - Id_etablissement (FK) ← REFERENCES Etablissement
 * - Date_connexion
 * - Date_deconnexion
 * - Adresse_ip
 * - Appareil
 * - Statut_session
 * 
 * Relations :
 * - Utilisateur (N:1)
 * - Role (N:1)
 * - Etablissement (N:1)
 */
namespace App\Models;

class AuthentificationModel extends BaseModel {
    protected string $table = 'authentification';
    
    public function createSession(array $data): bool {
        // Validation des champs obligatoires
        $requiredFields = ['id_utilisateur', 'id_role', 'adresse_ip', 'appareil'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Le champ $field est obligatoire");
            }
        }
        
        // Valeurs par défaut
        $data['date_connexion'] = $data['date_connexion'] ?? date('Y-m-d H:i:s');
        $data['statut_session'] = $data['statut_session'] ?? 'active';
        
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }
    
    public function closeSession(int $id): bool {
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET date_deconnexion = :date_deco, statut_session = 'expiree' WHERE id_authentification = :id");
        return $stmt->execute([
            'date_deco' => date('Y-m-d H:i:s'),
            'id' => $id
        ]);
    }
    
    public function getUserSessions(int $userId): array {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id_utilisateur = :user_id ORDER BY date_connexion DESC");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }
    
    public function getActiveSessions(): array {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE statut_session = 'active'");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }
    
    public function getByEstablishment(int $etablissementId): array {
        $stmt = $this->pdo->prepare("SELECT a.*, u.nom, u.prenom, u.email FROM {$this->table} a LEFT JOIN utilisateur u ON a.id_utilisateur = u.id_utilisateur WHERE a.id_etablissement = :etab_id ORDER BY a.date_connexion DESC");
        $stmt->execute(['etab_id' => $etablissementId]);
        return $stmt->fetchAll() ?: [];
    }
    
    public function update(int $id, array $data): bool {
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "$key = :$key";
        }
        $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE id_authentification = :id_authentification";
        $data['id_authentification'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }
    
    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id_authentification = :id");
        return $stmt->execute(['id' => $id]);
    }
}

