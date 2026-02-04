<?php
session_start();
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/posts.php';
require_once '../includes/upload.php';

// Initialiser les classes
$functions = new Functions();
$auth = new Auth();
$postManager = new PostManager();
$mediaManager = new MediaManager();

// Vérifier la connexion
if (!$auth->isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

$user = $auth->getCurrentUser();

// Récupérer les messages de session
$error_message = $_SESSION['error_message'] ?? '';
$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['error_message']);
unset($_SESSION['success_message']);

// Traitement du téléversement de médias
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_media'])) {
    if (isset($_FILES['media_files']) && !empty($_FILES['media_files']['name'][0])) {
        $files = $_FILES['media_files'];
        $title = $_POST['media_title'] ?? '';
        $description = $_POST['media_description'] ?? '';
        $category = $_POST['media_category'] ?? '';
        
        // Traiter chaque fichier
        $uploaded_count = 0;
        $error_messages = [];
        
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] == UPLOAD_ERR_OK) {
                $file = [
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i]
                ];
                
                $result = $mediaManager->addMedia($user['id'], $file, $title, $description, $category);
                
                if ($result['success']) {
                    $uploaded_count++;
                } else {
                    $error_messages[] = $files['name'][$i] . ': ' . $result['message'];
                }
            }
        }
        
        if ($uploaded_count > 0) {
            $success_message = "$uploaded_count fichier(s) uploadé(s) avec succès!";
        }
        
        if (!empty($error_messages)) {
            $error_message = implode('<br>', $error_messages);
        }
    }
}

// Récupérer les articles de l'utilisateur (5 derniers)
$user_posts = $postManager->getUserPosts($user['id'], 5);

// Récupérer les médias de l'utilisateur (8 derniers)
$user_media = $mediaManager->getUserMedia($user['id'], 8);

// Récupérer les statistiques
$database = new Database();
$conn = $database->getConnection();

// Statistiques des articles
$post_stats = [
    'total' => 0,
    'published' => 0,
    'drafts' => 0
];

try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM posts WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $post_stats['total'] = $stmt->fetchColumn();
    
    $stmt = $conn->prepare("SELECT COUNT(*) as published FROM posts WHERE user_id = ? AND status = 'published'");
    $stmt->execute([$user['id']]);
    $post_stats['published'] = $stmt->fetchColumn();
    
    $stmt = $conn->prepare("SELECT COUNT(*) as drafts FROM posts WHERE user_id = ? AND status = 'draft'");
    $stmt->execute([$user['id']]);
    $post_stats['drafts'] = $stmt->fetchColumn();
} catch(PDOException $e) {
    // Utiliser les valeurs par défaut en cas d'erreur
}

// Statistiques des médias
$media_stats = $mediaManager->getMediaStats($user['id']);

