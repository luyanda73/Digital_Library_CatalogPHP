<?php
/**
 * Admin Dashboard — Library Overview Statistics & Quick Actions
 */
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo = getDB();

// Gather dashboard statistics
$stats = [
    'total_books'        => (int) $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn(),
    'available_copies'   => (int) $pdo->query("SELECT COALESCE(SUM(available_copies), 0) FROM books WHERE status = 'available'")->fetchColumn(),
    'total_categories'   => (int) $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'total_students'     => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'pending_res'        => (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn(),
    'approved_res'       => (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'approved'")->fetchColumn(),
];

// Fetch recent pending reservations for quick review
$pendingReservations = $pdo->query("
    SELECT r.*, u.full_name AS student_name, u.student_id, b.title AS book_title, b.available_copies, b.status AS book_status
    FROM reservations r
    INNER JOIN users u ON u.id = r.user_id
    INNER JOIN books b ON b.id = r.book_id
    WHERE r.status = 'pending'
    ORDER BY r.reserved_at ASC
    LIMIT 6
")->fetchAll();

// Fetch recently added books
$recentBooks = $pdo->query("
    SELECT b.*, c.name AS category_name
    FROM books b
    LEFT JOIN categories c ON c.id = b.category_id
    ORDER BY b.created_at DESC, b.id DESC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Top Header & Quick Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <span class="badge bg-primary-subtle text-primary-emphasis mb-1">Admin Module</span>
            <h1 class="section-heading mb-1">Library Dashboard</h1>
            <p class="text-muted mb-0">Monitor catalog inventory, student activity, and reservation requests.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(baseUrl('admin/book_form.php')) ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Add Book
            </a>
            <a href="<?= e(baseUrl('admin/categories.php')) ?>" class="btn btn-outline-primary">
                <i class="bi bi-tags me-1"></i>Categories
            </a>
            <a href="<?= e(baseUrl('admin/reservations.php')) ?>" class="btn btn-outline-secondary">
                <i class="bi bi-journal-check me-1"></i>Reservations
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Books</span>
                        <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-book"></i></span>
                    </div>
                    <div class="h3 fw-bold mb-0"><?= $stats['total_books'] ?></div>
                    <a href="<?= e(baseUrl('admin/books.php')) ?>" class="small text-decoration-none">Manage &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Avail. Copies</span>
                        <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-check2-all"></i></span>
                    </div>
                    <div class="h3 fw-bold mb-0"><?= $stats['available_copies'] ?></div>
                    <span class="small text-muted">Ready to reserve</span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Categories</span>
                        <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-tags"></i></span>
                    </div>
                    <div class="h3 fw-bold mb-0"><?= $stats['total_categories'] ?></div>
                    <a href="<?= e(baseUrl('admin/categories.php')) ?>" class="small text-decoration-none">Manage &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Students</span>
                        <span class="stat-icon bg-secondary-subtle text-secondary"><i class="bi bi-people"></i></span>
                    </div>
                    <div class="h3 fw-bold mb-0"><?= $stats['total_students'] ?></div>
                    <a href="<?= e(baseUrl('admin/students.php')) ?>" class="small text-decoration-none">View list &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Pending</span>
                        <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></span>
                    </div>
                    <div class="h3 fw-bold mb-0"><?= $stats['pending_res'] ?></div>
                    <a href="<?= e(baseUrl('admin/reservations.php?status=pending')) ?>" class="small text-decoration-none">Review &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Approved</span>
                        <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-bookmark-check"></i></span>
                    </div>
                    <div class="h3 fw-bold mb-0"><?= $stats['approved_res'] ?></div>
                    <a href="<?= e(baseUrl('admin/reservations.php?status=approved')) ?>" class="small text-decoration-none">View &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Pending Reservations Queue -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-hourglass-split text-warning me-2"></i>Pending Reservation Requests
                    </h5>
                    <a href="<?= e(baseUrl('admin/reservations.php')) ?>" class="btn btn-sm btn-outline-primary">All Reservations</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($pendingReservations)): ?>
                        <div class="text-center p-5">
                            <i class="bi bi-check2-circle fs-1 text-success mb-2 d-block"></i>
                            <p class="text-muted mb-0">All caught up! No pending reservations right now.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student</th>
                                        <th>Book</th>
                                        <th>Date</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingReservations as $res): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold"><?= e($res['student_name']) ?></div>
                                                <small class="text-muted"><?= e($res['student_id'] ?: '') ?></small>
                                            </td>
                                            <td>
                                                <div class="fw-medium"><?= e($res['book_title']) ?></div>
                                                <small class="text-muted"><?= (int) $res['available_copies'] ?> copies avail.</small>
                                            </td>
                                            <td class="small text-muted text-nowrap">
                                                <?= e(date('M d, Y', strtotime($res['reserved_at']))) ?>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <form method="POST" action="<?= e(baseUrl('admin/reservations.php')) ?>" class="d-inline">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="reservation_id" value="<?= (int) $res['id'] ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <input type="hidden" name="return_to" value="dashboard">
                                                    <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" action="<?= e(baseUrl('admin/reservations.php')) ?>" class="d-inline" data-confirm="Reject this reservation request?">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="reservation_id" value="<?= (int) $res['id'] ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <input type="hidden" name="return_to" value="dashboard">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Reject">
                                                        <i class="bi bi-x-lg"></i>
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

        <!-- Recently Added Books -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-book text-primary me-2"></i>Recent Books</h5>
                    <a href="<?= e(baseUrl('admin/books.php')) ?>" class="btn btn-sm btn-outline-primary">Manage Books</a>
                </div>
                <div class="list-group list-group-flush">
                    <?php if (empty($recentBooks)): ?>
                        <div class="p-4 text-center text-muted">No books added yet.</div>
                    <?php else: ?>
                        <?php foreach ($recentBooks as $book): ?>
                            <?php $isAvail = ($book['status'] === 'available' && (int) $book['available_copies'] > 0); ?>
                            <div class="list-group-item d-flex align-items-center gap-3 py-3">
                                <img src="<?= e(coverUrl($book['cover_image'])) ?>" alt="<?= e($book['title']) ?>" class="mini-book-thumb rounded">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate"><?= e($book['title']) ?></div>
                                    <div class="small text-muted text-truncate"><?= e($book['author']) ?> &bull; <?= e($book['category_name'] ?? 'Uncategorized') ?></div>
                                </div>
                                <span class="badge <?= $isAvail ? 'bg-success' : 'bg-danger' ?>">
                                    <?= (int) $book['available_copies'] ?>/<?= (int) $book['total_copies'] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
