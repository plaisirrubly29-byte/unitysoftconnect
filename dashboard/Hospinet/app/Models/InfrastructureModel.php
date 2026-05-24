<?php
namespace App\Models;

class InfrastructureModel extends BaseModel {
    protected string $table = 'Infrastructures';

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_infrastructure = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? array_merge([
            'nom_infrastructure' => '',
            'type_infrastructure' => '',
            'capacite' => 0,
            'responsable' => '',
            'statut' => 'Actif'
        ], $row) : null;
    }

    public function findByEtablissement(int $etablissementId): array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_etablissement = :etablissement_id ORDER BY nom_infrastructure");
        $stmt->execute(['etablissement_id' => $etablissementId]);
        $results = $stmt->fetchAll();
        
        // S'assurer que chaque infrastructure a toutes les clés
        foreach ($results as &$infrastructure) {
            $infrastructure = array_merge([
                'nom_infrastructure' => '',
                'type_infrastructure' => '',
                'capacite' => 0,
                'responsable' => '',
                'statut' => 'Actif'
            ], $infrastructure);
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
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $set) . " WHERE id_infrastructure = :id_infrastructure";
        $data['id_infrastructure'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id_infrastructure = :id");
        return $stmt->execute(['id' => $id]);
    }
}