<?php

class DashboardController {

    public function getStats($filters) {
        $db = (new Database())->getConnection();

        // Optional parameters
        $warehouse_id = $filters['warehouse_id'] ?? null;
        $category_id = $filters['category_id'] ?? null;
        $status = $filters['status'] ?? 'draft'; 

        // 1. Total Products
        $qProducts = "SELECT COUNT(*) as total FROM products";
        if ($category_id) $qProducts .= " WHERE category_id = " . intval($category_id);
        $resProducts = $db->query($qProducts)->fetch();

        // 2. Low Stock Products
        $qLowStock = "SELECT p.* FROM products p WHERE p.stock_quantity < p.reorder_level";
        if ($category_id) {
            $qLowStock .= " AND p.category_id = " . intval($category_id);
        }
        $resLowStock = $db->query($qLowStock)->fetchAll();

        // 3. Pending Receipts
        $qReceipts = "SELECT COUNT(*) as total FROM receipts WHERE status = :status";
        if ($warehouse_id) $qReceipts .= " AND warehouse_id = " . intval($warehouse_id);
        $stmtR = $db->prepare($qReceipts);
        $stmtR->execute([':status' => $status]);
        $resReceipts = $stmtR->fetch();

        // 4. Pending Deliveries
        $qDeliv = "SELECT COUNT(*) as total FROM deliveries WHERE status = :status";
        if ($warehouse_id) $qDeliv .= " AND warehouse_id = " . intval($warehouse_id);
        $stmtD = $db->prepare($qDeliv);
        $stmtD->execute([':status' => $status]);
        $resDeliv = $stmtD->fetch();

        // 5. Scheduled Transfers (Pending/Draft)
        $qTrans = "SELECT COUNT(*) as total FROM transfers WHERE status = :status";
        if ($warehouse_id) {
             $qTrans .= " AND (from_warehouse = " . intval($warehouse_id) . " OR to_warehouse = " . intval($warehouse_id) . ")";
        }
        $stmtT = $db->prepare($qTrans);
        $stmtT->execute([':status' => $status]);
        $resTrans = $stmtT->fetch();

        Response::success([
            'total_products' => (int)$resProducts['total'],
            'low_stock_products' => $resLowStock,
            'pending_receipts' => (int)$resReceipts['total'],
            'pending_deliveries' => (int)$resDeliv['total'],
            'scheduled_transfers' => (int)$resTrans['total']
        ], "Dashboard statistics retrieved");
    }
}
?>
