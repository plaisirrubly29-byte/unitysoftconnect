<?php
/**
 * Modèle Medecin selon spécifications officielles
 * 
 * Structure :
 * - Id_medecin (PK)
 * - Id_Personnel (FK) ← REFERENCES Personnel
 * - Id_Specialite (FK) ← REFERENCES Specialite
 * 
 * Relations :
 * - Personnel (1:1)
 * - Specialite (1:1)
 * - Consultation (1:N)
 * - Hospitalisation (1:N)
 */
namespace App\Models;

class MedecinModel extends BaseModel {
    protected string $table = 'medecin';
    
    public function getAllMedecins(): array {
        $stmt = $this->pdo->prepare("SELECT m.*, p.nom, p.prenom FROM {$this->table} m LEFT JOIN personnel p ON m.id_personnel = p.id_personnel");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }
    
    public function getMedecinById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT m.*, p.nom, p.prenom, s.nom_specialite FROM {$this->table} m LEFT JOIN personnel p ON m.id_personnel = p.id_personnel LEFT JOIN specialite s ON m.id_specialite = s.id_specialite WHERE m.id_medecin = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
    
    public function getMedecinByPersonnelId(int $personnelId): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id_personnel = :personnel_id");
        $stmt->execute(['personnel_id' => $personnelId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
    
    public function getMedecinsBySpecialite(int $specialiteId): array {
        $stmt = $this->pdo->prepare("SELECT m.*, p.nom, p.prenom FROM {$this->table} m LEFT JOIN personnel p ON m.id_personnel = p.id_personnel WHERE m.id_specialite = :specialite_id");
        $stmt->execute(['specialite_id' => $specialiteId]);
        return $stmt->fetchAll() ?: [];
    }
    
    public function create(array $data): bool {
        // Validation des champs obligatoires
        $requiredFields = ['id_personnel', 'id_specialite'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Le champ $field est obligatoire");
            }
        }
        
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }
    
    public function update(int $id, array $data): bool {
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "$key = :$key";
        }
        $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE id_medecin = :id_medecin";
        $data['id_medecin'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }
    
    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id_medecin = :id");
        return $stmt->execute(['id' => $id]);
    }
}

