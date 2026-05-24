<?php
/**
 * UML: Association (Patient subit Hospitalisation, Lit est occupé par Hospitalisation)
 * Multiplicité : Patient (1) → Hospitalisation (0..*), Hospitalisation (1) → Patient (1)
 * Multiplicité : Lit (1) → Hospitalisation (0..*), Hospitalisation (1) → Lit (1)
 */

namespace App\Models;

class HospitalisationModel extends BaseModel {
    public function listAll(): array {
        $stmt = $this->pdo->prepare("SELECT d.id_dossier, d.id_patient, d.id_medecin, d.departement, d.chambre_no, d.lit_no, d.date_entree, d.date_sortie, u.nom, u.prenom FROM dossier_patient d LEFT JOIN Patient p ON d.id_patient = p.id_patient LEFT JOIN Utilisateur u ON p.id_utilisateur = u.id_utilisateur WHERE d.chambre_no <> '' OR d.lit_no <> '' ORDER BY d.date_entree DESC");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function listByEtablissement(int $etablissementId): array {
        $stmt = $this->pdo->prepare("SELECT d.id_dossier, d.id_patient, d.id_medecin, d.departement, d.chambre_no, d.lit_no, d.date_entree, d.date_sortie, u.nom, u.prenom 
                                    FROM dossier_patient d 
                                    LEFT JOIN Patient p ON d.id_patient = p.id_patient 
                                    LEFT JOIN Utilisateur u ON p.id_utilisateur = u.id_utilisateur 
                                    WHERE (d.chambre_no <> '' OR d.lit_no <> '') 
                                    AND p.id_etablissement = :etab_id 
                                    ORDER BY d.date_entree DESC");
        $stmt->execute(['etab_id' => $etablissementId]);
        return $stmt->fetchAll() ?: [];
    }

    public function listActiveByMedecinLogin(int $loginId): array {
        $sql = "SELECT d.id_dossier, d.id_patient, d.id_medecin, d.departement, d.chambre_no, d.lit_no, d.date_entree, d.date_sortie, u.nom, u.prenom
                FROM dossier_patient d
                LEFT JOIN Patient p ON d.id_patient = p.id_patient
                LEFT JOIN Utilisateur u ON p.id_utilisateur = u.id_utilisateur
                WHERE (d.chambre_no <> '' OR d.lit_no <> '') AND (d.date_sortie IS NULL)
                  AND (d.id_login = :lid1 OR d.id_medecin IN (
                        SELECT m.id_medecin FROM Login lg JOIN Utilisateur uu ON lg.id_utilisateur=uu.id_utilisateur JOIN Personnel pr ON uu.id_utilisateur=pr.id_utilisateur JOIN Medecin m ON pr.id_personnel=m.id_personnel WHERE lg.id_login=:lid2
                  ))
                ORDER BY d.date_entree DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['lid1' => $loginId, 'lid2' => $loginId]);
        return $stmt->fetchAll() ?: [];
    }

    public function getById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT d.*, u.nom, u.prenom FROM dossier_patient d LEFT JOIN Patient p ON d.id_patient = p.id_patient LEFT JOIN Utilisateur u ON p.id_utilisateur = u.id_utilisateur WHERE d.id_dossier = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createAdmission(int $idPatient, int $idMedecin, int $idLogin, array $data): int {
        $stmt = $this->pdo->prepare("INSERT INTO dossier_patient (id_patient, id_medecin, departement, chambre_no, lit_no, date_entree, id_login, date_enregistrement) VALUES (:id_patient, :id_medecin, :departement, :chambre_no, :lit_no, :date_entree, :id_login, NOW())");
        $stmt->execute([
            'id_patient' => $idPatient,
            'id_medecin' => $idMedecin,
            'departement' => $data['departement'] ?? '',
            'chambre_no' => $data['chambre_no'] ?? '',
            'lit_no' => $data['lit_no'] ?? '',
            'date_entree' => $data['date_entree'] ?? date('Y-m-d H:i:s'),
            'id_login' => $idLogin
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function discharge(int $idDossier): bool {
        $stmt = $this->pdo->prepare("UPDATE dossier_patient SET date_sortie = NOW() WHERE id_dossier = :id");
        return $stmt->execute(['id' => $idDossier]);
    }

    public function transfer(int $idDossier, array $data): bool {
        $stmt = $this->pdo->prepare("UPDATE dossier_patient SET departement = :departement, chambre_no = :chambre_no, lit_no = :lit_no WHERE id_dossier = :id");
        return $stmt->execute([
            'departement' => $data['departement'] ?? '',
            'chambre_no' => $data['chambre_no'] ?? '',
            'lit_no' => $data['lit_no'] ?? '',
            'id' => $idDossier
        ]);
    }
}

