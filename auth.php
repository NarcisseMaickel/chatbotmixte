<?php
session_start();

// Connexion à la base de données
$host = 'localhost';
$dbname = 'chatbot_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$message = "";

// ===== INSCRIPTION =====
if (isset($_POST['inscription'])) {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $mdp = $_POST['mdp'];
    $mdp_confirm = $_POST['mdp_confirm'];
    
    // Vérifications
    if (empty($nom) || empty($email) || empty($mdp)) {
        $message = "Tous les champs sont requis !";
    } elseif ($mdp !== $mdp_confirm) {
        $message = "Les mots de passe ne correspondent pas !";
    } elseif (strlen($mdp) < 6) {
        $message = "Le mot de passe doit faire au moins 6 caractères !";
    } else {
        // Vérifier si l'utilisateur existe déjà
        $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE nom_utilisateur = ? OR email = ?");
        $check->execute([$nom, $email]);
        
        if ($check->rowCount() > 0) {
            $message = "Ce nom d'utilisateur ou email est déjà utilisé !";
        } else {
            // Tout est bon, on inscrit
            $mdp_hash = password_hash($mdp, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO utilisateurs (nom_utilisateur, email, mot_de_passe) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute([$nom, $email, $mdp_hash])) {
                $message = "Inscription réussie ! Tu peux maintenant te connecter.";
            } else {
                $message = "Erreur lors de l'inscription...";
            }
        }
    }
}

// ===== CONNEXION =====
if (isset($_POST['connexion'])) {
    $identifiant = trim($_POST['identifiant']); // peut être nom ou email
    $mdp = $_POST['mdp'];
    
    if (empty($identifiant) || empty($mdp)) {
        $message = "Tous les champs sont requis !";
    } else {
        // Chercher l'utilisateur
        $sql = "SELECT * FROM utilisateurs WHERE nom_utilisateur = ? OR email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$identifiant, $identifiant]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($mdp, $user['mot_de_passe'])) {
            // Connexion réussie
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nom_utilisateur'];
            
            // ===== NOUVEAU : Ajouter le statut admin dans la session =====
            $_SESSION['est_admin'] = $user['est_admin'] ?? 0; // 0 si la colonne n'existe pas encore
            // ===== FIN =====
            
            header("Location: home.php");
            exit();
        } else {
            $message = "Identifiant ou mot de passe incorrect !";
        }
    }
}

// ===== DECONNEXION =====
if (isset($_GET['deconnexion'])) {
    session_destroy();
    header("Location: auth.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Authentification - Chatbot</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        
        .tabs {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 2px solid #eee;
        }
        
        .tab {
            flex: 1;
            text-align: center;
            padding: 10px;
            cursor: pointer;
            color: #666;
            transition: all 0.3s;
        }
        
        .tab.active {
            color: #667eea;
            border-bottom: 2px solid #667eea;
        }
        
        .form {
            display: none;
        }
        
        .form.active {
            display: block;
        }
        
        input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 16px;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        button:hover {
            background: #764ba2;
        }
        
        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 Chatbot Intelligent</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'réussie') !== false ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="tabs">
            <div class="tab active" onclick="showTab('login')">Connexion</div>
            <div class="tab" onclick="showTab('register')">Inscription</div>
        </div>
        
        <!-- Formulaire de connexion -->
        <div id="login-form" class="form active">
            <form method="POST">
                <input type="text" name="identifiant" placeholder="Nom d'utilisateur ou Email" required>
                <input type="password" name="mdp" placeholder="Mot de passe" required>
                <button type="submit" name="connexion">Se connecter</button>
            </form>
        </div>
        
        <!-- Formulaire d'inscription -->
        <div id="register-form" class="form">
            <form method="POST">
                <input type="text" name="nom" placeholder="Nom d'utilisateur" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="mdp" placeholder="Mot de passe (min. 6 caractères)" required>
                <input type="password" name="mdp_confirm" placeholder="Confirmer le mot de passe" required>
                <button type="submit" name="inscription">S'inscrire</button>
            </form>
        </div>
        
        <div class="back-link">
            <a href="home.php">← Retour au chat</a>
        </div>
    </div>
    
    <script>
        function showTab(tab) {
            // Mettre à jour les onglets
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.form').forEach(f => f.classList.remove('active'));
            
            if (tab === 'login') {
                document.querySelectorAll('.tab')[0].classList.add('active');
                document.getElementById('login-form').classList.add('active');
            } else {
                document.querySelectorAll('.tab')[1].classList.add('active');
                document.getElementById('register-form').classList.add('active');
            }
        }
    </script>
</body>
</html>