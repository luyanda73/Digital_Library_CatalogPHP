<?php
/**
 * Admin Add / Edit Book Form (CRUD Create & Update + Cover Upload)
 */
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo        = getDB();
$bookId     = (int) ($_GET['id'] ?? 0);
$isEdit     = $bookId > 0;
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

// Default form values
$book = [
    'title'            => '',
    'author'           => '',
    'isbn'             => '',
    'category_id'      => '',
    'publication_year' => '',
    'publisher'        => '',
    'description'      => '',
    'cover_image'      => 'assets/images/covers/default-cover.svg',
    'total_copies'     => 1,
    'available_copies' => 1,
    'status'           => 'available',
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ? LIMIT 1");
    $stmt->execute([$bookId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        setFlash('warning', 'Book not found.');
        redirect('admin/books.php');
    }
    $book = $existing;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $book['title']            = trim($_POST['title'] ?? '');
        $book['author']           = trim($_POST['author'] ?? '');
        $book['isbn']             = trim($_POST['isbn'] ?? '');
        $book['category_id']      = (int) ($_POST['category_id'] ?? 0) ?: null;
        $book['publication_year'] = trim($_POST['publication_year'] ?? '') !== '' ? (int) $_POST['publication_year'] : null;
        $book['publisher']        = trim($_POST['publisher'] ?? '');
        $book['description']      = trim($_POST['description'] ?? '');
        $book['total_copies']     = max(1, (int) ($_POST['total_copies'] ?? 1));
        $book['available_copies'] = max(0, (int) ($_POST['available_copies'] ?? 1));
        $book['status']           = ($_POST['status'] ?? 'available') === 'unavailable' ? 'unavailable' : 'available';

        $coverPathInput = trim($_POST['cover_image_url'] ?? '');
        $coverPath      = $coverPathInput !== '' ? $coverPathInput : ($book['cover_image'] ?: 'assets/images/covers/default-cover.svg');

        if ($book['title'] === '') {
            $errors[] = 'Book title is required.';
        }
        if ($book['author'] === '') {
            $errors[] = 'Author name is required.';
        }
        if ($book['available_copies'] > $book['total_copies']) {
            $errors[] = 'Available copies cannot exceed total copies.';
        }
        if ($book['publication_year'] !== null && ($book['publication_year'] < 1000 || $book['publication_year'] > (int) date('Y') + 1)) {
            $errors[] = 'Please enter a valid publication year.';
        }

        // Automatically mark unavailable when 0 copies remain
        if ($book['available_copies'] === 0) {
            $book['status'] = 'unavailable';
        }

        // Handle optional cover image file upload
        if (empty($errors) && isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['cover_file']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Failed to upload cover image. Please try again.';
            } elseif ($_FILES['cover_file']['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Cover image must be 2 MB or smaller.';
            } else {
                $ext = strtolower(pathinfo($_FILES['cover_file']['name'], PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

                if (!in_array($ext, $allowedExts, true)) {
                    $errors[] = 'Cover image must be a JPG, PNG, WEBP, or GIF file.';
                } elseif (@getimagesize($_FILES['cover_file']['tmp_name']) === false) {
                    $errors[] = 'Uploaded file is not a valid image.';
                } else {
                    $uploadDir = __DIR__ . '/../uploads/covers/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $newFileName = 'book_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $destination = $uploadDir . $newFileName;

                    if (move_uploaded_file($_FILES['cover_file']['tmp_name'], $destination)) {
                        $coverPath = 'uploads/covers/' . $newFileName;
                    } else {
                        $errors[] = 'Could not save uploaded cover image.';
                    }
                }
            }
        }

        // Check unique ISBN if provided
        if (empty($errors) && $book['isbn'] !== '') {
            $isbnCheckSql = $isEdit
                ? "SELECT id FROM books WHERE isbn = ? AND id != ? LIMIT 1"
                : "SELECT id FROM books WHERE isbn = ? LIMIT 1";
            $isbnCheck = $pdo->prepare($isbnCheckSql);
            $isbnCheck->execute($isEdit ? [$book['isbn'], $bookId] : [$book['isbn']]);

            if ($isbnCheck->fetch()) {
                $errors[] = 'Another book with this ISBN already exists.';
            }
        }

        if (empty($errors)) {
            $book['cover_image'] = $coverPath;

            if ($isEdit) {
                $stmt = $pdo->prepare("
                    UPDATE books
                    SET title = ?, author = ?, isbn = ?, category_id = ?, publication_year = ?,
                        publisher = ?, description = ?, cover_image = ?, total_copies = ?,
                        available_copies = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $book['title'],
                    $book['author'],
                    $book['isbn'] !== '' ? $book['isbn'] : null,
                    $book['category_id'],
                    $book['publication_year'],
                    $book['publisher'] !== '' ? $book['publisher'] : null,
                    $book['description'] !== '' ? $book['description'] : null,
                    $book['cover_image'],
                    $book['total_copies'],
                    $book['available_copies'],
                    $book['status'],
                    $bookId,
                ]);
                setFlash('success', 'Book "' . $book['title'] . '" updated successfully.');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO books
                        (title, author, isbn, category_id, publication_year, publisher, description, cover_image, total_copies, available_copies, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $book['title'],
                    $book['author'],
                    $book['isbn'] !== '' ? $book['isbn'] : null,
                    $book['category_id'],
                    $book['publication_year'],
                    $book['publisher'] !== '' ? $book['publisher'] : null,
                    $book['description'] !== '' ? $book['description'] : null,
                    $book['cover_image'],
                    $book['total_copies'],
                    $book['available_copies'],
                    $book['status'],
                ]);
                setFlash('success', 'Book "' . $book['title'] . '" added to the catalog.');
            }

            redirect('admin/books.php');
        }
    }
}

