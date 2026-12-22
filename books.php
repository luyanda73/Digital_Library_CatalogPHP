<?php
/**
 * Admin Manage Books — View, Search, Toggle Availability & Delete Books
 */
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo = getDB();

// Handle POST actions (Delete book or Toggle book availability)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid form submission. Please try again.');
        redirect('admin/books.php');
    }

    $action = $_POST['action'] ?? '';
    $bookId = (int) ($_POST['book_id'] ?? 0);

    if ($action === 'delete' && $bookId > 0) {
        // Fetch cover path before deletion to clean up uploaded file if applicable
        $stmt = $pdo->prepare("SELECT title, cover_image FROM books WHERE id = ? LIMIT 1");
        $stmt->execute([$bookId]);
        $book = $stmt->fetch();

        if ($book) {
            $del = $pdo->prepare("DELETE FROM books WHERE id = ?");
            $del->execute([$bookId]);

            // Delete custom uploaded cover image if stored in uploads/covers/
            if (!empty($book['cover_image']) && str_starts_with($book['cover_image'], 'uploads/covers/')) {
                $filePath = __DIR__ . '/../' . $book['cover_image'];
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }

            setFlash('success', 'Book "' . $book['title'] . '" has been deleted.');
        }
    } elseif ($action === 'toggle_availability' && $bookId > 0) {
        $stmt = $pdo->prepare("SELECT id, title, total_copies, available_copies, status FROM books WHERE id = ? LIMIT 1");
        $stmt->execute([$bookId]);
        $book = $stmt->fetch();

        if ($book) {
            if ($book['status'] === 'available') {
                // Mark as unavailable
                $upd = $pdo->prepare("UPDATE books SET status = 'unavailable' WHERE id = ?");
                $upd->execute([$bookId]);
                setFlash('info', '"' . $book['title'] . '" marked as Unavailable.');
            } else {
                // Mark as available (ensure at least 1 copy is available)
                $newCopies = max(1, (int) $book['available_copies']);
                $newTotal  = max((int) $book['total_copies'], $newCopies);
                $upd = $pdo->prepare("UPDATE books SET status = 'available', available_copies = ?, total_copies = ? WHERE id = ?");
                $upd->execute([$newCopies, $newTotal, $bookId]);
                setFlash('success', '"' . $book['title'] . '" marked as Available (' . $newCopies . ' copies).');
            }
        }
    }

    redirect('admin/books.php');
}

// Search & Filter parameters
$search     = trim($_GET['q'] ?? '');
$categoryId = (int) ($_GET['category'] ?? 0);
$status     = $_GET['status'] ?? '';

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$sql = "
    SELECT b.*, c.name AS category_name
    FROM books b
    LEFT JOIN categories c ON c.id = b.category_id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($categoryId > 0) {
    $sql .= " AND b.category_id = ?";
    $params[] = $categoryId;
}

if ($status === 'available' || $status === 'unavailable') {
    $sql .= " AND b.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY b.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$pageTitle = 'Manage Books';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="section-heading mb-1">Manage Books</h1>
            <p class="text-muted mb-0">Add, edit, delete books and control book availability across the catalog.</p>
        </div>
        <a href="<?= e(baseUrl('admin/book_form.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>Add New Book
        </a>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search by title, author, or ISBN...">
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
                        <option value="unavailable" <?= $status === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                    <?php if ($search !== '' || $categoryId > 0 || $status !== ''): ?>
                        <a href="<?= e(baseUrl('admin/books.php')) ?>" class="btn btn-outline-secondary" title="Clear"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Books Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if (empty($books)): ?>
            <div class="card-body text-center p-5">
                <i class="bi bi-book fs-1 text-muted mb-2 d-block"></i>
                <h5 class="fw-bold">No books found</h5>
                <p class="text-muted mb-3">Add your first book or clear the active filters.</p>
                <a href="<?= e(baseUrl('admin/book_form.php')) ?>" class="btn btn-primary">Add Book</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Book</th>
                            <th>Category</th>
                            <th>ISBN</th>
                            <th>Copies</th>
                            <th>Availability</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                            <?php $isAvail = ($book['status'] === 'available' && (int) $book['available_copies'] > 0); ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= e(coverUrl($book['cover_image'])) ?>" alt="<?= e($book['title']) ?>" class="mini-book-thumb rounded">
                                        <div>
                                            <a href="<?= e(baseUrl('book.php?id=' . (int) $book['id'])) ?>" class="fw-semibold text-decoration-none text-dark d-block">
                                                <?= e($book['title']) ?>
                                            </a>
                                            <small class="text-muted"><?= e($book['author']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($book['category_name'] ?? 'Uncategorized') ?></span>
                                </td>
                                <td class="small text-muted"><?= e($book['isbn'] ?: '—') ?></td>
                                <td class="fw-semibold">
                                    <?= (int) $book['available_copies'] ?> / <?= (int) $book['total_copies'] ?>
                                </td>
                                <td>
                                    <span class="badge <?= $isAvail ? 'bg-success' : 'bg-danger' ?> text-capitalize">
                                        <?= $isAvail ? 'Available' : 'Unavailable' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <form method="POST" action="" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_availability">
                                        <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                                        <button type="submit" class="btn btn-sm <?= $book['status'] === 'available' ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= $book['status'] === 'available' ? 'Mark Unavailable' : 'Mark Available' ?>">
                                            <i class="bi <?= $book['status'] === 'available' ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                                        </button>
                                    </form>
                                    <a href="<?= e(baseUrl('book.php?id=' . (int) $book['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="View Book">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= e(baseUrl('admin/book_form.php?id=' . (int) $book['id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit Book">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="" class="d-inline" data-confirm="Delete &quot;<?= e($book['title']) ?>&quot;? Associated reservations will also be removed.">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Book">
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
