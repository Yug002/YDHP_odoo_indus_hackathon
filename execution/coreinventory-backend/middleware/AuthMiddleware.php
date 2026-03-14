<?php

class AuthMiddleware {
    /**
     * Authenticate the JWT token from headers.
     * Returns the user payload if valid, otherwise throws an exception or calls Response::error().
     */
    public static function authenticate() {
        $headers = function_exists('apache_request_headers') ? apache_request_headers() : $_SERVER;
        
        $authHeader = null;
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        } elseif (isset($headers['authorization'])) {
            $authHeader = $headers['authorization'];
        } elseif (isset($headers['HTTP_AUTHORIZATION'])) {
            $authHeader = $headers['HTTP_AUTHORIZATION'];
        }

        if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            Response::error('Unauthorized (Token not found)', 401);
        }

        $token = $matches[1];

        // Decode using our standalone JWT class
        if (!class_exists('JWT')) {
            require_once __DIR__ . '/../utils/JWT.php';
        }

        $payload = JWT::decode($token, JWT_SECRET);

        if (!$payload) {
            Response::error('Unauthorized (Invalid Signature or Token)', 401);
        }

        if (isset($payload['exp']) && $payload['exp'] < time()) {
            Response::error('Unauthorized (Token Expired)', 401);
        }

        return $payload;
    }

    /**
     * Optional method for enforcing strict role policies.
     */
    public static function requireRole($role) {
        $user = self::authenticate();
        if ($user['role'] !== $role) {
            Response::error("Forbidden. Action requires role: $role", 403);
        }
        return $user;
    }
}
?>
