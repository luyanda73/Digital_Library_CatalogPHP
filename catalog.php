<?php
/**
 * Browse & Search Books Catalog (Accessible to Students, Admins, and Guests)
 */
require_once __DIR__ . '/includes/auth.php';

$pdo = getDB();

$search       = trim($_GET['q'] ?? '');
$categoryId   = (int) ($_GET['category'] ?? 0);
$availability = $_GET['availability'] ?? '';

// Fetch all categories for the filter dropdown
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

// Build dynamic prepared SQL query safely
$sql = "
    SELECT b.*, c.name AS category_name
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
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

if ($availability === 'available') {
    $sql .= " AND b.status = 'available' AND b.available_copies > 0";
} elseif ($availability === 'unavailable') {
    $sql .= " AND (b.status = 'unavailable' OR b.available_copies <= 0)";
}

$sql .= " ORDER BY b.title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$pageTitle = 'Book Catalog';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="section-heading mb-1">Library Catalog</h1>
            <p class="text-muted mb-0">Search books by title, author, ISBN, or category and check real-time availability.</p>
        </div>
        <span class="badge text-bg-light border px-3 py-2 fs-6">
            Showing <strong><?= count($books) ?></strong> <?= count($books) === 1 ? 'book' : 'books' ?>
        </span>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="q" class="form-label small fw-semibold text-muted mb-1">Search Title, Author, or ISBN</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="q" name="q" class="form-control" value="<?= e($search) ?>" placeholder="e.g., Clean Code, Robert Martin...">
                    </div>
                </div>

                <div class="col-md-3">
                    <label for="category" class="form-label small fw-semibold text-muted mb-1">Category</label>
                    <select id="category" name="category" class="form-select">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="availability" class="form-label small fw-semibold text-muted mb-1">Availability</label>
                    <select id="availability" name="availability" class="form-select">
                        <option value="">Any Status</option>
                        <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Available Only</option>
                        <option value="unavailable" <?= $availability === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                    <?php if ($search !== '' || $categoryId > 0 || $availability !== ''): ?>
                        <a href="<?= e(baseUrl('catalog.php')) ?>" class="btn btn-outline-secondary" title="Reset filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Books Grid -->
    <?php if (empty($books)): ?>
        <div class="card border-0 shadow-sm rounded-4 text-center p-5">
            <i class="bi bi-search fs-1 text-muted mb-3"></i>
            <h5 class="fw-bold">No matching books found</h5>
            <p class="text-muted mb-3">Try adjusting your search keywords or clearing the category filter.</p>
            <div>
                <a href="<?= e(baseUrl('catalog.php')) ?>" class="btn btn-outline-primary">Show All Books</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($books as $book): ?>
                <?php $isAvail = ($book['status'] === 'available' && (int) $book['available_copies'] > 0); ?>
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="card book-card h-100 border-0 shadow-sm">
                        <div class="book-cover-wrap">
                            <img src="<?= e(coverUrl($book['cover_image'])) ?>" alt="<?= e($book['title']) ?>" class="book-cover-img">
                            <span class="badge availability-badge <?= $isAvail ? 'bg-success' : 'bg-danger' ?>">
                                <?= $isAvail ? 'Available (' . (int) $book['available_copies'] . ')' : 'Unavailable' ?>
                            </span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2">
                                <span class="badge bg-primary-subtle text-primary-emphasis fw-medium">
                                    <?= e($book['category_name'] ?? 'Uncategorized') ?>
                                </span>
                            </div>
                            <h6 class="card-title fw-bold mb-1 book-title-clamp"><?= e($book['title']) ?></h6>
                            <p class="text-muted small mb-3">by <?= e($book['author']) ?></p>

                            <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                                <span class="small text-muted">
                                    <?= (int) $book['available_copies'] ?>/<?= (int) $book['total_copies'] ?> copies
                                </span>
                                <a href="<?= e(baseUrl('book.php?id=' . (int) $book['id'])) ?>" class="btn btn-sm btn-primary">
                                    Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
