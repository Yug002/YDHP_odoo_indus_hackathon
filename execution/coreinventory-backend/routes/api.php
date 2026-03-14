<?php
// execution/coreinventory-backend/routes/api.php

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// For local testing, strip the base path if necessary.
// Depending on XAMPP/server config, you might need to adjust this strip logic.
// Basic assumption: prefix might be /coreinventory-backend/
$base_path = '/coreinventory-backend';
if (strpos($uri, $base_path) === 0) {
    $uri = substr($uri, strlen($base_path));
}

// Ensure $uri starts with a slash
if ($uri === '') $uri = '/';

// Decode JSON input
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// Helper function to match paths with parameters
function matchPath($route, $uri, &$matches) {
    $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $route);
    $pattern = "@^" . $pattern . "$@D";
    return preg_match($pattern, $uri, $matches);
}

// Router Logic
try {
    // ----------------------------------------------------
    // Public Routes (No Auth Needed)
    // ----------------------------------------------------
    if ($uri === '/auth/signup' && $method === 'POST') {
        (new AuthController())->signup($input);
    } 
    elseif ($uri === '/auth/login' && $method === 'POST') {
        (new AuthController())->login($input);
    } 
    elseif ($uri === '/auth/forgot-password' && $method === 'POST') {
        (new AuthController())->forgotPassword($input);
    } 
    elseif ($uri === '/auth/reset-password' && $method === 'POST') {
        (new AuthController())->resetPassword($input);
    }
    else {
        // ----------------------------------------------------
        // Protected Routes (Require Token)
        // ----------------------------------------------------
        $user = AuthMiddleware::authenticate();

        if ($uri === '/auth/logout' && $method === 'POST') {
            (new AuthController())->logout();
        } 
        
        // Products
        elseif ($uri === '/products' && $method === 'GET') {
            (new ProductController())->list();
        }
        elseif ($uri === '/products' && $method === 'POST') {
            (new ProductController())->create($input);
        }
        elseif (matchPath('/products/{id}', $uri, $matches) && $method === 'PUT') {
            (new ProductController())->update($matches[1], $input);
        }
        elseif (matchPath('/products/{id}', $uri, $matches) && $method === 'DELETE') {
            (new ProductController())->delete($matches[1]);
        }
        elseif (matchPath('/products/search/{sku}', $uri, $matches) && $method === 'GET') {
            (new ProductController())->search($matches[1]);
        }
        elseif (matchPath('/products/{id}/stock', $uri, $matches) && $method === 'GET') {
            (new ProductController())->stock($matches[1]);
        }
        
        // Warehouses
        elseif ($uri === '/warehouses' && $method === 'GET') {
            (new WarehouseController())->list();
        }
        elseif ($uri === '/warehouses' && $method === 'POST') {
            (new WarehouseController())->create($input);
        }
        elseif (matchPath('/warehouses/{id}', $uri, $matches) && $method === 'PUT') {
            (new WarehouseController())->update($matches[1], $input);
        }
        elseif (matchPath('/warehouses/{id}', $uri, $matches) && $method === 'DELETE') {
            (new WarehouseController())->delete($matches[1]);
        }

        // Receipts (Incoming)
        elseif ($uri === '/receipts' && $method === 'POST') {
            (new ReceiptController())->create($input);
        }
        elseif (matchPath('/receipts/{id}/validate', $uri, $matches) && $method === 'POST') {
            (new ReceiptController())->validate($matches[1]);
        }

        // Deliveries (Outgoing)
        elseif ($uri === '/deliveries' && $method === 'POST') {
            (new DeliveryController())->create($input);
        }
        elseif (matchPath('/deliveries/{id}/validate', $uri, $matches) && $method === 'POST') {
            (new DeliveryController())->validate($matches[1]);
        }

        // Transfers
        elseif ($uri === '/transfers' && $method === 'POST') {
            (new TransferController())->create($input);
        }
        elseif (matchPath('/transfers/{id}/validate', $uri, $matches) && $method === 'POST') {
            (new TransferController())->validate($matches[1]);
        }

        // Adjustments
        elseif ($uri === '/adjustments' && $method === 'POST') {
            (new AdjustmentController())->create($input);
        }
        elseif (matchPath('/adjustments/{id}/validate', $uri, $matches) && $method === 'POST') {
            (new AdjustmentController())->validate($matches[1]);
        }

        // Dashboard
        elseif ($uri === '/dashboard' && $method === 'GET') {
            $filters = $_GET; // Handle query string
            (new DashboardController())->getStats($filters);
        }

        else {
            Response::error('Endpoint not found', 404);
        }
    }
} catch (Exception $e) {
    Response::error($e->getMessage(), 500);
}
?>
