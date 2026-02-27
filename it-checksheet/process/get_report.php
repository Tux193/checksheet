<?php
include '../config/database.php';

header('Content-Type: application/json');

$month       = $_GET['month'] ?? '';
$category_id = $_GET['category'] ?? '';

if ($month === '' || $category_id === '') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Parameter tidak lengkap'
    ]);
    exit;
}

$category_id = (int)$category_id;

/* ================= CATEGORY ================= */
$cat_q = $conn->query("
    SELECT name 
    FROM checksheet_category 
    WHERE id = $category_id
");

if (!$cat_q || $cat_q->num_rows === 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Kategori tidak ditemukan'
    ]);
    exit;
}

$category = $cat_q->fetch_assoc();

/* ================= SECTIONS ================= */
$sections_q = $conn->query("
    SELECT id, section_name
    FROM checksheet_section
    WHERE category_id = $category_id
    ORDER BY sort_order
");

$result = [
    'status'   => 'success',
    'category' => $category['name'],
    'sections' => []
];

while ($sec = $sections_q->fetch_assoc()) {

    /* ================= ITEMS ================= */
    $items_q = $conn->query("
        SELECT 
            id, 
            item_name,
            standard
        FROM checksheet_item
        WHERE section_id = {$sec['id']}
          AND is_active = 1
        ORDER BY sort_order
    ");

    $items = [];

    while ($item = $items_q->fetch_assoc()) {

        /* ================= DAILY CHECK ================= */
        $checks_q = $conn->query("
            SELECT 
                DAY(check_date) AS d,
                status,
                comment
            FROM checksheet_daily
            WHERE item_id = {$item['id']}
              AND DATE_FORMAT(check_date,'%Y-%m') = '$month'
        ");

        $checks   = [];
        $comments = [];

        while ($c = $checks_q->fetch_assoc()) {
            $day = (int)$c['d'];
            $checks[$day]   = $c['status'];
            $comments[$day] = $c['comment'];
        }

        $items[] = [
            'item'     => $item['item_name'],
            'standard' => $item['standard'],
            'checks'   => $checks,
            'comments' => $comments
        ];
    }

    $result['sections'][] = [
        'section' => $sec['section_name'],
        'items'   => $items
    ];
}

echo json_encode($result);
