<?php
/**
 * UML: Association (Patient subit Consultation, Médecin réalise Consultation)
 * Multiplicité : Patient (1) → Consultation (0..*), Consultation (1) → Patient (1)
 * Multiplicité : Médecin (1) → Consultation (0..*), Consultation (1) → Médecin (1)
 */

namespace App\Models;

class ConsultationModel extends BaseModel {
    public function __construct() { parent::__construct(); $this->ensureTable(); }

    private function ensureTable(): void {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS dossier_patient (
            id_dossier INT AUTO_INCREMENT PRIMARY KEY,
            id_patient INT NOT NULL,
            id_medecin INT NULL,
            symptomes TEXT,
            departement VARCHAR(100),
            chambre_no VARCHAR(20),
            lit_no VARCHAR(20),
            date_entree DATETIME,
            date_sortie DATETIME NULL,
            prescription TEXT,
            id_login INT,
            date_enregistrement DATETIME DEFAULT CURRENT_TIMESTAMP,
            date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function listAll(): array {
        $stmt = $this->pdo->prepare("SELECT d.id_dossier, d.id_patient, d.id_medecin, d.symptomes, d.departement, d.date_entree, d.prescription, d.id_login, u.nom, u.prenom, l.username FROM dossier_patient d LEFT JOIN Patient p ON d.id_patient = p.id_patient LEFT JOIN Utilisateur u ON p.id_utilisateur = u.id_utilisateur LEFT JOIN Login l ON d.id_login = l.id_login ORDER BY d.date_entree DESC");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function listByEtablissement(int $etablissementId): array {
        $stmt = $this->pdo->prepare("SELECT d.id_dossier, d.id_patient, d.id_medecin, d.symptomes, d.departement, d.date_entree, d.prescription, d.id_login, u.nom, u.prenom, l.username 
                                    FROM dossier_patient d 
                                    LEFT JOIN Patient p ON d.id_patient = p.id_patient 
                                    LEFT JOIN Utilisateur u ON p.id_utilisateur = u.id_utilisateur 
                                    LEFT JOIN Login l ON d.id_login = l.id_login 
                                    WHERE p.id_etablissement = :etab_id 
                                    ORDER BY d.date_entree DESC");
        $stmt->execute(['etab_id' => $etablissementId]);
        return $stmt->fetchAll() ?: [];
    }

    public function listByMedecinLogin(int $loginId): array {
        $sql = "SELECT d.id_dossier, d.id_patient, d.id_medecin, d.symptomes, d.departement, d.date_entree, d.prescription, d.id_login, u.nom, u.prenom, l.username
                FROM dossier_patient d
                LEFT JOIN Patient p ON d.id_patient = p.id_patient
                LEFT JOIN Utilisateur u ON p.id_utilisateur = u.id_utilisateur
                LEFT JOIN Login l ON d.id_login = l.id_login
                WHERE d.id_login = :lid1
                   OR d.id_medecin IN (
                        SELECT m.id_medecin
                        FROM Login lg
                        JOIN Utilisateur uu ON lg.id_utilisateur=uu.id_utilisateur
                        JOIN Personnel pr ON uu.id_utilisateur=pr.id_utilisateur
                        JOIN Medecin m ON pr.id_personnel=m.id_personnel
                        WHERE lg.id_login=:lid2
                   )
                ORDER BY d.date_entree DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['lid1' => $loginId, 'lid2' => $loginId]);
        return $stmt->fetchAll() ?: [];
    }

    public function getById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT d.*, u.nom, u.prenom, l.username FROM dossier_patient d LEFT JOIN Patient p ON d.id_patient = p.id_patient LEFT JOIN Utilisateur u ON p.id_utilisateur = u.id_utilisateur LEFT JOIN Login l ON d.id_login = l.id_login WHERE d.id_dossier = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
