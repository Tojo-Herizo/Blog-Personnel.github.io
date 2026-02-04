<?php
require_once 'functions.php';

class PostManager extends Functions {
    
    // Créer un nouvel article
    public function createPost($user_id, $title, $content, $status = 'draft', $featured_image = null, $categories = []) {
        $title = $this->sanitize($title);
        $content = $this->sanitize($content);
        $slug = $this->generateSlug($title) . '-' . uniqid();
        
        $query = "INSERT INTO posts (user_id, title, content, slug, status, featured_image, created_at) 
                  VALUES (:user_id, :title, :content, :slug, :status, :featured_image, NOW())";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':content', $content);
        $stmt->bindParam(':slug', $slug);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':featured_image', $featured_image);
        
        if ($stmt->execute()) {
            $post_id = $this->conn->lastInsertId();
            
            // Ajouter les catégories
            if (!empty($categories)) {
                $this->addPostCategories($post_id, $categories);
            }
            
            return [
                'success' => true,
                'message' => 'Article créé avec succès!',
                'post_id' => $post_id,
                'slug' => $slug
            ];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de la création de l\'article.'];
        }
    }
    
    // Ajouter des catégories à un article
    private function addPostCategories($post_id, $categories) {
        foreach ($categories as $category_id) {
            $query = "INSERT INTO post_categories (post_id, category_id) VALUES (:post_id, :category_id)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':post_id', $post_id);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->execute();
        }
    }
    
    // Mettre à jour un article
    public function updatePost($post_id, $user_id, $title, $content, $status, $featured_image = null, $categories = []) {
        // Vérifier les permissions
        if (!$this->canEditPost($post_id, $user_id)) {
            return ['success' => false, 'message' => 'Permission refusée.'];
        }
        
        $title = $this->sanitize($title);
        $content = $this->sanitize($content);
        
        $query = "UPDATE posts SET title = :title, content = :content, status = :status, 
                  featured_image = :featured_image, updated_at = NOW() 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':content', $content);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':featured_image', $featured_image);
        $stmt->bindParam(':id', $post_id);
        
        if ($stmt->execute()) {
            // Mettre à jour les catégories
            $this->updatePostCategories($post_id, $categories);
            
            return ['success' => true, 'message' => 'Article mis à jour avec succès!'];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de la mise à jour.'];
        }
    }
    
    // Mettre à jour les catégories d'un article
    private function updatePostCategories($post_id, $categories) {
        // Supprimer les anciennes catégories
        $query = "DELETE FROM post_categories WHERE post_id = :post_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':post_id', $post_id);
        $stmt->execute();
        
        // Ajouter les nouvelles catégories
        $this->addPostCategories($post_id, $categories);
    }
    
    // Supprimer un article
    public function deletePost($post_id, $user_id = null) {
        // Vérifier les permissions
        if (!$this->canDeletePost($post_id, $user_id)) {
            return ['success' => false, 'message' => 'Permission refusée.'];
        }
        
        $query = "DELETE FROM posts WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $post_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Article supprimé avec succès.'];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de la suppression.'];
        }
    }
    
    // Vérifier si l'utilisateur peut éditer l'article
    private function canEditPost($post_id, $user_id) {
        if ($this->isAdmin()) return true;
        
        $query = "SELECT user_id FROM posts WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $post_id);
        $stmt->execute();
        
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        return $post && $post['user_id'] == $user_id;
    }
    
    // Vérifier si l'utilisateur peut supprimer l'article
    private function canDeletePost($post_id, $user_id) {
        return $this->canEditPost($post_id, $user_id);
    }
    
    // Récupérer les articles d'un utilisateur
    public function getUserPosts($user_id, $limit = 10, $offset = 0, $status = null) {
        $query = "SELECT * FROM posts WHERE user_id = :user_id";
        
        if ($status) {
            $query .= " AND status = :status";
        }
        
        $query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Récupérer tous les articles (admin)
    public function getAllPosts($limit = 20, $offset = 0, $status = null) {
        $query = "SELECT p.*, u.username 
                  FROM posts p 
                  JOIN users u ON p.user_id = u.id";
        
        if ($status) {
            $query .= " WHERE p.status = :status";
        }
        
        $query .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Récupérer un article par son slug
    public function getPostBySlug($slug) {
        $query = "SELECT p.*, u.username, u.profile_pic 
                  FROM posts p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE p.slug = :slug AND p.status = 'published'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':slug', $slug);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Incrémenter les vues d'un article
    public function incrementViews($post_id) {
        $query = "UPDATE posts SET views = views + 1 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $post_id);
        $stmt->execute();
    }
    
    // Récupérer les articles populaires
    public function getPopularPosts($limit = 5) {
        $query = "SELECT p.*, u.username 
                  FROM posts p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE p.status = 'published' 
                  ORDER BY p.views DESC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Rechercher des articles
    public function searchPosts($keyword, $limit = 20, $offset = 0) {
        $keyword = "%$keyword%";
        
        $query = "SELECT p.*, u.username 
                  FROM posts p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE p.status = 'published' 
                  AND (p.title LIKE :keyword OR p.content LIKE :keyword) 
                  ORDER BY p.created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':keyword', $keyword);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>