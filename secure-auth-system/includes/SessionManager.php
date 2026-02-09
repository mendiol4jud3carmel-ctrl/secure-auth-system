<?php
/**
 * Session Manager
 * Secure session handling with CSRF protection and session fixation prevention
 */

class SessionManager {
    private static $instance = null;
    private $sessionStarted = false;
    
    // Session configuration
    const SESSION_LIFETIME = 3600; // 1 hour
    const SESSION_REGENERATE_INTERVAL = 300; // 5 minutes
    
    private function __construct() {
        $this->configureSession();
    }
    
    /**
     * Singleton pattern to ensure only one instance
     * @return SessionManager
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Configure secure session settings
     */
    private function configureSession() {
        if (!$this->sessionStarted) {
            // Secure session configuration
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.gc_maxlifetime', self::SESSION_LIFETIME);
            
            session_start();
            $this->sessionStarted = true;
            
            // Prevent session fixation
            if (!isset($_SESSION['initiated'])) {
                session_regenerate_id(true);
                $_SESSION['initiated'] = true;
                $_SESSION['created_at'] = time();
            }
            
            // Regenerate session ID periodically
            if (isset($_SESSION['last_regeneration'])) {
                if (time() - $_SESSION['last_regeneration'] > self::SESSION_REGENERATE_INTERVAL) {
                    session_regenerate_id(true);
                    $_SESSION['last_regeneration'] = time();
                }
            } else {
                $_SESSION['last_regeneration'] = time();
            }
            
            // Session timeout check
            if (isset($_SESSION['last_activity'])) {
                if (time() - $_SESSION['last_activity'] > self::SESSION_LIFETIME) {
                    $this->destroy();
                    return;
                }
            }
            $_SESSION['last_activity'] = time();
        }
    }
    
    /**
     * Set session variable
     * @param string $key
     * @param mixed $value
     */
    public function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    /**
     * Get session variable
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Check if session variable exists
     * @param string $key
     * @return bool
     */
    public function has($key) {
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove session variable
     * @param string $key
     */
    public function remove($key) {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    /**
     * Destroy session
     */
    public function destroy() {
        $_SESSION = array();
        
        // Delete session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        session_destroy();
        $this->sessionStarted = false;
    }
    
    /**
     * Generate CSRF token
     * @return string
     */
    public function generateCSRFToken() {
        if (!$this->has('csrf_token')) {
            $token = bin2hex(random_bytes(32));
            $this->set('csrf_token', $token);
        }
        return $this->get('csrf_token');
    }
    
    /**
     * Verify CSRF token
     * @param string $token
     * @return bool
     */
    public function verifyCSRFToken($token) {
        if (!$this->has('csrf_token')) {
            return false;
        }
        return hash_equals($this->get('csrf_token'), $token);
    }
    
    /**
     * Check if user is logged in
     * @return bool
     */
    public function isLoggedIn() {
        return $this->has('user_id') && $this->has('user_logged_in');
    }
    
    /**
     * Get logged in user ID
     * @return int|null
     */
    public function getUserId() {
        return $this->get('user_id');
    }
    
    /**
     * Login user
     * @param array $userData
     */
    public function loginUser($userData) {
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        $this->set('user_id', $userData['id']);
        $this->set('username', $userData['username']);
        $this->set('email', $userData['email']);
        $this->set('full_name', $userData['full_name']);
        $this->set('user_logged_in', true);
        $this->set('login_time', time());
    }
    
    /**
     * Logout user
     */
    public function logoutUser() {
        $this->destroy();
    }
}
?>
