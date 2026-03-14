<?php

class DeliveryController {

    public function create($data) {
        if (empty($data['customer_name']) || empty($data['warehouse_id']) || empty($data['items'])) {
            Response::error('customer_name, warehouse_id, and items array are required.');
        }

        $delivery = new Delivery();
        $id = $delivery->create($data['customer_name'], $data['warehouse_id']);
        
        if ($id) {
            $delivery->addItems($id, $data['items']);
            Response::success(['id' => $id], 'Delivery draft created successfully', 201);
        } else {
            Response::error('Failed to create delivery', 500);
        }
    }

    public function validate($id) {
        $db = (new Database())->getConnection();
        
        $deliveryModel = new Delivery($db);
        $delivery = $deliveryModel->getById($id);
        
        if (!$delivery) Response::error('Delivery not found', 404);
        if ($delivery['status'] === 'validated') Response::error('Already validated', 400);

        $items = $deliveryModel->getItems($id);
        
        try {
            $db->beginTransaction();

            $stock = new Stock($db);
            $ledger = new StockLedger($db);

            foreach ($items as $item) {
                // Check if enough stock exists before deducting
                $current_stock = $stock->getStock($item['product_id'], $delivery['warehouse_id']);
                if ($current_stock < $item['quantity']) {
                    throw new Exception("Insufficient stock for product ID " . $item['product_id']);
                }

                // Decrease stock
                $stock->adjustStock($item['product_id'], $delivery['warehouse_id'], -$item['quantity']);
                
                // Record Ledger (Negative quantity change)
                $ledger->record(
                    $item['product_id'], 
                    $delivery['warehouse_id'], 
                    'delivery', 
                    -$item['quantity'], 
                    'delivery', 
                    $id
                );
            }

            $deliveryModel->updateStatus($id, 'validated');
            
            $db->commit();
            Response::success(null, 'Delivery validated and stock decreased');
        } catch (Exception $e) {
            $db->rollBack();
            Response::error('Validation failed: ' . $e->getMessage(), 400);
        }
    }
}
?>
