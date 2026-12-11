<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

$pageTitle = 'Track Donation & Download Receipt - PHHF';
$error  = '';
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $refOrUtr = strtoupper(trim($_POST['ref_or_utr'] ?? ''));
    $phone    = preg_replace('/\D+/', '', trim($_POST['donor_phone'] ?? ''));

    if ($refOrUtr === '' || strlen($phone) < 10) {
        $error = 'Please enter your Tracking Reference (or UTR) and 10-digit phone number.';
    } else {
        $last10 = substr($phone, -10);

        $stmt = $pdo->prepare("
            SELECT transaction_ref, gateway_payment_id, receipt_number,
                   donor_name, amount, payment_status, created_at
            FROM donations
            WHERE (transaction_ref = :ref OR gateway_payment_id = :utr)
              AND RIGHT(REGEXP_REPLACE(donor_phone, '[^0-9]', ''), 10) = :phone
            LIMIT 1
        ");
        $stmt->execute([
            ':ref'   => $refOrUtr,
            ':utr'   => $refOrUtr,
            ':phone' => $last10,
        ]);
        $result = $stmt->fetch();

        if (!$result) {
            $error = 'No matching donation found. Please check your Reference/UTR and phone number.';
        } elseif ($result['payment_status'] === 'success') {
            // Authorize this browser session to view/download this specific receipt
            $_SESSION['verified_receipt_refs'][$result['transaction_ref']] = true;
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-5" style="max-width: 600px;">
    <h2 class="mb-2 text-center">Track Donation & Receipt</h2>
    <p class="text-muted text-center mb-4">Enter your Tracking Reference (or UPI UTR) and phone number to check status or download your receipt.</p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="POST">
                <div class="mb-3">
                    <label for="ref_or_utr" class="form-label">Tracking Reference or UTR Number *</label>
                    <input type="text" name="ref_or_utr" id="ref_or_utr" class="form-control"
                           placeholder="e.g., PHHF-TXN-20261211-XXXXXX or 12-digit UTR" required>
                </div>
                <div class="mb-3">
                    <label for="donor_phone" class="form-label">Registered Phone Number *</label>
                    <input type="tel" name="donor_phone" id="donor_phone" class="form-control"
                           placeholder="10-digit mobile number" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Check Status</button>
            </form>
        </div>
    </div>

    <?php if ($result): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-3">Donation Status</h5>
                <p class="mb-1"><strong>Donor:</strong> <?= e($result['donor_name']) ?></p>
                <p class="mb-1"><strong>Amount:</strong> ₹<?= number_format((float)$result['amount'], 2) ?></p>
                <p class="mb-3"><strong>Reference:</strong> <?= e($result['transaction_ref']) ?></p>

                <?php if ($result['payment_status'] === 'success'): ?>
                    <div class="alert alert-success mb-3">
                        <strong>Verified!</strong> Receipt No: <strong><?= e($result['receipt_number']) ?></strong>
                    </div>
                    <a href="receipt.php?ref=<?= urlencode($result['transaction_ref']) ?>" target="_blank" class="btn btn-success w-100">
                        Download / Print Official Receipt
                    </a>
                <?php elseif ($result['payment_status'] === 'pending'): ?>
                    <div class="alert alert-warning mb-0">
                        <strong>Pending Verification:</strong> Our accounts team is verifying your UTR against our bank statement. Please check back shortly.
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger mb-0">
                        <strong>Status: <?= ucfirst(e($result['payment_status'])) ?></strong> — Please contact PHHF support if you believe this is an error.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>