<?php
/**
 * Deliveries Page (Outgoing Stock)
 * Core Inventory Management System
 */

$pageTitle = 'Deliveries';
require_once __DIR__ . '/../includes/header.php';

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $deliveryNumber = generateUniqueNumber('DEL', 'deliveries', 'delivery_number');
        $sql = "INSERT INTO deliveries (delivery_number, customer_name, warehouse_id, shipping_address, total_amount, status, notes) 
                VALUES (?, ?, ?, ?, ?, 'pending', ?)";
        dbExecute($sql, [
            $deliveryNumber,
            sanitize($_POST['customer_name']),
            (int)$_POST['warehouse_id'],
            sanitize($_POST['shipping_address']),
            (float)$_POST['total_amount'],
            sanitize($_POST['notes'])
        ]);
        
        $deliveryId = dbLastInsertId();
        
        // Add delivery items
        if (!empty($_POST['items'])) {
            foreach ($_POST['items'] as $item) {
                if (!empty($item['product_id']) && !empty($item['quantity'])) {
                    $sql = "INSERT INTO delivery_items (delivery_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)";
                    dbExecute($sql, [
                        $deliveryId,
                        (int)$item['product_id'],
                        (int)$item['quantity'],
                        (float)$item['unit_price']
                    ]);
                }
            }
        }
        
        $message = "Delivery {$deliveryNumber} created successfully!";
        $messageType = 'success';
    } elseif ($action === 'update_status') {
        $id = (int)$_POST['id'];
        $status = sanitize($_POST['status']);
        $oldData = dbFetchOne("SELECT status, warehouse_id FROM deliveries WHERE id = ?", [$id]);
        
        dbExecute("UPDATE deliveries SET status = ? WHERE id = ?", [$status, $id]);
        
        // If status changed to shipped, deduct inventory
        if ($status === 'shipped' && $oldData['status'] === 'pending') {
            $items = getDeliveryItems($id);
            foreach ($items as $item) {
                updateInventory($item['product_id'], $oldData['warehouse_id'], -$item['quantity']);
            }
        }
        
        $message = 'Delivery status updated!';
        $messageType = 'success';
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        dbExecute("DELETE FROM deliveries WHERE id = ?", [$id]);
        $message = 'Delivery deleted successfully!';
        $messageType = 'success';
    }
}

// Get filters
$statusFilter = $_GET['status'] ?? '';
$filters = ['status' => $statusFilter];

// Get data
$deliveries = getDeliveries($filters);
$warehouses = getWarehouses();
$products = getProducts();

$showModal = isset($_GET['action']) && $_GET['action'] === 'add';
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
        <input type="text" class="form-control" id="searchInput" placeholder="Search deliveries...">
    </div>
    
    <select class="form-control" id="statusFilter" style="width: auto;">
        <option value="">All Status</option>
        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="shipped" <?= $statusFilter === 'shipped' ? 'selected' : '' ?>>Shipped</option>
        <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
    </select>
    
    <button class="btn btn-primary" onclick="Modal.open('deliveryModal'); resetForm();">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        New Delivery
    </button>
</div>

