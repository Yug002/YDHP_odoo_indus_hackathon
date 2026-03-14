<?php

class WarehouseController {
    
    public function list() {
        $warehouse = new Warehouse();
        $data = $warehouse->readAll();
        Response::success($data);
    }

    public function create($data) {
        AuthMiddleware::requireRole('Inventory Manager');

        if (empty($data['name']) || empty($data['location'])) {
            Response::error('Missing required fields (name, location).');
        }

        $warehouse = new Warehouse();
        $id = $warehouse->create($data['name'], $data['location']);
        
        if ($id) {
            Response::success(['id' => $id], 'Warehouse created successfully', 201);
        } else {
            Response::error('Failed to create warehouse', 500);
        }
    }

    public function update($id, $data) {
        AuthMiddleware::requireRole('Inventory Manager');
        
        if (empty($data['name']) || empty($data['location'])) {
            Response::error('Missing required fields (name, location).');
        }

        $warehouse = new Warehouse();
        if ($warehouse->update($id, $data['name'], $data['location'])) {
            Response::success(null, 'Warehouse updated successfully');
        } else {
            Response::error('Update failed.');
        }
    }

    public function delete($id) {
        AuthMiddleware::requireRole('Inventory Manager');
        
        $warehouse = new Warehouse();
        if ($warehouse->delete($id)) {
            Response::success(null, 'Warehouse deleted successfully');
        } else {
            Response::error('Delete failed. Check associated records.', 400);
        }
    }
}
?>
