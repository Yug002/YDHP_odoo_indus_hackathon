<?php

class AdjustmentController {

    public function create($data) {
        if (empty($data['product_id']) || empty($data['warehouse_id']) || !isset($data['counted_quantity']) || empty($data['reason'])) {
            Response::error('product_id, warehouse_id, counted_quantity, and reason are required.');
        }

        $stock = new Stock();
        $system_qty = $stock->getStock($data['product_id'], $data['warehouse_id']);

        $adjustment = new Adjustment();
        $id = $adjustment->create($data['product_id'], $data['warehouse_id'], $system_qty, $data['counted_quantity'], $data['reason']);
        
        if ($id) {
            Response::success(['id' => $id], 'Adjustment drafted successfully', 201);
        } else {
            Response::error('Failed to create adjustment', 500);
        }
    }

    public function validate($id) {
        $db = (new Database())->getConnection();
        
        $adjModel = new Adjustment($db);
        $adjustment = $adjModel->getById($id);
        
        if (!$adjustment) Response::error('Adjustment not found', 404);
        if ($adjustment['status'] === 'validated') Response::error('Already validated', 400);

        try {
            $db->beginTransaction();

            $stock = new Stock($db);
            $ledger = new StockLedger($db);

            $diff = $adjustment['difference'];

            if ($diff != 0) {
                // Adjust stock by the difference
                $stock->adjustStock($adjustment['product_id'], $adjustment['warehouse_id'], $diff);
                
                // Record Ledger
                $ledger->record(
                    $adjustment['product_id'], 
                    $adjustment['warehouse_id'], 
                    'adjustment', 
                    $diff, 
                    'adjustment', 
                    $id
                );
            }

            $adjModel->updateStatus($id, 'validated');
            
            $db->commit();
            Response::success(null, 'Adjustment validated and stock updated');
        } catch (Exception $e) {
            $db->rollBack();
            Response::error('Validation failed: ' . $e->getMessage(), 500);
        }
    }
}
?>
