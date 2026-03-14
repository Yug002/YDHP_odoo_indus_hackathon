<?php
/**
 * Inventory Page
 * Core Inventory Management System
 */

$pageTitle = 'Inventory';
require_once __DIR__ . '/../includes/header.php';

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'adjust') {
        $productId = (int)$_POST['product_id'];
        $warehouseId = (int)$_POST['warehouse_id'];
        $adjustment = (int)$_POST['adjustment'];
        
        updateInventory($productId, $warehouseId, $adjustment);
        $message = 'Inventory adjusted successfully!';
        $messageType = 'success';
    }
}

// Get filters
$warehouseFilter = $_GET['warehouse'] ?? '';
$showLowStock = isset($_GET['low_stock']);

// Get data
$warehouses = getWarehouses();
$inventory = getInventoryByWarehouse($warehouseFilter ?: null);

// Filter low stock if requested
if ($showLowStock) {
    $inventory = array_filter($inventory, function($item) {
        return $item['quantity'] <= $item['min_stock_level'];
    });
}

// Get products for adjustment modal
$products = getProducts();
?>

<?php if ($message): ?>
<div class="alert alert-<?= $messageType ?>">
    <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<!-- Filters Bar -->
<div class="filters-bar">
    <div class="search-box" style="flex: 1; max-width: 300px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" class="form-control" id="searchInput" placeholder="Search inventory...">
    </div>
    
    <select class="form-control" id="warehouseFilter" style="width: auto;">
        <option value="">All Warehouses</option>
        <?php foreach ($warehouses as $wh): ?>
        <option value="<?= $wh['id'] ?>" <?= $warehouseFilter == $wh['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($wh['name']) ?>
        </option>
        <?php endforeach; ?>
    </select>
    
    <a href="?low_stock=1<?= $warehouseFilter ? '&warehouse=' . $warehouseFilter : '' ?>" 
       class="btn <?= $showLowStock ? 'btn-warning' : 'btn-secondary' ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
            <line x1="12" y1="9" x2="12" y2="13"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
        Low Stock Only
    </a>
    
    <?php if ($showLowStock): ?>
    <a href="?<?= $warehouseFilter ? 'warehouse=' . $warehouseFilter : '' ?>" class="btn btn-secondary">
        Clear Filter
    </a>
    <?php endif; ?>
    
    <button class="btn btn-primary" onclick="Modal.open('adjustModal')">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 20h9"/>
            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
        </svg>
        Adjust Stock
    </button>
</div>

<!-- Inventory Table -->
<div class="card">
    <div class="table-container">
        <table class="table" id="inventoryTable">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Warehouse</th>
                    <th>Quantity</th>
                    <th>Min Level</th>
                    <th>Status</th>
                    <th>Last Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($inventory)): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 3rem;">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" style="margin-bottom: 1rem; opacity: 0.5;">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                        </svg>
                        <br>No inventory records found
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($inventory as $item): ?>
                <?php
                $isLowStock = $item['quantity'] <= $item['min_stock_level'];
                $isOutOfStock = $item['quantity'] <= 0;
                ?>
                <tr class="<?= $isLowStock ? 'low-stock-row' : '' ?>" data-name="<?= htmlspecialchars(strtolower($item['product_name'])) ?>">
                    <td>
                        <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                    </td>
                    <td><?= htmlspecialchars($item['sku']) ?></td>
                    <td><?= htmlspecialchars($item['warehouse_name']) ?></td>
                    <td>
                        <span class="<?= $isOutOfStock ? 'text-danger' : ($isLowStock ? 'text-warning' : '') ?>">
                            <strong><?= number_format($item['quantity']) ?></strong>
                        </span>
                    </td>
                    <td><?= number_format($item['min_stock_level']) ?></td>
                    <td>
                        <?php if ($isOutOfStock): ?>
                        <span class="badge badge-danger">Out of Stock</span>
                        <?php elseif ($isLowStock): ?>
                        <span class="badge badge-warning">Low Stock</span>
                        <?php else: ?>
                        <span class="badge badge-success">In Stock</span>
                        <?php endif; ?>
                    </td>
                    <td><?= formatDate($item['last_updated']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-secondary" onclick="quickAdjust(<?= $item['product_id'] ?>, <?= $item['warehouse_id'] ?>, '<?= htmlspecialchars($item['product_name']) ?>')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 20h9"/>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                            </svg>
                            Adjust
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div class="modal-overlay" id="adjustModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Adjust Stock</h3>
            <button class="modal-close" onclick="Modal.close('adjustModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <form method="POST" id="adjustForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="adjust">
                
                <div class="form-group">
                    <label for="product_id">Product *</label>
                    <select class="form-control" id="product_id" name="product_id" required>
                        <option value="">Select Product</option>
                        <?php foreach ($products as $prod): ?>
                        <option value="<?= $prod['id'] ?>"><?= htmlspecialchars($prod['name']) ?> (<?= $prod['sku'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="warehouse_id">Warehouse *</label>
                    <select class="form-control" id="warehouse_id" name="warehouse_id" required>
                        <option value="">Select Warehouse</option>
                        <?php foreach ($warehouses as $wh): ?>
                        <option value="<?= $wh['id'] ?>"><?= htmlspecialchars($wh['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="adjustment">Adjustment Quantity *</label>
                    <input type="number" class="form-control" id="adjustment" name="adjustment" required 
                           placeholder="Enter positive to add, negative to subtract">
                    <small class="text-muted">Use positive numbers to add stock, negative to subtract.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="Modal.close('adjustModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Apply Adjustment</button>
            </div>
        </form>
    </div>
</div>

<style>
.low-stock-row {
    background-color: rgba(239, 68, 68, 0.05);
}
</style>

<?php
$pageScripts = <<<'JS'
<script>
// Search functionality
document.getElementById('searchInput').addEventListener('input', Utils.debounce(function(e) {
    const search = e.target.value.toLowerCase();
    document.querySelectorAll('#inventoryTable tbody tr').forEach(row => {
        const name = row.dataset.name || '';
        row.style.display = name.includes(search) ? '' : 'none';
    });
}, 300));

// Warehouse filter
document.getElementById('warehouseFilter').addEventListener('change', function() {
    const warehouse = this.value;
    const urlParams = new URLSearchParams(window.location.search);
    if (warehouse) {
        urlParams.set('warehouse', warehouse);
    } else {
        urlParams.delete('warehouse');
    }
    window.location.href = 'inventory.php?' + urlParams.toString();
});

// Quick adjust from table
function quickAdjust(productId, warehouseId, productName) {
    document.getElementById('product_id').value = productId;
    document.getElementById('warehouse_id').value = warehouseId;
    document.getElementById('adjustment').value = '';
    Modal.open('adjustModal');
}
</script>
JS;

require_once __DIR__ . '/../includes/footer.php';
?>
