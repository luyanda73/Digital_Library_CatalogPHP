<?php
/**
 * Admin Manage Categories (CRUD: Create, Read, Update, Delete)
 */
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo = getDB();

// Handle Add / Edit / Delete Category POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid form submission. Please try again.');
        redirect('admin/categories.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id          = (int) ($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '') {
            setFlash('danger', 'Category name is required.');
            redirect('admin/categories.php' . ($action === 'edit' ? '?edit=' . $id : ''));
        }

        // Check for duplicate category name
        $checkSql = $action === 'edit'
            ? "SELECT id FROM categories WHERE name = ? AND id != ? LIMIT 1"
            : "SELECT id FROM categories WHERE name = ? LIMIT 1";
        $check = $pdo->prepare($checkSql);
        $check->execute($action === 'edit' ? [$name, $id] : [$name]);

        if ($check->fetch()) {
            setFlash('danger', 'A category named "' . $name . '" already exists.');
            redirect('admin/categories.php' . ($action === 'edit' ? '?edit=' . $id : ''));
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->execute([$name, $description !== '' ? $description : null]);
            setFlash('success', 'Category "' . $name . '" added successfully.');
        } else {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $description !== '' ? $description : null, $id]);
            setFlash('success', 'Category "' . $name . '" updated successfully.');
        }
    } elseif ($action === 'delete') {
        $id   = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() > 0) {
            setFlash('success', 'Category deleted. Any books in that category are now uncategorized.');
        }
    }

    redirect('admin/categories.php');
}

// Check if editing an existing category
$editCategory = null;
if (isset($_GET['edit'])) {
    $editStmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
    $editStmt->execute([(int) $_GET['edit']]);
    $editCategory = $editStmt->fetch() ?: null;
}

// Fetch all categories with their book count
$categories = $pdo->query("
    SELECT c.*, COUNT(b.id) AS book_count
    FROM categories c
    LEFT JOIN books b ON b.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name ASC
")->fetchAll();

$pageTitle = 'Manage Categories';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="mb-4">
        <h1 class="section-heading mb-1">Manage Categories</h1>
        <p class="text-muted mb-0">Organize books into clear subject categories for easier student browsing.</p>
    </div>

    <div class="row g-4">
        <!-- Add / Edit Category Form -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi <?= $editCategory ? 'bi-pencil-square text-primary' : 'bi-plus-circle text-primary' ?> me-2"></i>
                        <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="<?= $editCategory ? 'edit' : 'add' ?>">
                        <?php if ($editCategory): ?>
                            <input type="hidden" name="id" value="<?= (int) $editCategory['id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" class="form-control" value="<?= e($editCategory['name'] ?? '') ?>" placeholder="e.g., Data Science" required>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold">Description</label>
                            <textarea id="description" name="description" rows="3" class="form-control" maxlength="255" placeholder="Short description of this subject..."><?= e($editCategory['description'] ?? '') ?></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary fw-semibold">
                                <?= $editCategory ? 'Update Category' : 'Add Category' ?>
                            </button>
                            <?php if ($editCategory): ?>
                                <a href="<?= e(baseUrl('admin/categories.php')) ?>" class="btn btn-outline-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Categories Table -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">All Categories</h5>
                    <span class="badge text-bg-light border"><?= count($categories) ?> total</span>
                </div>
                <?php if (empty($categories)): ?>
                    <div class="card-body text-center p-5 text-muted">
                        No categories created yet. Use the form on the left to add one.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th class="text-center">Books</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($cat['name']) ?></td>
                                        <td class="small text-muted"><?= e($cat['description'] ?: '—') ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3">
                                                <?= (int) $cat['book_count'] ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="<?= e(baseUrl('admin/categories.php?edit=' . (int) $cat['id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" action="" class="d-inline" data-confirm="Delete category &quot;<?= e($cat['name']) ?>&quot;? Books in this category will remain in the catalog as uncategorized.">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
