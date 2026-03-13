<?php
session_start();

// Vérifier si l'utilisateur est connecté ET admin
if (!isset($_SESSION['user_id']) || $_SESSION['est_admin'] != 1) {
    header("Location: home.php");
    exit();
}

// Connexion MySQL
$host = 'localhost';
$dbname = 'chatbot_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

// Supprimer une réponse
if (isset($_GET['supprimer'])) {
    $id = $_GET['supprimer'];
    $stmt = $pdo->prepare("DELETE FROM reponses WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: admin.php");
    exit();
}

// Modifier une réponse
if (isset($_POST['modifier'])) {
    $id = $_POST['id'];
    $nouvelle_reponse = $_POST['reponse'];
    $stmt = $pdo->prepare("UPDATE reponses SET reponse = ? WHERE id = ?");
    $stmt->execute([$nouvelle_reponse, $id]);
    header("Location: admin.php");
    exit();
}

// Statistiques
$stats = [];

// Nombre total de réponses
$stmt = $pdo->query("SELECT COUNT(*) FROM reponses");
$stats['total_reponses'] = $stmt->fetchColumn();

// Nombre de questions uniques
$stmt = $pdo->query("SELECT COUNT(DISTINCT question) FROM reponses");
$stats['total_questions'] = $stmt->fetchColumn();

// Nombre d'utilisateurs
$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs");
$stats['total_users'] = $stmt->fetchColumn();

// Top contributeurs
$stmt = $pdo->query("
    SELECT u.nom_utilisateur, COUNT(r.id) as total 
    FROM reponses r 
    LEFT JOIN utilisateurs u ON r.ajoute_par = u.id 
    GROUP BY u.id 
    ORDER BY total DESC 
    LIMIT 5
");
$top_contributeurs = $stmt->fetchAll();

// Récupérer toutes les réponses pour l'affichage
$stmt = $pdo->query("
    SELECT r.*, u.nom_utilisateur 
    FROM reponses r 
    LEFT JOIN utilisateurs u ON r.ajoute_par = u.id 
    ORDER BY r.date_ajout DESC
");
$reponses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Chatbot</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .back-btn {
            background: white;
            color: #667eea;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: transform 0.3s;
        }

        .back-btn:hover {
            transform: translateY(-2px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 40px;
            color: #667eea;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #333;
        }

        .stat-label {
            color: #666;
            margin-top: 5px;
        }

        .top-contributeurs {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .top-contributeurs h2 {
            margin-bottom: 15px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .contributeur-list {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .contributeur-item {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .reponses-table {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .reponses-table h2 {
            margin-bottom: 20px;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #667eea;
            color: white;
            padding: 12px;
            text-align: left;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        tr:hover {
            background: #f5f5f5;
        }

        .action-btn {
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 0 2px;
            transition: transform 0.2s;
        }

        .action-btn:hover {
            transform: scale(1.1);
        }

        .edit-btn {
            background: #ffc107;
            color: #333;
        }

        .delete-btn {
            background: #dc3545;
            color: white;
        }

        .edit-form {
            display: none;
            margin-top: 10px;
        }

        .edit-form input {
            padding: 8px;
            width: 100%;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 5px;
        }

        .edit-form button {
            padding: 5px 10px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-crown"></i>
                Administration du Chatbot
            </h1>
            <a href="home.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Retour au chat
            </a>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-robot"></i></div>
                <div class="stat-number"><?php echo $stats['total_reponses']; ?></div>
                <div class="stat-label">Réponses totales</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-question-circle"></i></div>
                <div class="stat-number"><?php echo $stats['total_questions']; ?></div>
                <div class="stat-label">Questions uniques</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Utilisateurs</div>
            </div>
        </div>

        <!-- Top contributeurs -->
        <div class="top-contributeurs">
            <h2><i class="fas fa-trophy"></i> Top contributeurs</h2>
            <div class="contributeur-list">
                <?php foreach ($top_contributeurs as $contributeur): ?>
                    <div class="contributeur-item">
                        <i class="fas fa-user"></i>
                        <?php echo htmlspecialchars($contributeur['nom_utilisateur'] ?? 'Anonyme'); ?>
                        <span style="background: rgba(255,255,255,0.3); padding: 2px 8px; border-radius: 10px;">
                            <?php echo $contributeur['total']; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Liste des réponses -->
        <div class="reponses-table">
            <h2><i class="fas fa-database"></i> Toutes les réponses</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Question</th>
                        <th>Réponse</th>
                        <th>Ajouté par</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reponses as $r): ?>
                    <tr>
                        <td><?php echo $r['id']; ?></td>
                        <td><?php echo htmlspecialchars($r['question']); ?></td>
                        <td><?php echo htmlspecialchars($r['reponse']); ?></td>
                        <td><?php echo htmlspecialchars($r['nom_utilisateur'] ?? 'Anonyme'); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($r['date_ajout'])); ?></td>
                        <td>
                            <button onclick="showEditForm(<?php echo $r['id']; ?>)" class="action-btn edit-btn">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?supprimer=<?php echo $r['id']; ?>" 
                               onclick="return confirm('Supprimer cette réponse ?')" 
                               class="action-btn delete-btn">
                                <i class="fas fa-trash"></i>
                            </a>
                            
                            <!-- Formulaire d'édition caché -->
                            <div id="edit-form-<?php echo $r['id']; ?>" class="edit-form">
                                <form method="POST">
                                    <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                    <input type="text" name="reponse" value="<?php echo htmlspecialchars($r['reponse']); ?>">
                                    <button type="submit" name="modifier">
                                        <i class="fas fa-save"></i> Sauvegarder
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function showEditForm(id) {
            document.getElementById('edit-form-' + id).style.display = 'block';
        }
    </script>
</body>
</html>