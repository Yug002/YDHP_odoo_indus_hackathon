<?php
/**
 * Dashboard Page
 * Core Inventory Management System
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';

// Get dashboard statistics
$stats = getDashboardStats();
$lowStockProducts = getLowStockProducts();
$recentReceipts = dbFetchAll("SELECT r.*, w.name as warehouse_name FROM receipts r LEFT JOIN warehouses w ON r.warehouse_id = w.id ORDER BY r.created_at DESC LIMIT 5");
$recentDeliveries = dbFetchAll("SELECT d.*, w.name as warehouse_name FROM deliveries d LEFT JOIN warehouses w ON d.warehouse_id = w.id ORDER BY d.created_at DESC LIMIT 5");
?>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon primary">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                <line x1="7" y1="7" x2="7.01" y2="7"/>
            </svg>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?= number_format($stats['total_products']) ?></div>
            <div class="stat-label">Total Products</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon warning">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/>
                <line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?= number_format($stats['low_stock_count']) ?></div>
            <div class="stat-label">Low Stock Alerts</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon secondary">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="1" y="3" width="15" height="13"/>
                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                <circle cx="5.5" cy="18.5" r="2.5"/>
                <circle cx="18.5" cy="18.5" r="2.5"/>
            </svg>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?= number_format($stats['pending_deliveries']) ?></div>
            <div class="stat-label">Pending Deliveries</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon success">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"/>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?= formatCurrency($stats['total_value']) ?></div>
            <div class="stat-label">Total Stock Value</div>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Low Stock Alerts -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Low Stock Alerts</h3>
            <a href="inventory.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($lowStockProducts)): ?>
            <div class="empty-state">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <h3>All Stocked Up!</h3>
                <p>No products are running low on stock.</p>
            </div>
            <?php else: ?>
            <?php foreach (array_slice($lowStockProducts, 0, 5) as $product): ?>
            <div class="low-stock-item">
                <div class="low-stock-info">
                    <span class="low-stock-name"><?= htmlspecialchars($product['name']) ?></span>
                    <span class="low-stock-qty">
                        <?= $product['quantity'] ?> left (min: <?= $product['min_stock_level'] ?>)
                    </span>
                </div>
                <a href="products.php?edit=<?= $product['id'] ?>" class="btn btn-sm btn-warning">Restock</a>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Quick Actions</h3>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                <a href="products.php?action=add" class="btn btn-primary" style="flex-direction: column; padding: 1.5rem; height: auto;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span style="margin-top: 0.5rem;">Add Product</span>
                </a>
                <a href="receipts.php?action=add" class="btn btn-success" style="flex-direction: column; padding: 1.5rem; height: auto;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="12" y1="18" x2="12" y2="12"/>
                        <line x1="9" y1="15" x2="15" y2="15"/>
                    </svg>
                    <span style="margin-top: 0.5rem;">New Receipt</span>
                </a>
                <a href="deliveries.php?action=add" class="btn btn-secondary" style="flex-direction: column; padding: 1.5rem; height: auto;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="1" y="3" width="15" height="13"/>
                        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/>
                        <circle cx="18.5" cy="18.5" r="2.5"/>
                    </svg>
                    <span style="margin-top: 0.5rem;">New Delivery</span>
                </a>
                <a href="transfers.php?action=add" class="btn btn-secondary" style="flex-direction: column; padding: 1.5rem; height: auto;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="17 1 21 5 17 9"/>
                        <path d="M3 11V9a4 4 0 0 1 4-4h14"/>
                        <polyline points="7 23 3 19 7 15"/>
                        <path d="M21 13v2a4 4 0 0 1-4 4H3"/>
                    </svg>
                    <span style="margin-top: 0.5rem;">New Transfer</span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="grid-2 mt-3">
    <!-- Recent Receipts -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Recent Receipts</h3>
            <a href="receipts.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Receipt #</th>
                        <th>Supplier</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentReceipts)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted" style="padding: 2rem;">No receipts found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($recentReceipts as $receipt): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($receipt['receipt_number']) ?></strong></td>
                        <td><?= htmlspecialchars($receipt['supplier_name']) ?></td>
                        <td>
                            <span class="badge badge-<?= $receipt['status'] === 'received' ? 'success' : ($receipt['status'] === 'pending' ? 'warning' : 'danger') ?>">
                                <?= ucfirst($receipt['status']) ?>
                            </span>
                        </td>
                        <td><?= formatDate($receipt['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Recent Deliveries -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Recent Deliveries</h3>
            <a href="deliveries.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Delivery #</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentDeliveries)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted" style="padding: 2rem;">No deliveries found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($recentDeliveries as $delivery): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($delivery['delivery_number']) ?></strong></td>
                        <td><?= htmlspecialchars($delivery['customer_name']) ?></td>
                        <td>
                            <?php
                            $statusClass = match($delivery['status']) {
                                'delivered' => 'success',
                                'shipped' => 'secondary',
                                'pending' => 'warning',
                                default => 'danger'
                            };
                            ?>
                            <span class="badge badge-<?= $statusClass ?>">
                                <?= ucfirst($delivery['status']) ?>
                            </span>
                        </td>
                        <td><?= formatDate($delivery['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
