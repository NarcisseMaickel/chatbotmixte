// ===== chat.js =====
// Fonctions JavaScript pour le chatbot

// Fonction principale pour envoyer un message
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

// Ajouter un message dans le chat
function addMessage(text, sender) {
    let chat = document.getElementById("chatBox");
    let messageDiv = document.createElement("div");
    
    messageDiv.className = "message " + sender;
    messageDiv.innerText = text;
    
    chat.appendChild(messageDiv);
    chat.scrollTop = chat.scrollHeight;
}

// Montrer que le bot écrit
function showTypingIndicator() {
    let chat = document.getElementById("chatBox");
    let indicator = document.createElement("div");
    
    indicator.className = "message bot typing";
    indicator.id = "typingIndicator";
    indicator.innerText = "⏳ En train d'écrire...";
    
    chat.appendChild(indicator);
    chat.scrollTop = chat.scrollHeight;
}

// Enlever l'indicateur
function removeTypingIndicator() {
    let indicator = document.getElementById("typingIndicator");
    if (indicator) {
        indicator.remove();
    }
}

// Envoyer avec la touche Entrée
function handleKeyPress(event) {
    if (event.key === "Enter") {
        sendMessage();
    }
}

// Effacer le chat
function clearChat() {
    let chat = document.getElementById("chatBox");
    chat.innerHTML = "";
    addMessage("👋 Bonjour ! Je suis ton assistant. Comment puis-je t'aider ?", "bot");
}

// Initialisation au chargement
document.addEventListener("DOMContentLoaded", function() {
    let input = document.getElementById("message");
    input.addEventListener("keypress", handleKeyPress);
    
    let chat = document.getElementById("chatBox");
    if (chat.children.length === 0) {
        addMessage("👋 Bonjour ! Je suis ton assistant. Comment puis-je t'aider ?", "bot");
    }
});