// Fonction pour formater la taille des fichiers
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    $i = floor(log($bytes) / log($k));
    
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - <?php echo htmlspecialchars($user['username']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Styles supplémentaires pour le dashboard */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .stat-card .stat-info {
            text-align: right;
        }
        
        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-card .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .recent-activity {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.3s;
        }
        
        .activity-item:hover {
            background-color: #f9f9f9;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 15px;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-content h4 {
            margin: 0 0 5px 0;
            color: #333;
        }
        
        .activity-content p {
            margin: 0;
            color: #666;
            font-size: 0.9rem;
        }
        
        .activity-time {
            color: #999;
            font-size: 0.85rem;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        
        .action-btn-large {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
            background: white;
            border-radius: 12px;
            text-decoration: none;
            color: #333;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .action-btn-large:hover {
            transform: translateY(-5px);
            border-color: #667eea;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.2);
        }
        
        .action-btn-large i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #667eea;
        }
        
        .action-btn-large span {
            font-weight: 600;
            font-size: 1.1rem;
            text-align: center;
        }
        
        .media-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        
        .media-preview-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 1;
            background: #f5f5f5;
        }
        
        .media-preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        
        .media-preview-item:hover img {
            transform: scale(1.05);
        }
        
        .media-preview-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .media-preview-item:hover .media-preview-overlay {
            opacity: 1;
        }
        
        .view-all-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 8px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 20px;
            font-size: 0.9rem;
            transition: background-color 0.3s;
        }
        
        .view-all-btn:hover {
            background: #5a6fd8;
        }
        
        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .post-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .post-item:last-child {
            border-bottom: none;
        }
        
        .post-status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-right: 15px;
            min-width: 80px;
            text-align: center;
        }
        
        .status-published {
            background: #d4edda;
            color: #155724;
        }
        
        .status-draft {
            background: #fff3cd;
            color: #856404;
        }
        
        .post-title {
            flex: 1;
            margin: 0;
            font-size: 1rem;
        }
        
        .post-title a {
            color: #333;
            text-decoration: none;
        }
        
        .post-title a:hover {
            color: #667eea;
        }
        
        .post-date {
            color: #666;
            font-size: 0.9rem;
            min-width: 100px;
            text-align: right;
        }
        
        .profile-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 20px;
            border: 4px solid #f0f0f0;
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-avatar.default {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }
        
        .profile-info h3 {
            margin: 0 0 10px 0;
            color: #333;
        }
        
        .profile-info p {
            margin: 0 0 5px 0;
            color: #666;
        }
        
        .profile-stats {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }
        
        .profile-stat {
            text-align: center;
        }
        
        .profile-stat-value {
            display: block;
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .profile-stat-label {
            font-size: 0.9rem;
            color: #666;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .quick-stats {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-avatar {
                margin-right: 0;
                margin-bottom: 15px;
            }
            
            .action-btn-large {
                padding: 20px 15px;
            }
            
            .action-btn-large i {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header du dashboard -->
        <header class="dashboard-header">
            <div class="user-greeting">
                <h1>Bonjour, <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>!</h1>
                <p class="welcome-message">Bienvenue sur votre tableau de bord</p>
            </div>
            <div class="user-actions">
                <a href="../index.php" class="nav-btn">
                    <i class="fas fa-home"></i> Accueil
                </a>
                <a href="profile.php" class="nav-btn">
                    <i class="fas fa-user-cog"></i> Profil
                </a>
                <a href="../includes/logout.php" class="nav-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </header>
        
        <!-- Messages d'alerte -->
        <?php if ($error_message): ?>
        <div class="message error">
            <i class="fas fa-exclamation-circle"></i>
            <p><?php echo $error_message; ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i>
            <p><?php echo $success_message; ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Navigation par onglets -->
        <div class="dashboard-tabs">
            <button class="tab-btn active" data-tab="overview">
                <i class="fas fa-tachometer-alt"></i> Vue d'ensemble
            </button>
            <button class="tab-btn" data-tab="posts">
                <i class="fas fa-newspaper"></i> Mes articles
            </button>
            <button class="tab-btn" data-tab="media">
                <i class="fas fa-images"></i> Mes médias
            </button>
            <button class="tab-btn" data-tab="upload">
                <i class="fas fa-upload"></i> Téléverser
            </button>
            <button class="tab-btn" data-tab="profile">
                <i class="fas fa-user"></i> Mon profil
            </button>
        </div>
        
        <!-- Contenu des onglets -->
        
        <!-- Vue d'ensemble -->
        <div id="overview" class="tab-content active">
            <!-- Statistiques rapides -->
            <div class="quick-stats">
                <div class="stat-card">
                    <i class="fas fa-newspaper"></i>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $post_stats['total']; ?></div>
                        <div class="stat-label">Articles total</div>
                    </div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-eye"></i>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $post_stats['published']; ?></div>
                        <div class="stat-label">Articles publiés</div>
                    </div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-images"></i>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $media_stats['total_media'] ?? 0; ?></div>
                        <div class="stat-label">Médias</div>
                    </div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-hdd"></i>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $media_stats['total_size'] ?? '0 MB'; ?></div>
                        <div class="stat-label">Espace utilisé</div>
                    </div>
                </div>
            </div>
            
            <!-- Grille du dashboard -->
            <div class="dashboard-grid">
                <!-- Mes articles récents -->
                <div class="recent-activity">
                    <h3><i class="fas fa-clock"></i> Articles récents</h3>
                    <?php if (empty($user_posts)): ?>
                    <div class="no-data">
                        <p>Vous n'avez pas encore d'articles.</p>
                        <a href="create_post.php" class="btn btn-user">
                            <i class="fas fa-plus"></i> Créer mon premier article
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($user_posts as $post): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="activity-content">
                                <h4><?php echo htmlspecialchars($post['title']); ?></h4>
                                <p>
                                    <span class="status-badge status-<?php echo $post['status']; ?>">
                                        <?php echo ucfirst($post['status']); ?>
                                    </span>
                                    • <?php echo $post['views']; ?> vues
                                </p>
                                <span class="activity-time">
                                    <?php echo date('d/m/Y', strtotime($post['created_at'])); ?>
                                </span>
                            </div>
                            <a href="edit_post.php?id=<?php echo $post['id']; ?>" class="action-btn">
                                <i class="fas fa-edit"></i>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="#posts" class="view-all-btn tab-link" data-tab="posts">
                        Voir tous mes articles
                    </a>
                    <?php endif; ?>
                </div>
                
                <!-- Mes médias récents -->
                <div class="recent-activity">
                    <h3><i class="fas fa-images"></i> Médias récents</h3>
                    <?php if (empty($user_media)): ?>
                    <div class="no-data">
                        <p>Vous n'avez pas encore de médias.</p>
                        <a href="#upload" class="btn btn-user tab-link" data-tab="upload">
                            <i class="fas fa-upload"></i> Téléverser des médias
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="media-preview-grid">
                        <?php foreach ($user_media as $media): 
                            if (strpos($media['filetype'], 'image') !== false): ?>
                            <div class="media-preview-item">
                                <img src="../<?php echo $media['filepath']; ?>" 
                                     alt="<?php echo htmlspecialchars($media['title'] ?: $media['filename']); ?>">
                                <div class="media-preview-overlay">
                                    <a href="../<?php echo $media['filepath']; ?>" 
                                       target="_blank" class="action-btn view">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endif;
                        endforeach; ?>
                    </div>
                    <a href="#media" class="view-all-btn tab-link" data-tab="media">
                        Voir tous mes médias
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Actions rapides -->
            <div class="quick-actions">
                <a href="create_post.php" class="action-btn-large">
                    <i class="fas fa-edit"></i>
                    <span>Nouvel article</span>
                </a>
                
                <a href="#upload" class="action-btn-large tab-link" data-tab="upload">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <span>Téléverser</span>
                </a>
                
                <a href="profile.php" class="action-btn-large">
                    <i class="fas fa-user-edit"></i>
                    <span>Modifier profil</span>
                </a>
                
                <a href="../index.php" class="action-btn-large">
                    <i class="fas fa-globe"></i>
                    <span>Voir le site</span>
                </a>
            </div>
        </div>
        
        <!-- Mes articles -->
        <div id="posts" class="tab-content">
            <div class="recent-activity">
                <div class="activity-header">
                    <h3><i class="fas fa-newspaper"></i> Mes articles</h3>
                    <a href="create_post.php" class="btn btn-user">
                        <i class="fas fa-plus"></i> Nouvel article
                    </a>
                </div>
                
                <?php 
                // Récupérer tous les articles
                $all_posts = $postManager->getUserPosts($user['id'], 20);
                ?>
                
                <?php if (empty($all_posts)): ?>
                <div class="no-data">
                    <p>Vous n'avez pas encore créé d'articles.</p>
                    <a href="create_post.php" class="btn btn-user">
                        <i class="fas fa-plus"></i> Créer mon premier article
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Vues</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_posts as $post): ?>
                            <tr>
                                <td>
                                    <a href="../post.php?slug=<?php echo $post['slug']; ?>" 
                                       target="_blank" class="post-link">
                                        <?php echo htmlspecialchars($post['title']); ?>
                                    </a>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $post['status']; ?>">
                                        <?php echo ucfirst($post['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $post['views']; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_post.php?id=<?php echo $post['id']; ?>" 
                                           class="action-btn" title="Éditer">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($post['status'] == 'published'): ?>
                                        <a href="../post.php?slug=<?php echo $post['slug']; ?>" 
                                           target="_blank" class="action-btn view" title="Voir">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="delete_post.php?id=<?php echo $post['id']; ?>" 
                                           class="action-btn delete" 
                                           onclick="return confirm('Supprimer cet article?')" 
                                           title="Supprimer">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Mes médias -->
        <div id="media" class="tab-content">
            <div class="recent-activity">
                <div class="activity-header">
                    <h3><i class="fas fa-images"></i> Mes médias</h3>
                    <a href="#upload" class="btn btn-user tab-link" data-tab="upload">
                        <i class="fas fa-upload"></i> Téléverser
                    </a>
                </div>
                
                <?php 
                // Récupérer tous les médias
                $all_media = $mediaManager->getUserMedia($user['id'], 50);
                ?>
                
                <?php if (empty($all_media)): ?>
                <div class="no-data">
                    <p>Vous n'avez pas encore de médias.</p>
                    <a href="#upload" class="btn btn-user tab-link" data-tab="upload">
                        <i class="fas fa-upload"></i> Téléverser des médias
                    </a>
                </div>
                <?php else: ?>
                <div class="media-stats-bar">
                    <p>
                        <i class="fas fa-hdd"></i> 
                        Espace utilisé: <strong><?php echo $media_stats['total_size'] ?? '0 MB'; ?></strong> 
                        | 
                        <i class="fas fa-file"></i> 
                        Fichiers: <strong><?php echo $media_stats['total_media'] ?? 0; ?></strong>
                    </p>
                </div>
                
                <div class="media-gallery">
                    <?php foreach ($all_media as $media): ?>
                    <div class="media-item">
                        <?php if (strpos($media['filetype'], 'image') !== false): ?>
                        <img src="../<?php echo $media['filepath']; ?>" 
                             alt="<?php echo htmlspecialchars($media['title'] ?: $media['filename']); ?>">
                        <?php elseif (strpos($media['filetype'], 'video') !== false): ?>
                        <div class="video-thumbnail">
                            <i class="fas fa-play-circle fa-3x"></i>
                            <p>Vidéo</p>
                        </div>
                        <?php else: ?>
                        <div class="file-thumbnail">
                            <i class="fas fa-file fa-3x"></i>
                            <p><?php echo strtoupper($media['filetype']); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="media-info">
                            <h4><?php echo htmlspecialchars($media['title'] ?: $media['filename']); ?></h4>
                            <p class="media-size"><?php echo formatFileSize($media['filesize']); ?></p>
                            <p class="media-date"><?php echo date('d/m/Y', strtotime($media['uploaded_at'])); ?></p>
                        </div>
                        
                        <div class="media-actions">
                            <a href="../<?php echo $media['filepath']; ?>" 
                               target="_blank" class="action-btn view" title="Voir">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="delete_media.php?id=<?php echo $media['id']; ?>" 
                               class="action-btn delete" 
                               onclick="return confirm('Supprimer ce média?')" 
                               title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Téléverser -->
        <div id="upload" class="tab-content">
            <div class="recent-activity">
                <h3><i class="fas fa-upload"></i> Téléverser des médias</h3>
                
                <form method="POST" action="" enctype="multipart/form-data" id="upload-form">
                    <div class="form-group">
                        <label for="media_files">
                            <i class="fas fa-file-upload"></i> Sélectionner des fichiers
                        </label>
                        <div class="file-drop-area" id="file-drop-area">
                            <span class="file-msg">
                                <i class="fas fa-cloud-upload-alt fa-2x"></i>
                                <br>
                                Glissez-déposez vos fichiers ici ou cliquez pour sélectionner
                            </span>
                            <input type="file" id="media_files" name="media_files[]" 
                                   class="file-input" multiple 
                                   accept="image/*,video/*,.pdf,.doc,.docx,.txt">
                        </div>
                        <div id="file-list" class="file-list"></div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="media_title">
                                <i class="fas fa-heading"></i> Titre (optionnel)
                            </label>
                            <input type="text" id="media_title" name="media_title" 
                                   class="form-control" placeholder="Titre pour les fichiers">
                        </div>
                        
                        <div class="form-group">
                            <label for="media_category">
                                <i class="fas fa-folder"></i> Catégorie (optionnel)
                            </label>
                            <select id="media_category" name="media_category" class="form-control">
                                <option value="">Sans catégorie</option>
                                <option value="photos">Photos</option>
                                <option value="videos">Vidéos</option>
                                <option value="documents">Documents</option>
                                <option value="autres">Autres</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="media_description">
                            <i class="fas fa-align-left"></i> Description (optionnel)
                        </label>
                        <textarea id="media_description" name="media_description" 
                                  class="form-control" rows="3" 
                                  placeholder="Description des fichiers"></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="upload_media" class="btn btn-user" id="upload-btn">
                            <i class="fas fa-upload"></i> Téléverser
                        </button>
                        <button type="button" class="btn" id="clear-files">
                            <i class="fas fa-times"></i> Effacer la sélection
                        </button>
                    </div>
                </form>
                
                <div class="upload-info">
                    <h4><i class="fas fa-info-circle"></i> Informations importantes</h4>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> Formats acceptés: JPG, PNG, GIF, MP4, PDF, DOC, TXT</li>
                        <li><i class="fas fa-check-circle"></i> Taille maximale par fichier: 10MB</li>
                        <li><i class="fas fa-check-circle"></i> Maximum 20 fichiers par upload</li>
                        <li><i class="fas fa-check-circle"></i> Espace total disponible: 1GB</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Mon profil -->
        <div id="profile" class="tab-content">
            <div class="profile-section">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php if ($user['profile_pic']): ?>
                        <img src="../assets/uploads/profile/<?php echo htmlspecialchars($user['profile_pic']); ?>" 
                             alt="Photo de profil">
                        <?php else: ?>
                        <div class="profile-avatar default">
                            <i class="fas fa-user"></i>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="profile-info">
                        <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                        <p><i class="fas fa-user-tag"></i> 
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php echo $user['role'] == 'admin' ? 'Administrateur' : 'Utilisateur'; ?>
                            </span>
                        </p>
                        <p><i class="fas fa-calendar"></i> Membre depuis: 
                            <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                        </p>
                        
                        <div class="profile-stats">
                            <div class="profile-stat">
                                <span class="profile-stat-value"><?php echo $post_stats['total']; ?></span>
                                <span class="profile-stat-label">Articles</span>
                            </div>
                            <div class="profile-stat">
                                <span class="profile-stat-value"><?php echo $media_stats['total_media'] ?? 0; ?></span>
                                <span class="profile-stat-label">Médias</span>
                            </div>
                            <div class="profile-stat">
                                <span class="profile-stat-value">
                                    <?php 
                                    try {
                                        $stmt = $conn->prepare("SELECT SUM(views) FROM posts WHERE user_id = ?");
                                        $stmt->execute([$user['id']]);
                                        echo $stmt->fetchColumn() ?: 0;
                                    } catch(PDOException $e) {
                                        echo 0;
                                    }
                                    ?>
                                </span>
                                <span class="profile-stat-label">Vues totales</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="update_profile.php" class="profile-form">
                    <h4><i class="fas fa-user-edit"></i> Modifier mon profil</h4>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="profile_username">Nom d'utilisateur</label>
                            <input type="text" id="profile_username" name="username" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="profile_email">Email</label>
                            <input type="email" id="profile_email" name="email" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_bio">Bio</label>
                        <textarea id="profile_bio" name="bio" class="form-control" rows="4"
                                  placeholder="Parlez un peu de vous..."><?php 
                            echo htmlspecialchars($user['bio'] ?? ''); 
                        ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_pic">Photo de profil</label>
                        <input type="file" id="profile_pic" name="profile_pic" 
                               class="form-control" accept="image/*">
                    </div>
                    
                    <h4><i class="fas fa-lock"></i> Changer le mot de passe</h4>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="current_password">Mot de passe actuel</label>
                            <input type="password" id="current_password" name="current_password" 
                                   class="form-control" placeholder="Pour confirmer les modifications">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password">Nouveau mot de passe</label>
                            <input type="password" id="new_password" name="new_password" 
                                   class="form-control" placeholder="Laisser vide pour ne pas changer">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirmer le nouveau mot de passe</label>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-user">
                            <i class="fas fa-save"></i> Enregistrer les modifications
                        </button>
                        <button type="button" class="btn" id="cancel-changes">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        // Gestion des onglets
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const tabId = this.getAttribute('data-tab');
                
                // Mettre à jour les boutons actifs
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Afficher le contenu correspondant
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.remove('active');
                });
                
                document.getElementById(tabId).classList.add('active');
                
                // Sauvegarder dans le localStorage
                localStorage.setItem('userActiveTab', tabId);
            });
        });
        
        // Restaurer l'onglet actif
        const savedTab = localStorage.getItem('userActiveTab');
        if (savedTab) {
            const savedBtn = document.querySelector(`.tab-btn[data-tab="${savedTab}"]`);
            if (savedBtn) {
                savedBtn.click();
            }
        }
        
        // Navigation via les liens
        document.querySelectorAll('.tab-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const tabId = this.getAttribute('data-tab');
                const tabBtn = document.querySelector(`.tab-btn[data-tab="${tabId}"]`);
                if (tabBtn) {
                    tabBtn.click();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        });
        
        // Gestion du drag & drop pour les fichiers
        const fileDropArea = document.getElementById('file-drop-area');
        const fileInput = document.querySelector('.file-input');
        const fileList = document.getElementById('file-list');
        
        if (fileDropArea && fileInput) {
            // Empêcher le comportement par défaut
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                fileDropArea.addEventListener(eventName, preventDefaults, false);
            });
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            // Effets visuels lors du drag
            ['dragenter', 'dragover'].forEach(eventName => {
                fileDropArea.addEventListener(eventName, highlight, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                fileDropArea.addEventListener(eventName, unhighlight, false);
            });
            
            function highlight() {
                fileDropArea.classList.add('highlight');
            }
            
            function unhighlight() {
                fileDropArea.classList.remove('highlight');
            }
            
            // Gestion du drop
            fileDropArea.addEventListener('drop', handleDrop, false);
            
            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                fileInput.files = files;
                updateFileList();
            }
            
            // Gestion du clic
            fileDropArea.addEventListener('click', () => {
                fileInput.click();
            });
            
            // Mettre à jour la liste des fichiers
            fileInput.addEventListener('change', updateFileList);
            
            function updateFileList() {
                fileList.innerHTML = '';
                const files = fileInput.files;
                
                if (files.length > 0) {
                    const list = document.createElement('ul');
                    list.className = 'file-items';
                    
                    for (let i = 0; i < files.length; i++) {
                        const file = files[i];
                        const listItem = document.createElement('li');
                        listItem.className = 'file-item';
                        
                        const fileIcon = file.type.startsWith('image/') ? 
                            '<i class="fas fa-file-image"></i>' : 
                            file.type.startsWith('video/') ? 
                            '<i class="fas fa-file-video"></i>' : 
                            '<i class="fas fa-file"></i>';
                        
                        listItem.innerHTML = `
                            ${fileIcon}
                            <span class="file-name">${file.name}</span>
                            <span class="file-size">(${formatFileSize(file.size)})</span>
                            <button type="button" class="remove-file" data-index="${i}">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                        
                        list.appendChild(listItem);
                    }
                    
                    fileList.appendChild(list);
                    
                    // Ajouter les événements pour les boutons de suppression
                    document.querySelectorAll('.remove-file').forEach(btn => {
                        btn.addEventListener('click', function() {
                            const index = parseInt(this.getAttribute('data-index'));
                            removeFile(index);
                        });
                    });
                }
            }
            
            function removeFile(index) {
                const dt = new DataTransfer();
                const files = fileInput.files;
                
                for (let i = 0; i < files.length; i++) {
                    if (i !== index) {
                        dt.items.add(files[i]);
                    }
                }
                
                fileInput.files = dt.files;
                updateFileList();
            }
            
            function formatFileSize(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }
        }
        
        // Effacer la sélection de fichiers
        document.getElementById('clear-files')?.addEventListener('click', function() {
            if (fileInput) {
                fileInput.value = '';
                updateFileList();
            }
        });
        
        // Validation du formulaire d'upload
        document.getElementById('upload-form')?.addEventListener('submit', function(e) {
            const files = fileInput?.files;
            const uploadBtn = document.getElementById('upload-btn');
            
            if (!files || files.length === 0) {
                e.preventDefault();
                alert('Veuillez sélectionner au moins un fichier à téléverser.');
                return false;
            }
            
            // Désactiver le bouton pendant l'upload
            if (uploadBtn) {
                uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Téléversement...';
                uploadBtn.disabled = true;
            }
            
            return true;
        });
        
        // Validation du formulaire de profil
        document.querySelector('.profile-form')?.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const currentPassword = document.getElementById('current_password').value;
            
            if (!currentPassword) {
                e.preventDefault();
                alert('Veuillez entrer votre mot de passe actuel pour confirmer les modifications.');
                return false;
            }
            
            if (newPassword && newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Les nouveaux mots de passe ne correspondent pas.');
                return false;
            }
            
            if (newPassword && newPassword.length < 6) {
                e.preventDefault();
                alert('Le nouveau mot de passe doit contenir au moins 6 caractères.');
                return false;
            }
            
            return true;
        });
        
        // Annuler les modifications du profil
        document.getElementById('cancel-changes')?.addEventListener('click', function() {
            document.querySelector('.profile-form').reset();
        });
        
        // Afficher un aperçu de l'image de profil
        document.getElementById('profile_pic')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const avatar = document.querySelector('.profile-avatar');
                    if (avatar) {
                        avatar.innerHTML = `<img src="${e.target.result}" alt="Nouvelle photo">`;
                    }
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Mettre à jour les statistiques en temps réel (simulation)
        function updateStats() {
            // Ici vous pourriez faire une requête AJAX pour mettre à jour les statistiques
            // Pour l'instant, c'est juste un exemple
            console.log('Mise à jour des statistiques...');
        }
        
        // Mettre à jour les stats toutes les 30 secondes
        setInterval(updateStats, 30000);
        
        // Animation pour les cartes de statistiques
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
    </script>
    
    <style>
        /* Styles spécifiques pour le dashboard */
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .user-greeting h1 {
            margin: 0;
            font-size: 2rem;
        }
        
        .user-greeting .username {
            color: #ffd166;
        }
        
        .welcome-message {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        
        .user-actions {
            display: flex;
            gap: 10px;
        }
        
        .nav-btn {
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s;
        }
        
        .nav-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .nav-btn.logout-btn {
            background: rgba(220, 53, 69, 0.2);
        }
        
        .nav-btn.logout-btn:hover {
            background: rgba(220, 53, 69, 0.3);
        }
        
        .dashboard-tabs {
            display: flex;
            gap: 5px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            background: white;
            padding: 10px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .tab-btn {
            padding: 12px 25px;
            background: none;
            border: none;
            border-radius: 8px;
            color: #666;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .tab-btn:hover {
            background: #f8f9fa;
            color: #333;
        }
        
        .tab-btn.active {
            background: #667eea;
            color: white;
        }
        
        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .no-data p {
            margin-bottom: 20px;
        }
        
        .file-drop-area {
            border: 2px dashed #ddd;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .file-drop-area:hover, .file-drop-area.highlight {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .file-msg {
            color: #666;
            font-size: 1.1rem;
        }
        
        .file-input {
            display: none;
        }
        
        .file-list {
            margin-top: 15px;
        }
        
        .file-items {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 8px;
            gap: 10px;
        }
        
        .file-item i {
            color: #667eea;
        }
        
        .file-name {
            flex: 1;
            font-size: 0.9rem;
        }
        
        .file-size {
            color: #666;
            font-size: 0.85rem;
        }
        
        .remove-file {
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            padding: 5px;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .upload-info {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .upload-info h4 {
            margin-top: 0;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .upload-info ul {
            padding-left: 20px;
            margin: 10px 0 0 0;
        }
        
        .upload-info li {
            margin-bottom: 8px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .upload-info li i {
            color: #28a745;
        }
        
        .media-stats-bar {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #666;
        }
        
        .media-stats-bar strong {
            color: #333;
        }
        
        .media-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .media-item {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .media-item:hover {
            transform: translateY(-5px);
        }
        
        .media-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        
        .video-thumbnail, .file-thumbnail {
            width: 100%;
            height: 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            color: #666;
        }
        
        .media-info {
            padding: 15px;
        }
        
        .media-info h4 {
            margin: 0 0 10px 0;
            font-size: 0.95rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .media-size, .media-date {
            margin: 5px 0;
            font-size: 0.85rem;
            color: #666;
        }
        
        .media-actions {
            padding: 10px 15px;
            border-top: 1px solid #f0f0f0;
            display: flex;
            justify-content: center;
            gap: 10px;
        }
        
        .post-link {
            color: #333;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .post-link:hover {
            color: #667eea;
        }
        
        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .dashboard-tabs {
                overflow-x: auto;
                flex-wrap: nowrap;
            }
            
            .tab-btn {
                white-space: nowrap;
            }
            
            .form-row {
                flex-direction: column;
                gap: 10px;
            }
            
            .media-gallery {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
        }
    </style>
</body>
</html>