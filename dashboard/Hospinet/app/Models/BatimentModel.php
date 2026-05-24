<?php
namespace App\Models;

class BatimentModel extends BaseModel {
    
    /**
     * Créer un nouveau bâtiment
     */
    public function create(array $data): bool {
        try {
            // Validation : le responsable est obligatoire
            if (empty($data['idresponsable'])) {
                error_log("BatimentModel::create - Erreur : idresponsable manquant");
                return false;
            }
            
            $sql = "INSERT INTO batiments (nomBatiment, Localisation, capacite, idresponsable, statut, idEtablissement) 
                    VALUES (:nomBatiment, :Localisation, :capacite, :idresponsable, :statut, :idEtablissement)";
            
            $stmt = $this->pdo->prepare($sql);
            
            return $stmt->execute([
                ':nomBatiment' => $data['nomBatiment'],
                ':Localisation' => $data['Localisation'] ?? null,
                ':capacite' => !empty($data['capacite']) ? (int)$data['capacite'] : null,
                ':idresponsable' => (int)$data['idresponsable'],
                ':statut' => $data['statut'] ?? 'Actif',
                ':idEtablissement' => $data['idEtablissement']
            ]);
        } catch (\PDOException $e) {
            error_log("Erreur création bâtiment: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer tous les bâtiments d'un établissement
     */
    public function findByEtablissement(int $idEtablissement): array {
        try {
            $sql = "SELECT b.*, u.nom as responsable_nom, u.prenom as responsable_prenom
                    FROM batiments b
                    LEFT JOIN utilisateur u ON b.idresponsable = u.id_utilisateur
                    WHERE b.idEtablissement = :idEtablissement
                    ORDER BY b.nomBatiment";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':idEtablissement' => $idEtablissement]);
            
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("Erreur récupération bâtiments: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Récupérer un bâtiment par ID
     */
    public function findById(int $id): ?array {
        try {
            $sql = "SELECT b.*, u.nom as responsable_nom, u.prenom as responsable_prenom
                    FROM batiments b
                    LEFT JOIN utilisateur u ON b.idresponsable = u.id_utilisateur
                    WHERE b.idBatiment = :id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result ?: null;
        } catch (\PDOException $e) {
            error_log("Erreur récupération bâtiment: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Mettre à jour un bâtiment
     */
    public function update(int $id, array $data): bool {
        try {
            $sql = "UPDATE batiments 
                    SET nomBatiment = :nomBatiment,
                        Localisation = :Localisation,
                        idresponsable = :idresponsable,
                        statut = :statut
                    WHERE idBatiment = :id";
            
            $stmt = $this->pdo->prepare($sql);
            
            return $stmt->execute([
                ':id' => $id,
                ':nomBatiment' => $data['nomBatiment'],
                ':Localisation' => $data['Localisation'] ?? null,
                ':idresponsable' => $data['idresponsable'] ?? null,
                ':statut' => $data['statut'] ?? 'Actif'
            ]);
        } catch (\PDOException $e) {
            error_log("Erreur mise à jour bâtiment: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Supprimer un bâtiment
     */
    public function delete(int $id): bool {
        try {
            $sql = "DELETE FROM batiments WHERE idBatiment = :id";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([':id' => $id]);
        } catch (\PDOException $e) {
            error_log("Erreur suppression bâtiment: " . $e->getMessage());
            return false;
        }
    }
}
