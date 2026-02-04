<?php
require_once '../includes/auth.php';
require_once '../includes/posts.php';
require_once '../includes/upload.php';

$auth = new Auth();
$postManager = new PostManager();
$mediaManager = new MediaManager();

// Vérifier la connexion
if (!$auth->isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

$user = $auth->getCurrentUser();
$error = '';
$success = '';

// Récupérer l'ID de l'article
$post_id = $_GET['id'] ?? 0;
if (!$post_id) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer l'article
$post = null;
try {
    $database = new Database();
    $conn = $database->getConnection();
    $stmt = $conn->prepare("SELECT * FROM posts WHERE id = :id AND user_id = :user_id");
    $stmt->bindParam(':id', $post_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Erreur: " . $e->getMessage();
}

if (!$post) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer les catégories
$categories = [];
$post_categories = [];
try {
    $stmt = $conn->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les catégories de l'article
    $stmt = $conn->prepare("SELECT category_id FROM post_categories WHERE post_id = :post_id");
    $stmt->bindParam(':post_id', $post_id);
    $stmt->execute();
    $post_categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des catégories: " . $e->getMessage();
}

// Récupérer les médias de l'utilisateur
$user_media = $mediaManager->getUserMedia($user['id'], 50);

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_post'])) {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $featured_image = $_POST['featured_image'] ?? null;
    $selected_categories = $_POST['categories'] ?? [];
    
    // Validation
    if (empty($title) || empty($content)) {
        $error = "Le titre et le contenu sont obligatoires.";
    } else {
        // Upload de l'image à la une si fournie
        $uploaded_featured_image = null;
        if (isset($_FILES['featured_image_upload']) && $_FILES['featured_image_upload']['error'] == UPLOAD_ERR_OK) {
            $functions = new Functions();
            $upload_result = $functions->uploadFile($_FILES['featured_image_upload'], 'media');
            if ($upload_result['success']) {
                $uploaded_featured_image = $upload_result['filename'];
            } else {
                $error = $upload_result['message'];
            }
        }
        
        if (!$error) {
            $final_featured_image = $uploaded_featured_image ?: $featured_image;
            
            $result = $postManager->updatePost(
                $post_id,
                $user['id'],
                $title,
                $content,
                $status,
                $final_featured_image,
                $selected_categories
            );
            
            if ($result['success']) {
                $success = "Article mis à jour avec succès!";
                // Recharger les données de l'article
                $stmt = $conn->prepare("SELECT * FROM posts WHERE id = :id");
                $stmt->bindParam(':id', $post_id);
                $stmt->execute();
                $post = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Éditer l'article - BlogSphere</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/simplemde/1.11.2/simplemde.min.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="dashboard-title">
                <h1><i class="fas fa-edit"></i> Éditer l'article</h1>
                <p><?php echo htmlspecialchars($post['title']); ?></p>
            </div>
            <div class="dashboard-nav">
                <a href="dashboard.php" class="nav-btn">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <?php if ($post['status'] == 'published'): ?>
                <a href="../post.php?slug=<?php echo $post['slug']; ?>" target="_blank" class="nav-btn">
                    <i class="fas fa-eye"></i> Voir l'article
                </a>
                <?php endif; ?>
                <a href="delete_post.php?id=<?php echo $post_id; ?>" 
                   class="nav-btn delete-btn"
                   onclick="return confirm('Supprimer cet article? Cette action est irréversible.')">
                    <i class="fas fa-trash"></i> Supprimer
                </a>
            </div>
        </div>
        
        <?php if ($error): ?>
        <div class="message error">
            <i class="fas fa-exclamation-circle"></i>
            <p><?php echo htmlspecialchars($error); ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i>
            <p><?php echo htmlspecialchars($success); ?></p>
        </div>
        <?php endif; ?>
        
        <div class="main-content">
            <div class="card">
                <form method="POST" action="" enctype="multipart/form-data" id="edit-post-form">
                    <div class="form-group">
                        <label for="title"><i class="fas fa-heading"></i> Titre de l'article</label>
                        <input type="text" id="title" name="title" class="form-control" 
                               value="<?php echo htmlspecialchars($post['title']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="content"><i class="fas fa-edit"></i> Contenu</label>
                        <textarea id="content" name="content" rows="15" required><?php 
                            echo htmlspecialchars($post['content']); 
                        ?></textarea>
                    </div>
                    
                    <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 20px;">
                        <div class="form-group" style="flex: 1;">
                            <label for="featured_image_upload"><i class="fas fa-image"></i> Image à la une (upload)</label>
                            <div class="file-input-wrapper">
                                <input type="file" id="featured_image_upload" name="featured_image_upload" accept="image/*">
                                <div class="file-input-label">
                                    <span>Choisir une nouvelle image</span>
                                    <i class="fas fa-upload"></i>
                                </div>
                            </div>
                            <?php if ($post['featured_image']): ?>
                            <p class="current-image">
                                Image actuelle: <strong><?php echo htmlspecialchars($post['featured_image']); ?></strong>
                            </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group" style="flex: 1;">
                            <label for="featured_image"><i class="fas fa-images"></i> Ou choisir parmi vos médias</label>
                            <select id="featured_image" name="featured_image" class="form-control">
                                <option value="">Aucune image</option>
                                <?php foreach ($user_media as $media): 
                                    if (strpos($media['filetype'], 'image') !== false): ?>
                                    <option value="<?php echo $media['filename']; ?>"
                                        <?php echo ($post['featured_image'] ?? '') == $media['filename'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($media['title'] ?: $media['filename']); ?>
                                    </option>
                                    <?php endif;
                                endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <?php if (!empty($categories)): ?>
                    <div class="form-group">
                        <label><i class="fas fa-tags"></i> Catégories</label>
                        <div class="categories-checkboxes">
                            <?php foreach ($categories as $category): ?>
                            <label class="checkbox-label">
                                <input type="checkbox" name="categories[]" value="<?php echo $category['id']; ?>"
                                    <?php echo in_array($category['id'], $post_categories) ? 'checked' : ''; ?>>
                                <span class="checkbox-custom"></span>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="status"><i class="fas fa-eye"></i> Statut</label>
                        <select id="status" name="status" class="form-control">
                            <option value="draft" <?php echo $post['status'] == 'draft' ? 'selected' : ''; ?>>
                                Brouillon
                            </option>
                            <option value="published" <?php echo $post['status'] == 'published' ? 'selected' : ''; ?>>
                                Publié
                            </option>
                        </select>
                    </div>
                    
                    <div class="post-meta">
                        <p><i class="fas fa-calendar"></i> Créé le: <?php 
                            echo date('d/m/Y à H:i', strtotime($post['created_at'])); 
                        ?></p>
                        <p><i class="fas fa-sync-alt"></i> Dernière modification: <?php 
                            echo date('d/m/Y à H:i', strtotime($post['updated_at'])); 
                        ?></p>
                        <p><i class="fas fa-eye"></i> Vues: <?php echo $post['views']; ?></p>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_post" class="btn btn-user">
                            <i class="fas fa-save"></i> Mettre à jour
                        </button>
                        <a href="dashboard.php" class="btn btn-admin">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                        <button type="button" class="btn preview-btn" id="preview-btn">
                            <i class="fas fa-search"></i> Prévisualiser
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <h3><i class="fas fa-chart-line"></i> Statistiques de l'article</h3>
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $post['views']; ?></div>
                        <div class="stat-label">Vues totales</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php 
                            try {
                                $stmt = $conn->prepare("SELECT COUNT(*) FROM comments WHERE post_id = :post_id");
                                $stmt->bindParam(':post_id', $post_id);
                                $stmt->execute();
                                echo $stmt->fetchColumn();
                            } catch(PDOException $e) {
                                echo '0';
                            }
                        ?></div>
                        <div class="stat-label">Commentaires</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php 
                            try {
                                $stmt = $conn->prepare("SELECT COUNT(*) FROM likes WHERE post_id = :post_id");
                                $stmt->bindParam(':post_id', $post_id);
                                $stmt->execute();
                                echo $stmt->fetchColumn();
                            } catch(PDOException $e) {
                                echo '0';
                            }
                        ?></div>
                        <div class="stat-label">J'aime</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/simplemde/1.11.2/simplemde.min.js"></script>
    <script src="../assets/js/script.js"></script>
    <script>
        // Initialiser l'éditeur Markdown
        const simplemde = new SimpleMDE({ 
            element: document.getElementById("content"),
            spellChecker: false,
            toolbar: ["bold", "italic", "heading", "|", "quote", "unordered-list", "ordered-list", "|",
                     "link", "image", "|", "preview", "guide"]
        });
        
        // Prévisualisation de l'image uploadée
        document.getElementById('featured_image_upload').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    let preview = document.getElementById('image-preview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.id = 'image-preview';
                        preview.className = 'image-preview';
                        this.parentNode.appendChild(preview);
                    }
                    preview.innerHTML = `
                        <h4>Prévisualisation de la nouvelle image:</h4>
                        <img src="${e.target.result}" alt="Prévisualisation" style="max-width: 300px;">
                    `;
                }.bind(this);
                reader.readAsDataURL(file);
            }
        });
        
        // Gestion du formulaire
        document.getElementById('edit-post-form').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const content = simplemde.value().trim();
            
            if (!title) {
                e.preventDefault();
                alert('Le titre est obligatoire');
                return false;
            }
            
            if (!content) {
                e.preventDefault();
                alert('Le contenu est obligatoire');
                return false;
            }
            
            return true;
        });
        
        // Bouton de prévisualisation
        document.getElementById('preview-btn').addEventListener('click', function() {
            const title = document.getElementById('title').value;
            const content = simplemde.value();
            
            // Ouvrir une nouvelle fenêtre avec la prévisualisation
            const previewWindow = window.open('', '_blank');
            previewWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Prévisualisation: ${title}</title>
                    <style>
                        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
                        .preview-content { margin-top: 20px; }
                        h1 { color: #333; }
                    </style>
                </head>
                <body>
                    <h1>${title}</h1>
                    <div class="preview-content">
                        ${marked.parse(content)}
                    </div>
                </body>
                </html>
            `);
            previewWindow.document.close();
        });
    </script>
    
    <style>
        .post-meta {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: var(--border-radius);
            margin: 20px 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .post-meta p {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
        }
        
        .post-meta i {
            color: var(--primary-color);
        }
        
        .current-image {
            margin-top: 10px;
            font-size: 0.9rem;
            color: #666;
        }
        
        .delete-btn {
            background-color: var(--admin-color) !important;
            color: white !important;
        }
        
        .delete-btn:hover {
            background-color: #c9302c !important;
        }
        
        .preview-btn {
            background-color: #6c757d !important;
            color: white !important;
        }
        
        .preview-btn:hover {
            background-color: #5a6268 !important;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
</body>
</html>