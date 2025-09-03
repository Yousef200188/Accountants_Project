<?php
/**
 * Helper functions for the application
 * This file contains utility functions used across the system
 */

// Check if hashPassword function is not already declared
if (!function_exists('hashPassword')) {
    /**
     * Hash a password using PHP's password_hash function
     * @param string $password The plain text password
     * @return string The hashed password
     */
    function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}

// Check if verifyPassword function is not already declared
if (!function_exists('verifyPassword')) {
    /**
     * Verify a password against its hash
     * @param string $password The plain text password
     * @param string $hash The hashed password
     * @return bool True if password matches, false otherwise
     */
    function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}

// Check if sanitizeInput function is not already declared
if (!function_exists('sanitizeInput')) {
    /**
     * Sanitize user input
     * @param string $input The input to sanitize
     * @return string The sanitized input
     */
    function sanitizeInput($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

// Check if generateRandomString function is not already declared
if (!function_exists('generateRandomString')) {
    /**
     * Generate a random string
     * @param int $length The length of the string
     * @return string The random string
     */
    function generateRandomString($length = 10) {
        return bin2hex(random_bytes($length / 2));
    }
}
?>