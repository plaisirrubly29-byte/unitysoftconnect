-- ================================
-- Add column for tracking first login/password change requirement
-- ================================

-- Add column to track if user needs to change provisional password
ALTER TABLE utilisateur 
ADD COLUMN first_login_required BOOLEAN DEFAULT TRUE AFTER statut;

-- Add column to track when password was last changed
ALTER TABLE utilisateur 
ADD COLUMN last_password_change TIMESTAMP NULL AFTER first_login_required;

-- Add index for better performance
CREATE INDEX idx_utilisateur_first_login ON utilisateur(first_login_required);

-- Set existing users as not requiring first login (they already have accounts)
UPDATE utilisateur SET first_login_required = FALSE WHERE id_utilisateur > 0;

-- Description:
-- first_login_required: TRUE = user must change password on first login
--                      FALSE = user can access dashboard normally
-- last_password_change: Timestamp of last password modification