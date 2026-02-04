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

// Récupérer les catégories
$categories = [];
try {
    $database = new Database();
    $conn = $database->getConnection();
    $stmt = $conn->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des catégories: " . $e->getMessage();
}

// Récupérer les médias de l'utilisateur pour la sélection d'image à la une
$user_media = $mediaManager->getUserMedia($user['id'], 50);

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_post'])) {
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
            $upload_result = $postManager->uploadFile($_FILES['featured_image_upload'], 'media');
            if ($upload_result['success']) {
                $uploaded_featured_image = $upload_result['filename'];
            } else {
                $error = $upload_result['message'];
            }
        }
        
        if (!$error) {
            $final_featured_image = $uploaded_featured_image ?: $featured_image;
            
            $result = $postManager->createPost(
                $user['id'],
                $title,
                $content,
                $status,
                $final_featured_image,
                $selected_categories
            );
            
            if ($result['success']) {
                $success = "Article créé avec succès!";
                if ($status == 'published') {
                    header("Location: post.php?slug=" . $result['slug']);
                    exit();
                } else {
                    header("Location: edit_post.php?id=" . $result['post_id']);
                    exit();
                }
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
    <title>Créer un nouvel article - BlogSphere</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/simplemde/1.11.2/simplemde.min.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="dashboard-title">
                <h1><i class="fas fa-plus-circle"></i> Créer un nouvel article</h1>
                <p>Rédigez et publiez votre contenu</p>
            </div>
            <div class="dashboard-nav">
                <a href="dashboard.php" class="nav-btn">
                    <i class="fas fa-arrow-left"></i> Retour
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
                <form method="POST" action="" enctype="multipart/form-data" id="create-post-form">
                    <div class="form-group">
                        <label for="title"><i class="fas fa-heading"></i> Titre de l'article</label>
                        <input type="text" id="title" name="title" class="form-control" 
                               placeholder="Entrez un titre attrayant" required
                               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="content"><i class="fas fa-edit"></i> Contenu</label>
                        <textarea id="content" name="content" rows="15" required><?php 
                            echo htmlspecialchars($_POST['content'] ?? ''); 
                        ?></textarea>
                    </div>
                    
                    <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 20px;">
                        <div class="form-group" style="flex: 1;">
                            <label for="featured_image_upload"><i class="fas fa-image"></i> Image à la une (upload)</label>
                            <div class="file-input-wrapper">
                                <input type="file" id="featured_image_upload" name="featured_image_upload" accept="image/*">
                                <div class="file-input-label">
                                    <span>Choisir une image</span>
                                    <i class="fas fa-upload"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group" style="flex: 1;">
                            <label for="featured_image"><i class="fas fa-images"></i> Ou choisir parmi vos médias</label>
                            <select id="featured_image" name="featured_image" class="form-control">
                                <option value="">Aucune image</option>
                                <?php foreach ($user_media as $media): 
                                    if (strpos($media['filetype'], 'image') !== false): ?>
                                    <option value="<?php echo $media['filename']; ?>"
                                        <?php echo ($_POST['featured_image'] ?? '') == $media['filename'] ? 'selected' : ''; ?>>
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
                                    <?php echo in_array($category['id'], $_POST['categories'] ?? []) ? 'checked' : ''; ?>>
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
                            <option value="draft" <?php echo ($_POST['status'] ?? 'draft') == 'draft' ? 'selected' : ''; ?>>
                                Brouillon
                            </option>
                            <option value="published" <?php echo ($_POST['status'] ?? '') == 'published' ? 'selected' : ''; ?>>
                                Publié
                            </option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="create_post" class="btn btn-user">
                            <i class="fas fa-save"></i> Enregistrer l'article
                        </button>
                        <button type="submit" name="create_post" value="draft" class="btn" 
                                onclick="document.getElementById('status').value = 'draft';">
                            <i class="fas fa-file-alt"></i> Sauvegarder comme brouillon
                        </button>
                        <a href="dashboard.php" class="btn btn-admin">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <h3><i class="fas fa-lightbulb"></i> Conseils pour rédiger</h3>
                <ul class="tips-list">
                    <li><i class="fas fa-check"></i> Utilisez un titre clair et accrocheur</li>
                    <li><i class="fas fa-check"></i> Structurez votre contenu avec des sous-titres</li>
                    <li><i class="fas fa-check"></i> Ajoutez des images pertinentes</li>
                    <li><i class="fas fa-check"></i> Vérifiez l'orthographe et la grammaire</li>
                    <li><i class="fas fa-check"></i> Utilisez des catégories appropriées</li>
                    <li><i class="fas fa-check"></i> Pensez à vos lecteurs et à ce qu'ils cherchent</li>
                </ul>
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
            placeholder: "Commencez à rédiger votre article ici...",
            toolbar: ["bold", "italic", "heading", "|", "quote", "unordered-list", "ordered-list", "|",
                     "link", "image", "|", "preview", "guide"]
        });
        
        // Prévisualisation de l'image uploadée
        document.getElementById('featured_image_upload').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Afficher la prévisualisation
                    let preview = document.getElementById('image-preview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.id = 'image-preview';
                        preview.className = 'image-preview';
                        this.parentNode.appendChild(preview);
                    }
                    preview.innerHTML = `
                        <h4>Prévisualisation:</h4>
                        <img src="${e.target.result}" alt="Prévisualisation" style="max-width: 300px;">
                    `;
                }.bind(this);
                reader.readAsDataURL(file);
            }
        });
        
        // Gestion du formulaire
        document.getElementById('create-post-form').addEventListener('submit', function(e) {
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
    </script>
    
    <style>
        .categories-checkboxes {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 8px;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        
        .checkbox-label:hover {
            background-color: #f5f5f5;
        }
        
        .checkbox-label input[type="checkbox"] {
            display: none;
        }
        
        .checkbox-custom {
            width: 20px;
            height: 20px;
            border: 2px solid #ddd;
            border-radius: 4px;
            display: inline-block;
            position: relative;
        }
        
        .checkbox-label input[type="checkbox"]:checked + .checkbox-custom {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .checkbox-label input[type="checkbox"]:checked + .checkbox-custom::after {
            content: '✓';
            position: absolute;
            color: white;
            font-size: 14px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        
        .tips-list {
            list-style: none;
            padding: 0;
        }
        
        .tips-list li {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tips-list li:last-child {
            border-bottom: none;
        }
        
        .tips-list li i {
            color: var(--user-color);
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .CodeMirror {
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            min-height: 400px;
        }
        
        .editor-toolbar {
            border: 1px solid #ddd !important;
            border-bottom: none !important;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .editor-statusbar {
            border: 1px solid #ddd !important;
            border-top: none !important;
            border-radius: 0 0 var(--border-radius) var(--border-radius);
        }
    </style>
</body>
</html>