<?php
/**
 * Products Page
 * Core Inventory Management System
 */

$pageTitle = 'Products';
require_once __DIR__ . '/../includes/header.php';

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $data = [
            'name' => sanitize($_POST['name']),
            'sku' => sanitize($_POST['sku']),
            'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
            'description' => sanitize($_POST['description']),
            'price' => (float)$_POST['price'],
            'cost_price' => (float)$_POST['cost_price'],
            'quantity' => (int)$_POST['quantity'],
            'min_stock_level' => (int)$_POST['min_stock_level']
        ];
        
        if ($action === 'add') {
            $sql = "INSERT INTO products (name, sku, category_id, description, price, cost_price, quantity, min_stock_level) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            dbExecute($sql, array_values($data));
            $message = 'Product added successfully!';
            $messageType = 'success';
        } else {
            $id = (int)$_POST['id'];
            $sql = "UPDATE products SET name = ?, sku = ?, category_id = ?, description = ?, 
                    price = ?, cost_price = ?, quantity = ?, min_stock_level = ? WHERE id = ?";
            dbExecute($sql, [...array_values($data), $id]);
            $message = 'Product updated successfully!';
            $messageType = 'success';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        dbExecute("DELETE FROM products WHERE id = ?", [$id]);
        $message = 'Product deleted successfully!';
        $messageType = 'success';
    }
}

// Get filters
$filters = [
    'category_id' => $_GET['category'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Get data
$products = getProducts($filters);
$categories = getCategories();

// Check if editing
$editProduct = null;
if (isset($_GET['edit'])) {
    $editProduct = getProduct((int)$_GET['edit']);
}

$showModal = isset($_GET['action']) && $_GET['action'] === 'add' || $editProduct;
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
        <input type="text" class="form-control" id="searchInput" placeholder="Search products..." value="<?= htmlspecialchars($filters['search']) ?>">
    </div>
    
    <select class="form-control" id="categoryFilter" style="width: auto;">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $filters['category_id'] == $cat['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['name']) ?>
        </option>
        <?php endforeach; ?>
    </select>
    
    <button class="btn btn-primary" onclick="Modal.open('productModal'); resetForm();">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Add Product
    </button>
</div>

<!-- Products Grid -->
<div class="product-grid">
    <?php if (empty($products)): ?>
    <div class="card" style="grid-column: 1 / -1;">
        <div class="empty-state">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                <line x1="7" y1="7" x2="7.01" y2="7"/>
            </svg>
            <h3>No Products Found</h3>
            <p>Get started by adding your first product.</p>
            <button class="btn btn-primary" onclick="Modal.open('productModal'); resetForm();">Add Product</button>
        </div>
    </div>
    <?php else: ?>
    <?php foreach ($products as $product): ?>
    <div class="product-card" data-name="<?= htmlspecialchars(strtolower($product['name'])) ?>">
        <div class="product-image">
            <?php if ($product['image']): ?>
            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
            <?php else: ?>
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                <circle cx="8.5" cy="8.5" r="1.5"/>
                <polyline points="21 15 16 10 5 21"/>
            </svg>
            <?php endif; ?>
        </div>
        <div class="product-info">
            <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
            <p class="product-sku">SKU: <?= htmlspecialchars($product['sku']) ?></p>
            <div class="product-meta">
                <span class="product-price"><?= formatCurrency($product['price']) ?></span>
                <?php
                $stockClass = 'in-stock';
                $stockText = $product['quantity'] . ' in stock';
                if ($product['quantity'] <= 0) {
                    $stockClass = 'out-of-stock';
                    $stockText = 'Out of stock';
                } elseif ($product['quantity'] <= $product['min_stock_level']) {
                    $stockClass = 'low-stock';
                    $stockText = $product['quantity'] . ' left';
                }
                ?>
                <span class="product-stock <?= $stockClass ?>"><?= $stockText ?></span>
            </div>
            <div class="action-buttons mt-2">
                <button class="btn btn-sm btn-secondary" onclick="editProduct(<?= htmlspecialchars(json_encode($product)) ?>)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Edit
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteProduct(<?= $product['id'] ?>, '<?= htmlspecialchars($product['name']) ?>')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                    Delete
                </button>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Product Modal -->
<div class="modal-overlay" id="productModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add Product</h3>
            <button class="modal-close" onclick="Modal.close('productModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <form method="POST" id="productForm">
            <div class="modal-body">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="productId">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="sku">SKU *</label>
                        <input type="text" class="form-control" id="sku" name="sku" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select class="form-control" id="category_id" name="category_id">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="price">Selling Price *</label>
                        <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="cost_price">Cost Price</label>
                        <input type="number" class="form-control" id="cost_price" name="cost_price" step="0.01" min="0" value="0">
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="quantity">Initial Quantity</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label for="min_stock_level">Min Stock Level</label>
                        <input type="number" class="form-control" id="min_stock_level" name="min_stock_level" min="0" value="10">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="Modal.close('productModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Product</button>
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
    document.querySelectorAll('.product-card').forEach(card => {
        const name = card.dataset.name;
        card.style.display = name.includes(search) ? '' : 'none';
    });
}, 300));

// Category filter
document.getElementById('categoryFilter').addEventListener('change', function() {
    const category = this.value;
    const search = document.getElementById('searchInput').value;
    window.location.href = `products.php?category=${category}&search=${encodeURIComponent(search)}`;
});

// Reset form for new product
function resetForm() {
    document.getElementById('productForm').reset();
    document.getElementById('modalTitle').textContent = 'Add Product';
    document.getElementById('formAction').value = 'add';
    document.getElementById('productId').value = '';
}

// Edit product
function editProduct(product) {
    document.getElementById('modalTitle').textContent = 'Edit Product';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('productId').value = product.id;
    document.getElementById('name').value = product.name;
    document.getElementById('sku').value = product.sku;
    document.getElementById('category_id').value = product.category_id || '';
    document.getElementById('description').value = product.description || '';
    document.getElementById('price').value = product.price;
    document.getElementById('cost_price').value = product.cost_price;
    document.getElementById('quantity').value = product.quantity;
    document.getElementById('min_stock_level').value = product.min_stock_level;
    Modal.open('productModal');
}

// Delete product
function deleteProduct(id, name) {
    if (confirm(`Are you sure you want to delete "${name}"?`)) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}

// Open modal if action=add in URL
<?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
Modal.open('productModal');
resetForm();
<?php endif; ?>

// Open modal if editing
<?php if ($editProduct): ?>
editProduct(<?= json_encode($editProduct) ?>);
<?php endif; ?>
</script>
JS;

require_once __DIR__ . '/../includes/footer.php';
?>
