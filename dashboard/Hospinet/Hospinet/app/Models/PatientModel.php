<?php
namespace App\Models;

class PatientModel extends BaseModel {
    public function getAllPatients(): array {
        $stmt = $this->pdo->prepare("SELECT l.id_login, l.username, l.role, l.statut, u.nom, u.prenom, u.email, u.telephone, u.date_naissance FROM login l LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur WHERE l.role = 'Patient' ORDER BY u.nom, u.prenom");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function getPatientByLoginId(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT l.id_login, l.username, l.role, l.statut, u.* FROM login l LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur WHERE l.id_login = :id AND l.role = 'Patient' LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updatePatient(int $loginId, array $data): bool {
        $stmt = $this->pdo->prepare("SELECT id_utilisateur FROM login WHERE id_login = :id");
        $stmt->execute(['id' => $loginId]);
        $row = $stmt->fetch();
        if (!$row || empty($row['id_utilisateur'])) return false;
        $idUtilisateur = (int)$row['id_utilisateur'];
        $stmtU = $this->pdo->prepare("UPDATE utilisateur SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone, date_naissance = :date_naissance WHERE id_utilisateur = :id");
        return $stmtU->execute([
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => $data['email'],
            'telephone' => $data['telephone'],
            'date_naissance' => $data['date_naissance'],
            'id' => $idUtilisateur
        ]);
    }

    public function deactivatePatient(int $loginId): bool {
        $stmt = $this->pdo->prepare("UPDATE login SET statut = 'Inactif' WHERE id_login = :id AND role = 'Patient'");
        return $stmt->execute(['id' => $loginId]);
    }
    
    public function registerPatientToHospital(int $patientId, int $hospitalId): bool {
        try {
            // Vérifier si le patient existe
            $stmt = $this->pdo->prepare("SELECT id_patient FROM patient WHERE id_patient = :patient_id");
            $stmt->execute(['patient_id' => $patientId]);
            $patient = $stmt->fetch();
            
            if (!$patient) {
                return false;
            }
            
            // Vérifier si le patient est déjà inscrit dans cet hôpital
            $stmt = $this->pdo->prepare("SELECT id FROM patient_hospital WHERE id_patient = :patient_id AND id_etablissement = :hospital_id");
            $stmt->execute([
                'patient_id' => $patientId,
                'hospital_id' => $hospitalId
            ]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Mettre à jour le statut à 'Actif' si le patient est déjà inscrit
                $stmt = $this->pdo->prepare("UPDATE patient_hospital SET statut = 'Actif', date_inscription = NOW() WHERE id_patient = :patient_id AND id_etablissement = :hospital_id");
                return $stmt->execute([
                    'patient_id' => $patientId,
                    'hospital_id' => $hospitalId
                ]);
            }
            
            // Inscrire le patient dans l'hôpital
            $stmt = $this->pdo->prepare("INSERT INTO patient_hospital (id_patient, id_etablissement, date_inscription, statut) VALUES (:patient_id, :hospital_id, NOW(), 'Actif')");
            return $stmt->execute([
                'patient_id' => $patientId,
                'hospital_id' => $hospitalId
            ]);
        } catch (\Exception $e) {
            error_log("Erreur lors de l'inscription du patient à l'hôpital: " . $e->getMessage());
            return false;
        }
    }
}

