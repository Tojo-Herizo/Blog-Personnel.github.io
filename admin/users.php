<?php
require_once '../includes/auth.php';
require_once '../includes/users.php';

$auth = new Auth();
$userManager = new UserManager();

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
    if (isset($_POST['update_role'])) {
        $user_id = $_POST['user_id'];
        $new_role = $_POST['new_role'];
        
        $result = $userManager->updateUserRole($user_id, $new_role);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } elseif (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        $result = $userManager->deleteUser($user_id);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

// Récupérer tous les utilisateurs
$users = $userManager->getAllUsers(100);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs - Admin BlogSphere</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="dashboard-title">
                <h1><i class="fas fa-users"></i> Gestion des utilisateurs</h1>
                <p>Administration des comptes utilisateurs</p>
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
                <div class="table-controls">
                    <div class="search-bar">
                        <input type="text" id="user-search" class="form-control" 
                               placeholder="Rechercher un utilisateur...">
                    </div>
                    <div class="user-stats">
                        <span class="stat-badge">
                            <i class="fas fa-users"></i> Total: <?php echo count($users); ?>
                        </span>
                        <?php
                        $admin_count = 0;
                        $user_count = 0;
                        foreach ($users as $u) {
                            if ($u['role'] == 'admin') $admin_count++;
                            else $user_count++;
                        }
                        ?>
                        <span class="stat-badge admin">
                            <i class="fas fa-crown"></i> Admins: <?php echo $admin_count; ?>
                        </span>
                        <span class="stat-badge user">
                            <i class="fas fa-user"></i> Utilisateurs: <?php echo $user_count; ?>
                        </span>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="data-table" id="users-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Utilisateur</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Inscription</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user_item): 
                                $status = 'Actif'; // Vous pouvez ajouter un champ de statut dans la base
                            ?>
                            <tr data-user-id="<?php echo $user_item['id']; ?>">
                                <td><?php echo $user_item['id']; ?></td>
                                <td>
                                    <div class="user-cell">
                                        <?php if ($user_item['profile_pic']): ?>
                                        <img src="../assets/uploads/profile/<?php echo htmlspecialchars($user_item['profile_pic']); ?>" 
                                             alt="Avatar" class="user-avatar">
                                        <?php else: ?>
                                        <div class="user-avatar default">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <?php endif; ?>
                                        <div class="user-info">
                                            <strong><?php echo htmlspecialchars($user_item['username']); ?></strong>
                                            <?php if ($user_item['bio']): ?>
                                            <small><?php echo substr(htmlspecialchars($user_item['bio']), 0, 50); ?>...</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user_item['email']); ?></td>
                                <td>
                                    <form method="POST" class="role-form">
                                        <input type="hidden" name="user_id" value="<?php echo $user_item['id']; ?>">
                                        <select name="new_role" class="role-select" 
                                                onchange="this.form.submit()" 
                                                <?php echo $user_item['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                            <option value="user" <?php echo $user_item['role'] == 'user' ? 'selected' : ''; ?>>
                                                Utilisateur
                                            </option>
                                            <option value="admin" <?php echo $user_item['role'] == 'admin' ? 'selected' : ''; ?>>
                                                Administrateur
                                            </option>
                                        </select>
                                        <input type="hidden" name="update_role" value="1">
                                    </form>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user_item['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-active">
                                        <?php echo $status; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="user_details.php?id=<?php echo $user_item['id']; ?>" 
                                           class="action-btn view" title="Voir détails">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_user.php?id=<?php echo $user_item['id']; ?>" 
                                           class="action-btn" title="Éditer">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($user_item['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" class="delete-form" 
                                              onsubmit="return confirm('Supprimer cet utilisateur? Tous ses articles seront également supprimés.')">
                                            <input type="hidden" name="user_id" value="<?php echo $user_item['id']; ?>">
                                            <button type="submit" name="delete_user" class="action-btn delete" title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="table-footer">
                    <div class="pagination-info">
                        Affichage de 1 à <?php echo count($users); ?> sur <?php echo count($users); ?> utilisateurs
                    </div>
                </div>
            </div>
            
            <div class="card">
                <h3><i class="fas fa-user-plus"></i> Créer un nouvel utilisateur (Admin)</h3>
                <form method="POST" action="create_user.php" class="create-user-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_username">Nom d'utilisateur</label>
                            <input type="text" id="new_username" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="new_email">Email</label>
                            <input type="email" id="new_email" name="email" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password">Mot de passe</label>
                            <input type="password" id="new_password" name="password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="new_role">Rôle</label>
                            <select id="new_role" name="role" class="form-control">
                                <option value="user">Utilisateur</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-admin">
                        <i class="fas fa-plus"></i> Créer l'utilisateur
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        // Recherche en temps réel
        document.getElementById('user-search').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#users-table tbody tr');
            
            rows.forEach(row => {
                const username = row.querySelector('.user-info strong').textContent.toLowerCase();
                const email = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
                
                if (username.includes(searchTerm) || email.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Confirmation avant suppression
        document.querySelectorAll('.delete-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ? Cette action est irréversible.')) {
                    e.preventDefault();
                }
            });
        });
        
        // Tri des colonnes
        document.querySelectorAll('#users-table thead th').forEach((th, index) => {
            th.addEventListener('click', function() {
                sortTable(index);
            });
        });
        
        function sortTable(columnIndex) {
            const table = document.getElementById('users-table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            rows.sort((a, b) => {
                let aValue, bValue;
                
                switch(columnIndex) {
                    case 0: // ID
                        aValue = parseInt(a.cells[0].textContent);
                        bValue = parseInt(b.cells[0].textContent);
                        return aValue - bValue;
                    case 1: // Username
                        aValue = a.cells[1].textContent.toLowerCase();
                        bValue = b.cells[1].textContent.toLowerCase();
                        return aValue.localeCompare(bValue);
                    case 2: // Email
                        aValue = a.cells[2].textContent.toLowerCase();
                        bValue = b.cells[2].textContent.toLowerCase();
                        return aValue.localeCompare(bValue);
                    case 3: // Role
                        aValue = a.cells[3].querySelector('select').value;
                        bValue = b.cells[3].querySelector('select').value;
                        return aValue.localeCompare(bValue);
                    case 4: // Date
                        aValue = new Date(a.cells[4].textContent.split('/').reverse().join('-'));
                        bValue = new Date(b.cells[4].textContent.split('/').reverse().join('-'));
                        return aValue - bValue;
                    default:
                        return 0;
                }
            });
            
            // Vider et réinsérer les lignes triées
            rows.forEach(row => tbody.appendChild(row));
        }
    </script>
    
    <style>
        .table-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .search-bar {
            flex: 1;
            min-width: 300px;
        }
        
        .user-stats {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .stat-badge {
            padding: 8px 15px;
            background-color: #f8f9fa;
            border-radius: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .stat-badge.admin {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .stat-badge.user {
            background-color: #d4edda;
            color: #155724;
        }
        
        .user-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .user-avatar.default {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-info small {
            color: #666;
            font-size: 0.8rem;
            margin-top: 2px;
        }
        
        .role-form {
            margin: 0;
        }
        
        .role-select {
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: white;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .role-select:disabled {
            background-color: #f5f5f5;
            cursor: not-allowed;
        }
        
        .delete-form {
            display: inline;
        }
        
        .table-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .pagination-info {
            color: #666;
            font-size: 0.9rem;
        }
        
        .create-user-form .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .create-user-form .form-row .form-group {
            flex: 1;
        }
        
        .status-badge.status-active {
            background-color: #d4edda;
            color: #155724;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .table-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-bar {
                min-width: 100%;
            }
            
            .create-user-form .form-row {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</body>
</html>