<?php
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/posts.php';

$functions = new Functions();
$auth = new Auth();
$postManager = new PostManager();

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    $result = $auth->register($username, $email, $password, $role);
    
    if ($result['success']) {
        if ($role == 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: user/dashboard.php");
        }
        exit();
    } else {
        $error_message = $result['message'];
    }
}

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $result = $auth->login($email, $password);
    
    if ($result['success']) {
        if ($result['user']['role'] == 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: user/dashboard.php");
        }
        exit();
    } else {
        $error_message = $result['message'];
    }
}

// Récupérer les articles populaires
$popular_posts = $postManager->getPopularPosts(3);

// Récupérer le nombre total d'utilisateurs et d'articles
$total_users = $functions->countItems('users');
$total_posts = $functions->countItems('posts', "status = 'published'");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlogSphere - Plateforme de Blogging Communautaire</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Page d'accueil / Inscription -->
        <div id="home-page">
            <header>
                <div class="logo">
                    <i class="fas fa-blog"></i>
                    <h1>BlogSphere</h1>
                </div>
                <p class="tagline">La plateforme de blogging communautaire - Partagez, explorez, connectez</p>
                
                <!-- Statistiques globales -->
                <div class="global-stats">
                    <div class="stat-item">
                        <i class="fas fa-users"></i>
                        <span><?php echo $total_users; ?> Membres</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-newspaper"></i>
                        <span><?php echo $total_posts; ?> Articles</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-comments"></i>
                        <span>+10K Commentaires</span>
                    </div>
                </div>
            </header>

            <div class="main-content">
                <!-- Formulaire d'inscription -->
                <div class="card">
                    <h2><i class="fas fa-user-plus"></i> Inscription</h2>
                    
                    <?php if (isset($error_message)): ?>
                    <div class="message error">
                        <i class="fas fa-exclamation-circle"></i>
                        <p><?php echo $error_message; ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="role-selection">
                        <div class="role-option user active" id="user-role">
                            <i class="fas fa-user"></i>
                            <h3>Utilisateur</h3>
                            <p>Créez un compte pour publier des articles et interagir avec la communauté</p>
                        </div>
                        <div class="role-option admin" id="admin-role">
                            <i class="fas fa-crown"></i>
                            <h3>Administrateur</h3>
                            <p>Gérez la plateforme, modérez le contenu et surveillez l'activité</p>
                        </div>
                    </div>

                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="username"><i class="fas fa-user"></i> Nom d'utilisateur</label>
                            <input type="text" id="username" name="username" class="form-control" 
                                   placeholder="Entrez votre nom d'utilisateur" required>
                        </div>

                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Adresse email</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   placeholder="Entrez votre email" required>
                        </div>

                        <div class="form-group">
                            <label for="password"><i class="fas fa-lock"></i> Mot de passe</label>
                            <input type="password" id="password" name="password" class="form-control" 
                                   placeholder="Créez un mot de passe sécurisé" required>
                        </div>

                        <div class="form-group">
                            <label for="role"><i class="fas fa-user-tag"></i> Type de compte</label>
                            <select id="role" name="role" class="form-control" required>
                                <option value="user">Utilisateur</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-image"></i> Photo de profil (optionnel)</label>
                            <div class="file-input-wrapper">
                                <input type="file" id="profile-pic" name="profile_pic" accept="image/*">
                                <div class="file-input-label">
                                    <span>Choisir un fichier</span>
                                    <i class="fas fa-upload"></i>
                                </div>
                            </div>
                            <span class="file-name" id="profile-pic-name">Aucun fichier sélectionné</span>
                        </div>

                        <div class="form-group">
                            <button type="submit" name="register" class="btn btn-user" id="register-btn">
                                <i class="fas fa-user-plus"></i> S'inscrire
                            </button>
                        </div>
                    </form>
                    
                    <div class="form-footer">
                        <p>Déjà inscrit? <a href="#" id="show-login">Connectez-vous ici</a></p>
                    </div>
                </div>

                <!-- Formulaire de connexion (caché par défaut) -->
                <div class="card hidden" id="login-form">
                    <h2><i class="fas fa-sign-in-alt"></i> Connexion</h2>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="login-email"><i class="fas fa-envelope"></i> Adresse email</label>
                            <input type="email" id="login-email" name="email" class="form-control" 
                                   placeholder="Entrez votre email" required>
                        </div>

                        <div class="form-group">
                            <label for="login-password"><i class="fas fa-lock"></i> Mot de passe</label>
                            <input type="password" id="login-password" name="password" class="form-control" 
                                   placeholder="Entrez votre mot de passe" required>
                        </div>

                        <div class="form-group">
                            <button type="submit" name="login" class="btn btn-user">
                                <i class="fas fa-sign-in-alt"></i> Se connecter
                            </button>
                        </div>
                    </form>
                    
                    <div class="form-footer">
                        <p>Pas encore de compte? <a href="#" id="show-register">Inscrivez-vous ici</a></p>
                    </div>
                </div>

                <!-- Articles populaires -->
                <div class="card">
                    <h2><i class="fas fa-fire"></i> Articles populaires</h2>
                    <div class="popular-posts">
                        <?php foreach ($popular_posts as $index => $post): ?>
                        <div class="post-preview">
                            <div class="post-number"><?php echo $index + 1; ?></div>
                            <div class="post-info">
                                <h4><?php echo htmlspecialchars($post['title']); ?></h4>
                                <p>Par <?php echo htmlspecialchars($post['username']); ?></p>
                                <div class="post-stats">
                                    <span><i class="fas fa-eye"></i> <?php echo $post['views']; ?> vues</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="form-footer">
                        <p>Explorez plus de contenu après votre inscription!</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        // Gestion de l'affichage des formulaires
        document.getElementById('show-login').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('.card:first-child').classList.add('hidden');
            document.getElementById('login-form').classList.remove('hidden');
        });
        
        document.getElementById('show-register').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('login-form').classList.add('hidden');
            document.querySelector('.card:first-child').classList.remove('hidden');
        });
        
        // Gestion du choix du rôle
        document.getElementById('user-role').addEventListener('click', function() {
            document.querySelectorAll('.role-option').forEach(opt => opt.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('role').value = 'user';
            document.getElementById('register-btn').className = 'btn btn-user';
        });
        
        document.getElementById('admin-role').addEventListener('click', function() {
            document.querySelectorAll('.role-option').forEach(opt => opt.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('role').value = 'admin';
            document.getElementById('register-btn').className = 'btn btn-admin';
        });
        
        // Gestion de l'affichage du nom du fichier
        document.getElementById('profile-pic').addEventListener('change', function(e) {
            const fileName = e.target.files.length > 0 ? e.target.files[0].name : 'Aucun fichier sélectionné';
            document.getElementById('profile-pic-name').textContent = fileName;
        });
    </script>
</body>

</html>
