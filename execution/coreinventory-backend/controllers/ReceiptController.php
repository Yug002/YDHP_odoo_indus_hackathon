<?php

class ReceiptController {

    public function create($data) {
        if (empty($data['supplier_name']) || empty($data['warehouse_id']) || empty($data['items'])) {
            Response::error('supplier_name, warehouse_id, and items array are required.');
        }

        $receipt = new Receipt();
        $id = $receipt->create($data['supplier_name'], $data['warehouse_id']);
        
        if ($id) {
            $receipt->addItems($id, $data['items']);
            Response::success(['id' => $id], 'Receipt draft created successfully', 201);
        } else {
            Response::error('Failed to create receipt', 500);
        }
    }

    public function validate($id) {
        $db = (new Database())->getConnection();
        
        $receiptModel = new Receipt($db);
        $receipt = $receiptModel->getById($id);
        
        if (!$receipt) Response::error('Receipt not found', 404);
        if ($receipt['status'] === 'validated') Response::error('Already validated', 400);

        $items = $receiptModel->getItems($id);
        
        try {
            $db->beginTransaction();

            $stock = new Stock($db);
            $ledger = new StockLedger($db);

            foreach ($items as $item) {
                // Increase stock
                $stock->adjustStock($item['product_id'], $receipt['warehouse_id'], $item['quantity']);
                
                // Record Ledger
                $ledger->record(
                    $item['product_id'], 
                    $receipt['warehouse_id'], 
                    'receipt', 
                    $item['quantity'], 
                    'receipt', 
                    $id
                );
            }

            $receiptModel->updateStatus($id, 'validated');
            
            $db->commit();
            Response::success(null, 'Receipt validated and stock increased');
        } catch (Exception $e) {
            $db->rollBack();
            Response::error('Validation failed: ' . $e->getMessage(), 500);
        }
    }
}
?>
