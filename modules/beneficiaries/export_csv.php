<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

// Only Admin and Staff can export beneficiary data
require_role(['super_admin', 'admin', 'staff']);

$statusFilter = trim($_GET['status'] ?? '');
$allowedStatuses = [
    'new', 'under_verification', 'documents_required', 'approved',
    'rejected', 'assistance_provided', 'on_hold', 'closed'
];

$sql = "
    SELECT application_code, full_name, gender, dob, phone, email,
           area, city, state, pincode, employment_status, monthly_income,
           assistance_type, status, admin_remarks, created_at
    FROM beneficiary_applications
";
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= " WHERE status = :status";
    $params[':status'] = $statusFilter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Log export action
log_audit($pdo, 'export_csv', 'beneficiary_applications', 0, 'Exported beneficiary list CSV');

$filename = 'phhf_beneficiaries_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// UTF-8 BOM so Excel displays Marathi/Hindi characters properly
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// CSV Column Headers
fputcsv($output, [
    'Application Code', 'Full Name', 'Gender', 'DOB', 'Phone', 'Email',
    'Area', 'City', 'State', 'Pincode', 'Employment Status', 'Monthly Income',
    'Assistance Type', 'Status', 'Admin Remarks', 'Applied On'
]);

foreach ($rows as $row) {
    fputcsv($output, [
        $row['application_code'],
        $row['full_name'],
        $row['gender'],
        $row['dob'],
        $row['phone'],
        $row['email'],
        $row['area'],
        $row['city'],
        $row['state'],
        $row['pincode'],
        $row['employment_status'],
        $row['monthly_income'],
        $row['assistance_type'],
        $row['status'],
        $row['admin_remarks'],
        $row['created_at'],
    ]);
}

fclose($output);
exit;