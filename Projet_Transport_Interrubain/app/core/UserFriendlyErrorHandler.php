<?php
/**
 * User-Friendly Error Handler
 * Provides simple, comprehensible error messages that hide technical details
 */

class UserFriendlyErrorHandler {
    
    /**
     * Convert technical database errors to user-friendly messages
     * 
     * @param Exception $exception The original exception
     * @param string $operation The operation being performed (optional)
     * @return string User-friendly error message
     */
    public static function getUserFriendlyMessage($exception, $operation = '') {
        $technicalMessage = $exception->getMessage();
        
        // Log the technical error for developers
        ErrorLogger::log("Technical error: " . $technicalMessage, 'ERROR', 'UserFriendlyErrorHandler');
        
        // Map technical errors to user-friendly messages
        if (strpos($technicalMessage, 'Duplicate entry') !== false) {
            if (strpos($technicalMessage, 'email') !== false) {
                return 'Cette adresse email est déjà utilisée par un autre utilisateur.';
            } elseif (strpos($technicalMessage, 'nom_utilisateur') !== false) {
                return 'Ce nom d\'utilisateur est déjà pris. Veuillez en choisir un autre.';
            } else {
                return 'Ces informations sont déjà utilisées. Veuillez vérifier les champs.';
            }
        }
        
        elseif (strpos($technicalMessage, 'Unknown column') !== false) {
            return 'Une mise à jour du système est nécessaire. Veuillez contacter l\'administrateur.';
        }
        
        elseif (strpos($technicalMessage, 'doesn\'t have a default value') !== false) {
            return 'Certains champs obligatoires ne sont pas remplis.';
        }
        
        elseif (strpos($technicalMessage, 'Access denied') !== false) {
            return 'Problème de connexion au système. Veuillez réessayer plus tard.';
        }
        
        elseif (strpos($technicalMessage, 'Unknown database') !== false) {
            return 'Service temporairement indisponible. Veuillez réessayer plus tard.';
        }
        
        elseif (strpos($technicalMessage, 'Connection refused') !== false) {
            return 'Impossible de joindre le service. Veuillez réessayer dans quelques instants.';
        }
        
        elseif (strpos($technicalMessage, 'Integrity constraint violation') !== false) {
            return 'Les données saisies ne respectent pas les règles du système.';
        }
        
        elseif (strpos($technicalMessage, 'foreign key constraint') !== false) {
            return 'Impossible de supprimer cet élément car des éléments dépendants existent.';
        }
        
        elseif (strpos($technicalMessage, 'syntax error') !== false) {
            return 'Erreur de traitement du système. L\'administrateur a été informé.';
        }
        
        // Generic fallback messages based on operation
        switch (strtolower($operation)) {
            case 'user creation':
            case 'create user':
                return 'Impossible de créer l\'utilisateur. Veuillez vérifier les informations saisies.';
                
            case 'user update':
            case 'update user':
                return 'Impossible de modifier l\'utilisateur. Veuillez réessayer.';
                
            case 'user deletion':
            case 'delete user':
                return 'Impossible de supprimer l\'utilisateur. Il peut être protégé ou en cours d\'utilisation.';
                
            case 'user activation':
                return 'Impossible d\'activer cet utilisateur pour le moment.';
                
            case 'user blocking':
                return 'Impossible de bloquer cet utilisateur. Veuillez réessayer.';
                
            case 'data retrieval':
            case 'fetch data':
                return 'Impossible de charger les données. Veuillez actualiser la page.';
                
            case 'email sending':
                return 'Impossible d\'envoyer l\'email. Veuillez vérifier l\'adresse ou réessayer plus tard.';
                
            case 'password reset':
                return 'Impossible de réinitialiser le mot de passe. Veuillez réessayer.';
                
            default:
                return 'Une erreur inattendue s\'est produite. Veuillez réessayer.';
        }
    }
    
    /**
     * Handle database exceptions with user-friendly messages
     * 
     * @param Exception $exception The database exception
     * @param string $operation Description of the operation
     * @param string $context Additional context for logging
     * @return array ['message' => string, 'type' => string]
     */
    public static function handleDatabaseException($exception, $operation = '', $context = '') {
        // Log the full technical error
        ErrorLogger::logDatabaseError($exception, $context);
        
        // Get user-friendly message
        $userMessage = self::getUserFriendlyMessage($exception, $operation);
        
        return [
            'message' => $userMessage,
            'type' => 'error'
        ];
    }
    
