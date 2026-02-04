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
    $comment_id = $_POST['comment_id'] ?? 0;
    
    if (!$comment_id) {
        echo json_encode(['success' => false, 'message' => 'ID commentaire manquant']);
        exit();
    }
    
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        // Vérifier les permissions
        $stmt = $conn->prepare("SELECT user_id FROM comments WHERE id = :id");
        $stmt->bindParam(':id', $comment_id);
        $stmt->execute();
        $comment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$comment) {
            echo json_encode(['success' => false, 'message' => 'Commentaire non trouvé']);
            exit();
        }
        
        // L'utilisateur peut supprimer son propre commentaire ou un admin peut supprimer n'importe quel commentaire
        if ($comment['user_id'] == $_SESSION['user_id'] || $functions->isAdmin()) {
            // Supprimer les réponses d'abord
            $stmt = $conn->prepare("DELETE FROM comments WHERE parent_id = :id");
            $stmt->bindParam(':id', $comment_id);
            $stmt->execute();
            
            // Supprimer le commentaire principal
            $stmt = $conn->prepare("DELETE FROM comments WHERE id = :id");
            $stmt->bindParam(':id', $comment_id);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Commentaire supprimé']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Permission refusée']);
        }
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
    }
}
?>