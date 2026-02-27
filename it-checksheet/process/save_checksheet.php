<?php
include '../includes/auth_check.php';
include '../config/database.php';

$check_date = $_POST['check_date'] ?? date('Y-m-d');
$status     = $_POST['status'] ?? [];
$comment    = $_POST['comment'] ?? [];
$checked_by = $_SESSION['full_name'] ?? 'SYSTEM';

foreach ($status as $item_id => $value) {

    $item_comment = $comment[$item_id] ?? '';

    $stmt = $conn->prepare("
        INSERT INTO checksheet_daily
        (item_id, check_date, status, comment, checked_by)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            status=VALUES(status),
            comment=VALUES(comment),
            checked_by=VALUES(checked_by)
    ");

    $stmt->bind_param(
        "issss",
        $item_id,
        $check_date,
        $value,
        $item_comment,
        $checked_by
    );

    $stmt->execute();
}

header("Location: ../pages/input.php?success=1");
exit;
