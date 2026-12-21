<?php
/**
 * Admin Manage Reservations — Approve, Reject & Mark Returned
 */
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo = getDB();

// Handle Approve / Reject / Return actions safely inside transactions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $returnTo = ($_POST['return_to'] ?? '') === 'dashboard' ? 'admin/dashboard.php' : 'admin/reservations.php';

    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid form submission. Please try again.');
        redirect($returnTo);
    }

    $action        = $_POST['action'] ?? '';
    $reservationId = (int) ($_POST['reservation_id'] ?? 0);

    if ($reservationId > 0 && in_array($action, ['approve', 'reject', 'return'], true)) {
        try {
            $pdo->beginTransaction();

            $resStmt = $pdo->prepare("
                SELECT r.*, b.title AS book_title, b.total_copies, b.available_copies, b.status AS book_status
                FROM reservations r
                INNER JOIN books b ON b.id = r.book_id
                WHERE r.id = ?
                FOR UPDATE
            ");
            $resStmt->execute([$reservationId]);
            $res = $resStmt->fetch();

            if (!$res) {
                $pdo->rollBack();
                setFlash('warning', 'Reservation not found.');
                redirect($returnTo);
            }

            if ($action === 'approve') {
                if ($res['status'] !== 'pending') {
                    $pdo->rollBack();
                    setFlash('warning', 'Only pending reservations can be approved.');
                    redirect($returnTo);
                }

                if ($res['book_status'] !== 'available' || (int) $res['available_copies'] <= 0) {
                    $pdo->rollBack();
                    setFlash('danger', 'Cannot approve: no available copies of "' . $res['book_title'] . '" remain.');
                    redirect($returnTo);
                }

                $newCopies = (int) $res['available_copies'] - 1;
                $newStatus = $newCopies <= 0 ? 'unavailable' : 'available';

                $pdo->prepare("UPDATE books SET available_copies = ?, status = ? WHERE id = ?")
                    ->execute([$newCopies, $newStatus, $res['book_id']]);

                $pdo->prepare("UPDATE reservations SET status = 'approved' WHERE id = ?")
                    ->execute([$reservationId]);

                $pdo->commit();
                setFlash('success', 'Reservation approved! Available copies updated for "' . $res['book_title'] . '".');
            } elseif ($action === 'reject') {
                if ($res['status'] !== 'pending') {
                    $pdo->rollBack();
                    setFlash('warning', 'Only pending reservations can be rejected.');
                    redirect($returnTo);
                }

                $pdo->prepare("UPDATE reservations SET status = 'rejected' WHERE id = ?")
                    ->execute([$reservationId]);

                $pdo->commit();
                setFlash('info', 'Reservation request has been rejected.');
            } elseif ($action === 'return') {
                if ($res['status'] !== 'approved') {
                    $pdo->rollBack();
                    setFlash('warning', 'Only approved reservations can be marked as returned.');
                    redirect($returnTo);
                }

                $newCopies = min((int) $res['total_copies'], (int) $res['available_copies'] + 1);

                $pdo->prepare("UPDATE books SET available_copies = ?, status = 'available' WHERE id = ?")
                    ->execute([$newCopies, $res['book_id']]);

                $pdo->prepare("UPDATE reservations SET status = 'returned' WHERE id = ?")
                    ->execute([$reservationId]);

                $pdo->commit();
                setFlash('success', 'Book "' . $res['book_title'] . '" marked as returned and copy restored to inventory.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('danger', 'An error occurred while updating the reservation.');
        }
    }

    redirect($returnTo);
}

// Filters
$statusFilter  = $_GET['status'] ?? '';
$search        = trim($_GET['q'] ?? '');
$validStatuses = ['pending', 'approved', 'rejected', 'cancelled', 'returned'];

$sql = "
    SELECT r.*, u.full_name AS student_name, u.student_id, u.email AS student_email,
           b.title AS book_title, b.author AS book_author, b.available_copies, b.total_copies, b.status AS book_status
    FROM reservations r
    INNER JOIN users u ON u.id = r.user_id
    INNER JOIN books b ON b.id = r.book_id
    WHERE 1=1
";
$params = [];

if (in_array($statusFilter, $validStatuses, true)) {
    $sql .= " AND r.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.student_id LIKE ? OR b.title LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY FIELD(r.status, 'pending', 'approved', 'rejected', 'cancelled', 'returned'), r.reserved_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

$pageTitle = 'Manage Reservations';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="section-heading mb-1">Manage Reservations</h1>
            <p class="text-muted mb-0">Approve or reject student reservation requests and manage returned books.</p>
        </div>
        <span class="badge text-bg-light border px-3 py-2 fs-6">
            Showing <strong><?= count($reservations) ?></strong> <?= count($reservations) === 1 ? 'record' : 'records' ?>
        </span>
    </div>

    <!-- Filter Pills & Search -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <ul class="nav nav-pills gap-2">
                    <li class="nav-item">
                        <a class="nav-link <?= $statusFilter === '' ? 'active' : 'bg-light text-dark' ?>" href="<?= e(baseUrl('admin/reservations.php')) ?>">All</a>
                    </li>
                    <?php foreach ($validStatuses as $st): ?>
                        <li class="nav-item">
                            <a class="nav-link text-capitalize <?= $statusFilter === $st ? 'active' : 'bg-light text-dark' ?>" href="<?= e(baseUrl('admin/reservations.php?status=' . $st)) ?>">
                                <?= e($st) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <form method="GET" action="" class="d-flex gap-2" style="min-width: 260px;">
                    <?php if ($statusFilter !== ''): ?>
                        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                    <?php endif; ?>
                    <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Search student or book...">
                    <button type="submit" class="btn btn-sm btn-primary">Search</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Reservations Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if (empty($reservations)): ?>
            <div class="card-body text-center p-5 text-muted">
                <i class="bi bi-journal-check fs-1 d-block mb-2"></i>
                No reservations found matching the current filter.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th>Book</th>
                            <th>Reserved On</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                            <tr>
                                <td class="text-muted small">#<?= (int) $res['id'] ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($res['student_name']) ?></div>
                                    <small class="text-muted"><?= e($res['student_id'] ?: $res['student_email']) ?></small>
                                </td>
                                <td>
                                    <a href="<?= e(baseUrl('book.php?id=' . (int) $res['book_id'])) ?>" class="fw-semibold text-decoration-none text-dark d-block">
                                        <?= e($res['book_title']) ?>
                                    </a>
                                    <small class="text-muted">
                                        <?= (int) $res['available_copies'] ?>/<?= (int) $res['total_copies'] ?> copies avail.
                                    </small>
                                </td>
                                <td class="small text-muted text-nowrap">
                                    <?= e(date('M d, Y · H:i', strtotime($res['reserved_at']))) ?>
                                </td>
                                <td class="small text-muted">
                                    <?= e($res['notes'] ?: '—') ?>
                                </td>
                                <td>
                                    <span class="badge <?= statusBadgeClass($res['status']) ?> text-capitalize px-2 py-1">
                                        <?= e($res['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($res['status'] === 'pending'): ?>
                                        <form method="POST" action="" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="reservation_id" value="<?= (int) $res['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success" <?= ((int) $res['available_copies'] <= 0 || $res['book_status'] !== 'available') ? 'disabled title="No copies available"' : '' ?>>
                                                <i class="bi bi-check-lg me-1"></i>Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="" class="d-inline" data-confirm="Reject this reservation request?">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="reservation_id" value="<?= (int) $res['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-x-lg me-1"></i>Reject
                                            </button>
                                        </form>
                                    <?php elseif ($res['status'] === 'approved'): ?>
                                        <form method="POST" action="" class="d-inline" data-confirm="Mark this book as returned and restore an available copy?">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="reservation_id" value="<?= (int) $res['id'] ?>">
                                            <input type="hidden" name="action" value="return">
                                            <button type="submit" class="btn btn-sm btn-outline-info text-dark">
                                                <i class="bi bi-arrow-return-left me-1"></i>Mark Returned
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">No actions</span>
                                    <?php endif; ?>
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
