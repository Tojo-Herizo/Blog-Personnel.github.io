<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlogSphere - Plateforme de Blogging Communautaire</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Styles CSS -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary-color: #4a6fa5;
            --secondary-color: #166088;
            --admin-color: #d9534f;
            --user-color: #5cb85c;
            --dark-color: #333;
            --light-color: #f4f4f4;
            --gray-color: #eee;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            color: var(--dark-color);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Header Styles */
        header {
            text-align: center;
            margin-bottom: 30px;
            width: 100%;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            color: white;
            margin-bottom: 10px;
        }

        .logo i {
            font-size: 3rem;
        }

        .logo h1 {
            font-size: 2.5rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        .tagline {
            color: white;
            font-size: 1.2rem;
            font-weight: 300;
            margin-bottom: 20px;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            justify-content: center;
            width: 100%;
        }

        /* Card Styles */
        .card {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 30px;
            width: 100%;
            max-width: 500px;
            transition: var(--transition);
            backdrop-filter: blur(5px);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .card h2 {
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--gray-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h2 i {
            font-size: 1.5rem;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(74, 111, 165, 0.2);
        }

        select.form-control {
            cursor: pointer;
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-input-wrapper input[type=file] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background-color: var(--gray-color);
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 12px 15px;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-input-label:hover {
            background-color: #e0e0e0;
        }

        .file-input-label i {
            color: var(--primary-color);
        }

        .file-name {
            font-size: 0.9rem;
            color: #666;
            margin-top: 5px;
            display: block;
        }

        .btn {
            display: inline-block;
            padding: 12px 25px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            width: 100%;
        }

        .btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
        }

        .btn-admin {
            background-color: var(--admin-color);
        }

        .btn-admin:hover {
            background-color: #c9302c;
        }

        .btn-user {
            background-color: var(--user-color);
        }

        .btn-user:hover {
            background-color: #449d44;
        }

        .form-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 0.9rem;
            color: #666;
        }

        .form-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }

        .form-footer a:hover {
            text-decoration: underline;
        }

        /* Role Selection */
        .role-selection {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .role-option {
            flex: 1;
            text-align: center;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
        }

        .role-option:hover {
            background-color: #f9f9f9;
        }

        .role-option.active {
            border-color: var(--primary-color);
            background-color: rgba(74, 111, 165, 0.1);
        }

        .role-option i {
            font-size: 2rem;
            margin-bottom: 10px;
            color: var(--primary-color);
        }

        .role-option.admin.active i {
            color: var(--admin-color);
        }

        .role-option.user.active i {
            color: var(--user-color);
        }

        .role-option h3 {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .role-option p {
            font-size: 0.85rem;
            color: #666;
        }

        /* Media Gallery */
        .media-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .media-item {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--shadow);
            position: relative;
            aspect-ratio: 1;
        }

        .media-item img, .media-item video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .media-item i {
            position: absolute;
            top: 10px;
            right: 10px;
            color: white;
            background-color: rgba(0, 0, 0, 0.5);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .media-item i:hover {
            background-color: rgba(0, 0, 0, 0.8);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .logo h1 {
                font-size: 2rem;
            }
            
            .logo i {
                font-size: 2.5rem;
            }
            
            .card {
                padding: 20px;
            }
            
            .role-selection {
                flex-direction: column;
            }
            
            .main-content {
                flex-direction: column;
                align-items: center;
            }
        }

        @media (max-width: 480px) {
            .logo {
                flex-direction: column;
                gap: 10px;
            }
            
            .logo h1 {
                font-size: 1.8rem;
            }
            
            .tagline {
                font-size: 1rem;
            }
        }

        /* Dashboard Styles */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .dashboard-title {
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        .dashboard-nav {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .nav-btn {
            padding: 10px 20px;
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-btn:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }

        .nav-btn.active {
            background-color: rgba(255, 255, 255, 0.4);
        }

        .dashboard-content {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            width: 100%;
        }

        .dashboard-card {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(5px);
        }

        .dashboard-card h3 {
            color: var(--primary-color);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--gray-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 15px;
            background-color: var(--gray-color);
            border-radius: 8px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }

        .hidden {
            display: none !important;
        }

        /* Tab Content */
        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Message Styles */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .message.success {
            background-color: rgba(92, 184, 92, 0.2);
            border-left: 4px solid var(--user-color);
            color: #3c763d;
        }

        .message.error {
            background-color: rgba(217, 83, 79, 0.2);
            border-left: 4px solid var(--admin-color);
            color: #a94442;
        }

        .message.info {
            background-color: rgba(74, 111, 165, 0.2);
            border-left: 4px solid var(--primary-color);
            color: var(--secondary-color);
        }

        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .data-table th, .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .data-table th {
            background-color: var(--gray-color);
            color: var(--dark-color);
            font-weight: 600;
        }

        .data-table tr:hover {
            background-color: #f9f9f9;
        }

        .action-btn {
            padding: 5px 10px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: var(--transition);
        }

        .action-btn:hover {
            background-color: var(--secondary-color);
        }

        .action-btn.delete {
            background-color: var(--admin-color);
        }

        .action-btn.delete:hover {
            background-color: #c9302c;
        }
    </style>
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
            </header>

            <div class="main-content">
                <!-- Formulaire d'inscription -->
                <div class="card">
                    <h2><i class="fas fa-user-plus"></i> Inscription</h2>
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

                    <form id="register-form">
                        <div class="form-group">
                            <label for="username"><i class="fas fa-user"></i> Nom d'utilisateur</label>
                            <input type="text" id="username" class="form-control" placeholder="Entrez votre nom d'utilisateur" required>
                        </div>

                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Adresse email</label>
                            <input type="email" id="email" class="form-control" placeholder="Entrez votre email" required>
                        </div>

                        <div class="form-group">
                            <label for="password"><i class="fas fa-lock"></i> Mot de passe</label>
                            <input type="password" id="password" class="form-control" placeholder="Créez un mot de passe sécurisé" required>
                        </div>

                        <div class="form-group">
                            <label for="role"><i class="fas fa-user-tag"></i> Type de compte</label>
                            <select id="role" class="form-control" required>
                                <option value="user">Utilisateur</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-image"></i> Photo de profil (optionnel)</label>
                            <div class="file-input-wrapper">
                                <input type="file" id="profile-pic" accept="image/*">
                                <div class="file-input-label">
                                    <span>Choisir un fichier</span>
                                    <i class="fas fa-upload"></i>
                                </div>
                            </div>
                            <span class="file-name" id="profile-pic-name">Aucun fichier sélectionné</span>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-user" id="register-btn">
                                <i class="fas fa-user-plus"></i> S'inscrire
                            </button>
                        </div>

                        <div class="form-footer">
                            <p>Déjà inscrit? <a href="#" id="login-link">Connectez-vous ici</a></p>
                        </div>
                    </form>
                </div>

                <!-- Aperçu des fonctionnalités -->
                <div class="card">
                    <h2><i class="fas fa-star"></i> Fonctionnalités</h2>
                    <div id="user-features" class="features-list">
                        <h3><i class="fas fa-user"></i> Espace Utilisateur</h3>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> Publier des articles de blog</li>
                            <li><i class="fas fa-check-circle"></i> Télécharger des médias (images, vidéos)</li>
                            <li><i class="fas fa-check-circle"></i> Commenter et aimer les articles</li>
                            <li><i class="fas fa-check-circle"></i> Suivre d'autres utilisateurs</li>
                            <li><i class="fas fa-check-circle"></i> Personnaliser votre profil</li>
                        </ul>
                    </div>
                    <div id="admin-features" class="features-list hidden">
                        <h3><i class="fas fa-crown"></i> Espace Administrateur</h3>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> Gérer tous les utilisateurs</li>
                            <li><i class="fas fa-check-circle"></i> Modérer les articles et commentaires</li>
                            <li><i class="fas fa-check-circle"></i> Surveiller l'activité de la plateforme</li>
                            <li><i class="fas fa-check-circle"></i> Gérer les catégories et tags</li>
                            <li><i class="fas fa-check-circle"></i> Accéder aux statistiques détaillées</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interface Utilisateur -->
        <div id="user-dashboard" class="hidden">
            <div class="dashboard-header">
                <div class="dashboard-title">
                    <h1><i class="fas fa-user"></i> Tableau de bord Utilisateur</h1>
                    <p>Bienvenue, <span id="current-username">Utilisateur</span></p>
                </div>
                <div class="dashboard-nav">
                    <button class="nav-btn active" data-tab="user-posts">
                        <i class="fas fa-newspaper"></i> Mes articles
                    </button>
                    <button class="nav-btn" data-tab="user-media">
                        <i class="fas fa-images"></i> Mes médias
                    </button>
                    <button class="nav-btn" data-tab="user-upload">
                        <i class="fas fa-upload"></i> Téléverser
                    </button>
                    <button class="nav-btn" data-tab="user-profile">
                        <i class="fas fa-user-cog"></i> Mon profil
                    </button>
                    <button class="nav-btn" id="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </button>
                </div>
            </div>

            <div class="main-content">
                <!-- Mes articles -->
                <div id="user-posts" class="tab-content active">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-newspaper"></i> Mes articles récents</h3>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="user-posts-list">
                                <!-- Les articles seront chargés ici -->
                            </tbody>
                        </table>
                        <button class="btn btn-user" style="margin-top: 20px; width: auto;">
                            <i class="fas fa-plus"></i> Nouvel article
                        </button>
                    </div>
                </div>

                <!-- Mes médias -->
                <div id="user-media" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-images"></i> Bibliothèque de médias</h3>
                        <div class="media-gallery" id="user-media-gallery">
                            <!-- Les médias seront chargés ici -->
                        </div>
                        <div class="form-footer" style="margin-top: 20px;">
                            <p>Espace utilisé: <strong>125 MB</strong> sur 1 GB</p>
                        </div>
                    </div>
                </div>

                <!-- Téléverser -->
                <div id="user-upload" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-upload"></i> Téléverser des médias</h3>
                        <div class="form-group">
                            <label for="media-upload"><i class="fas fa-file-upload"></i> Sélectionnez des fichiers</label>
                            <div class="file-input-wrapper">
                                <input type="file" id="media-upload" multiple accept="image/*,video/*">
                                <div class="file-input-label">
                                    <span>Choisir des fichiers (images ou vidéos)</span>
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                            </div>
                            <span class="file-name" id="media-upload-name">Aucun fichier sélectionné</span>
                        </div>

                        <div class="form-group">
                            <label for="media-category"><i class="fas fa-folder"></i> Catégorie (optionnel)</label>
                            <select id="media-category" class="form-control">
                                <option value="">Sans catégorie</option>
                                <option value="photos">Photos</option>
                                <option value="videos">Vidéos</option>
                                <option value="documents">Documents</option>
                            </select>
                        </div>

                        <button class="btn btn-user" id="upload-media-btn">
                            <i class="fas fa-upload"></i> Téléverser les fichiers
                        </button>

                        <div class="message info" style="margin-top: 20px;">
                            <i class="fas fa-info-circle"></i>
                            <p>Formats acceptés: JPG, PNG, GIF, MP4, AVI (max 50MB par fichier)</p>
                        </div>
                    </div>
                </div>

                <!-- Mon profil -->
                <div id="user-profile" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-user-cog"></i> Mon profil</h3>
                        <div class="form-group">
                            <label for="profile-username"><i class="fas fa-user"></i> Nom d'utilisateur</label>
                            <input type="text" id="profile-username" class="form-control" value="Utilisateur123">
                        </div>

                        <div class="form-group">
                            <label for="profile-email"><i class="fas fa-envelope"></i> Adresse email</label>
                            <input type="email" id="profile-email" class="form-control" value="utilisateur@example.com">
                        </div>

                        <div class="form-group">
                            <label for="profile-bio"><i class="fas fa-edit"></i> Bio</label>
                            <textarea id="profile-bio" class="form-control" rows="4" placeholder="Parlez un peu de vous..."></textarea>
                        </div>

                        <button class="btn btn-user">
                            <i class="fas fa-save"></i> Mettre à jour le profil
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interface Admin -->
        <div id="admin-dashboard" class="hidden">
            <div class="dashboard-header">
                <div class="dashboard-title">
                    <h1><i class="fas fa-crown"></i> Tableau de bord Administrateur</h1>
                    <p>Bienvenue, <span id="admin-username">Admin</span></p>
                </div>
                <div class="dashboard-nav">
                    <button class="nav-btn active" data-tab="admin-stats">
                        <i class="fas fa-chart-bar"></i> Statistiques
                    </button>
                    <button class="nav-btn" data-tab="admin-users">
                        <i class="fas fa-users"></i> Utilisateurs
                    </button>
                    <button class="nav-btn" data-tab="admin-content">
                        <i class="fas fa-file-alt"></i> Contenu
                    </button>
                    <button class="nav-btn" data-tab="admin-media">
                        <i class="fas fa-database"></i> Médias
                    </button>
                    <button class="nav-btn" id="admin-logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </button>
                </div>
            </div>

            <div class="main-content">
                <!-- Statistiques -->
                <div id="admin-stats" class="tab-content active">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-chart-bar"></i> Aperçu de la plateforme</h3>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value" id="total-users">1,245</div>
                                <div class="stat-label">Utilisateurs</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" id="total-posts">5,678</div>
                                <div class="stat-label">Articles</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" id="total-comments">23,456</div>
                                <div class="stat-label">Commentaires</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" id="total-media">12.3 GB</div>
                                <div class="stat-label">Médias stockés</div>
                            </div>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <h3><i class="fas fa-exclamation-triangle"></i> Actions nécessaires</h3>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><i class="fas fa-flag"></i> Signalement</td>
                                    <td>3 articles signalés pour contenu inapproprié</td>
                                    <td>
                                        <button class="action-btn">Vérifier</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-user-clock"></i> En attente</td>
                                    <td>5 demandes d'inscription en attente de validation</td>
                                    <td>
                                        <button class="action-btn">Vérifier</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-bug"></i> Problème</td>
                                    <td>Erreur de téléversement pour 2 utilisateurs</td>
                                    <td>
                                        <button class="action-btn">Résoudre</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Gestion des utilisateurs -->
                <div id="admin-users" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-users"></i> Gestion des utilisateurs</h3>
                        <div class="form-group" style="display: flex; gap: 10px;">
                            <input type="text" class="form-control" placeholder="Rechercher un utilisateur...">
                            <button class="btn btn-admin" style="width: auto;">
                                <i class="fas fa-search"></i> Rechercher
                            </button>
                        </div>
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
                            <tbody id="admin-users-list">
                                <!-- Les utilisateurs seront chargés ici -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Gestion du contenu -->
                <div id="admin-content" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-file-alt"></i> Gestion du contenu</h3>
                        <div class="role-selection" style="margin-bottom: 20px;">
                            <div class="role-option active" style="flex: 1;">
                                <i class="fas fa-newspaper"></i>
                                <h3>Articles</h3>
                                <p>Gérer tous les articles publiés</p>
                            </div>
                            <div class="role-option" style="flex: 1;">
                                <i class="fas fa-comments"></i>
                                <h3>Commentaires</h3>
                                <p>Modérer les commentaires</p>
                            </div>
                            <div class="role-option" style="flex: 1;">
                                <i class="fas fa-tags"></i>
                                <h3>Catégories</h3>
                                <p>Gérer les catégories</p>
                            </div>
                        </div>

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Auteur</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="admin-posts-list">
                                <!-- Les articles seront chargés ici -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Gestion des médias -->
                <div id="admin-media" class="tab-content">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-database"></i> Gestion des médias</h3>
                        <div class="media-gallery" id="admin-media-gallery">
                            <!-- Les médias seront chargés ici -->
                        </div>
                        <div class="form-footer" style="margin-top: 20px;">
                            <p>Espace total utilisé: <strong>45.2 GB</strong> | Nombre de fichiers: <strong>12,345</strong></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Éléments DOM
        const homePage = document.getElementById('home-page');
        const userDashboard = document.getElementById('user-dashboard');
        const adminDashboard = document.getElementById('admin-dashboard');
        const registerForm = document.getElementById('register-form');
        const roleSelect = document.getElementById('role');
        const userRoleOption = document.getElementById('user-role');
        const adminRoleOption = document.getElementById('admin-role');
        const userFeatures = document.getElementById('user-features');
        const adminFeatures = document.getElementById('admin-features');
        const loginLink = document.getElementById('login-link');
        const logoutBtn = document.getElementById('logout-btn');
        const adminLogoutBtn = document.getElementById('admin-logout-btn');
        const profilePicInput = document.getElementById('profile-pic');
        const profilePicName = document.getElementById('profile-pic-name');
        const mediaUploadInput = document.getElementById('media-upload');
        const mediaUploadName = document.getElementById('media-upload-name');
        const uploadMediaBtn = document.getElementById('upload-media-btn');
        const currentUsername = document.getElementById('current-username');
        const adminUsername = document.getElementById('admin-username');

        // État de l'application
        let currentUser = null;
        let isAdmin = false;

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Définir les écouteurs d'événements
            setupEventListeners();
            
            // Afficher des données de démonstration
            loadDemoData();
        });

        // Configuration des écouteurs d'événements
        function setupEventListeners() {
            // Sélection du rôle dans le formulaire
            userRoleOption.addEventListener('click', () => {
                userRoleOption.classList.add('active');
                adminRoleOption.classList.remove('active');
                roleSelect.value = 'user';
                userFeatures.classList.remove('hidden');
                adminFeatures.classList.add('hidden');
                document.getElementById('register-btn').classList.remove('btn-admin');
                document.getElementById('register-btn').classList.add('btn-user');
            });

            adminRoleOption.addEventListener('click', () => {
                adminRoleOption.classList.add('active');
                userRoleOption.classList.remove('active');
                roleSelect.value = 'admin';
                adminFeatures.classList.remove('hidden');
                userFeatures.classList.add('hidden');
                document.getElementById('register-btn').classList.remove('btn-user');
                document.getElementById('register-btn').classList.add('btn-admin');
            });

            // Changement du sélecteur de rôle
            roleSelect.addEventListener('change', (e) => {
                if (e.target.value === 'user') {
                    userRoleOption.click();
                } else {
                    adminRoleOption.click();
                }
            });

            // Gestion du fichier de profil
            profilePicInput.addEventListener('change', (e) => {
                const fileName = e.target.files.length > 0 ? e.target.files[0].name : 'Aucun fichier sélectionné';
                profilePicName.textContent = fileName;
            });

            // Gestion du téléversement de médias
            mediaUploadInput.addEventListener('change', (e) => {
                const files = e.target.files;
                if (files.length > 0) {
                    if (files.length === 1) {
                        mediaUploadName.textContent = files[0].name;
                    } else {
                        mediaUploadName.textContent = `${files.length} fichiers sélectionnés`;
                    }
                } else {
                    mediaUploadName.textContent = 'Aucun fichier sélectionné';
                }
            });

            // Bouton de téléversement de médias
            uploadMediaBtn.addEventListener('click', () => {
                const files = mediaUploadInput.files;
                if (files.length === 0) {
                    showMessage('Veuillez sélectionner au moins un fichier à téléverser.', 'error');
                    return;
                }

                // Simulation de téléversement
                showMessage('Téléversement en cours...', 'info');
                
                setTimeout(() => {
                    showMessage(`${files.length} fichier(s) téléversé(s) avec succès!`, 'success');
                    mediaUploadInput.value = '';
                    mediaUploadName.textContent = 'Aucun fichier sélectionné';
                    
                    // Ajouter les médias à la galerie
                    addMediaToGallery(files);
                }, 1500);
            });

            // Formulaire d'inscription
            registerForm.addEventListener('submit', (e) => {
                e.preventDefault();
                
                const username = document.getElementById('username').value;
                const email = document.getElementById('email').value;
                const password = document.getElementById('password').value;
                const role = document.getElementById('role').value;
                
                // Validation simple
                if (!username || !email || !password) {
                    showMessage('Veuillez remplir tous les champs obligatoires.', 'error');
                    return;
                }
                
                // Simulation d'inscription
                showMessage('Inscription en cours...', 'info');
                
                setTimeout(() => {
                    currentUser = {
                        username: username,
                        email: email,
                        role: role,
                        profilePic: profilePicInput.files.length > 0 ? URL.createObjectURL(profilePicInput.files[0]) : null
                    };
                    
                    isAdmin = role === 'admin';
                    
                    showMessage('Inscription réussie! Redirection vers votre tableau de bord...', 'success');
                    
                    // Redirection vers le tableau de bord approprié
                    setTimeout(() => {
                        if (isAdmin) {
                            switchToAdminDashboard();
                        } else {
                            switchToUserDashboard();
                        }
                    }, 1000);
                }, 1500);
            });

            // Lien de connexion (simulation)
            loginLink.addEventListener('click', (e) => {
                e.preventDefault();
                showMessage('Fonctionnalité de connexion à implémenter avec PHP/MySQL', 'info');
            });

            // Boutons de déconnexion
            logoutBtn.addEventListener('click', () => {
                switchToHomePage();
                showMessage('Déconnexion réussie.', 'success');
            });

            adminLogoutBtn.addEventListener('click', () => {
                switchToHomePage();
                showMessage('Déconnexion réussie.', 'success');
            });

            // Navigation par onglets
            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Mettre à jour les boutons actifs
                    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Afficher le contenu correspondant
                    document.querySelectorAll('.tab-content').forEach(content => {
                        content.classList.remove('active');
                    });
                    
                    document.getElementById(tabId).classList.add('active');
                });
            });
        }

        // Charger des données de démonstration
        function loadDemoData() {
            // Données pour les articles utilisateur
            const userPosts = [
                { title: 'Mon premier article', date: '2023-10-15', status: 'Publié' },
                { title: 'Les bienfaits du blogging', date: '2023-10-10', status: 'Brouillon' },
                { title: 'Comment réussir son premier post', date: '2023-10-05', status: 'Publié' }
            ];
            
            const userPostsList = document.getElementById('user-posts-list');
            userPosts.forEach(post => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${post.title}</td>
                    <td>${post.date}</td>
                    <td><span style="color: ${post.status === 'Publié' ? '#5cb85c' : '#f0ad4e'}">${post.status}</span></td>
                    <td>
                        <button class="action-btn">Éditer</button>
                        <button class="action-btn delete">Supprimer</button>
                    </td>
                `;
                userPostsList.appendChild(row);
            });
            
            // Données pour les utilisateurs admin
            const adminUsers = [
                { id: 1, username: 'marie_blog', email: 'marie@example.com', role: 'User', registration: '2023-09-01' },
                { id: 2, username: 'pierre_edit', email: 'pierre@example.com', role: 'Editor', registration: '2023-08-15' },
                { id: 3, username: 'admin_sys', email: 'admin@example.com', role: 'Admin', registration: '2023-07-20' },
                { id: 4, username: 'julia_writer', email: 'julia@example.com', role: 'User', registration: '2023-10-05' }
            ];
            
            const adminUsersList = document.getElementById('admin-users-list');
            adminUsers.forEach(user => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${user.id}</td>
                    <td>${user.username}</td>
                    <td>${user.email}</td>
                    <td><span style="color: ${user.role === 'Admin' ? '#d9534f' : (user.role === 'Editor' ? '#f0ad4e' : '#5cb85c')}">${user.role}</span></td>
                    <td>${user.registration}</td>
                    <td>
                        <button class="action-btn">Voir</button>
                        <button class="action-btn delete">Suspendre</button>
                    </td>
                `;
                adminUsersList.appendChild(row);
            });
            
            // Données pour les articles admin
            const adminPosts = [
                { title: 'Les tendances du blogging 2023', author: 'marie_blog', date: '2023-10-12', status: 'Approuvé' },
                { title: 'Introduction à PHP', author: 'pierre_edit', date: '2023-10-08', status: 'En attente' },
                { title: 'Guide du débutant', author: 'julia_writer', date: '2023-10-03', status: 'Rejeté' }
            ];
            
            const adminPostsList = document.getElementById('admin-posts-list');
            adminPosts.forEach(post => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${post.title}</td>
                    <td>${post.author}</td>
                    <td>${post.date}</td>
                    <td><span style="color: ${post.status === 'Approuvé' ? '#5cb85c' : (post.status === 'En attente' ? '#f0ad4e' : '#d9534f')}">${post.status}</span></td>
                    <td>
                        <button class="action-btn">Réviser</button>
                        <button class="action-btn delete">Supprimer</button>
                    </td>
                `;
                adminPostsList.appendChild(row);
            });
            
            // Ajouter des images de démonstration aux galeries
            const demoImages = [
                'https://images.unsplash.com/photo-1499750310107-5fef28a66643?w=150&h=150&fit=crop',
                'https://images.unsplash.com/photo-1515378791036-0648a3ef77b2?w-150&h=150&fit=crop',
                'https://images.unsplash.com/photo-1457305237443-44c3d5a30b89?w=150&h=150&fit=crop',
                'https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?w=150&h=150&fit=crop',
                'https://images.unsplash.com/photo-1545235617-9465d2a55698?w=150&h=150&fit=crop',
                'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=150&h=150&fit=crop'
            ];
            
            // Galerie utilisateur
            const userGallery = document.getElementById('user-media-gallery');
            demoImages.forEach((img, index) => {
                if (index < 4) { // Seulement 4 images pour l'utilisateur
                    const mediaItem = document.createElement('div');
                    mediaItem.className = 'media-item';
                    mediaItem.innerHTML = `
                        <img src="${img}" alt="Image de démonstration">
                        <i class="fas fa-trash" onclick="deleteMediaItem(this)"></i>
                    `;
                    userGallery.appendChild(mediaItem);
                }
            });
            
            // Galerie admin
            const adminGallery = document.getElementById('admin-media-gallery');
            demoImages.forEach(img => {
                const mediaItem = document.createElement('div');
                mediaItem.className = 'media-item';
                mediaItem.innerHTML = `
                    <img src="${img}" alt="Image de démonstration">
                    <i class="fas fa-trash" onclick="deleteMediaItem(this)"></i>
                `;
                adminGallery.appendChild(mediaItem);
            });
        }

        // Ajouter des médias à la galerie
        function addMediaToGallery(files) {
            const userGallery = document.getElementById('user-media-gallery');
            const adminGallery = document.getElementById('admin-media-gallery');
            
            Array.from(files).forEach(file => {
                const fileURL = URL.createObjectURL(file);
                const isImage = file.type.startsWith('image/');
                const isVideo = file.type.startsWith('video/');
                
                const mediaItem = document.createElement('div');
                mediaItem.className = 'media-item';
                
                if (isImage) {
                    mediaItem.innerHTML = `
                        <img src="${fileURL}" alt="${file.name}">
                        <i class="fas fa-trash" onclick="deleteMediaItem(this)"></i>
                    `;
                } else if (isVideo) {
                    mediaItem.innerHTML = `
                        <video src="${fileURL}" controls></video>
                        <i class="fas fa-trash" onclick="deleteMediaItem(this)"></i>
                    `;
                } else {
                    mediaItem.innerHTML = `
                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background-color: #eee;">
                            <i class="fas fa-file" style="font-size: 3rem; color: #666;"></i>
                        </div>
                        <i class="fas fa-trash" onclick="deleteMediaItem(this)"></i>
                    `;
                }
                
                if (userDashboard.classList.contains('hidden')) {
                    adminGallery.appendChild(mediaItem);
                } else {
                    userGallery.appendChild(mediaItem);
                }
            });
        }

        // Supprimer un élément média
        function deleteMediaItem(element) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce média?')) {
                const mediaItem = element.closest('.media-item');
                mediaItem.remove();
                showMessage('Média supprimé avec succès.', 'success');
            }
        }

        // Afficher un message
        function showMessage(text, type) {
            // Supprimer les messages existants
            document.querySelectorAll('.message').forEach(msg => msg.remove());
            
            // Créer un nouveau message
            const message = document.createElement('div');
            message.className = `message ${type}`;
            message.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : (type === 'error' ? 'exclamation-circle' : 'info-circle')}"></i>
                <p>${text}</p>
            `;
            
            // Ajouter le message au début du conteneur
            const container = document.querySelector('.container');
            container.insertBefore(message, container.firstChild);
            
            // Supprimer le message après 5 secondes
            setTimeout(() => {
                message.remove();
            }, 5000);
        }

        // Changer vers la page d'accueil
        function switchToHomePage() {
            homePage.classList.remove('hidden');
            userDashboard.classList.add('hidden');
            adminDashboard.classList.add('hidden');
            currentUser = null;
            isAdmin = false;
            
            // Réinitialiser le formulaire
            registerForm.reset();
            profilePicName.textContent = 'Aucun fichier sélectionné';
            userRoleOption.click();
        }

        // Changer vers le tableau de bord utilisateur
        function switchToUserDashboard() {
            homePage.classList.add('hidden');
            userDashboard.classList.remove('hidden');
            adminDashboard.classList.add('hidden');
            
            if (currentUser) {
                currentUsername.textContent = currentUser.username;
            }
        }

        // Changer vers le tableau de bord admin
        function switchToAdminDashboard() {
            homePage.classList.add('hidden');
            userDashboard.classList.add('hidden');
            adminDashboard.classList.remove('hidden');
            
            if (currentUser) {
                adminUsername.textContent = currentUser.username;
            }
        }
    </script>
</body>
</html>