$pageTitle = $isEdit ? 'Edit Book' : 'Add New Book';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="section-heading mb-1"><?= $isEdit ? 'Edit Book' : 'Add New Book' ?></h1>
            <p class="text-muted mb-0">Fill in the book metadata, inventory copies, and cover image.</p>
        </div>
        <a href="<?= e(baseUrl('admin/books.php')) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to Books
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger rounded-3">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="row g-4">
            <!-- Main Book Details -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="title" class="form-label fw-semibold">Book Title <span class="text-danger">*</span></label>
                                <input type="text" id="title" name="title" class="form-control" value="<?= e($book['title']) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="author" class="form-label fw-semibold">Author <span class="text-danger">*</span></label>
                                <input type="text" id="author" name="author" class="form-control" value="<?= e($book['author']) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="category_id" class="form-label fw-semibold">Category</label>
                                <select id="category_id" name="category_id" class="form-select">
                                    <option value="0">— Select Category —</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $book['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                                            <?= e($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="isbn" class="form-label fw-semibold">ISBN</label>
                                <input type="text" id="isbn" name="isbn" class="form-control" value="<?= e($book['isbn']) ?>" placeholder="978-0132350884">
                            </div>

                            <div class="col-md-4">
                                <label for="publication_year" class="form-label fw-semibold">Publication Year</label>
                                <input type="number" id="publication_year" name="publication_year" class="form-control" min="1000" max="<?= (int) date('Y') + 1 ?>" value="<?= e((string) ($book['publication_year'] ?? '')) ?>" placeholder="2024">
                            </div>

                            <div class="col-md-4">
                                <label for="publisher" class="form-label fw-semibold">Publisher</label>
                                <input type="text" id="publisher" name="publisher" class="form-control" value="<?= e($book['publisher']) ?>" placeholder="MIT Press">
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label fw-semibold">Description</label>
                                <textarea id="description" name="description" rows="4" class="form-control" placeholder="Brief summary of the book..."><?= e($book['description']) ?></textarea>
                            </div>

                            <div class="col-md-4">
                                <label for="total_copies" class="form-label fw-semibold">Total Copies <span class="text-danger">*</span></label>
                                <input type="number" id="total_copies" name="total_copies" class="form-control" min="1" value="<?= (int) $book['total_copies'] ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label for="available_copies" class="form-label fw-semibold">Available Copies <span class="text-danger">*</span></label>
                                <input type="number" id="available_copies" name="available_copies" class="form-control" min="0" value="<?= (int) $book['available_copies'] ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label for="status" class="form-label fw-semibold">Availability Status</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="available" <?= $book['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                                    <option value="unavailable" <?= $book['status'] === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cover Image Column -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">Book Cover Image</h6>

                        <div class="text-center mb-3 bg-light p-3 rounded-3">
                            <img id="coverPreview" src="<?= e(coverUrl($book['cover_image'])) ?>" alt="Cover Preview" class="img-fluid rounded shadow-sm" style="max-height: 240px;">
                        </div>

                        <div class="mb-3">
                            <label for="cover_file" class="form-label small fw-semibold">Upload Cover Image (JPG/PNG/WEBP, max 2MB)</label>
                            <input type="file" id="cover_file" name="cover_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp,image/gif">
                        </div>

                        <div class="mb-4">
                            <label for="cover_image_url" class="form-label small fw-semibold">Or Cover Path / Image URL</label>
                            <input type="text" id="cover_image_url" name="cover_image_url" class="form-control form-control-sm" value="<?= e($book['cover_image']) ?>" placeholder="assets/images/covers/default-cover.svg">
                            <div class="form-text">Leave default if you don't have a custom cover yet.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-semibold">
                                <i class="bi bi-check-circle me-1"></i><?= $isEdit ? 'Save Changes' : 'Add Book' ?>
                            </button>
                            <a href="<?= e(baseUrl('admin/books.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