<!-- Deliveries Table -->
<div class="card">
    <div class="table-container">
        <table class="table" id="deliveriesTable">
            <thead>
                <tr>
                    <th>Delivery #</th>
                    <th>Customer</th>
                    <th>Warehouse</th>
                    <th>Shipping Address</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($deliveries)): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 3rem;">
                        No deliveries found
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($deliveries as $delivery): ?>
                <tr data-search="<?= htmlspecialchars(strtolower($delivery['delivery_number'] . ' ' . $delivery['customer_name'])) ?>">
                    <td><strong><?= htmlspecialchars($delivery['delivery_number']) ?></strong></td>
                    <td><?= htmlspecialchars($delivery['customer_name']) ?></td>
                    <td><?= htmlspecialchars($delivery['warehouse_name']) ?></td>
                    <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?= htmlspecialchars($delivery['shipping_address']) ?>
                    </td>
                    <td><?= formatCurrency($delivery['total_amount']) ?></td>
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
                    <td>
                        <div class="action-buttons">
                            <?php if ($delivery['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-secondary" onclick="updateStatus(<?= $delivery['id'] ?>, 'shipped')" title="Mark as Shipped">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="1" y="3" width="15" height="13"/>
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                                </svg>
                            </button>
                            <?php elseif ($delivery['status'] === 'shipped'): ?>
                            <button class="btn btn-sm btn-success" onclick="updateStatus(<?= $delivery['id'] ?>, 'delivered')" title="Mark as Delivered">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </button>
                            <?php endif; ?>
                            <?php if ($delivery['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-danger" onclick="updateStatus(<?= $delivery['id'] ?>, 'cancelled')" title="Cancel">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                            </button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-secondary" onclick="viewDelivery(<?= $delivery['id'] ?>)" title="View Details">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- New Delivery Modal -->
<div class="modal-overlay" id="deliveryModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 class="modal-title">New Delivery</h3>
            <button class="modal-close" onclick="Modal.close('deliveryModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <form method="POST" id="deliveryForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="customer_name">Customer Name *</label>
                        <input type="text" class="form-control" id="customer_name" name="customer_name" required>
                    </div>
                    <div class="form-group">
                        <label for="warehouse_id">Ship From Warehouse *</label>
                        <select class="form-control" id="warehouse_id" name="warehouse_id" required>
                            <option value="">Select Warehouse</option>
                            <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= $wh['id'] ?>"><?= htmlspecialchars($wh['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="shipping_address">Shipping Address *</label>
                    <textarea class="form-control" id="shipping_address" name="shipping_address" rows="2" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Items *</label>
                    <div id="itemsContainer">
                        <div class="item-row" style="display: flex; gap: 0.5rem; margin-bottom: 0.5rem;">
                            <select class="form-control" name="items[0][product_id]" style="flex: 2;" required>
                                <option value="">Select Product</option>
                                <?php foreach ($products as $prod): ?>
                                <option value="<?= $prod['id'] ?>" data-price="<?= $prod['price'] ?>">
                                    <?= htmlspecialchars($prod['name']) ?> (<?= $prod['sku'] ?>) - <?= $prod['quantity'] ?> in stock
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" class="form-control" name="items[0][quantity]" placeholder="Qty" style="flex: 1;" min="1" required>
                            <input type="number" class="form-control" name="items[0][unit_price]" placeholder="Unit Price" style="flex: 1;" step="0.01" min="0">
                            <button type="button" class="btn btn-danger btn-icon" onclick="removeItem(this)" style="flex-shrink: 0;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addItem()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        Add Item
                    </button>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="total_amount">Total Amount</label>
                        <input type="number" class="form-control" id="total_amount" name="total_amount" step="0.01" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <input type="text" class="form-control" id="notes" name="notes">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="Modal.close('deliveryModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Delivery</button>
            </div>
        </form>
    </div>
</div>

<!-- View Delivery Modal -->
<div class="modal-overlay" id="viewModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Delivery Details</h3>
            <button class="modal-close" onclick="Modal.close('viewModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <div class="modal-body" id="viewContent">
            Loading...
        </div>
    </div>
</div>

<!-- Status Update Form -->
<form method="POST" id="statusForm" style="display: none;">
    <input type="hidden" name="action" value="update_status">
    <input type="hidden" name="id" id="statusId">
    <input type="hidden" name="status" id="statusValue">
</form>

<?php
$pageScripts = <<<'JS'
<script>
let itemIndex = 1;

// Search functionality
document.getElementById('searchInput').addEventListener('input', Utils.debounce(function(e) {
    const search = e.target.value.toLowerCase();
    document.querySelectorAll('#deliveriesTable tbody tr').forEach(row => {
        const data = row.dataset.search || '';
        row.style.display = data.includes(search) ? '' : 'none';
    });
}, 300));

// Status filter
document.getElementById('statusFilter').addEventListener('change', function() {
    window.location.href = 'deliveries.php?status=' + this.value;
});

// Reset form
function resetForm() {
    document.getElementById('deliveryForm').reset();
    document.getElementById('itemsContainer').innerHTML = `
        <div class="item-row" style="display: flex; gap: 0.5rem; margin-bottom: 0.5rem;">
            <select class="form-control" name="items[0][product_id]" style="flex: 2;" required>
                <option value="">Select Product</option>
                <?php foreach ($products as $prod): ?>
                <option value="<?= $prod['id'] ?>" data-price="<?= $prod['price'] ?>">
                    <?= htmlspecialchars($prod['name']) ?> (<?= $prod['sku'] ?>) - <?= $prod['quantity'] ?> in stock
                </option>
                <?php endforeach; ?>
            </select>
            <input type="number" class="form-control" name="items[0][quantity]" placeholder="Qty" style="flex: 1;" min="1" required>
            <input type="number" class="form-control" name="items[0][unit_price]" placeholder="Unit Price" style="flex: 1;" step="0.01" min="0">
            <button type="button" class="btn btn-danger btn-icon" onclick="removeItem(this)" style="flex-shrink: 0;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
    `;
    itemIndex = 1;
}

// Add item row
function addItem() {
    const container = document.getElementById('itemsContainer');
    const row = document.createElement('div');
    row.className = 'item-row';
    row.style.cssText = 'display: flex; gap: 0.5rem; margin-bottom: 0.5rem;';
    row.innerHTML = `
        <select class="form-control" name="items[${itemIndex}][product_id]" style="flex: 2;" required>
            <option value="">Select Product</option>
            <?php foreach ($products as $prod): ?>
            <option value="<?= $prod['id'] ?>" data-price="<?= $prod['price'] ?>">
                <?= htmlspecialchars($prod['name']) ?> (<?= $prod['sku'] ?>) - <?= $prod['quantity'] ?> in stock
            </option>
            <?php endforeach; ?>
        </select>
        <input type="number" class="form-control" name="items[${itemIndex}][quantity]" placeholder="Qty" style="flex: 1;" min="1" required>
        <input type="number" class="form-control" name="items[${itemIndex}][unit_price]" placeholder="Unit Price" style="flex: 1;" step="0.01" min="0">
        <button type="button" class="btn btn-danger btn-icon" onclick="removeItem(this)" style="flex-shrink: 0;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"/>
                <line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>
    `;
    container.appendChild(row);
    itemIndex++;
}

// Remove item row
function removeItem(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length > 1) {
        btn.closest('.item-row').remove();
    }
}

// Update status
function updateStatus(id, status) {
    const messages = {
        'shipped': 'mark this delivery as shipped (stock will be deducted)',
        'delivered': 'mark this delivery as delivered',
        'cancelled': 'cancel this delivery'
    };
    if (confirm(`Are you sure you want to ${messages[status]}?`)) {
        document.getElementById('statusId').value = id;
        document.getElementById('statusValue').value = status;
        document.getElementById('statusForm').submit();
    }
}

// View delivery details
function viewDelivery(id) {
    document.getElementById('viewContent').innerHTML = 'Loading...';
    Modal.open('viewModal');
    document.getElementById('viewContent').innerHTML = `<p>Delivery ID: ${id}</p><p>Details would be loaded here via AJAX.</p>`;
}

// Open modal if action=add in URL
<?php if ($showModal): ?>
Modal.open('deliveryModal');
resetForm();
<?php endif; ?>
</script>
JS;

require_once __DIR__ . '/../includes/footer.php';
?>
