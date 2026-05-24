<?php
namespace App\Models;

class PersonnelHospitalierModel extends BaseModel {
    protected string $table = 'Personnel_Hospitalier';

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_personnel_hospitalier = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? array_merge([
            'nom' => '',
            'prenom' => '',
            'fonction' => '',
            'categorie' => '',
            'specialite' => '',
            'departement' => '',
            'statut' => 'Actif'
        ], $row) : null;
    }

    public function findByEtablissement(int $etablissementId): array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_etablissement = :etablissement_id ORDER BY nom, prenom");
        $stmt->execute(['etablissement_id' => $etablissementId]);
        $results = $stmt->fetchAll();
        
        // S'assurer que chaque personnel a toutes les clés
        foreach ($results as &$personnel) {
            $personnel = array_merge([
                'nom' => '',
                'prenom' => '',
                'fonction' => '',
                'categorie' => '',
                'specialite' => '',
                'departement' => '',
                'statut' => 'Actif'
            ], $personnel);
        }
        
        return $results;
    }

    public function findByCategorie(int $etablissementId, string $categorie): array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_etablissement = :etablissement_id AND categorie = :categorie ORDER BY nom, prenom");
        $stmt->execute([
            'etablissement_id' => $etablissementId,
            'categorie' => $categorie
        ]);
        $results = $stmt->fetchAll();
        
        // S'assurer que chaque personnel a toutes les clés
        foreach ($results as &$personnel) {
            $personnel = array_merge([
                'nom' => '',
                'prenom' => '',
                'fonction' => '',
                'categorie' => '',
                'specialite' => '',
                'departement' => '',
                'statut' => 'Actif'
            ], $personnel);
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
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $set) . " WHERE id_personnel_hospitalier = :id_personnel_hospitalier";
        $data['id_personnel_hospitalier'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id_personnel_hospitalier = :id");
        return $stmt->execute(['id' => $id]);
    }
}