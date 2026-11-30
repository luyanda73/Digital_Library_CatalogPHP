<?php
/**
 * Book Details & Reservation Page
 */
require_once __DIR__ . '/includes/auth.php';

$pdo    = getDB();
$bookId = (int) ($_GET['id'] ?? 0);

if ($bookId <= 0) {
    setFlash('warning', 'Book not found.');
    redirect('catalog.php');
}

// Fetch book details along with category name
$stmt = $pdo->prepare("
    SELECT b.*, c.name AS category_name
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    WHERE b.id = ?
    LIMIT 1
");
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('warning', 'The requested book does not exist.');
    redirect('catalog.php');
}

$isAvailable = ($book['status'] === 'available' && (int) $book['available_copies'] > 0);
$user        = currentUser();
$existingRes = null;

if (isStudent()) {
    $resCheck = $pdo->prepare("
        SELECT id, status, reserved_at
        FROM reservations
        WHERE user_id = ? AND book_id = ? AND status IN ('pending', 'approved')
        ORDER BY reserved_at DESC
        LIMIT 1
    ");
    $resCheck->execute([$user['id'], $bookId]);
    $existingRes = $resCheck->fetch();
}

// Handle book reservation submission (Students only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reserve') {
    requireStudent();

    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid request token. Please try again.');
        redirect('book.php?id=' . $bookId);
    }

    $notes = trim($_POST['notes'] ?? '');
    if (mb_strlen($notes) > 255) {
        $notes = mb_substr($notes, 0, 255);
    }

    if (!$isAvailable) {
        setFlash('danger', 'Sorry, this book is currently unavailable for reservation.');
        redirect('book.php?id=' . $bookId);
    }

    if ($existingRes) {
        setFlash('warning', 'You already have an active (' . $existingRes['status'] . ') reservation for this book.');
        redirect('book.php?id=' . $bookId);
    }

    $insert = $pdo->prepare("
        INSERT INTO reservations (user_id, book_id, status, notes)
        VALUES (?, ?, 'pending', ?)
    ");
    $insert->execute([$user['id'], $bookId, $notes !== '' ? $notes : null]);

    setFlash('success', 'Reservation submitted! Your request is now pending administrator approval.');
    redirect('student/reservations.php');
}

$pageTitle = $book['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= e(baseUrl('index.php')) ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= e(baseUrl('catalog.php')) ?>">Catalog</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($book['title']) ?></li>
        </ol>
    </nav>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="row g-0">
            <!-- Cover Column -->
            <div class="col-md-4 col-lg-3 bg-light d-flex align-items-center justify-content-center p-4">
                <img src="<?= e(coverUrl($book['cover_image'])) ?>" alt="<?= e($book['title']) ?>" class="img-fluid rounded-3 shadow book-detail-cover">
            </div>

            <!-- Details Column -->
            <div class="col-md-8 col-lg-9">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2">
                            <i class="bi bi-tag me-1"></i><?= e($book['category_name'] ?? 'Uncategorized') ?>
                        </span>
                        <span class="badge px-3 py-2 <?= $isAvailable ? 'bg-success' : 'bg-danger' ?>">
                            <i class="bi <?= $isAvailable ? 'bi-check-circle' : 'bi-x-circle' ?> me-1"></i>
                            <?= $isAvailable ? 'Available for Reservation' : 'Currently Unavailable' ?>
                        </span>
                    </div>

                    <h1 class="section-heading mb-1"><?= e($book['title']) ?></h1>
                    <p class="fs-5 text-muted mb-4">by <?= e($book['author']) ?></p>

                    <!-- Metadata Grid -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-sm-3">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <div class="small text-muted">Available Copies</div>
                                <div class="fw-bold fs-5"><?= (int) $book['available_copies'] ?> / <?= (int) $book['total_copies'] ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <div class="small text-muted">ISBN</div>
                                <div class="fw-semibold text-break"><?= e($book['isbn'] ?: 'N/A') ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <div class="small text-muted">Published Year</div>
                                <div class="fw-semibold"><?= e((string) ($book['publication_year'] ?: 'N/A')) ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <div class="small text-muted">Publisher</div>
                                <div class="fw-semibold"><?= e($book['publisher'] ?: 'N/A') ?></div>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold text-uppercase small text-muted mb-2">About This Book</h6>
                    <p class="text-secondary lh-lg mb-4">
                        <?= nl2br(e($book['description'] ?: 'No description provided for this title.')) ?>
                    </p>

                    <hr class="my-4">

                    <!-- Contextual Action Area -->
                    <?php if (isStudent()): ?>
                        <?php if ($existingRes): ?>
                            <div class="alert alert-info d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-0">
                                <div>
                                    <i class="bi bi-info-circle-fill me-2"></i>
                                    You currently have a <strong class="text-uppercase"><?= e($existingRes['status']) ?></strong> reservation for this book.
                                </div>
                                <a href="<?= e(baseUrl('student/reservations.php')) ?>" class="btn btn-sm btn-primary text-nowrap">
                                    View My Reservations
                                </a>
                            </div>
                        <?php elseif ($isAvailable): ?>
                            <form method="POST" action="" class="row g-3 align-items-end">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="reserve">
                                <div class="col-md-8">
                                    <label for="notes" class="form-label small fw-semibold text-muted">Optional Note for Librarian</label>
                                    <input type="text" id="notes" name="notes" class="form-control" maxlength="255" placeholder="e.g., Will pick up tomorrow morning">
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                        <i class="bi bi-bookmark-plus me-1"></i>Reserve Book
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <button class="btn btn-secondary" disabled>
                                <i class="bi bi-slash-circle me-1"></i>Currently Unavailable
                            </button>
                        <?php endif; ?>
                    <?php elseif (isAdmin()): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= e(baseUrl('admin/book_form.php?id=' . (int) $book['id'])) ?>" class="btn btn-primary">
                                <i class="bi bi-pencil-square me-1"></i>Edit Book
                            </a>
                            <a href="<?= e(baseUrl('admin/books.php')) ?>" class="btn btn-outline-secondary">
                                Manage All Books
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <a href="<?= e(baseUrl('login.php')) ?>" class="btn btn-primary px-4">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Login to Reserve This Book
                            </a>
                            <span class="text-muted small">
                                Don't have an account? <a href="<?= e(baseUrl('register.php')) ?>">Register as a student</a>.
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
