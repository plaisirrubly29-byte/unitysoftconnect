<?php
namespace App\Controllers;

use App\Core\Request;

class HospitalController extends BaseController
{
    /**
     * Affiche la page d'accueil pour les hôpitaux (liste de tous les hôpitaux)
     */
    public function index(Request $request = null): void
    {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            error_log("HospitalController: User not authenticated, redirecting to login");
            $this->redirect('/login');
            return;
        }

        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId) {
            // Si c'est un administrateur local, rediriger directement vers son hôpital
            $this->redirect('/hospitals/' . $authEtabId);
            return;
        }

        // Récupérer tous les hôpitaux actifs
        $etablissementModel = new \App\Models\EtablissementModel();
        $hospitals = $etablissementModel->findByStatus('Actif');

        // Données à passer à la vue
        $data = [
            'hospitals' => $hospitals
        ];

        $this->render('pages/hospitals/index', $data, 'Hôpitaux - HospiNet');
    }

    /**
     * Affiche les détails d'un hôpital spécifique
     */
    public function show(Request $request = null, int $id): void
    {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            error_log("HospitalController: User not authenticated, redirecting to login");
            $this->redirect('/login');
            return;
        }

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $id) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à voir cet établissement.';
            $this->redirect('/hospitals/' . $authEtabId);
            return;
        }

        // Récupérer les détails de l'hôpital
        $etablissementModel = new \App\Models\EtablissementModel();
        $hospital = $etablissementModel->findById($id);

        if (!$hospital) {
            error_log("HospitalController: Hospital not found with ID " . $id);
            $this->redirect('/hospitals');
            return;
        }

        // Récupérer les services de l'hôpital (à implémenter selon la structure de la base de données)
        $services = $this->getHospitalServices($id);
        
        // Récupérer les chambres de l'hôpital (à implémenter selon la structure de la base de données)
        $chambres = $this->getHospitalRooms($id);

        // Récupérer les médecins disponibles pour l'hôpital (à implémenter selon la structure de la base de données)
        $medecins = $this->getHospitalMedecins($id);

        // Vérifier si l'utilisateur est un patient dans cet hôpital
        $isPatient = $this->isUserPatientInHospital($_SESSION['user']['id'], $id);

        // Données à passer à la vue
        $data = [
            'hospital' => $hospital,
            'services' => $services,
            'chambres' => $chambres,
            'medecins' => $medecins,
            'isPatient' => $isPatient
        ];

        $this->render('pages/hospitals/show', $data, $hospital['nom'] . ' - HospiNet');
    }

    /**
     * Récupère les services d'un hôpital
     */
    private function getHospitalServices(int $hospitalId): array
    {
        // Récupérer les services de l'hôpital
        // Pour l'instant, utiliser une requête directe
        try {
            $pdo = \App\Models\BaseModel::getConnection();
            $query = "SELECT DISTINCT departement as service_name FROM personnel WHERE id_etablissement = :hospital_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([':hospital_id' => $hospitalId]);
            $results = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            
            // Ajouter des services génériques si aucun service spécifique n'est trouvé
            if (empty($results)) {
                $genericServices = [
                    ['service_name' => 'Médecine Générale'],
                    ['service_name' => 'Pédiatrie'],
                    ['service_name' => 'Chirurgie'],
                    ['service_name' => 'Pédiatrie'],
                    ['service_name' => 'Maternité'],
                    ['service_name' => 'Pharmacie'],
                    ['service_name' => 'Laboratoire'],
                    ['service_name' => 'Radiologie']
                ];
                return $genericServices;
            }
            
            return $results;
        } catch (\Exception $e) {
            error_log("Erreur lors de la récupération des services: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les chambres d'un hôpital
     */
    private function getHospitalRooms(int $hospitalId): array
    {
        // Récupérer les chambres de l'hôpital
        // Pour l'instant, utiliser une requête directe
        try {
            $pdo = \App\Models\BaseModel::getConnection();
            $query = "SELECT DISTINCT chambre_no as room_number, lit_no as bed_number, departement as department FROM dossier_patient WHERE id_login IN (SELECT id_login FROM login WHERE id_etablissement = :hospital_id)";
            $stmt = $pdo->prepare($query);
            $stmt->execute([':hospital_id' => $hospitalId]);
            $results = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            
            // Ajouter des chambres génériques si aucune chambre spécifique n'est trouvée
            if (empty($results)) {
                $genericRooms = [
                    ['room_number' => 'A101', 'bed_number' => '1', 'department' => 'Médecine Générale'],
                    ['room_number' => 'A102', 'bed_number' => '2', 'department' => 'Pédiatrie'],
                    ['room_number' => 'B201', 'bed_number' => '1', 'department' => 'Chirurgie'],
                    ['room_number' => 'C301', 'bed_number' => '1', 'department' => 'Maternité']
                ];
                return $genericRooms;
            }
            
            return $results;
        } catch (\Exception $e) {
            error_log("Erreur lors de la récupération des chambres: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les médecins d'un hôpital
     */
    private function getHospitalMedecins(int $hospitalId): array
    {
        // Récupérer les médecins de l'hôpital
        // Pour l'instant, utiliser une requête directe
        try {
            $pdo = \App\Models\BaseModel::getConnection();
            $query = "SELECT DISTINCT u.prenom, u.nom, m.specialite FROM medecin m 
                     JOIN personnel p ON m.id_personnel = p.id_personnel 
                     JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur 
                     JOIN login l ON u.id_utilisateur = l.id_utilisateur 
                     WHERE l.id_etablissement = :hospital_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([':hospital_id' => $hospitalId]);
            $results = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            
            // Ajouter des médecins génériques si aucun médecin spécifique n'est trouvé
            if (empty($results)) {
                $genericMedecins = [
                    ['prenom' => 'Jean', 'nom' => 'Dupont', 'specialite' => 'Médecine Générale'],
                    ['prenom' => 'Marie', 'nom' => 'Claire', 'specialite' => 'Pédiatrie'],
                    ['prenom' => 'Pierre', 'nom' => 'Louis', 'specialite' => 'Chirurgie'],
                    ['prenom' => 'Sophie', 'nom' => 'Jean', 'specialite' => 'Gynécologie']
                ];
                return $genericMedecins;
            }
            
            return $results;
        } catch (\Exception $e) {
            error_log("Erreur lors de la récupération des médecins: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Vérifie si l'utilisateur est un patient dans l'hôpital
     */
    private function isUserPatientInHospital(int $userId, int $hospitalId): bool
    {
        // Vérifier si l'utilisateur est un patient dans l'hôpital
        try {
            $pdo = \App\Models\BaseModel::getConnection();
            
            // Récupérer l'utilisateur connecté
            $query = "SELECT l.id_utilisateur FROM login l WHERE l.id_login = :user_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            $loginInfo = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if (!$loginInfo) {
                return false;
            }
            
            $idUser = $loginInfo['id_utilisateur'];
            
            // Vérifier si l'utilisateur est un patient dans l'hôpital
            $query = "SELECT COUNT(*) as count FROM patient p WHERE p.id_utilisateur = :user_id AND p.id_etablissement = :hospital_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':user_id' => $idUser,
                ':hospital_id' => $hospitalId
            ]);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                return true;
            }
            
            // Vérifier si l'utilisateur est enregistré dans la table Patient_Hospital
            $query = "SELECT COUNT(*) as count FROM patient p 
                     JOIN patient_hospital ph ON p.id_patient = ph.id_patient 
                     WHERE p.id_utilisateur = :user_id AND ph.id_etablissement = :hospital_id AND ph.statut = 'Actif'";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':user_id' => $idUser,
                ':hospital_id' => $hospitalId
            ]);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            return $result['count'] > 0;
        } catch (\Exception $e) {
            error_log("Erreur lors de la vérification du patient dans l'hôpital: " . $e->getMessage());
            return false;
        }
    }
}