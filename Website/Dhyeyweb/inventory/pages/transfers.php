<?php
/**
 * Internal Transfers Page
 * Core Inventory Management System
 */

$pageTitle = 'Internal Transfers';
require_once __DIR__ . '/../includes/header.php';

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $fromWarehouse = (int)$_POST['from_warehouse_id'];
        $toWarehouse = (int)$_POST['to_warehouse_id'];
        
        if ($fromWarehouse === $toWarehouse) {
            $message = 'Source and destination warehouses must be different!';
            $messageType = 'danger';
        } else {
            $transferNumber = generateUniqueNumber('TRF', 'internal_transfers', 'transfer_number');
            $sql = "INSERT INTO internal_transfers (transfer_number, from_warehouse_id, to_warehouse_id, status, notes) 
                    VALUES (?, ?, ?, 'pending', ?)";
            dbExecute($sql, [
                $transferNumber,
                $fromWarehouse,
                $toWarehouse,
                sanitize($_POST['notes'])
            ]);
            
            $transferId = dbLastInsertId();
            
            // Add transfer items
            if (!empty($_POST['items'])) {
                foreach ($_POST['items'] as $item) {
                    if (!empty($item['product_id']) && !empty($item['quantity'])) {
                        $sql = "INSERT INTO transfer_items (transfer_id, product_id, quantity) VALUES (?, ?, ?)";
                        dbExecute($sql, [
                            $transferId,
                            (int)$item['product_id'],
                            (int)$item['quantity']
                        ]);
                    }
                }
            }
            
            $message = "Transfer {$transferNumber} created successfully!";
            $messageType = 'success';
        }
    } elseif ($action === 'update_status') {
        $id = (int)$_POST['id'];
        $status = sanitize($_POST['status']);
        $transfer = dbFetchOne("SELECT * FROM internal_transfers WHERE id = ?", [$id]);
        
        if ($transfer) {
            dbExecute("UPDATE internal_transfers SET status = ? WHERE id = ?", [$status, $id]);
            
            // If status changed to completed, update inventory
            if ($status === 'completed' && $transfer['status'] !== 'completed') {
                $items = getTransferItems($id);
                foreach ($items as $item) {
                    // Deduct from source warehouse
                    updateInventory($item['product_id'], $transfer['from_warehouse_id'], -$item['quantity']);
                    // Add to destination warehouse
                    updateInventory($item['product_id'], $transfer['to_warehouse_id'], $item['quantity']);
                }
            }
            
            $message = 'Transfer status updated!';
            $messageType = 'success';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $transfer = dbFetchOne("SELECT status FROM internal_transfers WHERE id = ?", [$id]);
        if ($transfer && $transfer['status'] === 'pending') {
            dbExecute("DELETE FROM internal_transfers WHERE id = ?", [$id]);
            $message = 'Transfer deleted successfully!';
            $messageType = 'success';
        } else {
            $message = 'Cannot delete a transfer that is not pending!';
            $messageType = 'danger';
        }
    }
}

// Get filters
$statusFilter = $_GET['status'] ?? '';
$filters = ['status' => $statusFilter];

// Get data
$transfers = getTransfers($filters);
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
        <input type="text" class="form-control" id="searchInput" placeholder="Search transfers...">
    </div>
    
    <select class="form-control" id="statusFilter" style="width: auto;">
        <option value="">All Status</option>
        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="in_transit" <?= $statusFilter === 'in_transit' ? 'selected' : '' ?>>In Transit</option>
        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
    </select>
    
    <button class="btn btn-primary" onclick="Modal.open('transferModal'); resetForm();">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        New Transfer
    </button>
</div>

