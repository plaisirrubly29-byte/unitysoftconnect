<?php
/**
 * UML: Association (ServiceMedical localisé dans Bâtiment)
 * Multiplicité : 1 Bâtiment → 0..* ServiceMedical, 1 ServiceMedical → 1 Bâtiment
 */

namespace App\Models;

class ServiceMedicalModel extends BaseModel {
    protected string $table = 'Services_Medicaux';

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_service = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? array_merge([
            'nom_service' => '',
            'type_service' => '',
            'capacite_lits' => 0,
            'nombre_personnel' => 0,
            'responsable' => '',
            'statut' => 'Actif'
        ], $row) : null;
    }

    public function findByEtablissement(int $etablissementId): array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_etablissement = :etablissement_id ORDER BY nom_service");
        $stmt->execute(['etablissement_id' => $etablissementId]);
        $results = $stmt->fetchAll();
        
        // S'assurer que chaque service a toutes les clés
        foreach ($results as &$service) {
            $service = array_merge([
                'nom_service' => '',
                'type_service' => '',
                'capacite_lits' => 0,
                'nombre_personnel' => 0,
                'responsable' => '',
                'statut' => 'Actif'
            ], $service);
        }
        
        return $results;
    }

    public function create(array $data): bool {
        $data['date_creation'] = date('Y-m-d H:i:s');
        
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO `{$this->table}` ($columns) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool {
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "`$key` = :$key";
        }
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $set) . " WHERE id_service = :id_service";
        $data['id_service'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id_service = :id");
        return $stmt->execute(['id' => $id]);
    }
}