<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

// Only Admin and Staff can log assistance
require_role(['super_admin', 'admin', 'staff']);

$pageTitle = 'Log Beneficiary Assistance - PHHF';
$success = isset($_GET['saved']) ? 'Assistance recorded successfully and application status updated to "Assistance Provided".' : '';
$error   = '';

// Pre-select application if opened via ?application_id=5 from admin_view.php
$selectedAppId = isset($_GET['application_id']) ? (int)$_GET['application_id'] : 0;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicationId     = (int)($_POST['application_id'] ?? 0);
    $activityId        = !empty($_POST['activity_id']) ? (int)$_POST['activity_id'] : null;
    $assistanceDetails = trim($_POST['assistance_details'] ?? '');
    $providedDate      = trim($_POST['provided_date'] ?? '');

    if ($applicationId <= 0 || $assistanceDetails === '' || $providedDate === '') {
        $error = 'Please select a beneficiary, enter assistance details, and choose a date.';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Insert into assistance_records
            $insertStmt = $pdo->prepare("
                INSERT INTO assistance_records (application_id, activity_id, assistance_details, provided_date, recorded_by)
                VALUES (:application_id, :activity_id, :assistance_details, :provided_date, :recorded_by)
            ");
            $insertStmt->execute([
                ':application_id'     => $applicationId,
                ':activity_id'        => $activityId,
                ':assistance_details' => $assistanceDetails,
                ':provided_date'      => $providedDate,
                ':recorded_by'        => $_SESSION['user_id'],
            ]);
            $recordId = (int)$pdo->lastInsertId();

            // 2. Update beneficiary application status to assistance_provided
            $updateStmt = $pdo->prepare("
                UPDATE beneficiary_applications
                SET status = 'assistance_provided'
                WHERE id = :id
            ");
            $updateStmt->execute([':id' => $applicationId]);

            // 3. Log in audit_logs
            log_audit(
                $pdo,
                'assistance_provided',
                'assistance_records',
                $recordId,
                "Assistance logged for beneficiary_application ID {$applicationId}"
            );

            $pdo->commit();
            header('Location: log_assistance.php?saved=1');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to save assistance record. Please try again.';
        }
    }
}

// Fetch approved beneficiaries (and those already assisted, in case of repeat aid)
$beneficiaries = $pdo->query("
    SELECT id, application_code, full_name, phone, assistance_type, status
    FROM beneficiary_applications
    WHERE status IN ('approved', 'assistance_provided')
    ORDER BY created_at DESC
")->fetchAll();

// Fetch welfare activities (optional link to Team F's module)
$activities = $pdo->query("
    SELECT id, activity_code, programme_name, activity_date
    FROM activities
    ORDER BY activity_date DESC
")->fetchAll();

// Fetch recent assistance records for the bottom table
$recentRecords = $pdo->query("
    SELECT ar.id, ar.provided_date, ar.assistance_details,
           ba.application_code, ba.full_name,
           a.programme_name,
           u.full_name AS recorded_by_name
    FROM assistance_records ar
    INNER JOIN beneficiary_applications ba ON ar.application_id = ba.id
    LEFT JOIN activities a ON ar.activity_id = a.id
    LEFT JOIN users u ON ar.recorded_by = u.id
    ORDER BY ar.provided_date DESC, ar.id DESC
    LIMIT 20
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Log Beneficiary Assistance</h2>
        <a href="export_csv.php" class="btn btn-outline-success btn-sm">Export Beneficiaries CSV</a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label for="application_id" class="form-label">Approved Beneficiary *</label>
                    <select name="application_id" id="application_id" class="form-select" required>
                        <option value="">-- Select Beneficiary --</option>
                        <?php foreach ($beneficiaries as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= $selectedAppId === (int)$b['id'] ? 'selected' : '' ?>>
                                <?= e($b['application_code']) ?> - <?= e($b['full_name']) ?> (<?= e($b['assistance_type']) ?> | <?= e($b['status']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="activity_id" class="form-label">Link to Welfare Activity (Optional)</label>
                    <select name="activity_id" id="activity_id" class="form-select">
                        <option value="">-- Direct Assistance (No Linked Activity) --</option>
                        <?php foreach ($activities as $act): ?>
                            <option value="<?= (int)$act['id'] ?>">
                                <?= e($act['activity_code']) ?> - <?= e($act['programme_name']) ?> (<?= e($act['activity_date']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="provided_date" class="form-label">Date Assistance Provided *</label>
                    <input type="date" name="provided_date" id="provided_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="assistance_details" class="form-label">Assistance Details *</label>
                    <textarea name="assistance_details" id="assistance_details" rows="3" class="form-control" placeholder="e.g., Provided 1-month ration kit (rice, wheat, oil, pulses)" required></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Save Assistance Record</button>
            </form>
        </div>
    </div>

    <h4 class="mb-3">Recent Assistance History</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Application ID</th>
                    <th>Beneficiary</th>
                    <th>Assistance Details</th>
                    <th>Linked Activity</th>
                    <th>Recorded By</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentRecords)): ?>
                    <tr><td colspan="6" class="text-center text-muted">No assistance records logged yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentRecords as $rec): ?>
                        <tr>
                            <td><?= e($rec['provided_date']) ?></td>
                            <td><?= e($rec['application_code']) ?></td>
                            <td><?= e($rec['full_name']) ?></td>
                            <td><?= e($rec['assistance_details']) ?></td>
                            <td><?= e($rec['programme_name'] ?? 'Direct') ?></td>
                            <td><?= e($rec['recorded_by_name'] ?? 'System') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>