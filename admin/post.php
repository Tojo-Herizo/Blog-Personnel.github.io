<?php
require_once 'includes/functions.php';
require_once 'includes/posts.php';

$functions = new Functions();
$postManager = new PostManager();

// Récupérer le slug de l'article
$slug = $_GET['slug'] ?? '';
if (!$slug) {
    header("Location: index.php");
    exit();
}

// Récupérer l'article
$post = $postManager->getPostBySlug($slug);
if (!$post) {
    header("Location: index.php");
    exit();
}

// Incrémenter le compteur de vues
$postManager->incrementViews($post['id']);

// Récupérer les commentaires
$comments = [];
try {
    $database = new Database();
    $conn = $database->getConnection();
    $stmt = $conn->prepare("
        SELECT c.*, u.username, u.profile_pic 
        FROM comments c 
        JOIN users u ON c.user_id = u.id 
        WHERE c.post_id = :post_id AND c.parent_id IS NULL 
        ORDER BY c.created_at DESC
    ");
    $stmt->bindParam(':post_id', $post['id']);
    $stmt->execute();
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Ignorer les erreurs
}

// Récupérer les catégories de l'article
$categories = [];
try {
    $stmt = $conn->prepare("
        SELECT c.* FROM categories c 
        JOIN post_categories pc ON c.id = pc.category_id 
        WHERE pc.post_id = :post_id
    ");
    $stmt->bindParam(':post_id', $post['id']);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Ignorer les erreurs
}

// Articles similaires (mêmes catégories)
$similar_posts = [];
if (!empty($categories)) {
    $category_ids = array_column($categories, 'id');
    $placeholders = implode(',', array_fill(0, count($category_ids), '?'));
    
    $stmt = $conn->prepare("
        SELECT DISTINCT p.*, u.username 
        FROM posts p 
        JOIN users u ON p.user_id = u.id 
        JOIN post_categories pc ON p.id = pc.post_id 
        WHERE pc.category_id IN ($placeholders) 
        AND p.status = 'published' 
        AND p.id != :post_id 
        ORDER BY p.created_at DESC 
        LIMIT 3
    ");
    
    foreach ($category_ids as $index => $category_id) {
        $stmt->bindValue($index + 1, $category_id);
    }
    $stmt->bindParam(':post_id', $post['id']);
    $stmt->execute();
    $similar_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Traitement des commentaires
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_comment'])) {
    if (!$functions->isLoggedIn()) {
        header("Location: index.php?login=required");
        exit();
    }
    
    $content = $_POST['content'] ?? '';
    $parent_id = $_POST['parent_id'] ?? null;
    
    if (!empty($content)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO comments (post_id, user_id, content, parent_id, created_at) 
                VALUES (:post_id, :user_id, :content, :parent_id, NOW())
            ");
            $stmt->bindParam(':post_id', $post['id']);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':content', $content);
            $stmt->bindParam(':parent_id', $parent_id);
            $stmt->execute();
            
            header("Location: post.php?slug=" . $slug . "#comments");
            exit();
        } catch(PDOException $e) {
            $error_message = "Erreur lors de l'ajout du commentaire.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - BlogSphere</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header public -->
        <header class="public-header">
            <div class="logo">
                <a href="index.php">
                    <i class="fas fa-blog"></i>
                    <h1>BlogSphere</h1>
                </a>
            </div>
            <nav class="public-nav">
                <a href="index.php">Accueil</a>
                <?php if ($functions->isLoggedIn()): ?>
                    <?php if ($functions->isAdmin()): ?>
                        <a href="admin/dashboard.php">Admin</a>
                    <?php else: ?>
                        <a href="user/dashboard.php">Tableau de bord</a>
                    <?php endif; ?>
                    <a href="includes/logout.php">Déconnexion</a>
                <?php else: ?>
                    <a href="index.php#login-form">Connexion</a>
                    <a href="index.php">Inscription</a>
                <?php endif; ?>
            </nav>
        </header>

        <main class="post-container">
            <!-- Article -->
            <article class="post-article">
                <!-- En-tête de l'article -->
                <header class="post-header">
                    <?php if ($post['featured_image']): ?>
                    <div class="featured-image">
                        <img src="assets/uploads/media/<?php echo htmlspecialchars($post['featured_image']); ?>" 
                             alt="<?php echo htmlspecialchars($post['title']); ?>">
                    </div>
                    <?php endif; ?>
                    
                    <div class="post-meta">
                        <div class="author-info">
                            <?php if ($post['profile_pic']): ?>
                            <img src="assets/uploads/profile/<?php echo htmlspecialchars($post['profile_pic']); ?>" 
                                 alt="<?php echo htmlspecialchars($post['username']); ?>" class="author-avatar">
                            <?php else: ?>
                            <div class="author-avatar default">
                                <i class="fas fa-user"></i>
                            </div>
                            <?php endif; ?>
                            <div>
                                <h3><?php echo htmlspecialchars($post['username']); ?></h3>
                                <p class="post-date">
                                    <i class="fas fa-calendar"></i> 
                                    <?php echo date('d/m/Y à H:i', strtotime($post['created_at'])); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="post-stats">
                            <span><i class="fas fa-eye"></i> <?php echo $post['views']; ?> vues</span>
                            <span><i class="fas fa-comments"></i> <?php echo count($comments); ?> commentaires</span>
                            <?php
                            try {
                                $stmt = $conn->prepare("SELECT COUNT(*) FROM likes WHERE post_id = :post_id");
                                $stmt->bindParam(':post_id', $post['id']);
                                $stmt->execute();
                                $likes_count = $stmt->fetchColumn();
                            } catch(PDOException $e) {
                                $likes_count = 0;
                            }
                            ?>
                            <span><i class="fas fa-heart"></i> <?php echo $likes_count; ?> j'aime</span>
                        </div>
                    </div>
                    
                    <h1 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h1>
                    
                    <?php if (!empty($categories)): ?>
                    <div class="post-categories">
                        <?php foreach ($categories as $category): ?>
                        <a href="category.php?slug=<?php echo $category['slug']; ?>" class="category-tag">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </header>

                <!-- Contenu de l'article -->
                <div class="post-content">
                    <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                </div>

                <!-- Actions sur l'article -->
                <div class="post-actions">
                    <?php if ($functions->isLoggedIn()): 
                        $user_id = $_SESSION['user_id'];
                        $has_liked = false;
                        try {
                            $stmt = $conn->prepare("SELECT id FROM likes WHERE post_id = :post_id AND user_id = :user_id");
                            $stmt->bindParam(':post_id', $post['id']);
                            $stmt->bindParam(':user_id', $user_id);
                            $stmt->execute();
                            $has_liked = $stmt->rowCount() > 0;
                        } catch(PDOException $e) {
                            // Ignorer les erreurs
                        }
                    ?>
                    <button class="btn-like <?php echo $has_liked ? 'liked' : ''; ?>" 
                            data-post-id="<?php echo $post['id']; ?>" 
                            onclick="toggleLike(this)">
                        <i class="fas fa-heart"></i>
                        <span><?php echo $likes_count; ?></span>
                    </button>
                    <?php else: ?>
                    <a href="index.php#login-form" class="btn-like">
                        <i class="fas fa-heart"></i>
                        <span><?php echo $likes_count; ?></span>
                    </a>
                    <?php endif; ?>
                    
                    <button class="btn-share" onclick="sharePost()">
                        <i class="fas fa-share-alt"></i> Partager
                    </button>
                    
                    <?php if ($functions->isLoggedIn() && ($_SESSION['user_id'] == $post['user_id'] || $functions->isAdmin())): ?>
                    <a href="user/edit_post.php?id=<?php echo $post['id']; ?>" class="btn-edit">
                        <i class="fas fa-edit"></i> Éditer
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Section commentaires -->
                <section class="comments-section" id="comments">
                    <h2><i class="fas fa-comments"></i> Commentaires (<?php echo count($comments); ?>)</h2>
                    
                    <?php if ($functions->isLoggedIn()): ?>
                    <form method="POST" class="comment-form">
                        <div class="form-group">
                            <textarea name="content" placeholder="Ajouter un commentaire..." required></textarea>
                        </div>
                        <button type="submit" name="add_comment" class="btn btn-user">
                            <i class="fas fa-paper-plane"></i> Publier
                        </button>
                    </form>
                    <?php else: ?>
                    <div class="login-prompt">
                        <p>Vous devez être connecté pour commenter.</p>
                        <a href="index.php#login-form" class="btn btn-user">
                            <i class="fas fa-sign-in-alt"></i> Se connecter
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <div class="comments-list">
                        <?php if (empty($comments)): ?>
                        <p class="no-comments">Soyez le premier à commenter cet article!</p>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): 
                                // Récupérer les réponses
                                $replies = [];
                                try {
                                    $stmt = $conn->prepare("
                                        SELECT c.*, u.username, u.profile_pic 
                                        FROM comments c 
                                        JOIN users u ON c.user_id = u.id 
                                        WHERE c.parent_id = :parent_id 
                                        ORDER BY c.created_at ASC
                                    ");
                                    $stmt->bindParam(':parent_id', $comment['id']);
                                    $stmt->execute();
                                    $replies = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch(PDOException $e) {
                                    // Ignorer les erreurs
                                }
                            ?>
                            <div class="comment" id="comment-<?php echo $comment['id']; ?>">
                                <div class="comment-header">
                                    <?php if ($comment['profile_pic']): ?>
                                    <img src="assets/uploads/profile/<?php echo htmlspecialchars($comment['profile_pic']); ?>" 
                                         alt="<?php echo htmlspecialchars($comment['username']); ?>" 
                                         class="comment-avatar">
                                    <?php else: ?>
                                    <div class="comment-avatar default">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <?php endif; ?>
                                    <div class="comment-author">
                                        <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                                        <span class="comment-date">
                                            <?php echo $functions->formatDate($comment['created_at']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="comment-content">
                                    <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                                </div>
                                <div class="comment-actions">
                                    <?php if ($functions->isLoggedIn()): ?>
                                    <button class="reply-btn" onclick="showReplyForm(<?php echo $comment['id']; ?>)">
                                        <i class="fas fa-reply"></i> Répondre
                                    </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($functions->isLoggedIn() && ($_SESSION['user_id'] == $comment['user_id'] || $functions->isAdmin())): ?>
                                    <button class="delete-comment-btn" 
                                            onclick="deleteComment(<?php echo $comment['id']; ?>)">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </button>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Formulaire de réponse (caché par défaut) -->
                                <?php if ($functions->isLoggedIn()): ?>
                                <form method="POST" class="reply-form" id="reply-form-<?php echo $comment['id']; ?>" style="display: none;">
                                    <input type="hidden" name="parent_id" value="<?php echo $comment['id']; ?>">
                                    <div class="form-group">
                                        <textarea name="content" placeholder="Votre réponse..." required></textarea>
                                    </div>
                                    <button type="submit" name="add_comment" class="btn btn-user btn-sm">
                                        <i class="fas fa-reply"></i> Répondre
                                    </button>
                                    <button type="button" class="btn btn-sm" 
                                            onclick="hideReplyForm(<?php echo $comment['id']; ?>)">
                                        Annuler
                                    </button>
                                </form>
                                <?php endif; ?>
                                
                                <!-- Réponses -->
                                <?php if (!empty($replies)): ?>
                                <div class="replies">
                                    <?php foreach ($replies as $reply): ?>
                                    <div class="reply" id="comment-<?php echo $reply['id']; ?>">
                                        <div class="comment-header">
                                            <?php if ($reply['profile_pic']): ?>
                                            <img src="assets/uploads/profile/<?php echo htmlspecialchars($reply['profile_pic']); ?>" 
                                                 alt="<?php echo htmlspecialchars($reply['username']); ?>" 
                                                 class="comment-avatar">
                                            <?php else: ?>
                                            <div class="comment-avatar default">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <?php endif; ?>
                                            <div class="comment-author">
                                                <strong><?php echo htmlspecialchars($reply['username']); ?></strong>
                                                <span class="comment-date">
                                                    <?php echo $functions->formatDate($reply['created_at']); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="comment-content">
                                            <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </article>

            <!-- Sidebar -->
            <aside class="post-sidebar">
                <!-- Auteur -->
                <div class="sidebar-widget author-widget">
                    <h3><i class="fas fa-user"></i> À propos de l'auteur</h3>
                    <div class="author-details">
                        <?php if ($post['profile_pic']): ?>
                        <img src="assets/uploads/profile/<?php echo htmlspecialchars($post['profile_pic']); ?>" 
                             alt="<?php echo htmlspecialchars($post['username']); ?>" class="author-sidebar-avatar">
                        <?php else: ?>
                        <div class="author-sidebar-avatar default">
                            <i class="fas fa-user"></i>
                        </div>
                        <?php endif; ?>
                        <h4><?php echo htmlspecialchars($post['username']); ?></h4>
                        <p><?php 
                            try {
                                $stmt = $conn->prepare("SELECT bio FROM users WHERE id = :user_id");
                                $stmt->bindParam(':user_id', $post['user_id']);
                                $stmt->execute();
                                $author_bio = $stmt->fetchColumn();
                                echo htmlspecialchars($author_bio ?: 'Aucune bio disponible.');
                            } catch(PDOException $e) {
                                echo 'Aucune bio disponible.';
                            }
                        ?></p>
                        <?php
                        try {
                            $stmt = $conn->prepare("SELECT COUNT(*) FROM posts WHERE user_id = :user_id AND status = 'published'");
                            $stmt->bindParam(':user_id', $post['user_id']);
                            $stmt->execute();
                            $author_posts_count = $stmt->fetchColumn();
                        } catch(PDOException $e) {
                            $author_posts_count = 0;
                        }
                        ?>
                        <div class="author-stats">
                            <span><i class="fas fa-newspaper"></i> <?php echo $author_posts_count; ?> articles</span>
                        </div>
                    </div>
                </div>

                <!-- Articles similaires -->
                <?php if (!empty($similar_posts)): ?>
                <div class="sidebar-widget similar-posts">
                    <h3><i class="fas fa-book-open"></i> Articles similaires</h3>
                    <?php foreach ($similar_posts as $similar_post): ?>
                    <div class="similar-post">
                        <?php if ($similar_post['featured_image']): ?>
                        <img src="assets/uploads/media/<?php echo htmlspecialchars($similar_post['featured_image']); ?>" 
                             alt="<?php echo htmlspecialchars($similar_post['title']); ?>">
                        <?php endif; ?>
                        <div class="similar-post-info">
                            <h4>
                                <a href="post.php?slug=<?php echo $similar_post['slug']; ?>">
                                    <?php echo htmlspecialchars($similar_post['title']); ?>
                                </a>
                            </h4>
                            <p class="similar-post-meta">
                                Par <?php echo htmlspecialchars($similar_post['username']); ?> · 
                                <?php echo date('d/m/Y', strtotime($similar_post['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Catégories -->
                <div class="sidebar-widget categories-widget">
                    <h3><i class="fas fa-tags"></i> Catégories populaires</h3>
                    <?php
                    try {
                        $stmt = $conn->query("
                            SELECT c.*, COUNT(pc.post_id) as post_count 
                            FROM categories c 
                            LEFT JOIN post_categories pc ON c.id = pc.category_id 
                            GROUP BY c.id 
                            ORDER BY post_count DESC 
                            LIMIT 10
                        ");
                        $popular_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    } catch(PDOException $e) {
                        $popular_categories = [];
                    }
                    ?>
                    <ul class="categories-list">
                        <?php foreach ($popular_categories as $category): ?>
                        <li>
                            <a href="category.php?slug=<?php echo $category['slug']; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                                <span class="category-count">(<?php echo $category['post_count'] ?? 0; ?>)</span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Partage social -->
                <div class="sidebar-widget social-share">
                    <h3><i class="fas fa-share-alt"></i> Partager cet article</h3>
                    <div class="share-buttons">
                        <a href="https://facebook.com/sharer/sharer.php?u=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" class="share-btn facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($post['title']); ?>" 
                           target="_blank" class="share-btn twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&title=<?php echo urlencode($post['title']); ?>" 
                           target="_blank" class="share-btn linkedin">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <button class="share-btn copy-link" onclick="copyPostLink()" title="Copier le lien">
                            <i class="fas fa-link"></i>
                        </button>
                    </div>
                </div>
            </aside>
        </main>

        <!-- Footer -->
        <footer class="public-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>BlogSphere</h3>
                    <p>La plateforme de blogging communautaire où vos idées prennent vie.</p>
                </div>
                <div class="footer-section">
                    <h3>Liens rapides</h3>
                    <ul>
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="index.php#login-form">Connexion</a></li>
                        <li><a href="index.php">Inscription</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Contact</h3>
                    <p><i class="fas fa-envelope"></i> contact@blogsphere.com</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> BlogSphere. Tous droits réservés.</p>
            </div>
        </footer>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        // Gestion des likes
        function toggleLike(button) {
            const postId = button.dataset.postId;
            const isLiked = button.classList.contains('liked');
            
            fetch('includes/like.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `post_id=${postId}&action=${isLiked ? 'unlike' : 'like'}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (isLiked) {
                        button.classList.remove('liked');
                        button.querySelector('span').textContent = parseInt(button.querySelector('span').textContent) - 1;
                    } else {
                        button.classList.add('liked');
                        button.querySelector('span').textContent = parseInt(button.querySelector('span').textContent) + 1;
                    }
                }
            })
            .catch(error => console.error('Erreur:', error));
        }
        
        // Partage de l'article
        function sharePost() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($post['title']); ?>',
                    text: 'Découvrez cet article sur BlogSphere:',
                    url: window.location.href
                })
                .then(() => console.log('Partage réussi'))
                .catch(error => console.log('Erreur de partage:', error));
            } else {
                // Fallback pour les navigateurs qui ne supportent pas l'API Web Share
                document.querySelector('.social-share').scrollIntoView({ behavior: 'smooth' });
            }
        }
        
        // Copie du lien
        function copyPostLink() {
            navigator.clipboard.writeText(window.location.href).then(() => {
                alert('Lien copié dans le presse-papier!');
            }).catch(err => {
                console.error('Erreur de copie: ', err);
            });
        }
        
        // Gestion des commentaires
        function showReplyForm(commentId) {
            const form = document.getElementById('reply-form-' + commentId);
            form.style.display = 'block';
            form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        
        function hideReplyForm(commentId) {
            document.getElementById('reply-form-' + commentId).style.display = 'none';
        }
        
        function deleteComment(commentId) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce commentaire ?')) {
                fetch('includes/delete_comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `comment_id=${commentId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const commentElement = document.getElementById('comment-' + commentId);
                        if (commentElement) {
                            commentElement.remove();
                        }
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => console.error('Erreur:', error));
            }
        }
        
        // Mise en forme du contenu (si markdown est utilisé)
        document.addEventListener('DOMContentLoaded', function() {
            // Convertir les liens dans le contenu
            const postContent = document.querySelector('.post-content');
            if (postContent) {
                postContent.innerHTML = postContent.innerHTML.replace(
                    /(https?:\/\/[^\s]+)/g,
                    '<a href="$1" target="_blank">$1</a>'
                );
            }
        });
    </script>
    
    <style>
        .public-header {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            backdrop-filter: blur(5px);
            box-shadow: var(--shadow);
        }
        
        .public-header .logo a {
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--primary-color);
            text-decoration: none;
        }
        
        .public-nav {
            display: flex;
            gap: 20px;
        }
        
        .public-nav a {
            color: var(--dark-color);
            text-decoration: none;
            padding: 8px 15px;
            border-radius: var(--border-radius);
            transition: var(--transition);
        }
        
        .public-nav a:hover {
            background-color: var(--gray-color);
        }
        
        .post-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
            margin-bottom: 50px;
        }
        
        .post-article {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 40px;
            backdrop-filter: blur(5px);
            box-shadow: var(--shadow);
        }
        
        .post-header {
            margin-bottom: 30px;
        }
        
        .featured-image {
            width: 100%;
            height: 400px;
            border-radius: var(--border-radius);
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .featured-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .post-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .author-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .author-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .author-avatar.default {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: var(--gray-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            font-size: 1.5rem;
        }
        
        .author-info h3 {
            margin: 0;
            color: var(--dark-color);
        }
        
        .post-date {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .post-stats {
            display: flex;
            gap: 20px;
            color: #666;
            font-size: 0.9rem;
        }
        
        .post-stats span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .post-title {
            font-size: 2.5rem;
            color: var(--dark-color);
            margin: 0 0 20px 0;
            line-height: 1.2;
        }
        
        .post-categories {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .category-tag {
            background-color: var(--gray-color);
            color: var(--dark-color);
            padding: 5px 15px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: var(--transition);
        }
        
        .category-tag:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .post-content {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #333;
            margin: 30px 0;
        }
        
        .post-content p {
            margin-bottom: 20px;
        }
        
        .post-actions {
            display: flex;
            gap: 15px;
            padding: 20px 0;
            border-top: 1px solid var(--gray-color);
            border-bottom: 1px solid var(--gray-color);
            margin: 30px 0;
        }
        
        .btn-like, .btn-share, .btn-edit {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: none;
            border-radius: var(--border-radius);
            background-color: var(--gray-color);
            color: var(--dark-color);
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            font-size: 1rem;
        }
        
        .btn-like:hover, .btn-share:hover, .btn-edit:hover {
            background-color: #ddd;
        }
        
        .btn-like.liked {
            background-color: #ff6b6b;
            color: white;
        }
        
        .btn-like.liked i {
            color: white;
        }
        
        .comments-section {
            margin-top: 50px;
        }
        
        .comments-section h2 {
            color: var(--dark-color);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .comment-form {
            margin-bottom: 30px;
        }
        
        .comment-form textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            min-height: 100px;
            font-size: 1rem;
            resize: vertical;
        }
        
        .login-prompt {
            text-align: center;
            padding: 30px;
            background-color: var(--gray-color);
            border-radius: var(--border-radius);
            margin-bottom: 30px;
        }
        
        .comments-list {
            margin-top: 30px;
        }
        
        .comment {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .comment-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .comment-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .comment-avatar.default {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--gray-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
        }
        
        .comment-author strong {
            display: block;
            color: var(--dark-color);
        }
        
        .comment-date {
            font-size: 0.85rem;
            color: #666;
        }
        
        .comment-content {
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .comment-actions {
            display: flex;
            gap: 15px;
        }
        
        .reply-btn, .delete-comment-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 0;
        }
        
        .reply-btn:hover {
            color: var(--primary-color);
        }
        
        .delete-comment-btn:hover {
            color: var(--admin-color);
        }
        
        .reply-form {
            margin-top: 15px;
            padding-left: 55px;
        }
        
        .replies {
            margin-top: 20px;
            padding-left: 55px;
            border-left: 2px solid var(--gray-color);
        }
        
        .reply {
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 10px;
        }
        
        .no-comments {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 30px;
            background-color: var(--gray-color);
            border-radius: var(--border-radius);
        }
        
        .post-sidebar {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        .sidebar-widget {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 25px;
            backdrop-filter: blur(5px);
            box-shadow: var(--shadow);
        }
        
        .sidebar-widget h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .author-details {
            text-align: center;
        }
        
        .author-sidebar-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px auto;
        }
        
        .author-sidebar-avatar.default {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: var(--gray-color);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px auto;
            color: var(--primary-color);
            font-size: 2.5rem;
        }
        
        .author-details h4 {
            margin: 0 0 10px 0;
            color: var(--dark-color);
        }
        
        .author-details p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .author-stats {
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        
        .author-stats span {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
            font-size: 0.9rem;
        }
        
        .similar-post {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .similar-post:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .similar-post img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .similar-post-info h4 {
            margin: 0 0 5px 0;
            font-size: 0.95rem;
        }
        
        .similar-post-info h4 a {
            color: var(--dark-color);
            text-decoration: none;
        }
        
        .similar-post-info h4 a:hover {
            color: var(--primary-color);
        }
        
        .similar-post-meta {
            font-size: 0.85rem;
            color: #666;
            margin: 0;
        }
        
        .categories-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .categories-list li {
            margin-bottom: 10px;
        }
        
        .categories-list li:last-child {
            margin-bottom: 0;
        }
        
        .categories-list a {
            display: flex;
            justify-content: space-between;
            color: var(--dark-color);
            text-decoration: none;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .categories-list a:hover {
            color: var(--primary-color);
        }
        
        .category-count {
            background-color: var(--gray-color);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
        }
        
        .share-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        
        .share-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .share-btn.facebook {
            background-color: #3b5998;
        }
        
        .share-btn.twitter {
            background-color: #1da1f2;
        }
        
        .share-btn.linkedin {
            background-color: #0077b5;
        }
        
        .share-btn.copy-link {
            background-color: #6c757d;
            border: none;
            cursor: pointer;
        }
        
        .share-btn:hover {
            transform: translateY(-3px);
            opacity: 0.9;
        }
        
        .public-footer {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 40px 30px 20px 30px;
            backdrop-filter: blur(5px);
            box-shadow: var(--shadow);
            margin-top: 50px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .footer-section h3 {
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .footer-section ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .footer-section ul li {
            margin-bottom: 10px;
        }
        
        .footer-section ul li a {
            color: var(--dark-color);
            text-decoration: none;
        }
        
        .footer-section ul li a:hover {
            color: var(--primary-color);
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid var(--gray-color);
            color: #666;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9rem;
        }
        
        @media (max-width: 992px) {
            .post-container {
                grid-template-columns: 1fr;
            }
            
            .post-title {
                font-size: 2rem;
            }
            
            .featured-image {
                height: 300px;
            }
        }
        
        @media (max-width: 768px) {
            .public-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .post-meta {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .post-title {
                font-size: 1.8rem;
            }
            
            .featured-image {
                height: 200px;
            }
            
            .replies {
                padding-left: 30px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>