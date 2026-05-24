<?php
require_once 'includes/db.php';

try {
    $stmt = $pdo->prepare('INSERT INTO courses (title, category, price_htg, level, image_url, popular, description, instructor, duration, language, certificate, curriculum) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    
    $newCourses = [
        ['Photographie Numérique','Photography',299,'Débutant','https://images.unsplash.com/photo-1542038784456-1ea8e935640e?auto=format&fit=crop&w=800&q=80',0,'Maîtrisez votre appareil photo et post-traitement','Instructeur 11','6 heures','Français',1,"Module 1: Bases de la photographie\nModule 2: Composition\nModule 3: Post-traitement"],
        ['Vidéo avec Adobe Premiere','Video',499,'Intermédiaire','https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?auto=format&fit=crop&w=800&q=80',0,'Montage vidéo professionnel','Instructeur 12','8 heures','Français',1,"Module 1: Introduction au montage\nModule 2: Adobe Premiere\nModule 3: Effets et transitions"],
        ['Excel Avancé','Business',199,'Intermédiaire','https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=800&q=80',0,'Maîtrisez Excel pour l\'analyse de données','Instructeur 13','5 heures','Français',1,"Module 1: Formules avancées\nModule 2: Tableaux croisés\nModule 3: Visualisation de données"],
        ['Création d\'entreprise','Business',399,'Débutant','https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=800&q=80',0,'Guide complet pour démarrer votre entreprise','Instructeur 14','10 heures','Français',1,"Module 1: Idée d\'affaires\nModule 2: Business plan\nModule 3: Financement"]
    ];
    
    foreach ($newCourses as $course) {
        $stmt->execute($course);
    }
    
    echo "Cours supplémentaires ajoutés avec succès\n";
} catch (Exception $e) {
    echo "Erreur lors de l'ajout des cours : " . $e->getMessage() . "\n";
}
?>