<?php
// Fichier temporaire pour migrer les données JSON vers MySQL
session_start();

// Connexion à MySQL
$host = 'localhost';
$dbname = 'chatbot_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur MySQL : " . $e->getMessage());
}

// Charger le fichier JSON
$json_file = "data/responses.json";
if (!file_exists($json_file)) {
    die("Fichier JSON non trouvé !");
}

$json_data = json_decode(file_get_contents($json_file), true);
if (!$json_data) {
    die("JSON invalide !");
}

// Compter pour le rapport
$total = 0;
$inserees = 0;
$erreurs = 0;

echo "<h2>Migration des données JSON vers MySQL</h2>";
echo "<pre>";

foreach ($json_data as $question => $reponses) {
    $total++;
    foreach ($reponses as $reponse) {
        try {
            $sql = "INSERT INTO reponses (question, reponse, ajoute_par) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            // NULL pour ajoute_par car on ne sait pas qui a appris
            $stmt->execute([$question, $reponse, null]);
            $inserees++;
            echo "✓ Ajouté : '{$question}' → '{$reponse}'\n";
        } catch(Exception $e) {
            $erreurs++;
            echo "✗ Erreur pour '{$question}': " . $e->getMessage() . "\n";
        }
    }
}

echo "</pre>";
echo "<hr>";
echo "<strong>Rapport :</strong><br>";
echo "Questions trouvées : {$total}<br>";
echo "Réponses insérées : {$inserees}<br>";
echo "Erreurs : {$erreurs}<br>";
echo "<hr>";
echo "✅ Migration terminée !<br>";
echo "💡 Tu peux maintenant supprimer ce fichier.";
?>