<!-- Transfers Table -->
<div class="card">
    <div class="table-container">
        <table class="table" id="transfersTable">
            <thead>
                <tr>
                    <th>Transfer #</th>
                    <th>From Warehouse</th>
                    <th>To Warehouse</th>
                    <th>Status</th>
                    <th>Notes</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transfers)): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted" style="padding: 3rem;">
                        No transfers found
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($transfers as $transfer): ?>
                <tr data-search="<?= htmlspecialchars(strtolower($transfer['transfer_number'])) ?>">
                    <td><strong><?= htmlspecialchars($transfer['transfer_number']) ?></strong></td>
                    <td>
                        <span style="display: flex; align-items: center; gap: 0.5rem;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--accent-danger)" stroke-width="2">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            </svg>
                            <?= htmlspecialchars($transfer['from_warehouse_name']) ?>
                        </span>
                    </td>
                    <td>
                        <span style="display: flex; align-items: center; gap: 0.5rem;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--accent-success)" stroke-width="2">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            </svg>
                            <?= htmlspecialchars($transfer['to_warehouse_name']) ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        $statusClass = match($transfer['status']) {
                            'completed' => 'success',
                            'in_transit' => 'secondary',
                            'pending' => 'warning',
                            default => 'danger'
                        };
                        ?>
                        <span class="badge badge-<?= $statusClass ?>">
                            <?= ucfirst(str_replace('_', ' ', $transfer['status'])) ?>
                        </span>
                    </td>
                    <td style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?= htmlspecialchars($transfer['notes'] ?: '-') ?>
                    </td>
                    <td><?= formatDate($transfer['created_at']) ?></td>
                    <td>
                        <div class="action-buttons">
                            <?php if ($transfer['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-secondary" onclick="updateStatus(<?= $transfer['id'] ?>, 'in_transit')" title="Start Transfer">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="17 1 21 5 17 9"/>
                                    <path d="M3 11V9a4 4 0 0 1 4-4h14"/>
                                </svg>
                            </button>
                            <?php elseif ($transfer['status'] === 'in_transit'): ?>
                            <button class="btn btn-sm btn-success" onclick="updateStatus(<?= $transfer['id'] ?>, 'completed')" title="Complete Transfer">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </button>
                            <?php endif; ?>
                            <?php if ($transfer['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-danger" onclick="updateStatus(<?= $transfer['id'] ?>, 'cancelled')" title="Cancel">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                            </button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-secondary" onclick="viewTransfer(<?= $transfer['id'] ?>)" title="View Details">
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

<!-- New Transfer Modal -->
<div class="modal-overlay" id="transferModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 class="modal-title">New Internal Transfer</h3>
            <button class="modal-close" onclick="Modal.close('transferModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <form method="POST" id="transferForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="from_warehouse_id">From Warehouse *</label>
                        <select class="form-control" id="from_warehouse_id" name="from_warehouse_id" required>
                            <option value="">Select Source</option>
                            <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= $wh['id'] ?>"><?= htmlspecialchars($wh['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="to_warehouse_id">To Warehouse *</label>
                        <select class="form-control" id="to_warehouse_id" name="to_warehouse_id" required>
                            <option value="">Select Destination</option>
                            <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= $wh['id'] ?>"><?= htmlspecialchars($wh['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Items to Transfer *</label>
                    <div id="itemsContainer">
                        <div class="item-row" style="display: flex; gap: 0.5rem; margin-bottom: 0.5rem;">
                            <select class="form-control" name="items[0][product_id]" style="flex: 2;" required>
                                <option value="">Select Product</option>
                                <?php foreach ($products as $prod): ?>
                                <option value="<?= $prod['id'] ?>">
                                    <?= htmlspecialchars($prod['name']) ?> (<?= $prod['sku'] ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" class="form-control" name="items[0][quantity]" placeholder="Quantity" style="flex: 1;" min="1" required>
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
                
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="Modal.close('transferModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Transfer</button>
            </div>
        </form>
    </div>
</div>

<!-- View Transfer Modal -->
<div class="modal-overlay" id="viewModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Transfer Details</h3>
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
    document.querySelectorAll('#transfersTable tbody tr').forEach(row => {
        const data = row.dataset.search || '';
        row.style.display = data.includes(search) ? '' : 'none';
    });
}, 300));

// Status filter
document.getElementById('statusFilter').addEventListener('change', function() {
    window.location.href = 'transfers.php?status=' + this.value;
});

// Reset form
function resetForm() {
    document.getElementById('transferForm').reset();
    document.getElementById('itemsContainer').innerHTML = `
        <div class="item-row" style="display: flex; gap: 0.5rem; margin-bottom: 0.5rem;">
            <select class="form-control" name="items[0][product_id]" style="flex: 2;" required>
                <option value="">Select Product</option>
                <?php foreach ($products as $prod): ?>
                <option value="<?= $prod['id'] ?>">
                    <?= htmlspecialchars($prod['name']) ?> (<?= $prod['sku'] ?>)
                </option>
                <?php endforeach; ?>
            </select>
            <input type="number" class="form-control" name="items[0][quantity]" placeholder="Quantity" style="flex: 1;" min="1" required>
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
            <option value="<?= $prod['id'] ?>">
                <?= htmlspecialchars($prod['name']) ?> (<?= $prod['sku'] ?>)
            </option>
            <?php endforeach; ?>
        </select>
        <input type="number" class="form-control" name="items[${itemIndex}][quantity]" placeholder="Quantity" style="flex: 1;" min="1" required>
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
        'in_transit': 'start this transfer',
        'completed': 'complete this transfer (inventory will be updated)',
        'cancelled': 'cancel this transfer'
    };
    if (confirm(`Are you sure you want to ${messages[status]}?`)) {
        document.getElementById('statusId').value = id;
        document.getElementById('statusValue').value = status;
        document.getElementById('statusForm').submit();
    }
}

// View transfer details
function viewTransfer(id) {
    document.getElementById('viewContent').innerHTML = 'Loading...';
    Modal.open('viewModal');
    document.getElementById('viewContent').innerHTML = `<p>Transfer ID: ${id}</p><p>Details would be loaded here via AJAX.</p>`;
}

// Open modal if action=add in URL
<?php if ($showModal): ?>
Modal.open('transferModal');
resetForm();
<?php endif; ?>
</script>
JS;

require_once __DIR__ . '/../includes/footer.php';
?>
