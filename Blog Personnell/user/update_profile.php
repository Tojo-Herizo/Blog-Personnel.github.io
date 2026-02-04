<?php
require_once '../includes/auth.php';
require_once '../includes/upload.php';

$auth = new Auth();
$functions = new Functions();

// Vérifier la connexion
if (!$auth->isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

$user = $auth->getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $bio = $_POST['bio'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation basique
    if (empty($username) || empty($email) || empty($current_password)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } else {
        // Vérifier le mot de passe actuel
        try {
            $database = new Database();
            $conn = $database->getConnection();
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = :id");
            $stmt->bindParam(':id', $user['id']);
            $stmt->execute();
            $db_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!password_verify($current_password, $db_user['password'])) {
                $error = "Mot de passe actuel incorrect.";
            } else {
                // Vérifier si le nom d'utilisateur ou l'email existe déjà
                $stmt = $conn->prepare("SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id");
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':id', $user['id']);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $error = "Nom d'utilisateur ou email déjà utilisé.";
                } else {
                    // Upload de la nouvelle photo de profil
                    $profile_pic = $user['profile_pic'];
                    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == UPLOAD_ERR_OK) {
                        $upload_result = $functions->uploadFile($_FILES['profile_pic'], 'profile');
                        if ($upload_result['success']) {
                            // Supprimer l'ancienne photo si elle existe
                            if ($profile_pic && file_exists("../assets/uploads/profile/" . $profile_pic)) {
                                unlink("../assets/uploads/profile/" . $profile_pic);
                            }
                            $profile_pic = $upload_result['filename'];
                        } else {
                            $error = $upload_result['message'];
                        }
                    }
                    
                    if (!$error) {
                        // Préparer la requête de mise à jour
                        if (!empty($new_password)) {
                            if ($new_password !== $confirm_password) {
                                $error = "Les nouveaux mots de passe ne correspondent pas.";
                            } elseif (strlen($new_password) < 6) {
                                $error = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
                            } else {
                                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                                $query = "UPDATE users SET username = :username, email = :email, bio = :bio, 
                                         profile_pic = :profile_pic, password = :password, updated_at = NOW() 
                                         WHERE id = :id";
                            }
                        } else {
                            $query = "UPDATE users SET username = :username, email = :email, bio = :bio, 
                                     profile_pic = :profile_pic, updated_at = NOW() WHERE id = :id";
                        }
                        
                        $stmt = $conn->prepare($query);
                        $stmt->bindParam(':username', $username);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':bio', $bio);
                        $stmt->bindParam(':profile_pic', $profile_pic);
                        $stmt->bindParam(':id', $user['id']);
                        
                        if (!empty($new_password)) {
                            $stmt->bindParam(':password', $hashed_password);
                        }
                        
                        if ($stmt->execute()) {
                            // Mettre à jour les informations de session
                            $_SESSION['username'] = $username;
                            $_SESSION['email'] = $email;
                            
                            $success = "Profil mis à jour avec succès!";
                            // Recharger les informations utilisateur
                            $user = $auth->getCurrentUser();
                        } else {
                            $error = "Erreur lors de la mise à jour du profil.";
                        }
                    }
                }
            }
        } catch(PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

header("Location: dashboard.php?tab=user-profile" . ($error ? "&error=" . urlencode($error) : "") . ($success ? "&success=" . urlencode($success) : ""));
exit();
?>