<?php
// Script d'installation de BlogSphere

// Vérifier les prérequis
$errors = [];
$warnings = [];

// Vérifier la version de PHP
if (version_compare(PHP_VERSION, '7.4.0') < 0) {
    $errors[] = "PHP 7.4 ou supérieur est requis. Version actuelle: " . PHP_VERSION;
}

// Vérifier les extensions PHP nécessaires
$required_extensions = ['pdo_mysql', 'gd', 'mbstring', 'json', 'session'];
foreach ($required_extensions as $extension) {
    if (!extension_loaded($extension)) {
        $errors[] = "Extension PHP '$extension' n'est pas chargée";
    }
}

// Vérifier les permissions des dossiers
$required_dirs = ['assets/uploads', 'assets/uploads/profile', 'assets/uploads/media', 'config'];
foreach ($required_dirs as $dir) {
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true)) {
            $errors[] = "Impossible de créer le dossier: $dir";
        }
    } else {
        if (!is_writable($dir)) {
            $warnings[] = "Le dossier '$dir' n'est pas accessible en écriture";
        }
    }
}

// Vérifier si le fichier de configuration existe déjà
if (file_exists('config/database.php')) {
    $warnings[] = "La configuration existe déjà. L'installation pourrait écraser les paramètres existants.";
}

