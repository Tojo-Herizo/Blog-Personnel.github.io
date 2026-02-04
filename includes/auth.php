<?php
require_once 'functions.php';

class Auth extends Functions {
    
    // Inscription d'un nouvel utilisateur
    public function register($username, $email, $password, $role = 'user', $profile_pic = null) {
        // Nettoyer les entrées
        $username = $this->sanitize($username);
        $email = $this->sanitize($email);
        $role = $this->sanitize($role);
        
        // Vérifier si l'utilisateur existe déjà
        $query = "SELECT id FROM users WHERE username = :username OR email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Nom d\'utilisateur ou email déjà utilisé.'];
        }
        
        // Hasher le mot de passe
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Préparer la requête d'insertion
        $query = "INSERT INTO users (username, email, password, role, profile_pic, created_at) 
                  VALUES (:username, :email, :password, :role, :profile_pic, NOW())";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':profile_pic', $profile_pic);
        
        if ($stmt->execute()) {
            $user_id = $this->conn->lastInsertId();
            
            // Connecter automatiquement l'utilisateur
            $this->login($email, $password);
            
            return [
                'success' => true,
                'message' => 'Inscription réussie!',
                'user_id' => $user_id
            ];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de l\'inscription.'];
        }
    }
    
    // Connexion de l'utilisateur
    public function login($email, $password) {
        $email = $this->sanitize($email);
        
        $query = "SELECT * FROM users WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Vérifier le mot de passe
            if (password_verify($password, $user['password'])) {
                // Démarrer la session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                
                // Mettre à jour la dernière connexion
                $this->updateLastLogin($user['id']);
                
                return [
                    'success' => true,
                    'message' => 'Connexion réussie!',
                    'user' => $user
                ];
            }
        }
        
        return ['success' => false, 'message' => 'Email ou mot de passe incorrect.'];
    }
    
    // Déconnexion
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Déconnexion réussie.'];
    }
    
    // Mettre à jour la dernière connexion
    private function updateLastLogin($user_id) {
        $query = "UPDATE users SET updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
    }
    
    // Vérifier les permissions
    public function checkPermission($required_role) {
        if (!$this->isLoggedIn()) {
            header("Location: ../index.php");
            exit();
        }
        
        if ($required_role == 'admin' && !$this->isAdmin()) {
            header("Location: ../user/dashboard.php");
            exit();
        }
    }
}
?>