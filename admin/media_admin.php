<?php
require_once '../includes/auth.php';
require_once '../includes/upload.php';

$auth = new Auth();
$mediaManager = new MediaManager();

// Vérifier la connexion et les permissions admin
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$user = $auth->getCurrentUser();
$error = '';
$success = '';

// Gestion des actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete_media'])) {
        $media_id = $_POST['media_id'];
        $result = $mediaManager->deleteMedia($media_id);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } elseif (isset($_POST['delete_multiple'])) {
        $media_ids = $_POST['media_ids'] ?? [];
        $deleted_count = 0;
        
        foreach ($media_ids as $media_id) {
            $result = $mediaManager->deleteMedia($media_id);
            if ($result['success']) {
                $deleted_count++;
            }
        }
        
        if ($deleted_count > 0) {
            $success = "$deleted_count média(s) supprimé(s) avec succès!";
        } else {
            $error = "Aucun média supprimé.";
        }
    }
}

// Récupérer tous les médias avec pagination
$page = $_GET['page'] ?? 1;
$limit = 24;
$offset = ($page - 1) * $limit;

$all_media = $mediaManager->getAllMedia($limit, $offset);

// Récupérer le nombre total pour la pagination
$total_media = $mediaManager->getMediaStats()['total_media'] ?? 0;
$total_pages = ceil($total_media / $limit);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des médias - Admin BlogSphere</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="dashboard-title">
                <h1><i class="fas fa-database"></i> Gestion des médias</h1>
                <p>Administration de tous les médias de la plateforme</p>
            </div>
            <div class="dashboard-nav">
                <a href="dashboard.php" class="nav-btn">
                    <i class="fas fa-arrow-left"></i> Tableau de bord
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
                <div class="media-controls">
                    <div class="media-stats-large">
                        <div class="stat-card">
                            <i class="fas fa-database fa-2x"></i>
                            <div>
                                <h3><?php echo $total_media; ?></h3>
                                <p>Médias totaux</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-hdd fa-2x"></i>
                            <div>
                                <h3><?php 
                                    $stats = $mediaManager->getMediaStats();
                                    echo $stats['total_size'] ?? '0 GB'; 
                                ?></h3>
                                <p>Espace utilisé</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-users fa-2x"></i>
                            <div>
                                <h3><?php 
                                    try {
                                        $database = new Database();
                                        $conn = $database->getConnection();
                                        $stmt = $conn->query("SELECT COUNT(DISTINCT user_id) FROM media");
                                        echo $stmt->fetchColumn();
                                    } catch(PDOException $e) {
                                        echo '0';
                                    }
                                ?></h3>
                                <p>Utilisateurs avec médias</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="media-actions">
                        <button class="btn btn-admin" id="select-all-btn">
                            <i class="fas fa-check-square"></i> Tout sélectionner
                        </button>
                        <button class="btn btn-admin" id="deselect-all-btn">
                            <i class="fas fa-square"></i> Tout désélectionner
                        </button>
                        <button class="btn btn-danger" id="delete-selected-btn">
                            <i class="fas fa-trash"></i> Supprimer la sélection
                        </button>
                    </div>
                </div>
                
                <form method="POST" id="bulk-action-form">
                    <div class="media-gallery-grid" id="media-gallery">
                        <?php if (empty($all_media)): ?>
                        <div class="no-media">
                            <i class="fas fa-inbox fa-3x"></i>
                            <p>Aucun média trouvé.</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($all_media as $media): ?>
                            <div class="media-card" data-media-id="<?php echo $media['id']; ?>">
                                <div class="media-checkbox">
                                    <input type="checkbox" name="media_ids[]" value="<?php echo $media['id']; ?>" 
                                           class="media-selector">
                                </div>
                                <div class="media-preview">
                                    <?php if (strpos($media['filetype'], 'image') !== false): ?>
                                    <img src="../<?php echo $media['filepath']; ?>" 
                                         alt="<?php echo htmlspecialchars($media['title']); ?>"
                                         onclick="openMediaModal('<?php echo $media['id']; ?>')">
                                    <?php elseif (strpos($media['filetype'], 'video') !== false): ?>
                                    <div class="video-preview" onclick="openMediaModal('<?php echo $media['id']; ?>')">
                                        <i class="fas fa-play-circle fa-3x"></i>
                                        <p>Vidéo</p>
                                    </div>
                                    <?php else: ?>
                                    <div class="file-preview" onclick="openMediaModal('<?php echo $media['id']; ?>')">
                                        <i class="fas fa-file fa-3x"></i>
                                        <p><?php echo strtoupper($media['filetype']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="media-info">
                                    <h4><?php echo htmlspecialchars($media['title'] ?: $media['filename']); ?></h4>
                                    <p class="media-user">
                                        <i class="fas fa-user"></i> 
                                        <?php echo htmlspecialchars($media['username']); ?>
                                    </p>
                                    <p class="media-size">
                                        <i class="fas fa-weight"></i> 
                                        <?php 
                                            $functions = new Functions();
                                            echo $functions->formatFileSize($media['filesize']); 
                                        ?>
                                    </p>
                                    <p class="media-date">
                                        <i class="fas fa-calendar"></i> 
                                        <?php echo date('d/m/Y', strtotime($media['uploaded_at'])); ?>
                                    </p>
                                </div>
                                <div class="media-actions-small">
                                    <a href="../<?php echo $media['filepath']; ?>" 
                                       target="_blank" class="action-btn view" title="Voir">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="#" class="action-btn delete" title="Supprimer"
                                       onclick="deleteSingleMedia(<?php echo $media['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <input type="hidden" name="delete_multiple" value="1">
                </form>
                
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i> Précédent
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <a href="?page=<?php echo $i; ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <span class="page-dots">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="page-link">
                        Suivant <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h3><i class="fas fa-filter"></i> Filtres et recherche</h3>
                <div class="filter-section">
                    <div class="filter-group">
                        <label for="filter-type">Type de fichier:</label>
                        <select id="filter-type" class="form-control">
                            <option value="">Tous les types</option>
                            <option value="image">Images</option>
                            <option value="video">Vidéos</option>
                            <option value="pdf">PDF</option>
                            <option value="document">Documents</option>
                            <option value="other">Autres</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter-user">Utilisateur:</label>
                        <select id="filter-user" class="form-control">
                            <option value="">Tous les utilisateurs</option>
                            <?php
                            try {
                                $database = new Database();
                                $conn = $database->getConnection();
                                $stmt = $conn->query("SELECT DISTINCT u.id, u.username FROM media m JOIN users u ON m.user_id = u.id ORDER BY u.username");
                                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                foreach ($users as $u) {
                                    echo '<option value="' . $u['id'] . '">' . htmlspecialchars($u['username']) . '</option>';
                                }
                            } catch(PDOException $e) {
                                // Ignorer les erreurs
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter-date">Date:</label>
                        <select id="filter-date" class="form-control">
                            <option value="">Toutes les dates</option>
                            <option value="today">Aujourd'hui</option>
                            <option value="week">Cette semaine</option>
                            <option value="month">Ce mois</option>
                            <option value="year">Cette année</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="search-media">Recherche:</label>
                        <input type="text" id="search-media" class="form-control" 
                               placeholder="Rechercher par nom ou titre...">
                    </div>
                    
                    <button class="btn btn-admin" id="apply-filters">
                        <i class="fas fa-search"></i> Appliquer les filtres
                    </button>
                    <button class="btn" id="reset-filters">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal pour afficher les détails du média -->
    <div id="media-modal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div id="modal-content"></div>
        </div>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        // Gestion de la sélection des médias
        document.getElementById('select-all-btn').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('.media-selector').forEach(checkbox => {
                checkbox.checked = true;
            });
        });
        
        document.getElementById('deselect-all-btn').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('.media-selector').forEach(checkbox => {
                checkbox.checked = false;
            });
        });
        
        document.getElementById('delete-selected-btn').addEventListener('click', function(e) {
            e.preventDefault();
            const selectedCount = document.querySelectorAll('.media-selector:checked').length;
            
            if (selectedCount === 0) {
                alert('Veuillez sélectionner au moins un média à supprimer.');
                return;
            }
            
            if (confirm(`Êtes-vous sûr de vouloir supprimer ${selectedCount} média(s) ? Cette action est irréversible.`)) {
                document.getElementById('bulk-action-form').submit();
            }
        });
        
        // Fonction pour supprimer un média unique
        function deleteSingleMedia(mediaId) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce média ?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'media_id';
                inputId.value = mediaId;
                
                const inputAction = document.createElement('input');
                inputAction.type = 'hidden';
                inputAction.name = 'delete_media';
                inputAction.value = '1';
                
                form.appendChild(inputId);
                form.appendChild(inputAction);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Filtrage des médias
        document.getElementById('apply-filters').addEventListener('click', function() {
            const typeFilter = document.getElementById('filter-type').value;
            const userFilter = document.getElementById('filter-user').value;
            const dateFilter = document.getElementById('filter-date').value;
            const searchFilter = document.getElementById('search-media').value.toLowerCase();
            
            const mediaCards = document.querySelectorAll('.media-card');
            mediaCards.forEach(card => {
                const mediaType = card.querySelector('.file-preview, .video-preview') ? 
                                 (card.querySelector('.video-preview') ? 'video' : 'document') : 'image';
                const userId = card.dataset.userId || '';
                const mediaDate = card.querySelector('.media-date').textContent;
                const mediaTitle = card.querySelector('h4').textContent.toLowerCase();
                const mediaFilename = card.querySelector('h4').textContent.toLowerCase();
                
                let show = true;
                
                // Filtre par type
                if (typeFilter && typeFilter !== 'other') {
                    if (typeFilter === 'image' && mediaType !== 'image') show = false;
                    if (typeFilter === 'video' && mediaType !== 'video') show = false;
                    if (typeFilter === 'document' && mediaType === 'image' || mediaType === 'video') show = false;
                } else if (typeFilter === 'other' && (mediaType === 'image' || mediaType === 'video')) {
                    show = false;
                }
                
                // Filtre par utilisateur
                if (userFilter && userId !== userFilter) {
                    show = false;
                }
                
                // Filtre par recherche
                if (searchFilter && !mediaTitle.includes(searchFilter) && !mediaFilename.includes(searchFilter)) {
                    show = false;
                }
                
                card.style.display = show ? 'block' : 'none';
            });
        });
        
        document.getElementById('reset-filters').addEventListener('click', function() {
            document.getElementById('filter-type').value = '';
            document.getElementById('filter-user').value = '';
            document.getElementById('filter-date').value = '';
            document.getElementById('search-media').value = '';
            
            document.querySelectorAll('.media-card').forEach(card => {
                card.style.display = 'block';
            });
        });
        
        // Modal pour afficher les détails
        const modal = document.getElementById('media-modal');
        const closeModal = document.querySelector('.close-modal');
        
        function openMediaModal(mediaId) {
            // Ici vous pourriez faire une requête AJAX pour récupérer les détails du média
            // Pour l'instant, affichons simplement un message
            document.getElementById('modal-content').innerHTML = `
                <h3>Détails du média #${mediaId}</h3>
                <p>Chargement des détails...</p>
            `;
            modal.style.display = 'block';
        }
        
        closeModal.addEventListener('click', function() {
            modal.style.display = 'none';
        });
        
        window.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    </script>
    
    <style>
        .media-controls {
            margin-bottom: 30px;
        }
        
        .media-stats-large {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background-color: #f8f9fa;
            border-radius: var(--border-radius);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: var(--transition);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }
        
        .stat-card i {
            color: var(--primary-color);
        }
        
        .stat-card h3 {
            margin: 0;
            font-size: 1.8rem;
            color: var(--dark-color);
        }
        
        .stat-card p {
            margin: 0;
            color: #666;
            font-size: 0.9rem;
        }
        
        .media-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
        }
        
        .media-gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .media-card {
            background-color: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
        }
        
        .media-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .media-checkbox {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 10;
        }
        
        .media-preview {
            height: 150px;
            overflow: hidden;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        
        .media-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        
        .media-preview:hover img {
            transform: scale(1.05);
        }
        
        .video-preview, .file-preview {
            text-align: center;
            color: #666;
        }
        
        .video-preview i {
            color: var(--primary-color);
        }
        
        .media-info {
            padding: 15px;
        }
        
        .media-info h4 {
            margin: 0 0 10px 0;
            font-size: 1rem;
            color: var(--dark-color);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .media-info p {
            margin: 5px 0;
            font-size: 0.85rem;
            color: #666;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .media-actions-small {
            padding: 10px 15px;
            border-top: 1px solid #eee;
            display: flex;
            gap: 10px;
        }
        
        .no-media {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .no-media i {
            margin-bottom: 20px;
            color: #ddd;
        }
        
        .filter-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .filter-group label {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: var(--border-radius);
            width: 80%;
            max-width: 800px;
            position: relative;
        }
        
        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 28px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
        }
        
        .close-modal:hover {
            color: #000;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 5px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .page-dots {
            padding: 8px 12px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .media-gallery-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
            
            .media-stats-large {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                width: 95%;
                margin: 10% auto;
                padding: 20px;
            }
        }
    </style>
</body>
</html>