// Traitement du formulaire d'installation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($errors)) {
    $db_host = $_POST['db_host'] ?? 'localhost';
    $db_name = $_POST['db_name'] ?? 'blog_platform';
    $db_user = $_POST['db_user'] ?? 'root';
    $db_pass = $_POST['db_pass'] ?? '';
    $admin_username = $_POST['admin_username'] ?? 'admin';
    $admin_email = $_POST['admin_email'] ?? 'admin@blogsphere.com';
    $admin_password = $_POST['admin_password'] ?? '';
    
    // Validation
    if (empty($db_name) || empty($db_user) || empty($admin_username) || empty($admin_email) || empty($admin_password)) {
        $errors[] = "Tous les champs sont obligatoires";
    }
    
    if (empty($errors)) {
        // Tester la connexion à la base de données
        try {
            $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Créer la base de données si elle n'existe pas
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$db_name`");
            
            // Exécuter les scripts SQL
            $sql_script = file_get_contents('install/database.sql');
            $pdo->exec($sql_script);
            
            // Créer l'utilisateur administrateur
            $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, 'admin', NOW())");
            $stmt->execute([$admin_username, $admin_email, $hashed_password]);
            
            // Créer le fichier de configuration
            $config_content = <<<EOT
<?php
class Database {
    private \$host = "$db_host";
    private \$db_name = "$db_name";
    private \$username = "$db_user";
    private \$password = "$db_pass";
    public \$conn;

    public function getConnection() {
        \$this->conn = null;
        try {
            \$this->conn = new PDO(
                "mysql:host=" . \$this->host . ";dbname=" . \$this->db_name,
                \$this->username,
                \$this->password
            );
            \$this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            \$this->conn->exec("set names utf8mb4");
        } catch(PDOException \$exception) {
            error_log("Erreur de connexion: " . \$exception->getMessage());
        }
        return \$this->conn;
    }
}
?>
EOT;
            
            file_put_contents('config/database.php', $config_content);
            
            // Créer le fichier de configuration de l'application
            $app_config = <<<EOT
<?php
// Configuration de l'application
define('APP_NAME', 'BlogSphere');
define('APP_URL', 'http://' . \$_SERVER['HTTP_HOST']);
define('APP_TIMEZONE', 'Europe/Paris');

// Configuration de sécurité
define('ENABLE_HTTPS', false);
define('CSRF_TOKEN_LIFETIME', 3600);

// Configuration des uploads
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'mp4']);

// Configuration du cache
define('CACHE_ENABLED', true);
define('CACHE_LIFETIME', 3600);

// Mode débogage
define('DEBUG_MODE', true);
?>
EOT;
            
            file_put_contents('config/app.php', $app_config);
            
            // Créer un fichier d'installation terminée
            file_put_contents('installed.lock', date('Y-m-d H:i:s'));
            
            // Redirection vers la page d'accueil
            header('Location: index.php?install=success');
            exit();
            
        } catch(PDOException $e) {
            $errors[] = "Erreur de base de données: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation de BlogSphere</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="card">
            <h1><i class="fas fa-cogs"></i> Installation de BlogSphere</h1>
            
            <?php if (!empty($errors)): ?>
            <div class="message error">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Erreurs bloquantes:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($warnings)): ?>
            <div class="message warning">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <strong>Avertissements:</strong>
                    <ul>
                        <?php foreach ($warnings as $warning): ?>
                        <li><?php echo htmlspecialchars($warning); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (empty($errors)): ?>
            <form method="POST" action="" id="install-form">
                <h2>Configuration de la base de données</h2>
                
                <div class="form-group">
                    <label for="db_host">Hôte MySQL:</label>
                    <input type="text" id="db_host" name="db_host" class="form-control" value="localhost" required>
                </div>
                
                <div class="form-group">
                    <label for="db_name">Nom de la base de données:</label>
                    <input type="text" id="db_name" name="db_name" class="form-control" value="blog_platform" required>
                </div>
                
                <div class="form-group">
                    <label for="db_user">Utilisateur MySQL:</label>
                    <input type="text" id="db_user" name="db_user" class="form-control" value="root" required>
                </div>
                
                <div class="form-group">
                    <label for="db_pass">Mot de passe MySQL:</label>
                    <input type="password" id="db_pass" name="db_pass" class="form-control">
                </div>
                
                <h2>Compte administrateur</h2>
                
                <div class="form-group">
                    <label for="admin_username">Nom d'utilisateur admin:</label>
                    <input type="text" id="admin_username" name="admin_username" class="form-control" value="admin" required>
                </div>
                
                <div class="form-group">
                    <label for="admin_email">Email admin:</label>
                    <input type="email" id="admin_email" name="admin_email" class="form-control" value="admin@blogsphere.com" required>
                </div>
                
                <div class="form-group">
                    <label for="admin_password">Mot de passe admin:</label>
                    <input type="password" id="admin_password" name="admin_password" class="form-control" required minlength="6">
                    <small>Minimum 6 caractères</small>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-user" id="install-btn">
                        <i class="fas fa-play"></i> Lancer l'installation
                    </button>
                </div>
            </form>
            
            <div class="install-info">
                <h3><i class="fas fa-info-circle"></i> Informations d'installation</h3>
                <ul>
                    <li>L'installation va créer la base de données et les tables nécessaires</li>
                    <li>Un compte administrateur sera créé avec les identifiants que vous fournissez</li>
                    <li>Les fichiers de configuration seront générés automatiquement</li>
                    <li>Assurez-vous d'avoir les permissions d'écriture sur les dossiers nécessaires</li>
                </ul>
            </div>
            
            <?php else: ?>
            <div class="install-failed">
                <h2><i class="fas fa-times-circle"></i> Installation impossible</h2>
                <p>Veuillez corriger les erreurs ci-dessus avant de pouvoir procéder à l'installation.</p>
                <p>Vous pouvez rafraîchir cette page après avoir corrigé les problèmes.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        document.getElementById('install-form')?.addEventListener('submit', function(e) {
            const password = document.getElementById('admin_password').value;
            if (password.length < 6) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 6 caractères');
                return false;
            }
            
            const btn = document.getElementById('install-btn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Installation en cours...';
            btn.disabled = true;
            
            return true;
        });
    </script>
    
    <style>
        .install-info {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: var(--border-radius);
            margin-top: 30px;
        }
        
        .install-info h3 {
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .install-info ul {
            padding-left: 20px;
        }
        
        .install-info li {
            margin-bottom: 8px;
            color: #666;
        }
        
        .install-failed {
            text-align: center;
            padding: 40px 20px;
        }
        
        .install-failed h2 {
            color: var(--admin-color);
            margin-bottom: 20px;
        }
        
        .message.warning {
            background-color: rgba(255, 193, 7, 0.2);
            border-left: 4px solid #ffc107;
            color: #856404;
        }
        
        .message ul {
            margin: 10px 0 0 0;
            padding-left: 20px;
        }
        
        .message li {
            margin-bottom: 5px;
        }
    </style>
</body>
</html>