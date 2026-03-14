<?php
/**
 * Settings Page
 * Core Inventory Management System
 */

$pageTitle = 'Settings';
require_once __DIR__ . '/../includes/header.php';

$message = '';
$messageType = '';
$currentUser = getCurrentUser();

// Get user full data
$userData = dbFetchOne("SELECT * FROM users WHERE id = ?", [$currentUser['id']]);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_company') {
        updateSetting('company_name', sanitize($_POST['company_name']));
        updateSetting('company_email', sanitize($_POST['company_email']));
        updateSetting('company_phone', sanitize($_POST['company_phone']));
        updateSetting('company_address', sanitize($_POST['company_address']));
        updateSetting('low_stock_threshold', (int)$_POST['low_stock_threshold']);
        updateSetting('currency', sanitize($_POST['currency']));
        
        $message = 'Company settings updated successfully!';
        $messageType = 'success';
    } elseif ($action === 'update_profile') {
        $result = updateUserProfile($currentUser['id'], [
            'full_name' => sanitize($_POST['full_name']),
            'email' => sanitize($_POST['email'])
        ]);
        
        if ($result) {
            $message = 'Profile updated successfully!';
            $messageType = 'success';
            $userData = dbFetchOne("SELECT * FROM users WHERE id = ?", [$currentUser['id']]);
        } else {
            $message = 'Failed to update profile.';
            $messageType = 'danger';
        }
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        // Verify current password
        $user = dbFetchOne("SELECT password FROM users WHERE id = ?", [$currentUser['id']]);
        
        if (!password_verify($currentPassword, $user['password'])) {
            $message = 'Current password is incorrect!';
            $messageType = 'danger';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'New passwords do not match!';
            $messageType = 'danger';
        } elseif (strlen($newPassword) < 6) {
            $message = 'New password must be at least 6 characters!';
            $messageType = 'danger';
        } else {
            updateUserPassword($currentUser['id'], $newPassword);
            $message = 'Password changed successfully!';
            $messageType = 'success';
        }
    } elseif ($action === 'add_category') {
        $sql = "INSERT INTO categories (name, description) VALUES (?, ?)";
        dbExecute($sql, [sanitize($_POST['category_name']), sanitize($_POST['category_description'])]);
        $message = 'Category added successfully!';
        $messageType = 'success';
    } elseif ($action === 'delete_category') {
        $categoryId = (int)$_POST['category_id'];
        // Check if category has products
        $hasProducts = dbFetchOne("SELECT COUNT(*) as count FROM products WHERE category_id = ?", [$categoryId]);
        if ($hasProducts['count'] > 0) {
            $message = 'Cannot delete category with existing products!';
            $messageType = 'danger';
        } else {
            dbExecute("DELETE FROM categories WHERE id = ?", [$categoryId]);
            $message = 'Category deleted successfully!';
            $messageType = 'success';
        }
    }
}

// Get current settings
$settings = [
    'company_name' => getSetting('company_name', 'Core Inventory'),
    'company_email' => getSetting('company_email', ''),
    'company_phone' => getSetting('company_phone', ''),
    'company_address' => getSetting('company_address', ''),
    'low_stock_threshold' => getSetting('low_stock_threshold', 10),
    'currency' => getSetting('currency', 'USD')
];

// Get categories
$categories = getCategories();
?>

<?php if ($message): ?>
<div class="alert alert-<?= $messageType ?>">
    <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<!-- Tab Navigation -->
<div class="tabs">
    <button class="tab-btn active" onclick="showTab('company')">Company</button>
    <button class="tab-btn" onclick="showTab('profile')">Profile</button>
    <button class="tab-btn" onclick="showTab('password')">Password</button>
    <button class="tab-btn" onclick="showTab('categories')">Categories</button>
</div>

