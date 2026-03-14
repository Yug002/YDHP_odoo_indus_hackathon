<?php

class Response {
    /**
     * Terminate the script and output standard JSON response.
     */
    public static function json($status, $message, $data = null, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        
        $response = [
            'status' => $status,
            'message' => $message,
            'data' => $data
        ];
        
        echo json_encode($response);
        exit();
    }
    
    public static function success($data = null, $message = 'Success', $code = 200) {
        self::json(true, $message, $data, $code);
    }
    
    public static function error($message = 'Error', $code = 400, $data = null) {
        self::json(false, $message, $data, $code);
    }
}
?>
