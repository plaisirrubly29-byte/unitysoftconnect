<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant qu'agent ou secrétaire
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    header('Location: ../');
    exit;
}

// Vérifier si l'utilisateur est bloqué
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';
$conn = getPDO();
try {
    $stmt = $conn->prepare("SELECT statut FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && isset($user['statut']) && $user['statut'] == 0) {
        // User is blocked, destroy session and redirect to login
        session_destroy();
        header('Location: ../?error=blocked');
        exit;
    }
} catch (Exception $e) {
    // If there's an error checking the status, allow access for now
    // In a production environment, you might want to handle this differently
}

// Initialiser la connexion à la base de données
$conn = getPDO();

// Check if agent needs to change password first
$stmt = $conn->prepare("SELECT force_password_change FROM utilisateur WHERE id_utilisateur = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && $user['force_password_change']) {
    header('Location: force_password_change.php');
    exit;
}

// Récupérer l'ID de la compagnie de l'agent
$agentCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$agentCompany || empty($agentCompany['id_compagnie'])) {
        // Show a message to the agent that they need to register their company
        $message = 'Vous n\'êtes pas encore affecté à une compagnie. Veuillez soumettre une demande de création de compagnie.';
        $messageType = 'info';
    }
    
    $company_id = $agentCompany['id_compagnie'] ?? null;
} catch (Exception $e) {
    header('Location: dashboard.php');
    exit;
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Agent');
$companyName = htmlspecialchars($agentCompany['company_name'] ?? 'Compagnie');

// Variables pour les messages
$message = '';
$messageType = '';

// Gestion des onglets
$tab = $_GET['tab'] ?? 'bus';

// Traitement des formulaires selon l'onglet
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if the agent has a company before processing forms
    if (!$company_id) {
        $message = 'Vous ne pouvez pas effectuer cette action sans être affecté à une compagnie. Veuillez soumettre une demande de création de compagnie.';
        $messageType = 'error';
    } else {
        if ($tab === 'bus' && (isset($_POST['add_bus']) || isset($_POST['edit_bus']))) {
            // Ajouter ou modifier un bus
            $type = trim($_POST['type']);
            $capacite = intval($_POST['capacite']);
            $immatriculation = trim($_POST['immatriculation']);
            $id_vehicule = !empty($_POST['id_vehicule']) ? $_POST['id_vehicule'] : null;
            
            if (empty($type) || $capacite <= 0 || empty($immatriculation)) {
                $message = 'Veuillez renseigner tous les champs requis.';
                $messageType = 'error';
            } elseif ($capacite > 60) {
                $message = 'La capacité du bus ne peut pas dépasser 60 places.';
                $messageType = 'error';
            } elseif (!preg_match('/^[a-zA-Z0-9àáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $type)) {
                $message = 'Le type de véhicule ne doit contenir que des lettres, chiffres, espaces et tirets.';
                $messageType = 'error';
            } elseif (!preg_match('/^[a-zA-Z0-9\s-]+$/', $immatriculation)) {
                $message = 'L\'immatriculation ne doit contenir que des lettres, chiffres, espaces et tirets.';
                $messageType = 'error';
            } else {
                try {
                    if ($id_vehicule) {
                        // Modification - l'immatriculation ne peut pas être modifiée
                        $stmt = $conn->prepare("UPDATE vehicule SET type = ?, capacite = ? WHERE id_vehicule = ?");
                        $stmt->execute([$type, $capacite, $id_vehicule]);
                        $message = 'Bus modifié avec succès (l\'immatriculation n\'a pas été modifiée car elle est fixe).';
                        $messageType = 'success';
                    } else {
                        // Ajout
                        // Vérifier si l'immatriculation existe déjà
                        $stmt = $conn->prepare("SELECT id_vehicule FROM vehicule WHERE immatriculation = ?");
                        $stmt->execute([$immatriculation]);
                        if ($stmt->fetch()) {
                            $message = 'Cette immatriculation est déjà utilisée.';
                            $messageType = 'error';
                        } else {
                            $stmt = $conn->prepare("INSERT INTO vehicule (type, capacite, immatriculation, id_compagnie, id_agent) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$type, $capacite, $immatriculation, $company_id, $_SESSION['user_id']]);
                            $id_vehicule = $conn->lastInsertId();
                            $message = 'Bus ajouté avec succès.';
                            $messageType = 'success';
                            
                            // Si un trajet a été sélectionné, créer l'affectation
                            $id_trajet = !empty($_POST['id_trajet']) ? intval($_POST['id_trajet']) : null;
                            if ($id_trajet) {
                                // Vérifier que le trajet appartient à la compagnie
                                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM trajet WHERE id_trajet = ? AND id_compagnie = ?");
                                $stmt->execute([$id_trajet, $company_id]);
                                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                
                                if ($result['count'] > 0) {
                                    // Vérifier que le bus n'est pas déjà affecté à un autre trajet
                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM affectation WHERE id_vehicule = ?");
                                    $stmt->execute([$id_vehicule]);
                                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                    
                                    if ($result['count'] > 0) {
                                        $message .= ' Attention: Ce bus est déjà affecté à un trajet.';
                                    } else {
                                        // Créer l'affectation
                                        $stmt = $conn->prepare("INSERT INTO affectation (id_vehicule, id_trajet, date_affectation) VALUES (?, ?, CURDATE())");
                                        $stmt->execute([$id_vehicule, $id_trajet]);
                                        
                                        // Créer les sièges pour ce véhicule si nécessaire
                                        create_seats_for_vehicle($conn, $id_vehicule);
                                        
                                        $message .= ' Trajet affecté avec succès.';
                                    }
                                } else {
                                    $message .= ' Attention: Le trajet sélectionné n\'appartient pas à votre compagnie.';
                                }
                            }
                        }
                    }
                } catch (Exception $e) {
                    $message = 'Erreur lors de l\'enregistrement du bus : ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
        } elseif ($tab === 'route' && (isset($_POST['add_route']) || isset($_POST['edit_route']))) {
            // Ajouter ou modifier un trajet
            $ville_depart = trim($_POST['ville_depart']);
            $ville_arrivee = trim($_POST['ville_arrivee']);
            $prix = floatval($_POST['prix']);
            $id_trajet = !empty($_POST['id_trajet']) ? $_POST['id_trajet'] : null;
            $id_vehicule = !empty($_POST['id_vehicule']) ? intval($_POST['id_vehicule']) : null;
            
            if (empty($ville_depart) || empty($ville_arrivee) || $prix <= 0) {
                $message = 'Veuillez renseigner tous les champs requis.';
                $messageType = 'error';
            } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $ville_depart)) {
                $message = 'La ville de départ ne doit contenir que des lettres, espaces, tirets et accents.';
                $messageType = 'error';
            } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $ville_arrivee)) {
                $message = 'La ville d\'arrivée ne doit contenir que des lettres, espaces, tirets et accents.';
                $messageType = 'error';
            } else {
                try {
                    if ($id_trajet) {
                        // Modification
                        $stmt = $conn->prepare("UPDATE trajet SET ville_depart = ?, ville_arrivee = ?, prix = ? WHERE id_trajet = ? AND id_compagnie = ?");
                        $stmt->execute([$ville_depart, $ville_arrivee, $prix, $id_trajet, $company_id]);
                        $message = 'Trajet modifié avec succès.';
                        $messageType = 'success';
                    } else {
                        // Ajout
                        $stmt = $conn->prepare("INSERT INTO trajet (id_compagnie, ville_depart, ville_arrivee, prix) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$company_id, $ville_depart, $ville_arrivee, $prix]);
                        $id_trajet = $conn->lastInsertId();
                        $message = 'Trajet ajouté avec succès.';
                        $messageType = 'success';
                        
                        // Si des bus ont été sélectionnés, créer les affectations
                        if (isset($_POST['id_vehicule']) && is_array($_POST['id_vehicule'])) {
                            $assignedBuses = [];
                            foreach ($_POST['id_vehicule'] as $bus_id) {
                                $bus_id = intval($bus_id);
                                if ($bus_id > 0) {
                                    // Vérifier que le bus appartient à la compagnie
                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM vehicule WHERE id_vehicule = ? AND id_compagnie = ?");
                                    $stmt->execute([$bus_id, $company_id]);
                                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                    
                                    if ($result['count'] > 0) {
                                        // Vérifier que le bus n'est pas déjà affecté à un autre trajet
                                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM affectation WHERE id_vehicule = ?");
                                        $stmt->execute([$bus_id]);
                                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                        
                                        if ($result['count'] == 0) {
                                            // Créer l'affectation
                                            $stmt = $conn->prepare("INSERT INTO affectation (id_vehicule, id_trajet, date_affectation) VALUES (?, ?, CURDATE())");
                                            $stmt->execute([$bus_id, $id_trajet]);
                                            
                                            // Créer les sièges pour ce véhicule si nécessaire
                                            create_seats_for_vehicle($conn, $bus_id);
                                            
                                            $assignedBuses[] = $bus_id;
                                        }
                                    }
                                }
                            }
                            
                            if (!empty($assignedBuses)) {
                                $message .= ' ' . count($assignedBuses) . ' bus affecté(s) avec succès.';
                            }
                        }
                    }
                } catch (Exception $e) {
                    $message = 'Erreur lors de l\'enregistrement du trajet : ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
        } elseif ($tab === 'schedule' && isset($_POST['edit_schedule'])) {
            // Modifier un horaire
            $id_horaire = intval($_POST['id_horaire']);
            $id_trajet = intval($_POST['id_trajet']);
            $id_vehicule = intval($_POST['id_vehicule']);
            $heure_depart = $_POST['heure_depart'];
            $heure_arrivee = $_POST['heure_arrivee'];
            $date = $_POST['date'];
            
            if (empty($id_horaire) || empty($id_trajet) || empty($id_vehicule) || empty($heure_depart) || empty($heure_arrivee) || empty($date)) {
                $message = 'Veuillez renseigner tous les champs requis.';
                $messageType = 'error';
            } elseif (!preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $heure_depart)) {
                $message = 'Format d\'heure de départ invalide (HH:MM).';
                $messageType = 'error';
            } elseif (!preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $heure_arrivee)) {
                $message = 'Format d\'heure d\'arrivée invalide (HH:MM).';
                $messageType = 'error';
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $message = 'Format de date invalide (YYYY-MM-DD).';
                $messageType = 'error';
            } else {
                // Vérifier que la date et l'heure sont dans le futur
                $selectedDateTime = new DateTime($date . ' ' . $heure_depart);
                $currentDateTime = new DateTime();
                
                if ($selectedDateTime <= $currentDateTime) {
                    $message = 'La date et l\'heure doivent être dans le futur.';
                    $messageType = 'error';
                } else {
                    // Vérifier que le bus appartient à la compagnie
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM vehicule WHERE id_vehicule = ? AND id_compagnie = ?");
                    $stmt->execute([$id_vehicule, $company_id]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($result['count'] == 0) {
                        $message = 'Bus non autorisé.';
                        $messageType = 'error';
                    } else {
                        // Vérifier que le bus est disponible pour cette date et heure (except for the current schedule)
                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM horaire h 
                                               JOIN affectation a ON h.id_trajet = a.id_trajet 
                                               WHERE a.id_vehicule = ? 
                                               AND h.date = ? 
                                               AND h.id_horaire != ?
                                               AND (
                                                   (? BETWEEN h.heure_depart AND h.heure_arrivee) OR
                                                   (? BETWEEN h.heure_depart AND h.heure_arrivee) OR
                                                   (h.heure_depart BETWEEN ? AND ?) OR
                                                   (h.heure_arrivee BETWEEN ? AND ?)
                                               )");
                        $stmt->execute([$id_vehicule, $date, $id_horaire, $heure_depart, $heure_arrivee, $heure_depart, $heure_arrivee]);
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($result['count'] > 0) {
                            $message = 'Ce bus est déjà affecté à un horaire qui chevauche cette période.';
                            $messageType = 'error';
                        } else {
                            try {
                                // Mettre à jour l'horaire
                                $stmt = $conn->prepare("UPDATE horaire SET id_trajet = ?, heure_depart = ?, heure_arrivee = ?, date = ? WHERE id_horaire = ? AND id_trajet IN (SELECT id_trajet FROM trajet WHERE id_compagnie = ?)");
                                $result = $stmt->execute([$id_trajet, $heure_depart, $heure_arrivee, $date, $id_horaire, $company_id]);
                                
                                if ($stmt->rowCount() > 0) {
                                    // Mettre à jour ou créer l'affectation
                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM affectation WHERE id_trajet = ? AND date_affectation = ?");
                                    $stmt->execute([$id_trajet, $date]);
                                    $affectationExists = $stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
                                    
                                    if ($affectationExists) {
                                        // Mettre à jour l'affectation existante
                                        $stmt = $conn->prepare("UPDATE affectation SET id_vehicule = ? WHERE id_trajet = ? AND date_affectation = ?");
                                        $stmt->execute([$id_vehicule, $id_trajet, $date]);
                                    } else {
                                        // Créer une nouvelle affectation
                                        $stmt = $conn->prepare("INSERT INTO affectation (id_vehicule, id_trajet, date_affectation) VALUES (?, ?, ?)");
                                        $stmt->execute([$id_vehicule, $id_trajet, $date]);
                                    }
                                    
                                    $message = 'Horaire modifié avec succès.';
                                    $messageType = 'success';
                                } else {
                                    $message = 'Erreur: Impossible de modifier l\'horaire.';
                                    $messageType = 'error';
                                }
                            } catch (Exception $e) {
                                $message = 'Erreur lors de la modification de l\'horaire : ' . $e->getMessage();
                                $messageType = 'error';
                            }
                        }
                    }
                }
            }
        } elseif ($tab === 'schedule' && isset($_POST['add_schedule'])) {
            // Ajouter un horaire
            $id_trajet = intval($_POST['id_trajet']);
            $id_vehicule = intval($_POST['id_vehicule']);
            $heure_depart = $_POST['heure_depart'];
            $heure_arrivee = $_POST['heure_arrivee'];
            $date = $_POST['date'];
            
            if (empty($id_trajet) || empty($id_vehicule) || empty($heure_depart) || empty($heure_arrivee) || empty($date)) {
                $message = 'Veuillez renseigner tous les champs requis.';
                $messageType = 'error';
            } elseif (!preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $heure_depart)) {
                $message = 'Format d\'heure de départ invalide (HH:MM).';
                $messageType = 'error';
            } elseif (!preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $heure_arrivee)) {
                $message = 'Format d\'heure d\'arrivée invalide (HH:MM).';
                $messageType = 'error';
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $message = 'Format de date invalide (YYYY-MM-DD).';
                $messageType = 'error';
            } else {
                // Vérifier que la date et l'heure sont dans le futur
                $selectedDateTime = new DateTime($date . ' ' . $heure_depart);
                $currentDateTime = new DateTime();
                
                if ($selectedDateTime <= $currentDateTime) {
                    $message = 'La date et l\'heure doivent être dans le futur.';
                    $messageType = 'error';
                } else {
                    // Vérifier que le bus appartient à la compagnie
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM vehicule WHERE id_vehicule = ? AND id_compagnie = ?");
                    $stmt->execute([$id_vehicule, $company_id]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($result['count'] == 0) {
                        $message = 'Bus non autorisé.';
                        $messageType = 'error';
                    } else {
                        // Vérifier que le bus est disponible pour cette date et heure
                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM horaire h 
                                               JOIN affectation a ON h.id_trajet = a.id_trajet 
                                               WHERE a.id_vehicule = ? 
                                               AND h.date = ? 
                                               AND (
                                                   (? BETWEEN h.heure_depart AND h.heure_arrivee) OR
                                                   (? BETWEEN h.heure_depart AND h.heure_arrivee) OR
                                                   (h.heure_depart BETWEEN ? AND ?) OR
                                                   (h.heure_arrivee BETWEEN ? AND ?)
                                               )");
                        $stmt->execute([$id_vehicule, $date, $heure_depart, $heure_arrivee, $heure_depart, $heure_arrivee, $heure_depart, $heure_arrivee]);
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($result['count'] > 0) {
                            $message = 'Ce bus est déjà affecté à un horaire qui chevauche cette période.';
                            $messageType = 'error';
                        } else {
                            try {
                                // Handle recurring schedules
                                if (isset($_POST['recurring_schedule']) && $_POST['recurring_schedule'] == '1' && isset($_POST['recurring_days']) && is_array($_POST['recurring_days']) && !empty($_POST['recurring_days'])) {
                                    // Process recurring schedule
                                    $recurringDays = array_map('intval', $_POST['recurring_days']);
                                    $weeksAhead = intval($_POST['weeks_ahead'] ?? 8);
                                    
                                    // Validate days
                                    $validDays = array_filter($recurringDays, function($day) {
                                        return $day >= 0 && $day <= 6;
                                    });
                                    
                                    if (!empty($validDays)) {
                                        $createdSchedules = 0;
                                        $startDate = new DateTime($date);
                                        
                                        // Create schedules for the specified number of weeks
                                        for ($week = 0; $week < $weeksAhead; $week++) {
                                            foreach ($validDays as $dayOfWeek) {
                                                // Calculate the date for this day of the week
                                                $scheduleDate = clone $startDate;
                                                $scheduleDate->modify('+' . $week . ' weeks');
                                                
                                                // Adjust to the correct day of the week
                                                $currentDay = intval($scheduleDate->format('w')); // 0 = Sunday, 1 = Monday, etc.
                                                $dayDiff = $dayOfWeek - $currentDay;
                                                
                                                if ($dayDiff != 0) {
                                                    $scheduleDate->modify(($dayDiff > 0 ? '+' : '') . $dayDiff . ' days');
                                                }
                                                
                                                $formattedDate = $scheduleDate->format('Y-m-d');
                                                
                                                // Check if date is in the future
                                                if ($scheduleDate >= new DateTime()) {
                                                    // Check if bus is available for this date/time
                                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM horaire h 
                                                                           JOIN affectation a ON h.id_trajet = a.id_trajet 
                                                                           WHERE a.id_vehicule = ? 
                                                                           AND h.date = ? 
                                                                           AND (
                                                                               (? BETWEEN h.heure_depart AND h.heure_arrivee) OR
                                                                               (? BETWEEN h.heure_depart AND h.heure_arrivee) OR
                                                                               (h.heure_depart BETWEEN ? AND ?) OR
                                                                               (h.heure_arrivee BETWEEN ? AND ?)
                                                                           )");
                                                    $stmt->execute([$id_vehicule, $formattedDate, $heure_depart, $heure_arrivee, $heure_depart, $heure_arrivee, $heure_depart, $heure_arrivee]);
                                                    $conflictResult = $stmt->fetch(PDO::FETCH_ASSOC);
                                                    
                                                    if ($conflictResult['count'] == 0) {
                                                        // Create affectation if needed
                                                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM affectation WHERE id_vehicule = ? AND id_trajet = ? AND date_affectation = ?");
                                                        $stmt->execute([$id_vehicule, $id_trajet, $formattedDate]);
                                                        $affectationResult = $stmt->fetch(PDO::FETCH_ASSOC);
                                                        
                                                        if ($affectationResult['count'] == 0) {
                                                            $stmt = $conn->prepare("INSERT INTO affectation (id_vehicule, id_trajet, date_affectation) VALUES (?, ?, ?)");
                                                            $stmt->execute([$id_vehicule, $id_trajet, $formattedDate]);
                                                        }
                                                        
                                                        // Insert the schedule
                                                        $stmt = $conn->prepare("INSERT INTO horaire (id_trajet, heure_depart, heure_arrivee, date) VALUES (?, ?, ?, ?)");
                                                        $stmt->execute([$id_trajet, $heure_depart, $heure_arrivee, $formattedDate]);
                                                        $createdSchedules++;
                                                    }
                                                }
                                            }
                                        }
                                        
                                        $message = "Horaires récurrents créés avec succès : $createdSchedules horaires générés.";
                                        $messageType = 'success';
                                    } else {
                                        $message = 'Jours de récurrence invalides.';
                                        $messageType = 'error';
                                    }
                                } else {
                                    // Single schedule (original logic)
                                    // Créer l'affectation du bus au trajet s'il n'existe pas déjà
                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM affectation WHERE id_vehicule = ? AND id_trajet = ?");
                                    $stmt->execute([$id_vehicule, $id_trajet]);
                                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                    
                                    if ($result['count'] == 0) {
                                        // Créer une nouvelle affectation
                                        $stmt = $conn->prepare("INSERT INTO affectation (id_vehicule, id_trajet, date_affectation) VALUES (?, ?, ?)");
                                        $stmt->execute([$id_vehicule, $id_trajet, $date]);
                                    }
                                    
                                    // Ajouter l'horaire
                                    $stmt = $conn->prepare("INSERT INTO horaire (id_trajet, heure_depart, heure_arrivee, date) VALUES (?, ?, ?, ?)");
                                    $stmt->execute([$id_trajet, $heure_depart, $heure_arrivee, $date]);
                                    $message = 'Horaire ajouté avec succès.';
                                    $messageType = 'success';
                                }
                            } catch (Exception $e) {
                                $message = 'Erreur lors de l\'ajout de l\'horaire : ' . $e->getMessage();
                                $messageType = 'error';
                            }
                        }
                    }
                }
            }
        }
    }
}

// Récupérer les données selon l'onglet
$buses = [];
$routes = [];
$schedules = [];

try {
    // Only fetch data if the agent has a company assigned
    if ($company_id) {
        if ($tab === 'bus') {
            // Récupérer les bus avec recherche
            $search_immatriculation = trim($_GET['search_immatriculation'] ?? '');
            $search_type = trim($_GET['search_type'] ?? '');
            
            $sql = "SELECT v.*, COUNT(a.id_affectation) as trajet_count 
                    FROM vehicule v 
                    LEFT JOIN affectation a ON v.id_vehicule = a.id_vehicule 
                    WHERE v.id_compagnie = ?";
            
            $params = [$company_id];
            
            if (!empty($search_immatriculation)) {
                $sql .= " AND v.immatriculation LIKE ?";
                $params[] = "%$search_immatriculation%";
            }
            
            if (!empty($search_type)) {
                $sql .= " AND v.type LIKE ?";
                $params[] = "%$search_type%";
            }
            
            $sql .= " GROUP BY v.id_vehicule ORDER BY v.id_vehicule DESC";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer un bus pour modification
            $busToEdit = null;
            if (isset($_GET['edit_bus'])) {
                try {
                    $stmt = $conn->prepare("SELECT * FROM vehicule WHERE id_vehicule = ? AND id_compagnie = ?");
                    $stmt->execute([$_GET['edit_bus'], $company_id]);
                    $busToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    $message = 'Erreur lors de la récupération du bus : ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
            
            // Récupérer les trajets non affectés pour le formulaire d'ajout de bus
            $availableRoutes = [];
            try {
                $stmt = $conn->prepare("SELECT t.id_trajet, t.ville_depart, t.ville_arrivee, t.prix
                                       FROM trajet t 
                                       WHERE t.id_compagnie = ? 
                                       AND t.id_trajet NOT IN (SELECT id_trajet FROM affectation WHERE id_trajet IS NOT NULL)
                                       ORDER BY t.ville_depart, t.ville_arrivee");
                $stmt->execute([$company_id]);
                $availableRoutes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                // Continue with empty array if there's an error
            }
        } elseif ($tab === 'route') {
            // Récupérer les trajets avec recherche
            $search_depart = trim($_GET['search_depart'] ?? '');
            $search_arrivee = trim($_GET['search_arrivee'] ?? '');
            
            $sql = "SELECT t.*, COUNT(a.id_affectation) as bus_count 
                    FROM trajet t 
                    LEFT JOIN affectation a ON t.id_trajet = a.id_trajet 
                    WHERE t.id_compagnie = ?";
            
            $params = [$company_id];
            
            if (!empty($search_depart)) {
                $sql .= " AND t.ville_depart LIKE ?";
                $params[] = "%$search_depart%";
            }
            
            if (!empty($search_arrivee)) {
                $sql .= " AND t.ville_arrivee LIKE ?";
                $params[] = "%$search_arrivee%";
            }
            
            $sql .= " GROUP BY t.id_trajet ORDER BY t.id_trajet DESC";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer les bus non affectés pour le formulaire d'ajout
            $availableBuses = [];
            try {
                $stmt = $conn->prepare("SELECT v.id_vehicule, v.immatriculation, v.type, v.capacite 
                                       FROM vehicule v 
                                       WHERE v.id_compagnie = ? 
                                       AND v.id_vehicule NOT IN (SELECT id_vehicule FROM affectation WHERE id_vehicule IS NOT NULL)
                                       ORDER BY v.immatriculation");
                $stmt->execute([$company_id]);
                $availableBuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                // Continue with empty array if there's an error
            }
            
            // Récupérer un trajet pour modification
            $routeToEdit = null;
            if (isset($_GET['edit_route'])) {
                try {
                    $stmt = $conn->prepare("SELECT t.*, 
                                           GROUP_CONCAT(CONCAT(v.immatriculation, ' (', v.type, ')') SEPARATOR ', ') as assigned_buses
                                           FROM trajet t 
                                           LEFT JOIN affectation a ON t.id_trajet = a.id_trajet
                                           LEFT JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                                           WHERE t.id_trajet = ? AND t.id_compagnie = ?
                                           GROUP BY t.id_trajet");
                    $stmt->execute([$_GET['edit_route'], $company_id]);
                    $routeToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    $message = 'Erreur lors de la récupération du trajet : ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
        } elseif ($tab === 'schedule') {
            // Récupérer un horaire pour modification
            $scheduleToEdit = null;
            if (isset($_GET['edit_schedule'])) {
                try {
                    $stmt = $conn->prepare("SELECT h.*, t.ville_depart, t.ville_arrivee, v.id_vehicule, v.immatriculation, v.type as bus_type, v.capacite
                                           FROM horaire h 
                                           JOIN trajet t ON h.id_trajet = t.id_trajet 
                                           LEFT JOIN affectation a ON h.id_trajet = a.id_trajet AND h.date = a.date_affectation
                                           LEFT JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                                           WHERE h.id_horaire = ? AND t.id_compagnie = ?");
                    $stmt->execute([$_GET['edit_schedule'], $company_id]);
                    $scheduleToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$scheduleToEdit) {
                        $message = 'Horaire non trouvé ou non autorisé.';
                        $messageType = 'error';
                    }
                } catch (Exception $e) {
                    $message = 'Erreur lors de la récupération de l\'horaire : ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
            
            // Récupérer les horaires avec les informations de bus
            $stmt = $conn->prepare("SELECT h.*, t.ville_depart, t.ville_arrivee, COALESCE(v.immatriculation, 'Non affecté') as immatriculation, COALESCE(v.type, '---') as bus_type, COALESCE(v.capacite, 0) as capacite
                                   FROM horaire h 
                                   JOIN trajet t ON h.id_trajet = t.id_trajet 
                                   LEFT JOIN affectation a ON h.id_trajet = a.id_trajet AND h.date = a.date_affectation
                                   LEFT JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                                   WHERE t.id_compagnie = ? 
                                   ORDER BY h.date DESC, h.heure_depart DESC");
            $stmt->execute([$company_id]);
            $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer les trajets pour le formulaire
            $stmt = $conn->prepare("SELECT id_trajet, ville_depart, ville_arrivee FROM trajet WHERE id_compagnie = ?");
            $stmt->execute([$company_id]);
            $routeOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        // Agent doesn't have a company, set empty arrays
        $buses = [];
        $routes = [];
        $schedules = [];
        $availableRoutes = [];
        $availableBuses = [];
        $routeOptions = [];
        $busToEdit = null;
        $routeToEdit = null;
    }
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des données : ' . $e->getMessage();
    $messageType = 'error';
}

// Fonction pour créer les sièges pour un véhicule
function create_seats_for_vehicle($conn, $vehicle_id) {
    try {
        // Vérifier si les sièges existent déjà
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM poste_siege WHERE id_vehicule = ?");
        $stmt->execute([$vehicle_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] == 0) {
            // Récupérer la capacité du véhicule
            $stmt = $conn->prepare("SELECT capacite FROM vehicule WHERE id_vehicule = ?");
            $stmt->execute([$vehicle_id]);
            $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($vehicle) {
                // Créer les sièges
                for ($i = 1; $i <= $vehicle['capacite']; $i++) {
                    $stmt = $conn->prepare("INSERT INTO poste_siege (id_vehicule, numero_siege, statut) VALUES (?, ?, 'libre')");
                    $stmt->execute([$vehicle_id, $i]);
                }
            }
        }
    } catch (Exception $e) {
        // Silently handle errors in seat creation
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Gestion de la Compagnie - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            
            // Helper function to convert 12-hour format to 24-hour format
            function convertTo24Hour(time12h) {
                // Remove extra spaces and trim
                time12h = time12h.trim().replace(/\s+/g, ' ');
                
                // Split time and AM/PM
                const parts = time12h.split(' ');
                if (parts.length !== 2) return time12h; // Return original if format is unexpected
                
                let [time, modifier] = parts;
                modifier = modifier.toUpperCase();
                
                // Split hours and minutes
                let [hours, minutes] = time.split(':');
                hours = parseInt(hours);
                minutes = minutes || '00'; // Default to 00 if minutes not provided
                
                if (modifier === 'PM' && hours !== 12) {
                    hours += 12;
                }
                if (modifier === 'AM' && hours === 12) {
                    hours = 0;
                }
                
                // Format as HH:MM
                return `${String(hours).padStart(2, '0')}:${minutes}`;
            }
            
            // Function to update min date and time for schedule form
            function updateMinTime() {
                const dateInput = document.getElementById('date');
                const timeDepartInput = document.getElementById('heure_depart');
                
                if (dateInput && timeDepartInput) {
                    const today = new Date();
                    
                    // Set minimum date to today
                    const year = today.getFullYear();
                    const month = String(today.getMonth() + 1).padStart(2, '0');
                    const day = String(today.getDate()).padStart(2, '0');
                    const todayStr = `${year}-${month}-${day}`;
                    
                    // If no date is selected yet, set today as minimum
                    if (!dateInput.min) {
                        dateInput.min = todayStr;
                    }
                    
                    // If selected date is today, set minimum time to current time
                    if (dateInput.value === todayStr) {
                        const currentHours = String(today.getHours()).padStart(2, '0');
                        const currentMinutes = String(today.getMinutes()).padStart(2, '0');
                        const currentTime = `${currentHours}:${currentMinutes}`;
                        
                        timeDepartInput.min = currentTime;
                    } else {
                        // For future dates, allow any time
                        timeDepartInput.min = '00:00';
                    }
                    
                    // Update available buses when date changes
                    updateAvailableBuses();
                }
            }
            
            // Function to update available buses based on selected route, date, and time
            function updateAvailableBuses() {
                const trajetSelect = document.getElementById('id_trajet');
                const dateInput = document.getElementById('date');
                const timeDepartInput = document.getElementById('heure_depart');
                const timeArriveeInput = document.getElementById('heure_arrivee');
                const busSelect = document.getElementById('id_vehicule');
                
                // Get the currently selected bus value (for editing)
                const currentBusValue = busSelect.value;
                
                if (trajetSelect && dateInput && timeDepartInput && timeArriveeInput && busSelect) {
                    const trajetId = trajetSelect.value;
                    const date = dateInput.value;
                    
                    // Convert time values to 24-hour format if they contain AM/PM
                    let heureDepart = timeDepartInput.value;
                    let heureArrivee = timeArriveeInput.value;
                    
                    // Handle 12-hour format with AM/PM
                    if (heureDepart.includes('AM') || heureDepart.includes('PM')) {
                        heureDepart = convertTo24Hour(heureDepart);
                    }
                    if (heureArrivee.includes('AM') || heureArrivee.includes('PM')) {
                        heureArrivee = convertTo24Hour(heureArrivee);
                    }
                    
                    // Validate time format
                    if (!/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/.test(heureDepart) || 
                        !/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/.test(heureArrivee)) {
                        busSelect.innerHTML = '<option value="">Format d\'heure invalide</option>';
                        return;
                    }
                    
                    // Only proceed if all required values are selected
                    if (trajetId && date && heureDepart && heureArrivee) {
                        busSelect.innerHTML = '<option value="">Chargement des buses disponibles...</option>';
                        
                        // Fetch available buses via AJAX
                        fetch('get_available_buses.php?trajet_id=' + trajetId + '&date=' + date + '&heure_depart=' + heureDepart + '&heure_arrivee=' + heureArrivee)
                            .then(response => response.json())
                            .then(data => {
                                if (data.error) {
                                    busSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                                    return;
                                }
                                
                                if (data.buses && data.buses.length > 0) {
                                    let options = '<option value="">Sélectionnez un bus</option>';
                                    data.buses.forEach(bus => {
                                        // If this is the currently selected bus, mark it as selected
                                        const isSelected = (currentBusValue == bus.id_vehicule) ? 'selected' : '';
                                        options += `<option value="${bus.id_vehicule}" ${isSelected}>${bus.immatriculation} (${bus.type}, ${bus.capacite} places)</option>`;
                                    });
                                    busSelect.innerHTML = options;
                                } else {
                                    busSelect.innerHTML = '<option value="">Aucun bus disponible</option>';
                                }
                            })
                            .catch(error => {
                                busSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                                console.error('Error:', error);
                            });
                    } else {
                        busSelect.innerHTML = '<option value="">Sélectionnez un trajet, une date et des horaires</option>';
                    }
                }
            }
            
            // Add event listeners for all relevant fields to update available buses
            if (document.getElementById('id_trajet')) {
                document.getElementById('id_trajet').addEventListener('change', updateAvailableBuses);
            }
            
            if (document.getElementById('date')) {
                document.getElementById('date').addEventListener('change', updateAvailableBuses);
            }
            
            if (document.getElementById('heure_depart')) {
                document.getElementById('heure_depart').addEventListener('change', updateAvailableBuses);
            }
            
            if (document.getElementById('heure_arrivee')) {
                document.getElementById('heure_arrivee').addEventListener('change', updateAvailableBuses);
            }
            
            // Initialize min date on page load and check for edit scenario
            document.addEventListener('DOMContentLoaded', function() {
                const trajetSelect = document.getElementById('id_trajet');
                const dateInput = document.getElementById('date');
                const timeDepartInput = document.getElementById('heure_depart');
                const timeArriveeInput = document.getElementById('heure_arrivee');
                
                if (dateInput) {
                    const today = new Date();
                    const year = today.getFullYear();
                    const month = String(today.getMonth() + 1).padStart(2, '0');
                    const day = String(today.getDate()).padStart(2, '0');
                    const todayStr = `${year}-${month}-${day}`;
                    dateInput.min = todayStr;
                }
                
                if (dateInput && timeDepartInput) {
                    // If date is today, set minimum time
                    const today = new Date();
                    const year = today.getFullYear();
                    const month = String(today.getMonth() + 1).padStart(2, '0');
                    const day = String(today.getDate()).padStart(2, '0');
                    const todayStr = `${year}-${month}-${day}`;
                    
                    if (dateInput.value === todayStr) {
                        const currentHours = String(today.getHours()).padStart(2, '0');
                        const currentMinutes = String(today.getMinutes()).padStart(2, '0');
                        const currentTime = `${currentHours}:${currentMinutes}`;
                        timeDepartInput.min = currentTime;
                    }
                }
                
                // Check if we're in edit mode and all required fields have values
                // This handles the case where the form is pre-populated with existing schedule data
                setTimeout(function() {
                    if (trajetSelect && dateInput && timeDepartInput && timeArriveeInput &&
                        trajetSelect.value && dateInput.value && timeDepartInput.value && timeArriveeInput.value) {
                        updateAvailableBuses();
                    }
                }, 500); // Small delay to ensure DOM is fully loaded
            });
            
            // Handle recurring schedule toggle
            const recurringCheckbox = document.getElementById('recurring_schedule');
            const recurringOptions = document.getElementById('recurring_options');
            
            if (recurringCheckbox && recurringOptions) {
                recurringCheckbox.addEventListener('change', function() {
                    recurringOptions.style.display = this.checked ? 'block' : 'none';
                });
            }

        });
    </script>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Header avec menu toggle -->
        <header class="dashboard-header">
            <div class="header-logo">
                <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="TransInter Logo" class="logo-img">
            </div>
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </header>

        <!-- Overlay pour mobile -->
        <div class="overlay" id="overlay"></div>

        <!-- Sidebar pour navigation -->
        <aside class="dashboard-sidebar" id="sidebar">
            <nav class="sidebar-nav">
                <?php 
                $dashboard_url = '/Projet_Transport_Interrubain/agent/agent_dashboard.php';
                if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire') {
                    $dashboard_url = '/Projet_Transport_Interrubain/agent/secretary_dashboard.php';
                }
                ?>
                <a href="<?php echo $dashboard_url; ?>">
                    <i class="fas fa-home"></i>
                    <span>Accueil</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_company.php" class="active">
                    <i class="fas fa-building"></i>
                    <span>Gestion de Compagnie</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_employees.php">
                    <i class="fas fa-users"></i>
                    <span>Gestion des Employés</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/assign_bus.php">
                    <i class="fas fa-route"></i>
                    <span>Affectations</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/search_trips.php">
                    <i class="fas fa-search"></i>
                    <span>Rechercher</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_reservations.php">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Réservations</span>
                </a>
                
                <!-- Welcome message -->
                <div class="sidebar-welcome">
                    <div class="user-name">Bienvenue, <?php echo $nom; ?></div>
                    <div class="company-name"><?php echo $companyName; ?></div>
                </div>
                
                <!-- Action links at bottom -->
                <a href="/Projet_Transport_Interrubain/logout.php" class="sidebar-action-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </nav>
        </aside>

        <main class="dashboard-main">
            <div class="admin-container">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h2><i class="fas fa-building"></i> Gestion de la Compagnie</h2>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Tabbed Interface -->
                    <div class="tabs">
                        <a href="?tab=bus" class="tab-button <?php echo $tab === 'bus' ? 'active' : ''; ?>">Gestion des Bus</a>
                        <a href="?tab=route" class="tab-button <?php echo $tab === 'route' ? 'active' : ''; ?>">Gestion des Trajets</a>
                        <a href="?tab=schedule" class="tab-button <?php echo $tab === 'schedule' ? 'active' : ''; ?>">Gestion des Horaires</a>
                    </div>
                    
                    <!-- Tab Content -->
                    <div class="tab-content">
                        <!-- Bus Management Tab -->
                        <div class="tab-pane <?php echo $tab === 'bus' ? 'active' : ''; ?>" id="bus-tab">
                            <div class="two-column-layout">
                                <!-- Left Column: Add/Edit Bus Form -->
                                <div class="form-column">
                                    <div class="admin-card">
                                        <div class="admin-card-header">
                                            <h2>
                                                <i class="fas fa-bus"></i>
                                                <?php echo isset($busToEdit) ? 'Modifier un Bus' : 'Ajouter un Bus'; ?>
                                            </h2>
                                        </div>
                                        <form method="POST">
                                            <?php if (isset($busToEdit)): ?>
                                                <input type="hidden" name="id_vehicule" value="<?php echo htmlspecialchars($busToEdit['id_vehicule']); ?>">
                                                <input type="hidden" name="edit_bus" value="1">
                                            <?php else: ?>
                                                <input type="hidden" name="add_bus" value="1">
                                            <?php endif; ?>
                                            <div class="form-group">
                                                <label for="type">Type de véhicule :</label>
                                                <input type="text" id="type" name="type" class="form-control" required value="<?php echo isset($busToEdit) ? htmlspecialchars($busToEdit['type']) : ''; ?>" minlength="1" maxlength="50">
                                            </div>
                                            <div class="form-group">
                                                <label for="capacite">Capacité (nombre de places) :</label>
                                                <input type="number" id="capacite" name="capacite" class="form-control" required min="1" max="60" value="<?php echo isset($busToEdit) ? htmlspecialchars($busToEdit['capacite']) : ''; ?>">
                                            </div>
                                            <div class="form-group">
                                                <label for="immatriculation">Immatriculation :</label>
                                                <input type="text" id="immatriculation" name="immatriculation" class="form-control" required value="<?php echo isset($busToEdit) ? htmlspecialchars($busToEdit['immatriculation']) : ''; ?>" minlength="1" maxlength="50">
                                            </div>
                                            

                                            
                                            <div class="form-group">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-save"></i>
                                                    <?php echo isset($busToEdit) ? 'Modifier' : 'Ajouter'; ?>
                                                </button>
                                                <?php if (isset($busToEdit)): ?>
                                                    <a href="manage_company.php?tab=bus" class="btn btn-secondary">
                                                        <i class="fas fa-times"></i> Annuler
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                
                                <!-- Right Column: Bus List -->
                                <div class="list-column">
                                    <div class="admin-card">
                                        <div class="admin-card-header">
                                            <h2><i class="fas fa-list"></i> Liste des Bus</h2>
                                        </div>
                                        
                                        <!-- Search Form -->
                                        <form method="GET" class="search-form">
                                            <input type="hidden" name="tab" value="bus">
                                            <div class="search-field">
                                                <label for="search_immatriculation">Immatriculation :</label>
                                                <input type="text" id="search_immatriculation" name="search_immatriculation" class="form-control" value="<?php echo htmlspecialchars($_GET['search_immatriculation'] ?? ''); ?>" placeholder="Rechercher par immatriculation">
                                            </div>
                                            <div class="search-field">
                                                <label for="search_type">Type :</label>
                                                <input type="text" id="search_type" name="search_type" class="form-control" value="<?php echo htmlspecialchars($_GET['search_type'] ?? ''); ?>" placeholder="Rechercher par type">
                                            </div>
                                            <div class="search-buttons">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-search"></i> Rechercher
                                                </button>
                                                <?php if (!empty($_GET['search_immatriculation']) || !empty($_GET['search_type'])): ?>
                                                    <a href="?tab=bus" class="btn btn-secondary">
                                                        <i class="fas fa-times"></i> Effacer
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                        
                                        <!-- Bus Table -->
                                        <div class="table-responsive">
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Immatriculation</th>
                                                        <th>Type</th>
                                                        <th>Capacité</th>
                                                        <th>Trajets</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($buses)): ?>
                                                        <tr>
                                                            <td colspan="5" class="no-data">Aucun bus trouvé</td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($buses as $bus): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($bus['immatriculation']); ?></td>
                                                                <td><?php echo htmlspecialchars($bus['type']); ?></td>
                                                                <td><?php echo htmlspecialchars($bus['capacite']); ?> places</td>
                                                                <td><?php echo $bus['trajet_count']; ?></td>
                                                                <td>
                                                                    <a href="?tab=bus&edit_bus=<?php echo $bus['id_vehicule']; ?>" class="btn btn-primary btn-sm">
                                                                        <i class="fas fa-edit"></i> Modifier
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Route Management Tab -->
                        <div class="tab-pane <?php echo $tab === 'route' ? 'active' : ''; ?>" id="route-tab">
                            <div class="two-column-layout">
                                <!-- Left Column: Add/Edit Route Form -->
                                <div class="form-column">
                                    <div class="admin-card">
                                        <div class="admin-card-header">
                                            <h2>
                                                <i class="fas fa-road"></i>
                                                <?php echo isset($routeToEdit) ? 'Modifier un Trajet' : 'Ajouter un Trajet'; ?>
                                            </h2>
                                        </div>
                                        <form method="POST">
                                            <?php if (isset($routeToEdit)): ?>
                                                <input type="hidden" name="id_trajet" value="<?php echo htmlspecialchars($routeToEdit['id_trajet']); ?>">
                                                <input type="hidden" name="edit_route" value="1">
                                            <?php else: ?>
                                                <input type="hidden" name="add_route" value="1">
                                            <?php endif; ?>
                                            <div class="form-group">
                                                <label for="ville_depart">Ville de Départ :</label>
                                                <input type="text" id="ville_depart" name="ville_depart" class="form-control" required value="<?php echo isset($routeToEdit) ? htmlspecialchars($routeToEdit['ville_depart']) : ''; ?>" list="haiti-cities">
                                            </div>
                                            <div class="form-group">
                                                <label for="ville_arrivee">Ville d'Arrivée :</label>
                                                <input type="text" id="ville_arrivee" name="ville_arrivee" class="form-control" required value="<?php echo isset($routeToEdit) ? htmlspecialchars($routeToEdit['ville_arrivee']) : ''; ?>" list="haiti-cities">
                                            </div>
                                            <div class="form-group">
                                                <label for="prix">Prix (HTG) :</label>
                                                <input type="number" id="prix" name="prix" class="form-control" required min="1" step="0.01" value="<?php echo isset($routeToEdit) ? htmlspecialchars($routeToEdit['prix']) : ''; ?>">
                                            </div>
                                            
                                            <?php if (!isset($routeToEdit)): ?>
                                                <div class="form-group">
                                                    <label>Affecter des bus (facultatif) :</label>
                                                    <div class="bus-selection-container">
                                                        <?php if (empty($availableBuses)): ?>
                                                            <p>Aucun bus disponible pour affectation</p>
                                                        <?php else: ?>
                                                            <?php foreach ($availableBuses as $bus): ?>
                                                                <div class="bus-selection-item">
                                                                    <label>
                                                                        <input type="checkbox" name="id_vehicule[]" value="<?php echo $bus['id_vehicule']; ?>">
                                                                        <?php echo htmlspecialchars($bus['immatriculation']); ?> (<?php echo htmlspecialchars($bus['type']); ?>, <?php echo $bus['capacite']; ?> places)
                                                                    </label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="form-group">
                                                    <label>Bus affectés :</label>
                                                    <div class="assigned-buses-container">
                                                        <?php if (empty($routeToEdit['assigned_buses'])): ?>
                                                            <p>Aucun bus affecté à ce trajet</p>
                                                        <?php else: ?>
                                                            <p><?php echo htmlspecialchars($routeToEdit['assigned_buses']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="form-group">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-save"></i>
                                                    <?php echo isset($routeToEdit) ? 'Modifier' : 'Ajouter'; ?>
                                                </button>
                                                <?php if (isset($routeToEdit)): ?>
                                                    <a href="manage_company.php?tab=route" class="btn btn-secondary">
                                                        <i class="fas fa-times"></i> Annuler
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                
                                <!-- Right Column: Routes List -->
                                <div class="list-column">
                                    <div class="admin-card">
                                        <div class="admin-card-header">
                                            <h2><i class="fas fa-list"></i> Liste des Trajets</h2>
                                        </div>
                                        
                                        <!-- Search Form -->
                                        <form method="GET" class="search-form">
                                            <input type="hidden" name="tab" value="route">
                                            <div class="search-field">
                                                <label for="search_depart">Ville de Départ :</label>
                                                <input type="text" id="search_depart" name="search_depart" class="form-control" value="<?php echo htmlspecialchars($_GET['search_depart'] ?? ''); ?>" placeholder="Rechercher par ville de départ">
                                            </div>
                                            <div class="search-field">
                                                <label for="search_arrivee">Ville d'Arrivée :</label>
                                                <input type="text" id="search_arrivee" name="search_arrivee" class="form-control" value="<?php echo htmlspecialchars($_GET['search_arrivee'] ?? ''); ?>" placeholder="Rechercher par ville d'arrivée">
                                            </div>
                                            <div class="search-buttons">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-search"></i> Rechercher
                                                </button>
                                                <?php if (!empty($_GET['search_depart']) || !empty($_GET['search_arrivee'])): ?>
                                                    <a href="?tab=route" class="btn btn-secondary">
                                                        <i class="fas fa-times"></i> Effacer
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                        
                                        <!-- Routes Table -->
                                        <div class="table-responsive">
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Départ</th>
                                                        <th>Arrivée</th>
                                                        <th>Prix (HTG)</th>
                                                        <th>Bus</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($routes)): ?>
                                                        <tr>
                                                            <td colspan="5" class="no-data">Aucun trajet trouvé</td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($routes as $route): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($route['ville_depart']); ?></td>
                                                                <td><?php echo htmlspecialchars($route['ville_arrivee']); ?></td>
                                                                <td><?php echo number_format($route['prix'], 2); ?></td>
                                                                <td><?php echo $route['bus_count']; ?></td>
                                                                <td>
                                                                    <a href="?tab=route&edit_route=<?php echo $route['id_trajet']; ?>" class="btn btn-primary btn-sm">
                                                                        <i class="fas fa-edit"></i> Modifier
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Schedule Management Tab -->
                        <div class="tab-pane <?php echo $tab === 'schedule' ? 'active' : ''; ?>" id="schedule-tab">
                            <div class="two-column-layout">
                                <!-- Left Column: Add/Edit Schedule Form -->
                                <div class="form-column">
                                    <div class="admin-card">
                                        <div class="admin-card-header">
                                            <h2><i class="fas fa-clock"></i> <?php echo isset($scheduleToEdit) ? 'Modifier un Horaire' : 'Ajouter un Horaire'; ?></h2>
                                        </div>
                                        <form method="POST">
                                            <?php if (isset($scheduleToEdit)): ?>
                                                <input type="hidden" name="id_horaire" value="<?php echo htmlspecialchars($scheduleToEdit['id_horaire']); ?>">
                                                <input type="hidden" name="edit_schedule" value="1">
                                            <?php else: ?>
                                                <input type="hidden" name="add_schedule" value="1">
                                            <?php endif; ?>
                                            <div class="form-group">
                                                <label for="id_trajet">Trajet :</label>
                                                <select id="id_trajet" name="id_trajet" class="form-control" required>
                                                    <option value="">Sélectionnez un trajet</option>
                                                    <?php foreach ($routes as $route): ?>
                                                        <option value="<?php echo $route['id_trajet']; ?>"
                                                            <?php echo (isset($scheduleToEdit) && $scheduleToEdit['id_trajet'] == $route['id_trajet']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($route['ville_depart']); ?> → <?php echo htmlspecialchars($route['ville_arrivee']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label for="date">Date :</label>
                                                <input type="date" id="date" name="date" class="form-control" required min="" onchange="updateMinTime()"
                                                    value="<?php echo isset($scheduleToEdit) ? htmlspecialchars($scheduleToEdit['date']) : ''; ?>">
                                            </div>
                                            <div class="form-group">
                                                <label for="heure_depart">Heure de Départ (HH:MM) :</label>
                                                <input type="time" id="heure_depart" name="heure_depart" class="form-control" required
                                                    value="<?php echo isset($scheduleToEdit) ? htmlspecialchars($scheduleToEdit['heure_depart']) : ''; ?>">
                                            </div>
                                            <div class="form-group">
                                                <label for="heure_arrivee">Heure d'Arrivée (HH:MM) :</label>
                                                <input type="time" id="heure_arrivee" name="heure_arrivee" class="form-control" required
                                                    value="<?php echo isset($scheduleToEdit) ? htmlspecialchars($scheduleToEdit['heure_arrivee']) : ''; ?>">
                                            </div>
                                            <div class="form-group">
                                                <label for="id_vehicule">Bus :</label>
                                                <select id="id_vehicule" name="id_vehicule" class="form-control" required>
                                                    <option value="">Sélectionnez un bus</option>
                                                </select>
                                            </div>
                                            
                                            <?php if (!isset($scheduleToEdit)): // Only show for new schedules ?>
                                            <div class="form-group">
                                                <label>
                                                    <input type="checkbox" id="recurring_schedule" name="recurring_schedule" value="1">
                                                    Créer un horaire récurrent hebdomadaire
                                                </label>
                                                <div id="recurring_options" style="display: none; margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
                                                    <p><small><strong>Instructions:</strong> Sélectionnez les jours de la semaine où cet horaire doit se répéter automatiquement.</small></p>
                                                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                                                        <label><input type="checkbox" name="recurring_days[]" value="1"> Lundi</label>
                                                        <label><input type="checkbox" name="recurring_days[]" value="2"> Mardi</label>
                                                        <label><input type="checkbox" name="recurring_days[]" value="3"> Mercredi</label>
                                                        <label><input type="checkbox" name="recurring_days[]" value="4"> Jeudi</label>
                                                        <label><input type="checkbox" name="recurring_days[]" value="5"> Vendredi</label>
                                                        <label><input type="checkbox" name="recurring_days[]" value="6"> Samedi</label>
                                                        <label><input type="checkbox" name="recurring_days[]" value="0"> Dimanche</label>
                                                    </div>
                                                    <div style="margin-top: 10px;">
                                                        <label for="weeks_ahead">Nombre de semaines à générer :</label>
                                                        <select id="weeks_ahead" name="weeks_ahead" class="form-control" style="width: auto; display: inline-block;">
                                                            <option value="4">4 semaines</option>
                                                            <option value="8" selected>8 semaines</option>
                                                            <option value="12">12 semaines</option>
                                                            <option value="24">24 semaines</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; // End recurring schedule section ?>
                                            <div class="form-group">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-<?php echo isset($scheduleToEdit) ? 'save' : 'plus'; ?>"></i> <?php echo isset($scheduleToEdit) ? 'Modifier Horaire' : 'Ajouter Horaire'; ?>
                                                </button>
                                                <?php if (isset($scheduleToEdit)): ?>
                                                    <a href="?tab=schedule" class="btn btn-secondary">
                                                        <i class="fas fa-times"></i> Annuler
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                
                                <!-- Right Column: Schedules List -->
                                <div class="list-column">
                                    <div class="admin-card">
                                        <div class="admin-card-header">
                                            <h2><i class="fas fa-list"></i> Liste des Horaires</h2>
                                        </div>
                                        
                                        <!-- Schedules Table -->
                                        <div class="table-responsive">
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Trajet</th>
                                                        <th>Bus</th>
                                                        <th>Date</th>
                                                        <th>Départ</th>
                                                        <th>Arrivée</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($schedules)): ?>
                                                        <tr>
                                                            <td colspan="6" class="no-data">Aucun horaire trouvé</td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($schedules as $schedule): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($schedule['ville_depart']); ?> → <?php echo htmlspecialchars($schedule['ville_arrivee']); ?></td>
                                                                <td><?php echo htmlspecialchars($schedule['immatriculation']); ?> (<?php echo htmlspecialchars($schedule['bus_type']); ?>, <?php echo $schedule['capacite']; ?> places)</td>
                                                                <td><?php echo date('d/m/Y', strtotime($schedule['date'])); ?></td>
                                                                <td><?php echo htmlspecialchars($schedule['heure_depart']); ?></td>
                                                                <td><?php echo htmlspecialchars($schedule['heure_arrivee']); ?></td>
                                                                <td>
                                                                    <a href="?tab=schedule&edit_schedule=<?php echo $schedule['id_horaire']; ?>" class="btn btn-primary btn-sm">
                                                                        <i class="fas fa-edit"></i> Modifier
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Script pour le menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            
            if (menuToggle && sidebar && overlay) {
                menuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });
                
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>
