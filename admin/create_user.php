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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['username'])) {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = "Tous les champs sont obligatoires.";
    } else {
        // Utiliser la fonction register de la classe Auth
        $auth = new Auth();
        $result = $auth->register($username, $email, $password, $role, null);
        
        if ($result['success']) {
            $success = "Utilisateur créé avec succès!";
            // Rediriger vers la liste des utilisateurs
            header("Location: users.php?success=" . urlencode($success));
            exit();
        } else {
            $error = $result['message'];
        }
    }
}

// Redirection si l'accès est direct
if (!isset($_POST['username'])) {
    header("Location: users.php");
    exit();
}
?>