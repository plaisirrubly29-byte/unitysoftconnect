<?php
/**
 * Script pour corriger le flag premier_connexion des utilisateurs existants
 * Met premier_connexion = FALSE pour tous les utilisateurs existants
 * (car ils ont déjà utilisé le système avant l'ajout de cette fonctionnalité)
 */

require_once __DIR__ . '/config/database.php';

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=hospinet;charset=utf8mb4",
        "root",
        ""
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "=== Vérification du champ premier_connexion ===" . PHP_EOL . PHP_EOL;

    // 1. Vérifier l'état actuel
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN premier_connexion = 1 THEN 1 ELSE 0 END) as avec_flag_true,
            SUM(CASE WHEN premier_connexion = 0 THEN 1 ELSE 0 END) as avec_flag_false,
            SUM(CASE WHEN premier_connexion IS NULL THEN 1 ELSE 0 END) as avec_flag_null
        FROM login
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "État actuel :" . PHP_EOL;
    echo "  Total utilisateurs : " . $stats['total'] . PHP_EOL;
    echo "  premier_connexion = TRUE : " . $stats['avec_flag_true'] . PHP_EOL;
    echo "  premier_connexion = FALSE : " . $stats['avec_flag_false'] . PHP_EOL;
    echo "  premier_connexion = NULL : " . $stats['avec_flag_null'] . PHP_EOL;
    echo PHP_EOL;

    // 2. Demander confirmation si des utilisateurs ont le flag à TRUE
    if ($stats['avec_flag_true'] > 0) {
        echo "⚠️  ATTENTION : " . $stats['avec_flag_true'] . " utilisateur(s) ont premier_connexion = TRUE" . PHP_EOL;
        echo "Cela signifie qu'ils seront forcés de changer leur mot de passe à la prochaine connexion." . PHP_EOL;
        echo PHP_EOL;
        
        // Afficher la liste des utilisateurs concernés
        $stmt = $pdo->query("
            SELECT l.id_login, l.username, l.role, u.nom, u.prenom, l.date_creation
            FROM login l
            LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
            WHERE l.premier_connexion = 1
            ORDER BY l.date_creation DESC
        ");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Utilisateurs concernés :" . PHP_EOL;
        foreach ($users as $user) {
            $nom_complet = ($user['nom'] && $user['prenom']) 
                ? $user['prenom'] . ' ' . $user['nom'] 
                : 'N/A';
            echo "  - ID: {$user['id_login']} | Username: {$user['username']} | Rôle: {$user['role']} | Nom: $nom_complet | Créé le: {$user['date_creation']}" . PHP_EOL;
        }
        echo PHP_EOL;

        echo "Voulez-vous mettre premier_connexion = FALSE pour tous les utilisateurs EXISTANTS ?" . PHP_EOL;
        echo "Les utilisateurs créés APRÈS cette correction garderont premier_connexion = TRUE." . PHP_EOL;
        echo PHP_EOL;
        echo "Tapez 'oui' pour continuer, ou 'non' pour annuler : ";
        
        $handle = fopen("php://stdin", "r");
        $response = trim(fgets($handle));
        fclose($handle);

        if (strtolower($response) !== 'oui') {
            echo PHP_EOL . "❌ Opération annulée." . PHP_EOL;
            exit(0);
        }

        // 3. Mettre à jour tous les utilisateurs existants
        $stmt = $pdo->prepare("
            UPDATE login 
            SET premier_connexion = FALSE 
            WHERE premier_connexion = 1 OR premier_connexion IS NULL
        ");
        $stmt->execute();
        $affected = $stmt->rowCount();

        echo PHP_EOL . "✅ Mise à jour effectuée : $affected utilisateur(s) mis à jour." . PHP_EOL;
        
        // 4. Vérifier l'état final
        $stmt = $pdo->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN premier_connexion = 1 THEN 1 ELSE 0 END) as avec_flag_true,
                SUM(CASE WHEN premier_connexion = 0 THEN 1 ELSE 0 END) as avec_flag_false
            FROM login
        ");
        $stats_final = $stmt->fetch(PDO::FETCH_ASSOC);

        echo PHP_EOL . "État final :" . PHP_EOL;
        echo "  Total utilisateurs : " . $stats_final['total'] . PHP_EOL;
        echo "  premier_connexion = TRUE : " . $stats_final['avec_flag_true'] . PHP_EOL;
        echo "  premier_connexion = FALSE : " . $stats_final['avec_flag_false'] . PHP_EOL;
        echo PHP_EOL;
        
        echo "✅ Correction terminée avec succès !" . PHP_EOL;
        echo "Les nouveaux utilisateurs créés à partir de maintenant auront premier_connexion = TRUE." . PHP_EOL;
    } else {
        echo "✅ Tout est correct ! Aucun utilisateur n'a premier_connexion = TRUE." . PHP_EOL;
        echo "Les nouveaux utilisateurs seront automatiquement créés avec premier_connexion = TRUE." . PHP_EOL;
    }

} catch (PDOException $e) {
    echo "❌ Erreur de base de données : " . $e->getMessage() . PHP_EOL;
    exit(1);
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . PHP_EOL;
    exit(1);
}
