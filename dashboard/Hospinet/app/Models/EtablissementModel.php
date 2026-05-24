<?php
/**
 * UML: Composition (Etablissement contient Bâtiment)
 * UML: Association (Etablissement possède ServiceMedical)
 * Multiplicité : 1 Etablissement → 1..* Bâtiment, 1 Bâtiment → 1 Etablissement
 */

namespace App\Models;

class EtablissementModel extends BaseModel {
    protected string $table = 'etablissement';

    public function countAll(): int {
        $stmt = $this->pdo->query("SELECT COUNT(*) as c FROM `{$this->table}`");
        $row = $stmt->fetch();
        return (int) ($row['c'] ?? 0);
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_etablissement = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? array_merge([
            'nom' => '',
            'adresse' => '',
            'ville' => '',
            'code_postal' => '',
            'telephone' => '',
            'email' => '',
            'type' => '',
            'statut' => 'Actif',
            'region' => '',
            'pays' => 'France',
            'site_web' => '',
            'nombre_lits' => 0,
            'nombre_services' => 0,
            'nombre_personnel' => 0,
            'services_specialises' => '',
            'directeur_nom' => '',
            'coordonnees_geographiques' => '',
            'pharmacie_hospitaliere' => false,
            'code_ministere_sante' => ''
        ], $row) : null;
    }

    public function findAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM `{$this->table}` ORDER BY nom");
        $results = $stmt->fetchAll();
        
        // S'assurer que chaque établissement a toutes les clés
        foreach ($results as &$etablissement) {
            $etablissement = array_merge([
                'nom' => '',
                'adresse' => '',
                'ville' => '',
                'code_postal' => '',
                'telephone' => '',
                'email' => '',
                'type' => '',
                'statut' => 'Actif',
                'region' => '',
                'pays' => 'France',
                'site_web' => '',
                'nombre_lits' => 0,
                'nombre_services' => 0,
                'nombre_personnel' => 0,
                'services_specialises' => '',
                'directeur_nom' => '',
                'coordonnees_geographiques' => '',
                'pharmacie_hospitaliere' => false,
                'code_ministere_sante' => ''
            ], $etablissement);
        }
        
        return $results;
    }

    public function findByStatus(string $status): array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE statut = :status ORDER BY nom");
        $stmt->execute(['status' => $status]);
        $results = $stmt->fetchAll();
        
        // S'assurer que chaque établissement a toutes les clés
        foreach ($results as &$etablissement) {
            $etablissement = array_merge([
                'nom' => '',
                'adresse' => '',
                'ville' => '',
                'code_postal' => '',
                'telephone' => '',
                'email' => '',
                'type' => '',
                'statut' => 'Actif',
                'region' => '',
                'pays' => 'France',
                'site_web' => '',
                'nombre_lits' => 0,
                'nombre_services' => 0,
                'nombre_personnel' => 0,
                'services_specialises' => '',
                'directeur_nom' => '',
                'coordonnees_geographiques' => '',
                'pharmacie_hospitaliere' => false,
                'code_ministere_sante' => ''
            ], $etablissement);
        }
        
        return $results;
    }

    public function create(array $data): bool {
        // Ajouter la date de création
        $data['date_creation'] = date('Y-m-d H:i:s');
        
        // S'assurer que les champs booléens sont correctement formatés
        if (isset($data['pharmacie_hospitaliere'])) {
            $data['pharmacie_hospitaliere'] = (bool) $data['pharmacie_hospitaliere'] ? 1 : 0;
        }
        
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO `{$this->table}` ($columns) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool {
        // S'assurer que les champs booléens sont correctement formatés
        if (isset($data['pharmacie_hospitaliere'])) {
            $data['pharmacie_hospitaliere'] = (bool) $data['pharmacie_hospitaliere'] ? 1 : 0;
        }
        
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "`$key` = :$key";
        }
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $set) . " WHERE id_etablissement = :id_etablissement";
        $data['id_etablissement'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id_etablissement = :id");
        return $stmt->execute(['id' => $id]);
    }
    
    public function findByCode(string $code): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE code = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return $row ? array_merge([
            'nom' => '',
            'adresse' => '',
            'ville' => '',
            'code_postal' => '',
            'telephone' => '',
            'email' => '',
            'type' => '',
            'statut' => 'Actif',
            'region' => '',
            'pays' => 'France',
            'site_web' => '',
            'nombre_lits' => 0,
            'nombre_services' => 0,
            'nombre_personnel' => 0,
            'services_specialises' => '',
            'directeur_nom' => '',
            'coordonnees_geographiques' => '',
            'pharmacie_hospitaliere' => false,
            'code_ministere_sante' => ''
        ], $row) : null;
    }
}