-- Migration to add agent validation workflow
-- 1. Update utilisateur table to add enum status
ALTER TABLE utilisateur 
MODIFY COLUMN statut ENUM('en_attente', 'actif', 'refuse') DEFAULT 'en_attente';

-- 2. Create agent_validation table
CREATE TABLE IF NOT EXISTS agent_validation (
    id_validation INT AUTO_INCREMENT PRIMARY KEY,
    id_agent INT NOT NULL,
    id_compagnie INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    date_expiration DATETIME,
    statut ENUM('en_attente', 'valide', 'refuse') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_agent) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    FOREIGN KEY (id_compagnie) REFERENCES compagnie(id_compagnie) ON DELETE CASCADE,
    UNIQUE KEY unique_token (token)
);

-- 3. Add index for better performance
CREATE INDEX idx_agent_validation_token ON agent_validation(token);
CREATE INDEX idx_agent_validation_statut ON agent_validation(statut);
CREATE INDEX idx_utilisateur_statut ON utilisateur(statut);