<!-- Company Settings Tab -->
<div id="tab-company" class="tab-content">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Company Settings</h3>
        </div>
        <form method="POST">
            <div class="card-body">
                <input type="hidden" name="action" value="update_company">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="company_name">Company Name</label>
                        <input type="text" class="form-control" id="company_name" name="company_name" 
                               value="<?= htmlspecialchars($settings['company_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="company_email">Company Email</label>
                        <input type="email" class="form-control" id="company_email" name="company_email" 
                               value="<?= htmlspecialchars($settings['company_email']) ?>">
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="company_phone">Phone Number</label>
                        <input type="tel" class="form-control" id="company_phone" name="company_phone" 
                               value="<?= htmlspecialchars($settings['company_phone']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="currency">Currency</label>
                        <select class="form-control" id="currency" name="currency">
                            <option value="USD" <?= $settings['currency'] === 'USD' ? 'selected' : '' ?>>USD ($)</option>
                            <option value="EUR" <?= $settings['currency'] === 'EUR' ? 'selected' : '' ?>>EUR (&euro;)</option>
                            <option value="GBP" <?= $settings['currency'] === 'GBP' ? 'selected' : '' ?>>GBP (&pound;)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="company_address">Address</label>
                    <textarea class="form-control" id="company_address" name="company_address" rows="2"><?= htmlspecialchars($settings['company_address']) ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="low_stock_threshold">Default Low Stock Threshold</label>
                    <input type="number" class="form-control" id="low_stock_threshold" name="low_stock_threshold" 
                           value="<?= (int)$settings['low_stock_threshold'] ?>" min="1" style="max-width: 200px;">
                    <small class="text-muted">Default minimum stock level for new products</small>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Profile Tab -->
<div id="tab-profile" class="tab-content hidden">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Profile Settings</h3>
        </div>
        <form method="POST">
            <div class="card-body">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control" id="username" value="<?= htmlspecialchars($userData['username']) ?>" disabled>
                        <small class="text-muted">Username cannot be changed</small>
                    </div>
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?= htmlspecialchars($userData['full_name']) ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?= htmlspecialchars($userData['email']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Role</label>
                    <input type="text" class="form-control" value="<?= ucfirst($userData['role']) ?>" disabled>
                </div>
                
                <div class="form-group">
                    <label>Account Created</label>
                    <input type="text" class="form-control" value="<?= formatDate($userData['created_at'], 'M d, Y H:i') ?>" disabled>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Update Profile</button>
            </div>
        </form>
    </div>
</div>

<!-- Password Tab -->
<div id="tab-password" class="tab-content hidden">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Change Password</h3>
        </div>
        <form method="POST">
            <div class="card-body">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required style="max-width: 400px;">
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6" style="max-width: 400px;">
                    <small class="text-muted">Minimum 6 characters</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required style="max-width: 400px;">
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Change Password</button>
            </div>
        </form>
    </div>
</div>

<!-- Categories Tab -->
<div id="tab-categories" class="tab-content hidden">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Product Categories</h3>
            <button class="btn btn-sm btn-primary" onclick="Modal.open('categoryModal')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Add Category
            </button>
        </div>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Products</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted" style="padding: 2rem;">No categories found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($categories as $cat): 
                        $productCount = dbFetchOne("SELECT COUNT(*) as count FROM products WHERE category_id = ?", [$cat['id']]);
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                        <td><?= htmlspecialchars($cat['description'] ?: '-') ?></td>
                        <td><?= $productCount['count'] ?></td>
                        <td>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this category?')">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" <?= $productCount['count'] > 0 ? 'disabled' : '' ?>>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    </svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal-overlay" id="categoryModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Add Category</h3>
            <button class="modal-close" onclick="Modal.close('categoryModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="add_category">
                
                <div class="form-group">
                    <label for="category_name">Category Name *</label>
                    <input type="text" class="form-control" id="category_name" name="category_name" required>
                </div>
                
                <div class="form-group">
                    <label for="category_description">Description</label>
                    <textarea class="form-control" id="category_description" name="category_description" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="Modal.close('categoryModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Category</button>
            </div>
        </form>
    </div>
</div>

<?php
$pageScripts = <<<'JS'
<script>
function showTab(tabId) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
    });
    
    // Remove active from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById('tab-' + tabId).classList.remove('hidden');
    
    // Set active button
    event.target.classList.add('active');
}
</script>
JS;

require_once __DIR__ . '/../includes/footer.php';
?>