    /**
     * Handle general exceptions with appropriate messages
     * 
     * @param Exception $exception The exception
     * @param string $operation Description of the operation
     * @param string $context Additional context
     * @return array ['message' => string, 'type' => string]
     */
    public static function handleGeneralException($exception, $operation = '', $context = '') {
        // Log the error
        ErrorLogger::log("General error in {$operation}: " . $exception->getMessage(), 'ERROR', $context);
        
        // Return generic user-friendly message
        $message = self::getUserFriendlyMessage($exception, $operation);
        
        return [
            'message' => $message,
            'type' => 'error'
        ];
    }
    
    /**
     * Get success message for various operations
     * 
     * @param string $operation The operation performed
     * @return string Success message
     */
    public static function getSuccessMessage($operation) {
        switch (strtolower($operation)) {
            case 'user created':
                return 'Utilisateur créé avec succès.';
                
            case 'user updated':
                return 'Utilisateur modifié avec succès.';
                
            case 'user activated':
                return 'Utilisateur activé avec succès.';
                
            case 'user blocked':
                return 'Utilisateur bloqué avec succès.';
                
            case 'user deleted':
                return 'Utilisateur supprimé avec succès.';
                
            case 'email sent':
                return 'Email envoyé avec succès.';
                
            case 'password reset':
                return 'Mot de passe réinitialisé avec succès.';
                
            case 'company created':
                return 'Compagnie créée avec succès.';
                
            case 'company updated':
                return 'Compagnie modifiée avec succès.';
                
            default:
                return 'Opération réalisée avec succès.';
        }
    }
    
