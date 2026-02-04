<?php
require_once 'functions.php';

class UserManager extends Functions {
    
    // Récupérer tous les utilisateurs
    public function getAllUsers($limit = 50, $offset = 0) {
        $query = "SELECT id, username, email, role, profile_pic, bio, created_at, updated_at 
                  FROM users 
                  ORDER BY created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Rechercher des utilisateurs
    public function searchUsers($keyword, $limit = 20, $offset = 0) {
        $keyword = "%$keyword%";
        
        $query = "SELECT id, username, email, role, profile_pic, bio, created_at 
                  FROM users 
                  WHERE username LIKE :keyword OR email LIKE :keyword 
                  ORDER BY created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':keyword', $keyword);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Mettre à jour le rôle d'un utilisateur
    public function updateUserRole($user_id, $new_role) {
        if (!$this->isAdmin()) {
            return ['success' => false, 'message' => 'Permission refusée.'];
        }
        
        $query = "UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':role', $new_role);
        $stmt->bindParam(':id', $user_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Rôle mis à jour avec succès.'];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de la mise à jour.'];
        }
    }
    
    // Supprimer un utilisateur
    public function deleteUser($user_id) {
        if (!$this->isAdmin()) {
            return ['success' => false, 'message' => 'Permission refusée.'];
        }
        
        // Ne pas permettre la suppression de l'utilisateur actuel
        if ($user_id == $_SESSION['user_id']) {
            return ['success' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte.'];
        }
        
        $query = "DELETE FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Utilisateur supprimé avec succès.'];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de la suppression.'];
        }
    }
    
    // Obtenir les statistiques des utilisateurs
    public function getUserStats($user_id = null) {
        $stats = [];
        
        // Total des utilisateurs
        $query = "SELECT COUNT(*) as total FROM users";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_users'] = $result['total'];
        
        // Utilisateurs par rôle
        $query = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['by_role'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Nouveaux utilisateurs ce mois-ci
        $query = "SELECT COUNT(*) as count FROM users 
                  WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
                  AND YEAR(created_at) = YEAR(CURRENT_DATE())";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['new_this_month'] = $result['count'];
        
        return $stats;
    }
    
    // Obtenir les activités récentes
    public function getRecentActivity($limit = 10) {
        $activities = [];
        
        // Articles récents
        $query = "SELECT p.title, u.username, p.created_at, 'post' as type 
                  FROM posts p 
                  JOIN users u ON p.user_id = u.id 
                  ORDER BY p.created_at DESC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $activities['posts'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Commentaires récents
        $query = "SELECT c.content, u.username, p.title as post_title, c.created_at, 'comment' as type 
                  FROM comments c 
                  JOIN users u ON c.user_id = u.id 
                  JOIN posts p ON c.post_id = p.id 
                  ORDER BY c.created_at DESC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $activities['comments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $activities;
    }
}
?>