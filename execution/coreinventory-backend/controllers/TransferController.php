<?php

class TransferController {

    public function create($data) {
        if (empty($data['from_warehouse']) || empty($data['to_warehouse']) || empty($data['items'])) {
            Response::error('from_warehouse, to_warehouse, and items array are required.');
        }
        
        if ($data['from_warehouse'] === $data['to_warehouse']) {
            Response::error('Source and destination cannot be the same');
        }

        $transfer = new Transfer();
        $id = $transfer->create($data['from_warehouse'], $data['to_warehouse']);
        
        if ($id) {
            $transfer->addItems($id, $data['items']);
            Response::success(['id' => $id], 'Transfer draft created successfully', 201);
        } else {
            Response::error('Failed to create transfer', 500);
        }
    }

    public function validate($id) {
        $db = (new Database())->getConnection();
        
        $transferModel = new Transfer($db);
        $transfer = $transferModel->getById($id);
        
        if (!$transfer) Response::error('Transfer not found', 404);
        if ($transfer['status'] === 'validated') Response::error('Already validated', 400);

        $items = $transferModel->getItems($id);
        
        try {
            $db->beginTransaction();

            $stock = new Stock($db);
            $ledger = new StockLedger($db);

            foreach ($items as $item) {
                // Check stock at source
                $current_stock = $stock->getStock($item['product_id'], $transfer['from_warehouse']);
                if ($current_stock < $item['quantity']) {
                    throw new Exception("Insufficient stock at source for product ID " . $item['product_id']);
                }

                // Deduct source
                $stock->adjustStock($item['product_id'], $transfer['from_warehouse'], -$item['quantity']);
                $ledger->record(
                    $item['product_id'], 
                    $transfer['from_warehouse'], 
                    'transfer_out', 
                    -$item['quantity'], 
                    'transfer', 
                    $id
                );

                // Add destination
                $stock->adjustStock($item['product_id'], $transfer['to_warehouse'], $item['quantity']);
                $ledger->record(
                    $item['product_id'], 
                    $transfer['to_warehouse'], 
                    'transfer_in', 
                    $item['quantity'], 
                    'transfer', 
                    $id
                );
            }

            $transferModel->updateStatus($id, 'validated');
            
            $db->commit();
            Response::success(null, 'Transfer validated and stock moved');
        } catch (Exception $e) {
            $db->rollBack();
            Response::error('Validation failed: ' . $e->getMessage(), 400);
        }
    }
}
?>
