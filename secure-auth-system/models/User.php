<?php
/**
 * User Model
 * Handles all user-related operations with security measures
 */

require_once __DIR__ . '/../config/database.php';

class User {
    private $conn;
    private $table_name = "users";
    
    // User properties
    public $id;
    public $username;
    public $email;
    public $password;
    public $full_name;
    public $created_at;
    public $last_login;
    public $login_attempts;
    public $account_locked_until;
    
    // Security constants
    const MAX_LOGIN_ATTEMPTS = 5;
    const LOCKOUT_TIME = 900; // 15 minutes in seconds
    const PASSWORD_MIN_LENGTH = 8;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Register new user with validation and security checks
     * @return array
     */
    public function register() {
        // Validate input
        $validation = $this->validateRegistration();
        if (!$validation['success']) {
            return $validation;
        }
        
        // Check if username or email already exists
        if ($this->userExists()) {
            return [
                'success' => false,
                'message' => 'Username or email already exists'
            ];
        }
        
        // Hash password using bcrypt
        $hashed_password = password_hash($this->password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        $query = "INSERT INTO " . $this->table_name . "
                  (username, email, password, full_name, created_at)
                  VALUES (:username, :email, :password, :full_name, NOW())";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize and bind parameters
        $stmt->bindParam(':username', htmlspecialchars(strip_tags($this->username)));
        $stmt->bindParam(':email', htmlspecialchars(strip_tags($this->email)));
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':full_name', htmlspecialchars(strip_tags($this->full_name)));
        
        try {
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                $this->logSecurityEvent('registration', 'User registered successfully');
                
                return [
                    'success' => true,
                    'message' => 'Registration successful',
                    'user_id' => $this->id
                ];
            }
        } catch (PDOException $e) {
            error_log("Registration Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Registration failed. Please try again.'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Unable to register user'
        ];
    }
    
    /**
     * Login user with brute force protection
     * @return array
     */
    public function login() {
        // Check if account is locked
        if ($this->isAccountLocked()) {
            return [
                'success' => false,
                'message' => 'Account temporarily locked. Please try again later.',
                'locked' => true
            ];
        }
        
        // Get user by username or email
        $query = "SELECT id, username, email, password, full_name, login_attempts, account_locked_until
                  FROM " . $this->table_name . "
                  WHERE username = :username OR email = :username
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $this->username);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            
            // Verify password
            if (password_verify($this->password, $row['password'])) {
                // Successful login
                $this->id = $row['id'];
                $this->username = $row['username'];
                $this->email = $row['email'];
                $this->full_name = $row['full_name'];
                
                // Reset login attempts and update last login
                $this->resetLoginAttempts();
                $this->updateLastLogin();
                $this->logSecurityEvent('login', 'Successful login');
                
                return [
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => [
                        'id' => $this->id,
                        'username' => $this->username,
                        'email' => $this->email,
                        'full_name' => $this->full_name
                    ]
                ];
            } else {
                // Failed login - increment attempts
                $this->incrementLoginAttempts($row['id']);
                $this->logSecurityEvent('login_failed', 'Invalid password attempt', $row['id']);
                
                return [
                    'success' => false,
                    'message' => 'Invalid credentials'
                ];
            }
        }
        
        $this->logSecurityEvent('login_failed', 'User not found');
        return [
            'success' => false,
            'message' => 'Invalid credentials'
        ];
    }
    
    /**
     * Validate registration data
     * @return array
     */
    private function validateRegistration() {
        $errors = [];
        
        // Username validation
        if (empty($this->username) || strlen($this->username) < 3) {
            $errors[] = 'Username must be at least 3 characters';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $this->username)) {
            $errors[] = 'Username can only contain letters, numbers, and underscores';
        }
        
        // Email validation
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }
        
        // Password validation
        if (strlen($this->password) < self::PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . self::PASSWORD_MIN_LENGTH . ' characters';
        }
        if (!preg_match('/[A-Z]/', $this->password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }
        if (!preg_match('/[a-z]/', $this->password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        }
        if (!preg_match('/[0-9]/', $this->password)) {
            $errors[] = 'Password must contain at least one number';
        }
        if (!preg_match('/[^a-zA-Z0-9]/', $this->password)) {
            $errors[] = 'Password must contain at least one special character';
        }
        
        // Full name validation
        if (empty($this->full_name) || strlen($this->full_name) < 2) {
            $errors[] = 'Full name is required';
        }
        
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode('. ', $errors)
            ];
        }
        
        return ['success' => true];
    }
    
    /**
     * Check if username or email already exists
     * @return bool
     */
    private function userExists() {
        $query = "SELECT id FROM " . $this->table_name . "
                  WHERE username = :username OR email = :email
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':email', $this->email);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Check if account is locked due to failed login attempts
     * @return bool
     */
    private function isAccountLocked() {
        $query = "SELECT account_locked_until FROM " . $this->table_name . "
                  WHERE (username = :username OR email = :username)
                  AND account_locked_until > NOW()
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $this->username);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Increment login attempts and lock account if threshold exceeded
     * @param int $user_id
     */
    private function incrementLoginAttempts($user_id) {
        $query = "UPDATE " . $this->table_name . "
                  SET login_attempts = login_attempts + 1,
                      account_locked_until = CASE
                          WHEN login_attempts + 1 >= :max_attempts
                          THEN DATE_ADD(NOW(), INTERVAL :lockout_time SECOND)
                          ELSE account_locked_until
                      END
                  WHERE id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':max_attempts', self::MAX_LOGIN_ATTEMPTS);
        $stmt->bindParam(':lockout_time', self::LOCKOUT_TIME);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
    }
    
    /**
     * Reset login attempts after successful login
     */
    private function resetLoginAttempts() {
        $query = "UPDATE " . $this->table_name . "
                  SET login_attempts = 0,
                      account_locked_until = NULL
                  WHERE id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->id);
        $stmt->execute();
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin() {
        $query = "UPDATE " . $this->table_name . "
                  SET last_login = NOW()
                  WHERE id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->id);
        $stmt->execute();
    }
    
    /**
     * Get user by ID
     * @return array|null
     */
    public function getUserById($user_id) {
        $query = "SELECT id, username, email, full_name, created_at, last_login
                  FROM " . $this->table_name . "
                  WHERE id = :user_id
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return $stmt->fetch();
        }
        
        return null;
    }
    
    /**
     * Log security events for auditing
     * @param string $event_type
     * @param string $description
     * @param int|null $user_id
     */
    private function logSecurityEvent($event_type, $description, $user_id = null) {
        $query = "INSERT INTO security_logs 
                  (user_id, event_type, description, ip_address, user_agent, created_at)
                  VALUES (:user_id, :event_type, :description, :ip_address, :user_agent, NOW())";
        
        $stmt = $this->conn->prepare($query);
        
        $uid = $user_id ?? $this->id;
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $stmt->bindParam(':user_id', $uid);
        $stmt->bindParam(':event_type', $event_type);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':ip_address', $ip);
        $stmt->bindParam(':user_agent', $ua);
        
        try {
            $stmt->execute();
        } catch (PDOException $e) {
            error_log("Security Log Error: " . $e->getMessage());
        }
    }
    
    /**
     * Get security logs for a user
     * @param int $user_id
     * @param int $limit
     * @return array
     */
    public function getSecurityLogs($user_id, $limit = 20) {
        $query = "SELECT event_type, description, ip_address, user_agent, created_at
                  FROM security_logs
                  WHERE user_id = :user_id
                  ORDER BY created_at DESC
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
}
?>
