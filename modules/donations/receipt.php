<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

$ref = trim($_GET['ref'] ?? '');
if ($ref === '') {
    http_response_code(400);
    exit('Missing transaction reference.');
}

// Allow only Admin/Staff OR a donor who just verified via track_receipt.php
$isStaff = is_logged_in() && in_array($_SESSION['user_role'], ['super_admin', 'admin', 'staff'], true);
$isVerifiedDonor = !empty($_SESSION['verified_receipt_refs'][$ref]);

if (!$isStaff && !$isVerifiedDonor) {
    header('Location: track_receipt.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT transaction_ref, gateway_payment_id, receipt_number,
           donor_name, donor_email, donor_phone, amount,
           payment_mode, payment_status, verified_at, created_at
    FROM donations
    WHERE transaction_ref = :ref
    LIMIT 1
");
$stmt->execute([':ref' => $ref]);
$donation = $stmt->fetch();

if (!$donation) {
    http_response_code(404);
    exit('Donation record not found.');
}

if ($donation['payment_status'] !== 'success' || empty($donation['receipt_number'])) {
    http_response_code(403);
    exit('Official receipt is not available until this donation is verified by PHHF.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Receipt - <?= e($donation['receipt_number']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .receipt-card { box-shadow: none !important; border: 1px solid #000 !important; }
        }
    </style>
</head>
<body class="bg-light py-4">
    <div class="container" style="max-width: 720px;">
        <div class="text-end mb-3 no-print">
            <button onclick="window.print()" class="btn btn-primary btn-sm">Print / Save as PDF</button>
        </div>

        <div class="card receipt-card shadow-sm p-4 bg-white">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
                <div>
                    <h4 class="mb-1 fw-bold">PHHF Foundation</h4>
                    <div class="small text-muted">Official Donation Receipt</div>
                    <!-- Add NGO Registration / 80G / Address details here once provided -->
                </div>
                <div class="text-end small">
                    <div><strong>Receipt No:</strong> <?= e($donation['receipt_number']) ?></div>
                    <div><strong>Date:</strong> <?= e(date('d M Y', strtotime($donation['verified_at'] ?? $donation['created_at']))) ?></div>
                </div>
            </div>

            <p class="mb-4">
                Received with sincere thanks from <strong><?= e($donation['donor_name']) ?></strong>
                the sum of <strong>₹<?= number_format((float)$donation['amount'], 2) ?></strong>
                towards PHHF Foundation welfare initiatives.
            </p>

            <table class="table table-bordered table-sm mb-4">
                <tbody>
                    <tr>
                        <th style="width: 35%;" class="table-light">Donor Name</th>
                        <td><?= e($donation['donor_name']) ?></td>
                    </tr>
                    <tr>
                        <th class="table-light">Email / Phone</th>
                        <td><?= e($donation['donor_email']) ?> | <?= e($donation['donor_phone']) ?></td>
                    </tr>
                    <tr>
                        <th class="table-light">Amount Received</th>
                        <td class="fw-bold">₹<?= number_format((float)$donation['amount'], 2) ?> (INR)</td>
                    </tr>
                    <tr>
                        <th class="table-light">Payment Mode</th>
                        <td><?= e(strtoupper(str_replace('_', ' ', $donation['payment_mode']))) ?></td>
                    </tr>
                    <tr>
                        <th class="table-light">UTR / Reference ID</th>
                        <td><?= e($donation['gateway_payment_id'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <th class="table-light">Internal Tracking Ref</th>
                        <td><?= e($donation['transaction_ref']) ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="d-flex justify-content-between align-items-end pt-3 border-top small text-muted">
                <div>This is a computer-generated receipt and does not require a physical signature.</div>
                <div class="text-end fw-semibold text-dark">Authorized Signatory<br>PHHF Foundation</div>
            </div>
        </div>
    </div>
</body>
</html> 