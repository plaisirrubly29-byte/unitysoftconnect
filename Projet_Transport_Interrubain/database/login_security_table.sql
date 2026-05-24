-- Table pour la gestion de la sécurité des connexions
-- Limite les tentatives de connexion pour prévenir les attaques par force brute

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempts INT DEFAULT 1,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    locked_until TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Index pour améliorer les performances
    INDEX idx_username (username),
    INDEX idx_ip (ip_address),
    INDEX idx_locked_until (locked_until),
    INDEX idx_username_ip (username, ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Description:
-- id: Identifiant unique de chaque tentative
-- username: Nom d'utilisateur concerné
-- ip_address: Adresse IP de l'utilisateur (protection supplémentaire)
-- attempts: Nombre de tentatives échouées
-- last_attempt: Horodatage de la dernière tentative
-- locked_until: Moment où le blocage expire (NULL si non bloqué)
-- created_at: Horodatage de création de l'enregistrement

-- Configuration de sécurité:
-- Maximum 3 tentatives échouées
-- Blocage pendant 30 secondes
-- Suivi par combinaison username + IP
-- Nettoyage automatique des anciens enregistrements

-- Exemple d'utilisation:
-- Après 3 tentatives échouées, l'utilisateur est bloqué pendant 30 secondes
-- Les tentatives réussies réinitialisent le compteur
-- Le blocage expire automatiquement après 30 secondes