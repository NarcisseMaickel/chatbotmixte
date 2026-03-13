<?php
session_start();
// Vérifier si l'utilisateur est connecté
$est_connecte = isset($_SESSION['user_id']);
$nom_utilisateur = $est_connecte ? $_SESSION['user_name'] : 'Visiteur';

// ===== N O U V E A U : Vérifier si l'utilisateur est admin =====
$est_admin = false;
if ($est_connecte && isset($_SESSION['est_admin'])) {
    $est_admin = ($_SESSION['est_admin'] == 1);
}
// ===== FIN =====
?>
<!DOCTYPE html>
<html>
<head>
    <title>Mon Chatbot Intelligent</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== VARIABLES POUR LES THÈMES ===== */
        :root {
            --bg-primary: #f0f2f5;
            --bg-secondary: #ffffff;
            --text-primary: #333333;
            --text-secondary: #666666;
            --user-message: #007bff;
            --bot-message: #e9ecef;
            --shadow: rgba(0, 0, 0, 0.1);
            --input-border: #ddd;
            --navbar-bg: #ffffff;
            --transition: all 0.3s ease;
        }

        /* Thème sombre */
        .dark-theme {
            --bg-primary: #1a1a1a;
            --bg-secondary: #2d2d2d;
            --text-primary: #ffffff;
            --text-secondary: #b0b0b0;
            --user-message: #0056b3;
            --bot-message: #404040;
            --shadow: rgba(255, 255, 255, 0.1);
            --input-border: #404040;
            --navbar-bg: #2d2d2d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: var(--transition);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-primary);
            min-height: 100vh;
            padding: 20px;
            color: var(--text-primary);
        }

        /* ===== NAVBAR AMÉLIORÉE ===== */
        .navbar {
            background: var(--navbar-bg);
            padding: 15px 25px;
            margin-bottom: 20px;
            border-radius: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            box-shadow: 0 4px 15px var(--shadow);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-greeting {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .user-name {
            font-weight: bold;
            color: var(--text-primary);
        }

        .nav-buttons {
            display: flex;
            gap: 10px;
        }

        .nav-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .btn-login {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-logout {
            background: #dc3545;
            color: white;
        }

        .btn-theme {
            background: var(--bot-message);
            color: var(--text-primary);
        }

        /* ===== N O U V E A U : Style pour le bouton Admin ===== */
        .btn-admin {
            background: #28a745;
            color: white;
        }
        
        .btn-admin i {
            color: gold;
        }
        /* ===== FIN ===== */

        /* ===== CHAT CONTAINER AMÉLIORÉ ===== */
        .chat-wrapper {
            max-width: 700px;
            margin: 0 auto;
        }

        .chat-container {
            background: var(--bg-secondary);
            border-radius: 20px;
            box-shadow: 0 10px 30px var(--shadow);
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .chat-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .chat-header h2 {
            margin-bottom: 5px;
            font-size: 24px;
        }

        .chat-header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .chat-box {
            height: 400px;
            overflow-y: auto;
            padding: 20px;
            background: var(--bg-primary);
            scroll-behavior: smooth;
        }

        /* ===== MESSAGES AMÉLIORÉS ===== */
        .message {
            margin: 15px 0;
            padding: 12px 18px;
            border-radius: 18px;
            max-width: 80%;
            word-wrap: break-word;
            animation: slideIn 0.3s ease;
            position: relative;
            box-shadow: 0 2px 5px var(--shadow);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.user {
            background: var(--user-message);
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 5px;
        }

        .message.bot {
            background: var(--bot-message);
            color: var(--text-primary);
            margin-right: auto;
            border-bottom-left-radius: 5px;
        }

        .message.user::after {
            content: '';
            position: absolute;
            right: -8px;
            bottom: 0;
            width: 0;
            height: 0;
            border-left: 10px solid var(--user-message);
            border-right: 10px solid transparent;
            border-bottom: 10px solid transparent;
        }

        .message.bot::after {
            content: '';
            position: absolute;
            left: -8px;
            bottom: 0;
            width: 0;
            height: 0;
            border-right: 10px solid var(--bot-message);
            border-left: 10px solid transparent;
            border-bottom: 10px solid transparent;
        }

        .message-time {
            font-size: 10px;
            margin-top: 5px;
            opacity: 0.7;
            text-align: right;
        }

        .message.bot .message-time {
            color: var(--text-secondary);
        }

        /* ===== INDICATEUR DE TYPING AMÉLIORÉ ===== */
        .typing-indicator {
            display: flex;
            gap: 5px;
            padding: 10px;
            background: var(--bot-message);
            border-radius: 18px;
            width: fit-content;
            margin: 10px 0;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            background: var(--text-secondary);
            border-radius: 50%;
            animation: typingBounce 1.4s infinite ease-in-out;
        }

        .typing-dot:nth-child(1) { animation-delay: 0s; }
        .typing-dot:nth-child(2) { animation-delay: 0.2s; }
        .typing-dot:nth-child(3) { animation-delay: 0.4s; }

        @keyframes typingBounce {
            0%, 60%, 100% { transform: translateY(0); }
            30% { transform: translateY(-10px); }
        }

        /* ===== INPUT CONTAINER AMÉLIORÉ ===== */
        .input-container {
            display: flex;
            padding: 20px;
            background: var(--bg-secondary);
            border-top: 1px solid var(--input-border);
            gap: 10px;
        }

        .input-wrapper {
            flex: 1;
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
        }

        .input-container input {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid var(--input-border);
            border-radius: 30px;
            outline: none;
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .input-container input:focus {
            border-color: #667eea;
        }

        .input-container input::placeholder {
            color: var(--text-secondary);
        }

        .input-container button {
            padding: 15px 30px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .input-container button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .input-container button i {
            font-size: 18px;
        }

        /* ===== BOUTONS SUPPLEMENTAIRES ===== */
        .chat-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 15px;
        }

        .action-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            background: var(--bg-secondary);
            color: var(--text-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            box-shadow: 0 2px 5px var(--shadow);
            transition: all 0.3s;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px var(--shadow);
        }

        .action-btn i {
            font-size: 16px;
        }

        .action-btn.clear {
            background: #dc3545;
            color: white;
        }

        /* ===== SUGGESTIONS RAPIDES ===== */
        .suggestions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
            justify-content: center;
        }

        .suggestion-chip {
            padding: 8px 15px;
            background: var(--bg-secondary);
            border: 2px solid var(--input-border);
            border-radius: 25px;
            color: var(--text-primary);
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .suggestion-chip:hover {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: transparent;
        }

        /* ===== MESSAGE POUR VISITEURS ===== */
        .visitor-message {
            max-width: 700px;
            margin: 15px auto 0;
            padding: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 10px;
            text-align: center;
            font-size: 14px;
            animation: slideIn 0.5s ease;
        }

        .visitor-message i {
            margin-right: 5px;
        }

        /* ===== SCROLLBAR PERSONNALISÉE ===== */
        .chat-box::-webkit-scrollbar {
            width: 6px;
        }

        .chat-box::-webkit-scrollbar-track {
            background: var(--bg-primary);
        }

        .chat-box::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <!-- Barre de navigation améliorée -->
    <div class="navbar">
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($nom_utilisateur, 0, 1)); ?>
            </div>
            <div class="user-details">
                <span class="user-greeting">Bonjour,</span>
                <span class="user-name"><?php echo htmlspecialchars($nom_utilisateur); ?></span>
            </div>
        </div>
        <div class="nav-buttons">
            <button onclick="toggleTheme()" class="nav-btn btn-theme">
                <i class="fas fa-moon"></i>
            </button>
            
            <!-- ===== N O U V E A U : Bouton Admin (visible seulement pour les admins) ===== -->
            <?php if ($est_admin): ?>
                <a href="admin.php" class="nav-btn btn-admin">
                    <i class="fas fa-crown"></i> Admin
                </a>
            <?php endif; ?>
            <!-- ===== FIN ===== -->
            
            <?php if ($est_connecte): ?>
                <a href="auth.php?deconnexion=1" class="nav-btn btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            <?php else: ?>
                <a href="auth.php" class="nav-btn btn-login">
                    <i class="fas fa-sign-in-alt"></i> Connexion
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="chat-wrapper">
        <div class="chat-container">
            <!-- En-tête du chat -->
            <div class="chat-header">
                <h2><i class="fas fa-robot"></i> Assistant Intelligent</h2>
                <p>Pose-moi des questions, j'apprends tous les jours !</p>
            </div>

            <!-- Zone d'affichage des messages -->
            <div id="chatBox" class="chat-box">
                <!-- Les messages apparaîtront ici -->
            </div>
            
            <!-- Suggestions rapides -->
            <div class="suggestions" id="suggestions">
                <span class="suggestion-chip" onclick="useSuggestion('Salut')">👋 Salut</span>
                <span class="suggestion-chip" onclick="useSuggestion('Comment ça va ?')">😊 Comment ça va ?</span>
                <span class="suggestion-chip" onclick="useSuggestion('Qui es-tu ?')">🤖 Qui es-tu ?</span>
                <span class="suggestion-chip" onclick="useSuggestion('Merci')">🙏 Merci</span>
            </div>
            
            <!-- Zone de saisie -->
            <div class="input-container">
                <div class="input-wrapper">
                    <i class="fas fa-pencil-alt"></i>
                    <input type="text" 
                           id="message" 
                           placeholder="Écris ton message..."
                           autofocus>
                </div>
                <button onclick="sendMessage()">
                    <i class="fas fa-paper-plane"></i> Envoyer
                </button>
            </div>
        </div>

        <!-- Actions supplémentaires -->
        <div class="chat-actions">
            <button onclick="clearChat()" class="action-btn clear">
                <i class="fas fa-trash"></i> Effacer
            </button>
            <?php if (!$est_connecte): ?>
                <button onclick="window.location.href='auth.php'" class="action-btn">
                    <i class="fas fa-lock"></i> Connecte-toi pour apprendre
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Message pour les visiteurs -->
    <?php if (!$est_connecte): ?>
        <div class="visitor-message">
            <i class="fas fa-info-circle"></i>
            🔐 Connecte-toi pour apprendre de nouvelles réponses au bot !
        </div>
    <?php endif; ?>

    <script>
        // ===== GESTION DU THÈME =====
        function toggleTheme() {
            document.body.classList.toggle('dark-theme');
            const themeIcon = document.querySelector('.btn-theme i');
            if (document.body.classList.contains('dark-theme')) {
                themeIcon.className = 'fas fa-sun';
                localStorage.setItem('theme', 'dark');
            } else {
                themeIcon.className = 'fas fa-moon';
                localStorage.setItem('theme', 'light');
            }
        }

        // Charger le thème sauvegardé
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-theme');
                document.querySelector('.btn-theme i').className = 'fas fa-sun';
            }
        });

        // ===== FONCTIONS PRINCIPALES =====
        function sendMessage() {
            let input = document.getElementById("message");
            let message = input.value.trim();
            
            if (message === "") return;
            
            addMessage(message, "user");
            input.value = "";
            showTypingIndicator();
            
            fetch("chatbot.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                },
                body: "message=" + encodeURIComponent(message)
            })
            .then(res => res.json())
            .then(data => {
                removeTypingIndicator();
                addMessage(data.response, "bot");
            })
            .catch(error => {
                removeTypingIndicator();
                addMessage("Désolé, une erreur est survenue 😕", "bot");
                console.error("Erreur:", error);
            });
        }

        function addMessage(text, sender) {
            let chat = document.getElementById("chatBox");
            let messageDiv = document.createElement("div");
            
            // Ajouter l'heure
            let now = new Date();
            let timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                           now.getMinutes().toString().padStart(2, '0');
            
            messageDiv.className = "message " + sender;
            messageDiv.innerHTML = text + '<div class="message-time">' + timeString + '</div>';
            
            chat.appendChild(messageDiv);
            chat.scrollTop = chat.scrollHeight;
            
            // Jouer un son (optionnel)
            if (sender === 'bot') {
                playNotificationSound();
            }
        }

        function showTypingIndicator() {
            let chat = document.getElementById("chatBox");
            let indicator = document.createElement("div");
            
            indicator.className = "typing-indicator";
            indicator.id = "typingIndicator";
            indicator.innerHTML = `
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
            `;
            
            chat.appendChild(indicator);
            chat.scrollTop = chat.scrollHeight;
        }

        function removeTypingIndicator() {
            let indicator = document.getElementById("typingIndicator");
            if (indicator) {
                indicator.remove();
            }
        }

        function handleKeyPress(event) {
            if (event.key === "Enter" && !event.shiftKey) {
                event.preventDefault();
                sendMessage();
            }
        }

        function clearChat() {
            let chat = document.getElementById("chatBox");
            chat.innerHTML = "";
            addMessage("👋 Bonjour ! Je suis ton assistant. Comment puis-je t'aider ?", "bot");
        }

        function useSuggestion(text) {
            document.getElementById("message").value = text;
            sendMessage();
        }

        // Son de notification (optionnel)
        function playNotificationSound() {
            // Tu peux ajouter un son ici si tu veux
            // let audio = new Audio('notification.mp3');
            // audio.play();
        }

        // Initialisation
        document.addEventListener("DOMContentLoaded", function() {
            let input = document.getElementById("message");
            input.addEventListener("keypress", handleKeyPress);
            
            let chat = document.getElementById("chatBox");
            if (chat.children.length === 0) {
                addMessage("👋 Bonjour ! Je suis ton assistant. Comment puis-je t'aider ?", "bot");
            }
        });
    </script>
</body>
</html>