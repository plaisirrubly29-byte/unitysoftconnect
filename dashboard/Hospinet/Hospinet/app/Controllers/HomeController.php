<?php
namespace App\Controllers;
use App\Models\UserModel;
use App\Core\Request;
class HomeController extends BaseController {
        public function notifications(Request $request = null): void {
            $this->render('pages/notifications', [], 'Notifications');
        }
    public function index(Request $request): void {
        // Si l'utilisateur est connecté, rediriger vers le dashboard
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
            return;
        }
        
        $userModel = new UserModel();
        $countUsers = $userModel->countAll();
        // Utiliser le layout standard, pas le layout auth
        $this->render('home/index', ['countUsers' => $countUsers], 'default');
    }

    public function contact(Request $request = null): void {
        $this->render('pages/contact', [], 'Contact & Support');
    }
        public function profile(Request $request = null): void {
            // Récupérer les infos de session utilisateur
            $userSession = $_SESSION['user'] ?? null;
            $userDetails = null;
            if ($userSession && isset($userSession['id'])) {
                $userModel = new UserModel();
                $userDetails = $userModel->findById((int)$userSession['id']);
            }
            $this->render('pages/profile', [
                'userSession' => $userSession,
                'userDetails' => $userDetails
            ], 'Profil Utilisateur');
        }
}
