<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

// Only Admin and Staff can manage donations
require_role(['super_admin', 'admin', 'staff']);

$pageTitle = 'Manage Donations - PHHF';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle Verify / Reject POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken  = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';
    $donationId = isset($_POST['donation_id']) && ctype_digit((string)$_POST['donation_id']) ? (int)$_POST['donation_id'] : 0;

    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $_SESSION['admin_don_error'] = 'Invalid session token. Please try again.';
        header('Location: admin_donations.php');
        exit;
    }

    if ($donationId <= 0 || !in_array($action, ['verify', 'reject'], true)) {
        $_SESSION['admin_don_error'] = 'Invalid request.';
        header('Location: admin_donations.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Lock row to prevent double-verification
        $stmt = $pdo->prepare("SELECT id, transaction_ref, payment_status FROM donations WHERE id = :id FOR UPDATE");
        $stmt->execute([':id' => $donationId]);
        $donation = $stmt->fetch();

        if (!$donation) {
            throw new RuntimeException('Donation record not found.');
        }

        if ($donation['payment_status'] !== 'pending') {
            throw new RuntimeException('Only pending donations can be verified or rejected.');
        }

        if ($action === 'verify') {
            $receiptNumber = 'PHHF-' . date('Y') . '-' . str_pad((string)$donationId, 5, '0', STR_PAD_LEFT);

            $update = $pdo->prepare("
                UPDATE donations
                SET payment_status = 'success',
                    receipt_number = :receipt_number,
                    verified_at = NOW()
                WHERE id = :id
            ");
            $update->execute([
                ':receipt_number' => $receiptNumber,
                ':id'             => $donationId,
            ]);

            log_audit(
                $pdo,
                'verify_donation',
                'donations',
                $donationId,
                "Verified {$donation['transaction_ref']} | Receipt: {$receiptNumber}"
            );

            $_SESSION['admin_don_success'] = "Donation {$donation['transaction_ref']} verified. Receipt {$receiptNumber} generated.";
        } else {
            $update = $pdo->prepare("
                UPDATE donations
                SET payment_status = 'failed'
                WHERE id = :id
            ");
            $update->execute([':id' => $donationId]);

            log_audit(
                $pdo,
                'reject_donation',
                'donations',
                $donationId,
                "Rejected {$donation['transaction_ref']}"
            );

            $_SESSION['admin_don_success'] = "Donation {$donation['transaction_ref']} marked as failed.";
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['admin_don_error'] = $e instanceof RuntimeException ? $e->getMessage() : 'Database error occurred.';
    }

    header('Location: admin_donations.php');
    exit;
}

// Flash messages
$success = $_SESSION['admin_don_success'] ?? '';
$error   = $_SESSION['admin_don_error'] ?? '';
unset($_SESSION['admin_don_success'], $_SESSION['admin_don_error']);

// Filters
$statusFilter = trim($_GET['status'] ?? '');
$search       = trim($_GET['q'] ?? '');

$allowedStatuses = ['pending', 'success', 'failed', 'refunded'];
$where  = [];
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $where[]           = 'payment_status = :status';
    $params[':status'] = $statusFilter;
}

if ($search !== '') {
    $where[]      = '(donor_name LIKE :q OR donor_phone LIKE :q OR donor_email LIKE :q OR transaction_ref LIKE :q OR gateway_payment_id LIKE :q OR receipt_number LIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$sql = "SELECT * FROM donations";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY created_at DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$donations = $stmt->fetchAll();

// Quick summary stats
$stats = $pdo->query("
    SELECT
        COALESCE(SUM(CASE WHEN payment_status = 'success' THEN amount ELSE 0 END), 0) AS total_verified,
        COUNT(CASE WHEN payment_status = 'pending' THEN 1 END) AS pending_count
    FROM donations
")->fetch();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Donations Management</h2>
        <a href="donate.php" class="btn btn-outline-primary btn-sm">Public Donate Page</a>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Verified Donations</div>
                    <h3 class="text-success mb-0">₹<?= number_format((float)$stats['total_verified'], 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-warning shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Pending Bank/UTR Verification</div>
                    <h3 class="text-warning mb-0"><?= (int)$stats['pending_count'] ?></h3>
                </div>
            </div>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Search & Filter -->
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="text" name="q" class="form-control" placeholder="Search name, phone, UTR, ref, or receipt..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="admin_donations.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <!-- Donations Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle bg-white">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Ref / UTR</th>
                    <th>Donor</th>
                    <th>Amount</th>
                    <th>Mode</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($donations)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No donations found.</td></tr>
                <?php else: ?>
                    <?php foreach ($donations as $d): ?>
                        <tr>
                            <td class="small"><?= e(date('d M Y, h:i A', strtotime($d['created_at']))) ?></td>
                            <td class="small">
                                <div><strong><?= e($d['transaction_ref']) ?></strong></div>
                                <div class="text-muted">UTR: <?= e($d['gateway_payment_id'] ?? 'N/A') ?></div>
                                <?php if (!empty($d['receipt_number'])): ?>
                                    <div class="text-success">Receipt: <?= e($d['receipt_number']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div><?= e($d['donor_name']) ?> <?= (int)$d['is_anonymous'] === 1 ? '<span class="badge bg-secondary">Anon</span>' : '' ?></div>
                                <div class="text-muted"><?= e($d['donor_phone']) ?> | <?= e($d['donor_email']) ?></div>
                            </td>
                            <td class="fw-bold">₹<?= number_format((float)$d['amount'], 2) ?></td>
                            <td class="small"><?= e(strtoupper(str_replace('_', ' ', $d['payment_mode']))) ?></td>
                            <td>
                                <?php
                                $badge = match ($d['payment_status']) {
                                    'success'  => 'bg-success',
                                    'pending'  => 'bg-warning text-dark',
                                    'failed'   => 'bg-danger',
                                    'refunded' => 'bg-secondary',
                                    default    => 'bg-light text-dark',
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= ucfirst(e($d['payment_status'])) ?></span>
                            </td>
                            <td>
                                <?php if ($d['payment_status'] === 'pending'): ?>
                                    <div class="d-flex gap-1">
                                        <form method="POST" onsubmit="return confirm('Confirm you have verified this UTR in the NGO bank statement?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="donation_id" value="<?= (int)$d['id'] ?>">
                                            <input type="hidden" name="action" value="verify">
                                            <button type="submit" class="btn btn-success btn-sm">Verify</button>
                                        </form>
                                        <form method="POST" onsubmit="return confirm('Mark this donation as failed/rejected?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="donation_id" value="<?= (int)$d['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                        </form>
                                    </div>
                                <?php elseif ($d['payment_status'] === 'success'): ?>
                                    <a href="receipt.php?ref=<?= urlencode($d['transaction_ref']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                        View Receipt
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>