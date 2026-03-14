<?php

class ProductController {
    
    public function list() {
        $product = new Product();
        $data = $product->readAll();
        Response::success($data);
    }

    public function create($data) {
        AuthMiddleware::requireRole('Inventory Manager'); // Only managers can create products

        if (empty($data['name']) || empty($data['sku']) || empty($data['category_id']) || empty($data['unit_of_measure'])) {
            Response::error('Missing required product fields (name, sku, category_id, unit_of_measure).');
        }

        $product = new Product();
        
        // Ensure SKU uniqueness
        if (!empty($product->findBySKU($data['sku']))) {
            Response::error('Product SKU already exists.');
        }

        $reorder = $data['reorder_level'] ?? 0;
        
        $id = $product->create($data['name'], $data['sku'], $data['category_id'], $data['unit_of_measure'], $reorder);
        if ($id) {
            Response::success(['id' => $id], 'Product created successfully', 201);
        } else {
            Response::error('Failed to create product', 500);
        }
    }

    public function update($id, $data) {
        AuthMiddleware::requireRole('Inventory Manager');
        
        $product = new Product();
        $existing = false;
        // Verify existence - mock simplistic check via dummy lookup if needed. 
        // Real logic usually relies on PDO update rows count.
        
        if ($product->update($id, $data['name'], $data['sku'], $data['category_id'], $data['unit_of_measure'], $data['reorder_level'] ?? 0)) {
            Response::success(null, 'Product updated successfully');
        } else {
            Response::error('Update failed. Product may not exist.');
        }
    }

    public function delete($id) {
        AuthMiddleware::requireRole('Inventory Manager');
        
        $product = new Product();
        if ($product->delete($id)) {
            Response::success(null, 'Product deleted successfully');
        } else {
            Response::error('Delete failed. Product may have associated records (FKs).');
        }
    }

    public function search($sku) {
        $product = new Product();
        $data = $product->findBySKU($sku);
        Response::success($data);
    }

    public function stock($id) {
        $stock = new Stock();
        $data = $stock->getStockByProduct($id);
        Response::success($data);
    }
}
?>
