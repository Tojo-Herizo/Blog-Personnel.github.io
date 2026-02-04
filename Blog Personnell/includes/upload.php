<?php
require_once 'functions.php';

class MediaManager extends Functions {
    
    // Ajouter un média
    public function addMedia($user_id, $file, $title = '', $description = '', $category = '') {
        $upload_result = $this->uploadFile($file, 'media');
        
        if (!$upload_result['success']) {
            return $upload_result;
        }
        
        $query = "INSERT INTO media (user_id, filename, filepath, filetype, filesize, title, description, category, uploaded_at) 
                  VALUES (:user_id, :filename, :filepath, :filetype, :filesize, :title, :description, :category, NOW())";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':filename', $upload_result['filename']);
        $stmt->bindParam(':filepath', $upload_result['filepath']);
        $stmt->bindParam(':filetype', $upload_result['filetype']);
        $stmt->bindParam(':filesize', $upload_result['filesize']);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':category', $category);
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'Média uploadé avec succès!',
                'media_id' => $this->conn->lastInsertId()
            ];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de l\'enregistrement en base.'];
        }
    }
    
    // Récupérer les médias d'un utilisateur
    public function getUserMedia($user_id, $limit = 20, $offset = 0) {
        $query = "SELECT * FROM media WHERE user_id = :user_id 
                  ORDER BY uploaded_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Récupérer tous les médias (admin)
    public function getAllMedia($limit = 50, $offset = 0) {
        $query = "SELECT m.*, u.username 
                  FROM media m 
                  JOIN users u ON m.user_id = u.id 
                  ORDER BY uploaded_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Supprimer un média
    public function deleteMedia($media_id, $user_id = null) {
        // Récupérer le média
        $query = "SELECT * FROM media WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $media_id);
        $stmt->execute();
        $media = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$media) {
            return ['success' => false, 'message' => 'Média non trouvé.'];
        }
        
        // Vérifier les permissions
        if ($user_id && $media['user_id'] != $user_id && !$this->isAdmin()) {
            return ['success' => false, 'message' => 'Permission refusée.'];
        }
        
        // Supprimer le fichier physique
        if (file_exists($media['filepath'])) {
            unlink($media['filepath']);
        }
        
        // Supprimer de la base de données
        $query = "DELETE FROM media WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $media_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Média supprimé avec succès.'];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de la suppression.'];
        }
    }
    
    // Obtenir les statistiques des médias
    public function getMediaStats($user_id = null) {
        $stats = [];
        
        // Total des médias
        if ($user_id) {
            $query = "SELECT COUNT(*) as total, SUM(filesize) as total_size 
                      FROM media WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
        } else {
            $query = "SELECT COUNT(*) as total, SUM(filesize) as total_size FROM media";
            $stmt = $this->conn->prepare($query);
        }
        
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stats['total_media'] = $result['total'] ?? 0;
        $stats['total_size'] = $this->formatFileSize($result['total_size'] ?? 0);
        
        // Médias par type
        if ($user_id) {
            $query = "SELECT filetype, COUNT(*) as count 
                      FROM media 
                      WHERE user_id = :user_id 
                      GROUP BY filetype";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
        } else {
            $query = "SELECT filetype, COUNT(*) as count 
                      FROM media 
                      GROUP BY filetype";
            $stmt = $this->conn->prepare($query);
        }
        
        $stmt->execute();
        $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    }
    
    // Formater la taille des fichiers
    private function formatFileSize($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
?>