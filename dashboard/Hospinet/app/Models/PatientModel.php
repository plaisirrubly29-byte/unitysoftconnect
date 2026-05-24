<?php
/**
 * Modèle Patient selon spécifications officielles
 * 
 * Structure :
 * - Id_patient (PK)
 * - Id_utilisateur (FK) ← REFERENCES Utilisateur
 * 
 * Relations :
 * - Utilisateur (1:1)
 * - Consultation (1:N)
 * - Hospitalisation (1:N)
 */
namespace App\Models;

class PatientModel extends BaseModel {
    protected string $table = 'patient';
    
    public function getAllPatients(): array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("
            SELECT p.*, u.nom, u.prenom, u.email, u.telephone, u.adresse, u.date_naissance
            FROM {$this->table} p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function getPatientById(int $id): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("
            SELECT p.*, u.nom, u.prenom, u.email, u.telephone, u.adresse, u.date_naissance
            FROM {$this->table} p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            WHERE p.id_patient = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
    
    public function getPatientByUserId(int $userId): ?array {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("
            SELECT p.*, u.nom, u.prenom, u.email, u.telephone, u.adresse, u.date_naissance
            FROM {$this->table} p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            WHERE p.id_utilisateur = :user_id
            LIMIT 1
        ");
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): bool {
        // Validation des champs obligatoires
        if (!isset($data['id_utilisateur']) || empty($data['id_utilisateur'])) {
            throw new \InvalidArgumentException("L'id_utilisateur est obligatoire");
        }
        
        $pdo = self::getConnection();
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($data);
    }
    
    public function update(int $id, array $data): bool {
        $pdo = self::getConnection();
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "$key = :$key";
        }
        $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE id_patient = :id_patient";
        $data['id_patient'] = $id;
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("DELETE FROM {$this->table} WHERE id_patient = :id");
        return $stmt->execute(['id' => $id]);
    }
}