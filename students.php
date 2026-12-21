<?php
/**
 * Admin View Students Page
 */
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo    = getDB();
$search = trim($_GET['q'] ?? '');

$sql = "
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.student_id,
        u.created_at,
        COUNT(r.id) AS total_reservations,
        SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END) AS pending_reservations,
        SUM(CASE WHEN r.status = 'approved' THEN 1 ELSE 0 END) AS approved_reservations
    FROM users u
    LEFT JOIN reservations r ON r.user_id = u.id
    WHERE u.role = 'student'
";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.student_id LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$pageTitle = 'Registered Students';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="section-heading mb-1">Registered Students</h1>
            <p class="text-muted mb-0">View student accounts and track their reservation activity.</p>
        </div>
        <span class="badge text-bg-light border px-3 py-2 fs-6">
            Total: <strong><?= count($students) ?></strong> <?= count($students) === 1 ? 'student' : 'students' ?>
        </span>
    </div>

    <!-- Search Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-2 align-items-center">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search students by name, email, or Student ID...">
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="<?= e(baseUrl('admin/students.php')) ?>" class="btn btn-outline-secondary" title="Clear"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Students Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if (empty($students)): ?>
            <div class="card-body text-center p-5 text-muted">
                <i class="bi bi-people fs-1 d-block mb-2"></i>
                No registered students match your search.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Student Name</th>
                            <th>Student ID</th>
                            <th>Email</th>
                            <th class="text-center">Pending</th>
                            <th class="text-center">Approved</th>
                            <th class="text-center">Total Res.</th>
                            <th>Registered On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td class="fw-semibold">
                                    <i class="bi bi-person-circle text-primary me-2"></i><?= e($student['full_name']) ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($student['student_id'] ?: 'N/A') ?></span>
                                </td>
                                <td class="text-muted"><?= e($student['email']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-warning text-dark"><?= (int) $student['pending_reservations'] ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success"><?= (int) $student['approved_reservations'] ?></span>
                                </td>
                                <td class="text-center fw-semibold">
                                    <?= (int) $student['total_reservations'] ?>
                                </td>
                                <td class="small text-muted text-nowrap">
                                    <?= e(date('M d, Y', strtotime($student['created_at']))) ?>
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
