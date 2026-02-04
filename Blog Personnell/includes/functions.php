<?php
session_start();
require_once 'config/database.php';

class Functions {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    // Vérifier si l'utilisateur est connecté
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // Vérifier si l'utilisateur est admin
    public function isAdmin() {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }
    
    // Obtenir les informations de l'utilisateur connecté
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) return null;
        
        $query = "SELECT * FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $_SESSION['user_id']);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Nettoyer les entrées
    public function sanitize($input) {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input);
        return $input;
    }
    
    // Générer un slug
    public function generateSlug($string) {
        $slug = strtolower($string);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug;
    }
    
    // Formater la date
    public function formatDate($date) {
        $timestamp = strtotime($date);
        return date('d/m/Y à H:i', $timestamp);
    }
    
    // Compter les éléments
    public function countItems($table, $condition = "") {
        $query = "SELECT COUNT(*) as total FROM $table";
        if (!empty($condition)) {
            $query .= " WHERE $condition";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['total'];
    }
    
    // Upload de fichier
    public function uploadFile($file, $type = 'media') {
        $target_dir = ($type == 'profile') ? "assets/uploads/profile/" : "assets/uploads/media/";
        
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $filename = uniqid() . '_' . basename($file["name"]);
        $target_file = $target_dir . $filename;
        $uploadOk = 1;
        $fileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Vérifier si le fichier est une image
        if ($type == 'profile') {
            $check = getimagesize($file["tmp_name"]);
            if ($check === false) {
                return ['success' => false, 'message' => 'Le fichier n\'est pas une image.'];
            }
        }
        
        // Vérifier la taille du fichier (5MB max)
        if ($file["size"] > 5000000) {
            return ['success' => false, 'message' => 'Le fichier est trop volumineux (max 5MB).'];
        }
        
        // Autoriser certains formats de fichiers
        $allowed_formats = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'mp4', 'avi', 'mov'];
        if (!in_array($fileType, $allowed_formats)) {
            return ['success' => false, 'message' => 'Format de fichier non autorisé.'];
        }
        
        // Essayer d'uploader le fichier
        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            return [
                'success' => true,
                'filename' => $filename,
                'filepath' => $target_file,
                'filetype' => $fileType,
                'filesize' => $file["size"]
            ];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de l\'upload.'];
        }
    }
}
?>