    /**
     * Comprehensive validation for forbidden values
     * 
     * @param array $formData Associative array of form data
     * @param array $requiredFields List of required field names
     * @param array $businessRules Custom business validation rules
     * @return array ['valid' => bool, 'errors' => array]
     */
    public static function validateFormData($formData, $requiredFields = [], $businessRules = []) {
        $errors = [];
        
        // 1. Check for empty fields
        foreach ($requiredFields as $field) {
            if (!isset($formData[$field]) || $formData[$field] === '' || $formData[$field] === null) {
                $errors[] = "Le champ '$field' est obligatoire.";
            }
        }
        
        // 2. Check for whitespace-only values
        foreach ($formData as $field => $value) {
            if (is_string($value) && trim($value) === '' && $value !== '') {
                $errors[] = "Le champ '$field' ne doit pas contenir uniquement des espaces.";
            }
        }
        
        // 3. Check for inconsistent data patterns
        $errors = array_merge($errors, self::checkDataConsistency($formData));
        
        // 4. Check business rules
        $errors = array_merge($errors, self::checkBusinessRules($formData, $businessRules));
        
        // 5. Check for data outside business scope
        $errors = array_merge($errors, self::checkBusinessScope($formData));
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Check for data consistency issues
     * 
     * @param array $formData
     * @return array Validation errors
     */
    private static function checkDataConsistency($formData) {
        $errors = [];
        
        // Email format validation
        if (isset($formData['email']) && !empty($formData['email'])) {
            $email = trim($formData['email']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format d\'email invalide.';
            }
        }
        
        // Phone number validation
        if (isset($formData['telephone']) && !empty($formData['telephone'])) {
            $phone = preg_replace('/[^0-9]/', '', $formData['telephone']);
            if (strlen($phone) < 8) {
                $errors[] = 'Numéro de téléphone incomplet.';
            }
        }
        
        // Date validation
        if (isset($formData['date']) && !empty($formData['date'])) {
            $date = $formData['date'];
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $errors[] = 'Format de date invalide. Utilisez AAAA-MM-JJ.';
            } elseif (strtotime($date) === false) {
                $errors[] = 'Date invalide.';
            }
        }
        
        // Numeric field validation
        $numericFields = ['prix', 'quantite', 'age', 'nombre'];
        foreach ($numericFields as $field) {
            if (isset($formData[$field]) && !empty($formData[$field])) {
                if (!is_numeric($formData[$field])) {
                    $errors[] = "Le champ '$field' doit contenir un nombre valide.";
                } elseif ($formData[$field] < 0) {
                    $errors[] = "Le champ '$field' ne peut pas être négatif.";
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Check custom business rules
     * 
     * @param array $formData
     * @param array $rules
     * @return array Validation errors
     */
    private static function checkBusinessRules($formData, $rules) {
        $errors = [];
        
        foreach ($rules as $rule) {
            if (isset($rule['field']) && isset($rule['condition']) && isset($rule['message'])) {
                $field = $rule['field'];
                $condition = $rule['condition'];
                $message = $rule['message'];
                
                if (isset($formData[$field])) {
                    $value = $formData[$field];
                    
                    // Evaluate the condition
                    if (!self::evaluateCondition($value, $condition)) {
                        $errors[] = $message;
                    }
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Evaluate business rule conditions
     * 
     * @param mixed $value
     * @param mixed $condition
     * @return bool
     */
    private static function evaluateCondition($value, $condition) {
        if (is_callable($condition)) {
            return $condition($value);
        }
        
        if (is_array($condition)) {
            if (isset($condition['min']) && $value < $condition['min']) {
                return false;
            }
            if (isset($condition['max']) && $value > $condition['max']) {
                return false;
            }
            if (isset($condition['pattern']) && !preg_match($condition['pattern'], $value)) {
                return false;
            }
            if (isset($condition['not_in']) && in_array($value, $condition['not_in'])) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Check if data is within business scope
     * 
     * @param array $formData
     * @return array Validation errors
     */
    private static function checkBusinessScope($formData) {
        $errors = [];
        
        // Geographic scope validation
        $haitianCities = [
            'Port-au-Prince', 'Cap-Haïtien', 'Jacmel', 'Gonaïves', 'Les Cayes',
            'Fort-Liberté', 'Jérémie', 'Miragoâne', 'Petit-Goâve', 'Saint-Marc'
        ];
        
        if (isset($formData['ville_depart']) && !empty($formData['ville_depart'])) {
            $departureCity = $formData['ville_depart'];
            if (!in_array($departureCity, $haitianCities)) {
                $errors[] = 'La ville de départ doit être située en Haïti.';
            }
        }
        
        if (isset($formData['ville_arrivee']) && !empty($formData['ville_arrivee'])) {
            $arrivalCity = $formData['ville_arrivee'];
            if (!in_array($arrivalCity, $haitianCities)) {
                $errors[] = 'La ville d\'arrivée doit être située en Haïti.';
            }
        }
        
        // Price range validation
        if (isset($formData['prix']) && is_numeric($formData['prix'])) {
            $price = floatval($formData['prix']);
            if ($price < 100) {
                $errors[] = 'Le prix est trop bas pour un trajet interurbain.';
            } elseif ($price > 5000) {
                $errors[] = 'Le prix dépasse la limite autorisée.';
            }
        }
        
        // Age validation for passengers
        if (isset($formData['age']) && is_numeric($formData['age'])) {
            $age = intval($formData['age']);
            if ($age < 0) {
                $errors[] = 'L\'âge ne peut pas être négatif.';
            } elseif ($age > 120) {
                $errors[] = 'L\'âge semble incorrect.';
            } elseif ($age < 18) {
                $errors[] = 'Les mineurs doivent être accompagnés.';
            }
        }
        
        return $errors;
    }
    
    /**
     * Format validation errors into user-friendly messages
     * 
     * @param array $validationErrors Array of validation errors
     * @return string User-friendly validation message
     */
    public static function formatValidationErrors($validationErrors) {
        if (empty($validationErrors)) {
            return '';
        }
        
        // Convert technical validation messages to user-friendly ones
        $friendlyErrors = [];
        
        foreach ($validationErrors as $error) {
            if (strpos($error, 'required') !== false || strpos($error, 'obligatoire') !== false) {
                $friendlyErrors[] = 'Veuillez remplir tous les champs obligatoires.';
            }
            elseif (strpos($error, 'email') !== false) {
                $friendlyErrors[] = 'Veuillez saisir une adresse email valide.';
            }
            elseif (strpos($error, 'password') !== false) {
                $friendlyErrors[] = 'Le mot de passe ne répond pas aux exigences de sécurité.';
            }
            elseif (strpos($error, 'length') !== false || strpos($error, 'longueur') !== false) {
                $friendlyErrors[] = 'Certains champs ont une longueur incorrecte.';
            }
            elseif (strpos($error, 'espace') !== false) {
                $friendlyErrors[] = 'Certains champs ne doivent pas contenir uniquement des espaces.';
            }
            elseif (strpos($error, 'incohérent') !== false || strpos($error, 'invalide') !== false) {
                $friendlyErrors[] = 'Certaines données saisies semblent incorrectes.';
            }
            elseif (strpos($error, 'périmètre') !== false || strpos($error, 'scope') !== false) {
                $friendlyErrors[] = 'Certaines valeurs sont en dehors des limites autorisées.';
            }
            else {
                // Generic validation error
                $friendlyErrors[] = 'Veuillez vérifier les informations saisies.';
            }
        }
        
        // Return unique messages only
        $uniqueErrors = array_unique($friendlyErrors);
        
        if (count($uniqueErrors) === 1) {
            return $uniqueErrors[0];
        } else {
            return 'Plusieurs erreurs ont été détectées. Veuillez vérifier le formulaire.';
        }
    }
}
?>