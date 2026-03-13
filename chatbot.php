<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

// ===== TA CLÉ API GEMINI =====
$api_key = "AIzaSyBryW4XBBu63UUCXJNBKG-MfeEn142nJ1E";

// ===== FONCTION POUR TESTER SI GEMINI EST DISPO =====
function geminiEstDispo($api_key) {
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash?key=" . $api_key;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $http_code == 200;
}

// ===== RÉPONSES LOCALES (SANS API) =====
function reponseLocale($message) {
    $message = strtolower(trim($message));
    
    $reponses = [
        'salut' => ['Salut ! 👋', 'Bonjour ! 😊', 'Hey !', 'Coucou !'],
        'bonjour' => ['Bonjour ! 🌞', 'Salut !', 'Coucou !'],
        'comment ça va' => ['Ça va super bien ! Et toi ?', 'Impeccable !', 'Tranquille !'],
        'qui es tu' => ['Je suis ton assistant Gemini ! 🤖', 'Un ami virtuel créé par Google !'],
        'merci' => ['Avec plaisir ! 🙏', 'Je t\'en prie !', 'De rien !'],
        'au revoir' => ['À bientôt ! 👋', 'Salut !', 'Reviens vite !'],
        'je suis qui' => ['Tu es Narcisse, mon créateur ! 😊'],
        'narcisse' => ['Oui, Narcisse ! C\'est toi qui m\'as créé ! 👑'],
        'blague' => [
            'Pourquoi les plongeurs plongent-ils toujours en arrière ? Parce que sinon ils tombent dans le bateau ! 😄',
            'Quel est le comble pour un électricien ? De ne pas être au courant ! ⚡',
            'Que dit une mère à son fils geek ? "Télécharge ton assiette !" 💻'
        ],
        'heure' => ['Il est ' . date('H:i') . ' ⏰'],
        'date' => ['Nous sommes le ' . date('d/m/Y') . ' 📅']
    ];
    
    foreach ($reponses as $key => $vals) {
        if (strpos($message, $key) !== false) {
            return $vals[array_rand($vals)];
        }
    }
    
    return null;
}

// ===== PARLER À GEMINI =====
function parlerAGemini($message, $api_key) {
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=" . $api_key;
    
    $prompt = "Tu es un assistant virtuel amical. Réponds en français de façon naturelle (max 2 phrases). Message: " . $message;
    
    $data = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ]
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code == 200) {
        $result = json_decode($response, true);
        return $result['candidates'][0]['content']['parts'][0]['text'] ?? null;
    }
    
    return null;
}

// ===== PROGRAMME PRINCIPAL =====
$message = $_POST["message"] ?? "";
$reponse = ["status" => "success", "response" => ""];

if (empty($message)) {
    $reponse["response"] = "Tu n'as rien écrit ? 😅";
    echo json_encode($reponse);
    exit;
}

// 1. Toujours essayer la réponse locale d'abord
$reponse_locale = reponseLocale($message);
if ($reponse_locale) {
    $reponse["response"] = $reponse_locale;
    echo json_encode($reponse);
    exit;
}

// 2. Pour les questions complexes, essayer Gemini
$reponse_gemini = parlerAGemini($message, $api_key);
if ($reponse_gemini) {
    $reponse["response"] = $reponse_gemini;
} else {
    // 3. Si Gemini ne répond pas, message sympa
    $messages_attente = [
        "🤔 Laisse-moi réfléchir... Pose une autre question !",
        "🧠 Je prépare une réponse... Demande-moi autre chose en attendant !",
        "⏳ Petite pause technique ! Essaie 'salut' ou 'blague' !",
        "✨ Je reviens dans un instant ! Demande-moi l'heure ou la date !"
    ];
    $reponse["response"] = $messages_attente[array_rand($messages_attente)];
}

echo json_encode($reponse);
?>