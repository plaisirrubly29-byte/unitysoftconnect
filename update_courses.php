<?php
require_once 'includes/db.php';

// Mettre à jour les cours existants avec les nouvelles informations
$courses_data = [
    1 => [
        'instructor' => 'Jean Dupont',
        'duration' => '8 heures',
        'language' => 'Français',
        'certificate' => 1,
        'curriculum' => "Module 1: Introduction\nModule 2: Concepts avancés\nModule 3: Projets pratiques"
    ],
    2 => [
        'instructor' => 'Marie Laurent',
        'duration' => '12 heures',
        'language' => 'Français',
        'certificate' => 1,
        'curriculum' => "Module 1: Bases du développement\nModule 2: Frameworks modernes\nModule 3: Déploiement\nModule 4: Maintenance"
    ],
    3 => [
        'instructor' => 'Pierre Martin',
        'duration' => '6 heures',
        'language' => 'Français',
        'certificate' => 0,
        'curriculum' => "Module 1: Principes de base\nModule 2: Techniques avancées\nModule 3: Cas pratiques"
    ],
    4 => [
        'instructor' => 'Sophie Bernard',
        'duration' => '10 heures',
        'language' => 'Français',
        'certificate' => 1,
        'curriculum' => "Module 1: Fondamentaux\nModule 2: Design avancé\nModule 3: Animation\nModule 4: Export et optimisation"
    ],
    5 => [
        'instructor' => 'Thomas Petit',
        'duration' => '15 heures',
        'language' => 'Français',
        'certificate' => 1,
        'curriculum' => "Module 1: Introduction au marketing\nModule 2: Stratégies numériques\nModule 3: Analytics\nModule 4: Campagnes publicitaires\nModule 5: Rapports et analyses"
    ]
];

foreach ($courses_data as $course_id => $data) {
    $stmt = $pdo->prepare("UPDATE courses SET instructor=?, duration=?, language=?, certificate=?, curriculum=? WHERE id=?");
    $stmt->execute([
        $data['instructor'],
        $data['duration'],
        $data['language'],
        $data['certificate'],
        $data['curriculum'],
        $course_id
    ]);
}

echo "Cours mis à jour avec succès\n";
?>