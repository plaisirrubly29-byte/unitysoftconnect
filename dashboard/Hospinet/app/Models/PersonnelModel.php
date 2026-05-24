<?php
namespace App\Models;

/**
 * UML: Spécialisation de UserModel (Personnel est un Utilisateur)
 * Héritage UML : PersonnelModel <|-- UserModel
 */
class PersonnelModel extends UserModel {
    protected string $table = 'personnel';

    /**
     * Obtenir tous les membres du personnel avec leurs informations détaillées
     *
     * @return array Liste des membres du personnel
     */
    public function getAllPersonnel(): array {
        $stmt = $this->pdo->prepare("
            SELECT 
                p.*,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.date_naissance,
                l.username,
                l.role,
                l.statut,
                l.id_etablissement,
                m.specialite,
                e.nom as etablissement_nom
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            LEFT JOIN medecin m ON p.id_personnel = m.id_personnel
            LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Obtenir un membre du personnel par son ID
     *
     * @param int $id L'ID du personnel
     * @return array|null Les données du personnel ou null si non trouvé
     */
    public function getPersonnelById(int $id): ?array {
        $stmt = $this->pdo->prepare("
            SELECT 
                p.*,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.date_naissance,
                u.adresse,
                u.sexe,
                l.username,
                l.role,
                l.statut,
                l.id_etablissement,
                m.specialite,
                e.nom as etablissement_nom
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            LEFT JOIN medecin m ON p.id_personnel = m.id_personnel
            LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
            WHERE p.id_personnel = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Obtenir les membres du personnel par rôle
     *
     * @param string $role Le rôle à filtrer
     * @return array Liste des membres du personnel avec ce rôle
     */
    public function getPersonnelByRole(string $role): array {
        $stmt = $this->pdo->prepare("
            SELECT 
                p.*,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                l.username,
                l.role,
                l.statut,
                l.id_etablissement,
                m.specialite,
                e.nom as etablissement_nom
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            LEFT JOIN medecin m ON p.id_personnel = m.id_personnel
            LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
            WHERE l.role = :role
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute(['role' => $role]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Obtenir les statistiques du personnel par rôle
     *
     * @param int|null $etablissementId L'ID de l'établissement pour filtrer
     * @return array Statistiques du personnel par rôle
     */
    public function getPersonnelStats(?int $etablissementId = null): array {
        $sql = "
            SELECT 
                l.role,
                COUNT(*) as count
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            WHERE l.statut = 'Actif'
        ";
        
        $params = [];
        if ($etablissementId !== null) {
            $sql .= " AND l.id_etablissement = :etab_id";
            $params['etab_id'] = $etablissementId;
        }
        
        $sql .= " GROUP BY l.role ORDER BY count DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Obtenir les statistiques du personnel par établissement
     *
     * @param int|null $etablissementId L'ID de l'établissement pour filtrer
     * @return array Statistiques du personnel par établissement
     */
    public function getPersonnelStatsByEtablissement(?int $etablissementId = null): array {
        $sql = "
            SELECT 
                e.nom as etablissement,
                e.type,
                e.id_etablissement,
                COUNT(*) as count
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
            WHERE l.statut = 'Actif'
        ";

        $params = [];
        if ($etablissementId !== null) {
            $sql .= " AND l.id_etablissement = :etab_id";
            $params['etab_id'] = $etablissementId;
        }

        $sql .= " GROUP BY e.id_etablissement ORDER BY count DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Obtenir le personnel d'un établissement spécifique
     */
    public function getPersonnelByEtablissement(int $etablissementId): array {
        $stmt = $this->pdo->prepare("
            SELECT 
                p.*,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.date_naissance,
                l.username,
                l.role,
                l.statut,
                l.id_etablissement,
                m.specialite,
                e.nom as etablissement_nom
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            LEFT JOIN medecin m ON p.id_personnel = m.id_personnel
            LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
            WHERE l.id_etablissement = :etablissement_id
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute(['etablissement_id' => $etablissementId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Rechercher du personnel par nom/prénom dans un établissement
     */
    public function searchPersonnelByEtablissement(int $etablissementId, string $query): array {
        $searchTerm = '%' . $query . '%';
        $stmt = $this->pdo->prepare("
            SELECT 
                u.id_utilisateur as id,
                u.nom,
                u.prenom,
                p.fonction,
                l.role,
                l.statut
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            WHERE l.id_etablissement = :etablissement_id
            AND l.statut = 'Actif'
            AND (u.nom LIKE :search OR u.prenom LIKE :search)
            ORDER BY u.nom, u.prenom
            LIMIT 20
        ");
        $stmt->execute([
            'etablissement_id' => $etablissementId,
            'search' => $searchTerm
        ]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Obtenir le personnel central (non affecté à un hôpital)
     */
    public function getCentralPersonnel(): array {
        $stmt = $this->pdo->prepare("
            SELECT 
                p.*,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.date_naissance,
                l.username,
                l.role,
                l.statut,
                l.id_etablissement,
                m.specialite
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            LEFT JOIN medecin m ON p.id_personnel = m.id_personnel
            WHERE (l.id_etablissement IS NULL OR l.id_etablissement = 0)
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Compter le personnel central
     */
    public function getCentralPersonnelCount(): int {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM personnel p
            LEFT JOIN login l ON p.id_utilisateur = l.id_utilisateur
            WHERE (l.id_etablissement IS NULL OR l.id_etablissement = 0)
        ");
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    /**
     * Compter le personnel pour un établissement
     */
    public function getHospitalPersonnelCount(int $etablissementId): int {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM personnel p
            LEFT JOIN login l ON p.id_utilisateur = l.id_utilisateur
            WHERE l.id_etablissement = :id
        ");
        $stmt->execute(['id' => $etablissementId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Obtenir un établissement par son ID
     *
     * @param int $id L'ID de l'établissement
     * @return array|null Les données de l'établissement ou null si non trouvé
     */
    public function getEtablissementById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM etablissement WHERE id_etablissement = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Obtenir tous les établissements actifs
     */
    public function getAllEtablissements(): array {
        $stmt = $this->pdo->prepare("SELECT * FROM etablissement WHERE statut = 'Actif' ORDER BY nom");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mettre à jour le statut d'un membre du personnel
     *
     * @param int $id L'ID du personnel
     * @param string $statut Le nouveau statut
     * @return bool True si la mise à jour a réussi, false sinon
     */
    public function updateStatus(int $id, string $statut): bool {
        // Mettre à jour le statut dans la table login
        $stmt = $this->pdo->prepare("
            UPDATE login l
            JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
            JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
            SET l.statut = :statut
            WHERE p.id_personnel = :id
        ");
        return $stmt->execute([
            'id' => $id,
            'statut' => $statut
        ]);
    }

    /**
     * Mettre à jour les informations d'un membre du personnel
     *
     * @param int $id L'ID du personnel
     * @param array $data Les données à mettre à jour
     * @return bool True si la mise à jour a réussi, false sinon
     */
    public function updatePersonnel(int $id, array $data): bool {
        try {
            $this->pdo->beginTransaction();
            
            // Mettre à jour les informations de l'utilisateur
            if (isset($data['utilisateur'])) {
                $userStmt = $this->pdo->prepare("
                    UPDATE utilisateur 
                    SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone,
                        date_naissance = :date_naissance, adresse = :adresse, sexe = :sexe
                    WHERE id_utilisateur = (
                        SELECT id_utilisateur FROM personnel WHERE id_personnel = :id
                    )
                ");
                $userStmt->execute(array_merge($data['utilisateur'], ['id' => $id]));
            }
            
            // Mettre à jour les informations du personnel
            if (isset($data['personnel'])) {
                $persStmt = $this->pdo->prepare("
                    UPDATE personnel 
                    SET fonction = :fonction, categorie = :categorie, departement = :departement
                    WHERE id_personnel = :id
                ");
                $persStmt->execute(array_merge($data['personnel'], ['id' => $id]));
            }
            
            // Mettre à jour les informations de connexion
            if (isset($data['login'])) {
                $loginStmt = $this->pdo->prepare("
                    UPDATE login 
                    SET role = :role, id_etablissement = :id_etablissement
                    WHERE id_utilisateur = (
                        SELECT id_utilisateur FROM personnel WHERE id_personnel = :id
                    )
                ");
                $loginStmt->execute(array_merge($data['login'], ['id' => $id]));
            }
            
            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            error_log("Erreur lors de la mise à jour du personnel: " . $e->getMessage());
            return false;
        }
    }
}