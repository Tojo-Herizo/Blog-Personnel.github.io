<?php
require_once '../includes/auth.php';
require_once '../includes/posts.php';

$auth = new Auth();
$postManager = new PostManager();

// Vérifier la connexion
if (!$auth->isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

$user = $auth->getCurrentUser();
$post_id = $_GET['id'] ?? 0;

if (!$post_id) {
    header("Location: dashboard.php");
    exit();
}

// Vérifier que l'article appartient à l'utilisateur
try {
    $database = new Database();
    $conn = $database->getConnection();
    $stmt = $conn->prepare("SELECT id FROM posts WHERE id = :id AND user_id = :user_id");
    $stmt->bindParam(':id', $post_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        header("Location: dashboard.php");
        exit();
    }
} catch(PDOException $e) {
    die("Erreur: " . $e->getMessage());
}

// Supprimer l'article
$result = $postManager->deletePost($post_id, $user['id']);

if ($result['success']) {
    $_SESSION['success_message'] = $result['message'];
} else {
    $_SESSION['error_message'] = $result['message'];
}

header("Location: dashboard.php");
exit();
?>