<?php
/**
 * Warehouses Page
 * Core Inventory Management System
 */

$pageTitle = 'Warehouses';
require_once __DIR__ . '/../includes/header.php';

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $data = [
            'name' => sanitize($_POST['name']),
            'address' => sanitize($_POST['address']),
            'phone' => sanitize($_POST['phone']),
            'manager_name' => sanitize($_POST['manager_name'])
        ];
        
        if ($action === 'add') {
            $sql = "INSERT INTO warehouses (name, address, phone, manager_name) VALUES (?, ?, ?, ?)";
            dbExecute($sql, array_values($data));
            $message = 'Warehouse added successfully!';
            $messageType = 'success';
        } else {
            $id = (int)$_POST['id'];
            $sql = "UPDATE warehouses SET name = ?, address = ?, phone = ?, manager_name = ? WHERE id = ?";
            dbExecute($sql, [...array_values($data), $id]);
            $message = 'Warehouse updated successfully!';
            $messageType = 'success';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        // Check if warehouse has inventory
        $hasInventory = dbFetchOne("SELECT COUNT(*) as count FROM inventory WHERE warehouse_id = ? AND quantity > 0", [$id]);
        if ($hasInventory['count'] > 0) {
            $message = 'Cannot delete warehouse with existing inventory!';
            $messageType = 'danger';
        } else {
            dbExecute("DELETE FROM warehouses WHERE id = ?", [$id]);
            $message = 'Warehouse deleted successfully!';
            $messageType = 'success';
        }
    }
}

// Get warehouses with inventory counts
$warehouses = dbFetchAll("
    SELECT w.*, 
           COUNT(DISTINCT i.product_id) as product_count,
           COALESCE(SUM(i.quantity), 0) as total_items
    FROM warehouses w
    LEFT JOIN inventory i ON w.id = i.warehouse_id
    GROUP BY w.id
    ORDER BY w.name
");
?>

<?php if ($message): ?>
<div class="alert alert-<?= $messageType ?>">
    <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<!-- Actions Bar -->
<div class="filters-bar">
    <div class="search-box" style="flex: 1; max-width: 300px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" class="form-control" id="searchInput" placeholder="Search warehouses...">
    </div>
    
    <button class="btn btn-primary" onclick="Modal.open('warehouseModal'); resetForm();">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Add Warehouse
    </button>
</div>

<!-- Warehouses Grid -->
<div class="stats-grid">
    <?php if (empty($warehouses)): ?>
    <div class="card" style="grid-column: 1 / -1;">
        <div class="empty-state">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <h3>No Warehouses</h3>
            <p>Get started by adding your first warehouse location.</p>
            <button class="btn btn-primary" onclick="Modal.open('warehouseModal'); resetForm();">Add Warehouse</button>
        </div>
    </div>
    <?php else: ?>
    <?php foreach ($warehouses as $warehouse): ?>
    <div class="card" data-name="<?= htmlspecialchars(strtolower($warehouse['name'])) ?>">
        <div class="card-body">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 1rem;">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div class="stat-icon secondary">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.125rem;"><?= htmlspecialchars($warehouse['name']) ?></h3>
                        <p style="margin: 0; color: var(--text-secondary); font-size: 0.875rem;">
                            <?= htmlspecialchars($warehouse['manager_name'] ?: 'No manager assigned') ?>
                        </p>
                    </div>
                </div>
                <div class="action-buttons">
                    <button class="btn btn-sm btn-icon btn-secondary" onclick="editWarehouse(<?= htmlspecialchars(json_encode($warehouse)) ?>)" title="Edit">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </button>
                    <button class="btn btn-sm btn-icon btn-danger" onclick="deleteWarehouse(<?= $warehouse['id'] ?>, '<?= htmlspecialchars($warehouse['name']) ?>')" title="Delete">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
            </div>
            
            <div style="margin-bottom: 1rem;">
                <?php if ($warehouse['address']): ?>
                <p style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0 0 0.5rem 0; color: var(--text-secondary); font-size: 0.875rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0; margin-top: 2px;">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <?= htmlspecialchars($warehouse['address']) ?>
                </p>
                <?php endif; ?>
                
                <?php if ($warehouse['phone']): ?>
                <p style="display: flex; align-items: center; gap: 0.5rem; margin: 0; color: var(--text-secondary); font-size: 0.875rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                    <?= htmlspecialchars($warehouse['phone']) ?>
                </p>
                <?php endif; ?>
            </div>
            
            <div style="display: flex; gap: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border-color);">
                <div>
                    <div style="font-size: 1.25rem; font-weight: 700;"><?= number_format($warehouse['product_count']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary);">Products</div>
                </div>
                <div>
                    <div style="font-size: 1.25rem; font-weight: 700;"><?= number_format($warehouse['total_items']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary);">Total Items</div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Warehouse Modal -->
<div class="modal-overlay" id="warehouseModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add Warehouse</h3>
            <button class="modal-close" onclick="Modal.close('warehouseModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <form method="POST" id="warehouseForm">
            <div class="modal-body">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="warehouseId">
                
                <div class="form-group">
                    <label for="name">Warehouse Name *</label>
                    <input type="text" class="form-control" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" class="form-control" id="phone" name="phone">
                </div>
                
                <div class="form-group">
                    <label for="manager_name">Manager Name</label>
                    <input type="text" class="form-control" id="manager_name" name="manager_name">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="Modal.close('warehouseModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Warehouse</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Form -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<?php
$pageScripts = <<<'JS'
<script>
// Search functionality
document.getElementById('searchInput').addEventListener('input', Utils.debounce(function(e) {
    const search = e.target.value.toLowerCase();
    document.querySelectorAll('.stats-grid .card').forEach(card => {
        const name = card.dataset.name || '';
        card.style.display = name.includes(search) ? '' : 'none';
    });
}, 300));

// Reset form for new warehouse
function resetForm() {
    document.getElementById('warehouseForm').reset();
    document.getElementById('modalTitle').textContent = 'Add Warehouse';
    document.getElementById('formAction').value = 'add';
    document.getElementById('warehouseId').value = '';
}

// Edit warehouse
function editWarehouse(warehouse) {
    document.getElementById('modalTitle').textContent = 'Edit Warehouse';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('warehouseId').value = warehouse.id;
    document.getElementById('name').value = warehouse.name;
    document.getElementById('address').value = warehouse.address || '';
    document.getElementById('phone').value = warehouse.phone || '';
    document.getElementById('manager_name').value = warehouse.manager_name || '';
    Modal.open('warehouseModal');
}

// Delete warehouse
function deleteWarehouse(id, name) {
    if (confirm(`Are you sure you want to delete "${name}"? This action cannot be undone.`)) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>
JS;

require_once __DIR__ . '/../includes/footer.php';
?>
