<?php
require_once '../includes/auth.php';
require_once '../includes/users.php';
require_once '../includes/posts.php';
require_once '../includes/upload.php';

$auth = new Auth();
$userManager = new UserManager();
$postManager = new PostManager();
$mediaManager = new MediaManager();

// Vérifier la connexion et les permissions admin
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$user = $auth->getCurrentUser();

// Récupérer les statistiques
$user_stats = $userManager->getUserStats();
$post_stats = [
    'total' => $functions->countItems('posts'),
    'published' => $functions->countItems('posts', "status = 'published'"),
    'drafts' => $functions->countItems('posts', "status = 'draft'")
];
$media_stats = $mediaManager->getMediaStats();
$recent_activity = $userManager->getRecentActivity(5);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Administrateur - BlogSphere</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Interface Admin -->
        <div id="admin-dashboard">
            <div class="dashboard-header">
                <div class="dashboard-title">
                    <h1><i class="fas fa-crown"></i> Tableau de bord Administrateur</h1>
                    <p>Bienvenue, <strong><?php echo htmlspecialchars($user['username']); ?></strong> | 
                    <span class="admin-badge">Administrateur</span></p>
                </div>
                <div class="dashboard-nav">
                    <button class="nav-btn active" data-tab="admin-overview">
                        <i class="fas fa-tachometer-alt"></i> Aperçu
                    </button>
                    <button class="nav-btn" data-tab="admin-users">
                        <i class="fas fa-users"></i> Utilisateurs
                    </button>
                    <button class="nav-btn" data-tab="admin-posts">
                        <i class="fas fa-newspaper"></i> Articles
                    </button>
                    <button class="nav-btn" data-tab="admin-media">
                        <i class="fas fa-database"></i> Médias
                    </button>
                    <button class="nav-btn" data-tab="admin-comments">
                        <i class="fas fa-comments"></i> Commentaires
                    </button>
                    <a href="../includes/logout.php" class="nav-btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>

            <div class="main-content">
                <!-- Aperçu -->
                <div id="admin-overview" class="tab-content active">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-chart-bar"></i> Statistiques de la plateforme</h3>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $user_stats['total_users']; ?></div>
                                <div class="stat-label">Utilisateurs</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $post_stats['total']; ?></div>
                                <div class="stat-label">Articles</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $media_stats['total_media']; ?></div>
                                <div class="stat-label">Médias</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $media_stats['total_size']; ?></div>
                                <div class="stat-label">Stockage</div>
                            </div>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <h3><i class="fas fa-exclamation-triangle"></i> Actions nécessaires</h3>
                        <?php
                        // Exemple d'actions nécessaires
                        $pending_actions = [
                            [
                                'type' => 'signalement',
                                'description' => '3 articles signalés pour contenu inapproprié',
                                'link' => 'reports.php'
                            ],
                            [
                                'type' => 'modération',
                                'description' => '12 commentaires en attente de modération',
                                'link' => 'comments.php?status=pending'
                            ],
                            [
                                'type' => 'validation',
                                'description' => '5 nouveaux utilisateurs à valider',
                                'link' => 'users.php?status=pending'
                            ]
                        ];
                        ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_actions as $action): ?>
                                <tr>
                                    <td>
                                        <span class="action-type action-<?php echo $action['type']; ?>">
                                            <i class="fas fa-<?php echo $action['type'] == 'signalement' ? 'flag' : ($action['type'] == 'modération' ? 'comment' : 'user-clock'); ?>"></i>
                                            <?php echo ucfirst($action['type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $action['description']; ?></td>
                                    <td>
                                        <a href="<?php echo $action['link']; ?>" class="action-btn">
                                            <i class="fas fa-arrow-right"></i> Vérifier
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="dashboard-card">
                        <h3><i class="fas fa-history"></i> Activité récente</h3>
                        <div class="activity-feed">
                            <?php foreach ($recent_activity['posts'] as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-newspaper"></i>
                                </div>
                                <div class="activity-content">
                                    <p><strong><?php echo htmlspecialchars($activity['username']); ?></strong> a publié un nouvel article</p>
                                    <p class="activity-meta"><?php echo $functions->formatDate($activity['created_at']); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Gestion des utilisateurs -->
                <div id="admin-users" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-users"></i> Gestion des utilisateurs</h3>
                        
                        <div class="search-bar" style="margin-bottom: 20px;">
                            <form method="GET" action="" class="search-form">
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Rechercher un utilisateur..." 
                                       value="<?php echo $_GET['search'] ?? ''; ?>">
                                <button type="submit" class="btn btn-admin">
                                    <i class="fas fa-search"></i> Rechercher
                                </button>
                            </form>
                        </div>
                        
                        <?php
                        // Récupérer les utilisateurs avec recherche
                        $search = $_GET['search'] ?? '';
                        $users = $search ? $userManager->searchUsers($search, 50) : $userManager->getAllUsers(50);
                        ?>
                        
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom d'utilisateur</th>
                                        <th>Email</th>
                                        <th>Rôle</th>
                                        <th>Inscription</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user_item): ?>
                                    <tr>
                                        <td><?php echo $user_item['id']; ?></td>
                                        <td>
                                            <div class="user-info-cell">
                                                <?php if ($user_item['profile_pic']): ?>
                                                <img src="../assets/uploads/profile/<?php echo htmlspecialchars($user_item['profile_pic']); ?>" 
                                                     alt="Photo de profil" class="user-avatar">
                                                <?php else: ?>
                                                <div class="user-avatar default">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <?php endif; ?>
                                                <span><?php echo htmlspecialchars($user_item['username']); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($user_item['email']); ?></td>
                                        <td>
                                            <span class="role-badge role-<?php echo $user_item['role']; ?>">
                                                <?php echo ucfirst($user_item['role']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $functions->formatDate($user_item['created_at']); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_user.php?id=<?php echo $user_item['id']; ?>" 
                                                   class="action-btn">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="delete_user.php?id=<?php echo $user_item['id']; ?>" 
                                                   class="action-btn delete" 
                                                   onclick="return confirm('Supprimer cet utilisateur? Tous ses articles seront également supprimés.')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <a href="../user/profile.php?id=<?php echo $user_item['id']; ?>" 
                                                   target="_blank" class="action-btn view">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="pagination">
                            <a href="#" class="page-link active">1</a>
                            <a href="#" class="page-link">2</a>
                            <a href="#" class="page-link">3</a>
                            <span>...</span>
                            <a href="#" class="page-link">10</a>
                        </div>
                    </div>
                </div>

                <!-- Gestion des articles -->
                <div id="admin-posts" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-newspaper"></i> Gestion des articles</h3>
                        
                        <div class="filters" style="margin-bottom: 20px;">
                            <a href="?status=all" class="filter-btn <?php echo (!isset($_GET['status']) || $_GET['status'] == 'all') ? 'active' : ''; ?>">
                                Tous (<?php echo $post_stats['total']; ?>)
                            </a>
                            <a href="?status=published" class="filter-btn <?php echo ($_GET['status'] ?? '') == 'published' ? 'active' : ''; ?>">
                                Publiés (<?php echo $post_stats['published']; ?>)
                            </a>
                            <a href="?status=draft" class="filter-btn <?php echo ($_GET['status'] ?? '') == 'draft' ? 'active' : ''; ?>">
                                Brouillons (<?php echo $post_stats['drafts']; ?>)
                            </a>
                        </div>
                        
                        <?php
                        $status_filter = $_GET['status'] ?? null;
                        if ($status_filter == 'all') $status_filter = null;
                        $posts = $postManager->getAllPosts(20, 0, $status_filter);
                        ?>
                        
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Auteur</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                        <th>Vues</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($posts as $post): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($post['title']); ?></td>
                                        <td><?php echo htmlspecialchars($post['username']); ?></td>
                                        <td><?php echo $functions->formatDate($post['created_at']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $post['status']; ?>">
                                                <?php echo ucfirst($post['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $post['views']; ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_post_admin.php?id=<?php echo $post['id']; ?>" 
                                                   class="action-btn">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="delete_post_admin.php?id=<?php echo $post['id']; ?>" 
                                                   class="action-btn delete" 
                                                   onclick="return confirm('Supprimer cet article?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php if ($post['status'] == 'published'): ?>
                                                <a href="../post.php?slug=<?php echo $post['slug']; ?>" 
                                                   target="_blank" class="action-btn view">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Gestion des médias -->
                <div id="admin-media" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-database"></i> Gestion des médias</h3>
                        
                        <div class="media-stats">
                            <p>Espace total utilisé: <strong><?php echo $media_stats['total_size']; ?></strong> 
                            | Nombre de fichiers: <strong><?php echo $media_stats['total_media']; ?></strong></p>
                            
                            <?php if (!empty($media_stats['by_type'])): ?>
                            <div class="media-type-stats">
                                <?php foreach ($media_stats['by_type'] as $type): ?>
                                <span class="type-badge">
                                    <?php echo strtoupper($type['filetype']); ?>: <?php echo $type['count']; ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php
                        $all_media = $mediaManager->getAllMedia(24);
                        ?>
                        
                        <div class="media-gallery" id="admin-media-gallery">
                            <?php if (empty($all_media)): ?>
                            <p class="no-data">Aucun média sur la plateforme.</p>
                            <?php else: ?>
                                <?php foreach ($all_media as $media): ?>
                                <div class="media-item" data-id="<?php echo $media['id']; ?>">
                                    <?php if (strpos($media['filetype'], 'image') !== false): ?>
                                    <img src="../<?php echo $media['filepath']; ?>" 
                                         alt="<?php echo htmlspecialchars($media['title']); ?>">
                                    <?php elseif (strpos($media['filetype'], 'video') !== false): ?>
                                    <video controls>
                                        <source src="../<?php echo $media['filepath']; ?>" 
                                                type="video/<?php echo $media['filetype']; ?>">
                                    </video>
                                    <?php else: ?>
                                    <div class="file-icon">
                                        <i class="fas fa-file fa-3x"></i>
                                        <p><?php echo strtoupper($media['filetype']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    <div class="media-overlay">
                                        <h4><?php echo htmlspecialchars($media['title'] ?: $media['filename']); ?></h4>
                                        <p>Par: <?php echo htmlspecialchars($media['username']); ?></p>
                                        <p><?php echo $functions->formatFileSize($media['filesize']); ?></p>
                                        <div class="media-actions">
                                            <a href="../<?php echo $media['filepath']; ?>" 
                                               target="_blank" class="action-btn view">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="delete_media_admin.php?id=<?php echo $media['id']; ?>" 
                                               class="action-btn delete" 
                                               onclick="return confirm('Supprimer ce média?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!empty($all_media)): ?>
                        <div class="load-more">
                            <a href="media_admin.php" class="btn btn-admin">
                                <i class="fas fa-list"></i> Voir tous les médias
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Gestion des commentaires -->
                <div id="admin-comments" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-comments"></i> Modération des commentaires</h3>
                        
                        <?php
                        // Récupérer les commentaires récents
                        $comments = $functions->getRecentComments(20);
                        ?>
                        
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Contenu</th>
                                        <th>Auteur</th>
                                        <th>Article</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($comments as $comment): ?>
                                    <tr>
                                        <td class="comment-content">
                                            <?php echo substr(htmlspecialchars($comment['content']), 0, 100); ?>
                                            <?php if (strlen($comment['content']) > 100): ?>...<?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($comment['username']); ?></td>
                                        <td><?php echo htmlspecialchars($comment['post_title']); ?></td>
                                        <td><?php echo $functions->formatDate($comment['created_at']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $comment['status'] ?? 'published'; ?>">
                                                <?php echo ucfirst($comment['status'] ?? 'published'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="#" class="action-btn approve" 
                                                   onclick="approveComment(<?php echo $comment['id']; ?>)">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <a href="#" class="action-btn reject" 
                                                   onclick="rejectComment(<?php echo $comment['id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </a>
                                                <a href="#" class="action-btn delete" 
                                                   onclick="deleteComment(<?php echo $comment['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        // Gestion des onglets
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (this.classList.contains('logout-btn')) return;
                
                e.preventDefault();
                const tabId = this.getAttribute('data-tab');
                
                document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.remove('active');
                });
                
                document.getElementById(tabId).classList.add('active');
            });
        });
        
        // Fonctions pour la modération des commentaires
        function approveComment(commentId) {
            if (confirm('Approuver ce commentaire?')) {
                // AJAX call pour approuver
                fetch(`moderate_comment.php?id=${commentId}&action=approve`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Erreur: ' + data.message);
                        }
                    });
            }
        }
        
        function rejectComment(commentId) {
            if (confirm('Rejeter ce commentaire?')) {
                // AJAX call pour rejeter
                fetch(`moderate_comment.php?id=${commentId}&action=reject`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Erreur: ' + data.message);
                        }
                    });
            }
        }
        
        function deleteComment(commentId) {
            if (confirm('Supprimer définitivement ce commentaire?')) {
                // AJAX call pour supprimer
                fetch(`delete_comment.php?id=${commentId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Erreur: ' + data.message);
                        }
                    });
            }
        }
    </script>
</body>
</html>