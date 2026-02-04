<?php
// Configuration de déploiement

// Configuration de l'environnement
define('ENVIRONMENT', 'production'); // 'development' ou 'production'

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'blog_platform');
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');

// Configuration de l'application
define('APP_NAME', 'BlogSphere');
define('APP_URL', 'https://votre-domaine.com');
define('APP_TIMEZONE', 'Europe/Paris');

// Configuration des limites
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('MAX_UPLOAD_FILES', 20);
define('SESSION_LIFETIME', 24 * 60 * 60); // 24 heures

// Configuration de sécurité
define('ENABLE_HTTPS', true);
define('CSRF_PROTECTION', true);
define('XSS_PROTECTION', true);

// Configuration du cache
define('CACHE_ENABLED', true);
define('CACHE_LIFETIME', 3600); // 1 heure

// Configuration du mail
define('MAIL_HOST', 'smtp.votre-hebergeur.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'contact@votre-domaine.com');
define('MAIL_PASSWORD', 'votre_mot_de_passe');
define('MAIL_FROM', 'contact@votre-domaine.com');

// Configuration du débogage
if (ENVIRONMENT == 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('DEBUG_MODE', true);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    define('DEBUG_MODE', false);
}

// Fonction de chargement automatique des classes
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/../src/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Configuration de la session
session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => ENABLE_HTTPS,
    'httponly' => true,
    'samesite' => 'Strict'
]);

session_start();

// Configuration du fuseau horaire
date_default_timezone_set(APP_TIMEZONE);
?>