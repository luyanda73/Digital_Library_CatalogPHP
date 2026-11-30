<?php
/**
 * Home / Landing Page
 */
require_once __DIR__ . '/includes/auth.php';

$pdo = getDB();

// Fetch quick library statistics
$stats = [
    'books'      => (int) $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn(),
    'available'  => (int) $pdo->query("SELECT COALESCE(SUM(available_copies), 0) FROM books WHERE status = 'available'")->fetchColumn(),
    'categories' => (int) $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
];

// Fetch categories with book counts
$categories = $pdo->query("
    SELECT c.id, c.name, COUNT(b.id) AS book_count
    FROM categories c
    LEFT JOIN books b ON b.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY c.name ASC
")->fetchAll();

// Fetch latest 6 books for the featured section
$featuredBooks = $pdo->query("
    SELECT b.*, c.name AS category_name
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    ORDER BY b.created_at DESC, b.id DESC
    LIMIT 6
")->fetchAll();

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section py-5">
    <div class="container py-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge rounded-pill text-bg-warning text-dark fw-semibold px-3 py-2 mb-3">
                    <i class="bi bi-stars me-1"></i>Digital Library Catalog &amp; Reservation System
                </span>
                <h1 class="display-5 fw-bold mb-3 hero-title">Discover, Browse &amp; Reserve Books Effortlessly</h1>
                <p class="lead text-light-emphasis mb-4">
                    Explore our curated academic and general collection, check real-time book availability, and reserve your next read in seconds.
                </p>

                <!-- Quick Search Bar -->
                <form action="<?= e(baseUrl('catalog.php')) ?>" method="GET" class="hero-search-form bg-white p-2 rounded-3 shadow">
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-transparent border-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="q" class="form-control border-0 shadow-none" placeholder="Search by book title or author...">
                        <button class="btn btn-primary px-4 rounded-2 fw-semibold" type="submit">Search</button>
                    </div>
                </form>

                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="<?= e(baseUrl('catalog.php')) ?>" class="btn btn-outline-light px-4">
                        <i class="bi bi-collection me-1"></i>Browse Full Catalog
                    </a>
                    <?php if (!isLoggedIn()): ?>
                        <a href="<?= e(baseUrl('register.php')) ?>" class="btn btn-warning text-dark fw-semibold px-4">
                            <i class="bi bi-person-plus me-1"></i>Create Student Account
                        </a>
                    <?php elseif (isStudent()): ?>
                        <a href="<?= e(baseUrl('student/dashboard.php')) ?>" class="btn btn-warning text-dark fw-semibold px-4">
                            <i class="bi bi-speedometer2 me-1"></i>Go to My Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= e(baseUrl('admin/dashboard.php')) ?>" class="btn btn-warning text-dark fw-semibold px-4">
                            <i class="bi bi-shield-lock me-1"></i>Go to Admin Dashboard
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="hero-stat-card p-4 rounded-4 h-100">
                            <i class="bi bi-book fs-2 text-warning mb-2 d-block"></i>
                            <div class="display-6 fw-bold text-white"><?= $stats['books'] ?></div>
                            <div class="small text-white-50">Catalog Titles</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="hero-stat-card p-4 rounded-4 h-100">
                            <i class="bi bi-check2-circle fs-2 text-warning mb-2 d-block"></i>
                            <div class="display-6 fw-bold text-white"><?= $stats['available'] ?></div>
                            <div class="small text-white-50">Copies Available</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="hero-stat-card p-4 rounded-4 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="h3 fw-bold text-white mb-0"><?= $stats['categories'] ?> Subject Categories</div>
                                <div class="small text-white-50">Organized for quick discovery and reservation</div>
                            </div>
                            <i class="bi bi-tags fs-1 text-warning opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Strip -->
<section class="py-4 bg-white border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="fw-semibold text-muted small text-uppercase me-2">Browse by Category:</span>
            <a href="<?= e(baseUrl('catalog.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill">All Books</a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(baseUrl('catalog.php?category=' . (int) $cat['id'])) ?>" class="btn btn-sm btn-light border rounded-pill category-pill">
                    <?= e($cat['name']) ?>
                    <span class="badge text-bg-secondary ms-1 rounded-pill"><?= (int) $cat['book_count'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Books Grid -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="section-heading mb-1">Featured Books</h2>
                <p class="text-muted mb-0">Recently added titles ready to explore and reserve</p>
            </div>
            <a href="<?= e(baseUrl('catalog.php')) ?>" class="btn btn-outline-primary btn-sm">
                View All <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <?php if (empty($featuredBooks)): ?>
            <div class="card border-0 shadow-sm text-center p-5">
                <i class="bi bi-journal-x fs-1 text-muted mb-2"></i>
                <h5>No books in the catalog yet</h5>
                <p class="text-muted mb-0">Log in as an administrator to add books to the library.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($featuredBooks as $book): ?>
                    <?php $isAvail = ($book['status'] === 'available' && (int) $book['available_copies'] > 0); ?>
                    <div class="col-sm-6 col-lg-4">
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
                                <h5 class="card-title mb-1 book-title-clamp"><?= e($book['title']) ?></h5>
                                <p class="text-muted small mb-3">by <?= e($book['author']) ?></p>
                                <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="small text-muted">
                                        <i class="bi bi-calendar3 me-1"></i><?= e((string) ($book['publication_year'] ?? 'N/A')) ?>
                                    </span>
                                    <a href="<?= e(baseUrl('book.php?id=' . (int) $book['id'])) ?>" class="btn btn-sm btn-primary">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
