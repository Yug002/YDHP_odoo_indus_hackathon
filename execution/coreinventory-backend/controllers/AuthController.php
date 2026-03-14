<?php

class AuthController {
    
    public function signup($data) {
        if (empty($data['name']) || empty($data['email']) || empty($data['password']) || empty($data['role'])) {
            Response::error('All fields (name, email, password, role) are required.');
        }

        $user = new User();
        if ($user->findByEmail($data['email'])) {
            Response::error('Email already in use.');
        }

        $id = $user->create($data['name'], $data['email'], $data['password'], $data['role']);
        if ($id) {
            Response::success(['id' => $id], 'User created successfully', 201);
        } else {
            Response::error('Failed to create user', 500);
        }
    }

    public function login($data) {
        if (empty($data['email']) || empty($data['password'])) {
            Response::error('Email and password are required.');
        }

        $user = new User();
        $user_data = $user->findByEmail($data['email']);

        if (!$user_data || !password_verify($data['password'], $user_data['password'])) {
            Response::error('Invalid credentials', 401);
        }

        $payload = [
            'sub' => $user_data['id'],
            'email' => $user_data['email'],
            'role' => $user_data['role'],
            'name' => $user_data['name'],
            'iat' => time(),
            'exp' => time() + (60 * 60 * 24) // 24 hours
        ];

        if (!class_exists('JWT')) require_once __DIR__ . '/../utils/JWT.php';
        
        $token = JWT::encode($payload, JWT_SECRET);
        
        Response::success([
            'access_token' => $token,
            'user' => [
                'id' => $user_data['id'],
                'name' => $user_data['name'],
                'email' => $user_data['email'],
                'role' => $user_data['role']
            ]
        ], 'Login successful');
    }

    public function forgotPassword($data) {
        if (empty($data['email'])) Response::error('Email required.');

        $user = new User();
        $user_data = $user->findByEmail($data['email']);
        
        if (!$user_data) Response::error('User not found.');

        $otp = OTPService::generateOTP();
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        
        $user->logOTP($data['email'], $otp, $expires);
        OTPService::sendOTP($data['email'], $otp);
        
        Response::success(null, 'OTP sent to email (simulated)');
    }

    public function resetPassword($data) {
        if (empty($data['email']) || empty($data['otp']) || empty($data['new_password'])) {
            Response::error('Email, OTP, and new_password required.');
        }

        $user = new User();
        if ($user->verifyOTP($data['email'], $data['otp'])) {
            $user->updatePassword($data['email'], $data['new_password']);
            Response::success(null, 'Password updated successfully');
        } else {
            Response::error('Invalid or expired OTP', 400);
        }
    }

    public function logout() {
        // Since JWT is stateless, logout is typically handled client-side by dropping the token.
        // We just return success.
        Response::success(null, 'Logged out successfully');
    }
}
?>
