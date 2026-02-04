<?php
session_start();
require_once 'config/database.php';
require_once 'functions.php';

$functions = new Functions();

if (!$functions->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $post_id = $_POST['post_id'] ?? 0;
    $action = $_POST['action'] ?? 'like';
    
    if (!$post_id) {
        echo json_encode(['success' => false, 'message' => 'ID article manquant']);
        exit();
    }
    
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        if ($action == 'like') {
            // Vérifier si déjà liké
            $stmt = $conn->prepare("SELECT id FROM likes WHERE post_id = :post_id AND user_id = :user_id");
            $stmt->bindParam(':post_id', $post_id);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            
            if ($stmt->rowCount() == 0) {
                $stmt = $conn->prepare("INSERT INTO likes (post_id, user_id) VALUES (:post_id, :user_id)");
                $stmt->bindParam(':post_id', $post_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Article aimé']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Déjà aimé']);
            }
        } elseif ($action == 'unlike') {
            $stmt = $conn->prepare("DELETE FROM likes WHERE post_id = :post_id AND user_id = :user_id");
            $stmt->bindParam(':post_id', $post_id);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Like retiré']);
        }
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
    }
}
?>