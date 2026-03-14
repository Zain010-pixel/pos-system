<?php
require_once 'config/database.php';
require_once 'models/User.php';

class Auth {
    private $user;
    
    public function __construct() {
        $this->user = new User();
        session_start();
    }
    
    public function login($email, $password) {
        $user = $this->user->login($email, $password);
        
        if ($user) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            $_SESSION['logged_in'] = true;
            $_SESSION['last_activity'] = time();
            
            return true;
        }
        
        return false;
    }
    
    public function logout() {
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
        
        // Check for session timeout (30 minutes)
        if (time() - $_SESSION['last_activity'] > 1800) {
            $this->logout();
            header('Location: login.php?timeout=1');
            exit;
        }
        
        $_SESSION['last_activity'] = time();
    }
    
    public function requireAdmin() {
        if (!$this->isLoggedIn() || $_SESSION['user']['role'] !== 'admin') {
            header('Location: login.php?access_denied=1');
            exit;
        }
    }
    
    public function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }
    
    public function hasRole($role) {
        return $this->isLoggedIn() && $_SESSION['user']['role'] === $role;
    }
    
    public function regenerateSession() {
        session_regenerate_id(true);
    }
}
?>
