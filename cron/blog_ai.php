<?php
/**
 * Cron IA – Génération automatique d’articles de blog
 * UnitySoftConnect
 * Compatible Hostinger
 */

// ================== SÉCURITÉ ==================
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Accès interdit');
}

// ================== CONFIG ==================
require_once __DIR__ . '/../config/database.php';

$OPENAI_API_KEY = "VOTRE_CLE_OPENAI"; // Remplacez par votre clé API ou utilisez une variable d'environnement
$LOG_FILE = __DIR__ . '/../logs/ia.log';

// ================== LOG ==================
function writeLog($message)
{
    global $LOG_FILE;
    $date = date('Y-m-d H:i:s');
    file_put_contents($LOG_FILE, "[$date] $message\n", FILE_APPEND);
}

// ================== SUJET ==================
$sujets = [
    "Les tendances de l’intelligence artificielle en 2026",
    "Comment l’IA transforme le développement logiciel",
    "Cybersécurité et protection des données en entreprise",
    "L’avenir des startups technologiques en Haïti",
    "Automatisation des entreprises grâce à l’IA"
];
$sujet = $sujets[array_rand($sujets]);

// ================== PROMPT ==================
$prompt = "
Rédige un article ORIGINAL de 900 mots.
Sujet : $sujet
Langue : français
Structure :
- Introduction
- Titres H2
- Conclusion
Ton : professionnel et pédagogique
SEO optimisé
Aucun plagiat
";

// ================== APPEL OPENAI ==================
$data = [
    "model" => "gpt-3.5-turbo",
    "messages" => [
        ["role" => "user", "content" => $prompt]
    ],
    "temperature" => 0.7
];

$ch = curl_init("https://api.openai.com/v1/chat/completions");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "Authorization: Bearer $OPENAI_API_KEY"
    ],
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_TIMEOUT => 120
]);

$response = curl_exec($ch);

if(curl_errno($ch)) {
    writeLog("Erreur CURL : " . curl_error($ch));
    exit;
}

$result = json_decode($response, true);

// Vérifie les erreurs OpenAI
if(isset($result['error'])) {
    writeLog("Erreur OpenAI : " . $result['error']['message']);
    exit;
}

// Vérifie le contenu
$contenu = $result['choices'][0]['message']['content'] ?? null;
if (!$contenu) {
    writeLog("Erreur IA : réponse vide");
    writeLog("Réponse brute : " . $response);
    exit;
}

// ================== INSERTION DB ==================
$titre = substr($sujet, 0, 255);
$resume = substr(strip_tags($contenu), 0, 200);

try {
    $sql = "INSERT INTO blog_posts (titre, resume, contenu, statut)
            VALUES (:titre, :resume, :contenu, 'publie')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':titre' => $titre,
        ':resume' => $resume,
        ':contenu' => $contenu
    ]);
    writeLog("Article publié : $titre");

} catch (PDOException $e) {
    writeLog("Erreur DB : " . $e->getMessage());
}

exit;
