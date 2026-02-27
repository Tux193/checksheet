<?php
include '../includes/auth_check.php';
include '../config/database.php';
include '../includes/header.php';
include '../includes/sidebar.php';

$today = date('Y-m-d');

/* ===== SUMMARY ===== */
$totalItem = $conn->query("
    SELECT COUNT(*) total 
    FROM checksheet_item 
    WHERE is_active=1
")->fetch_assoc()['total'];

$checkedItem = $conn->query("
    SELECT COUNT(*) total
    FROM checksheet_daily
    WHERE check_date='$today'
      AND status IN ('OK','NOT_OK')
")->fetch_assoc()['total'];

$notCheckedItem = $totalItem - $checkedItem;

/* ===== GRAPH DATA ===== */
$labels = $checked = $notChecked = $total = [];

$sql = "
SELECT 
    c.name,
    COUNT(DISTINCT i.id) AS total_item,
    COUNT(DISTINCT r.item_id) AS checked_item
FROM checksheet_category c
LEFT JOIN checksheet_section s 
    ON s.category_id = c.id
LEFT JOIN checksheet_item i 
    ON i.section_id = s.id 
    AND i.is_active = 1
LEFT JOIN checksheet_daily r 
    ON r.item_id = i.id
    AND r.check_date = CURDATE()
    AND r.status IN ('OK','NOT_OK')
GROUP BY c.id
ORDER BY c.sort_order
";

$res = $conn->query($sql);
while($row=$res->fetch_assoc()){
    $labels[]     = $row['name'];
    $checked[]    = (int)$row['checked_item'];
    $total[]      = (int)$row['total_item'];
    $notChecked[] = (int)$row['total_item'] - (int)$row['checked_item'];
}
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

<style>
/* CSS Reset & General Styling */
.page-container {
    padding: 24px 32px;
    background-color: #f4f7f6; /* Latar belakang abu-abu sangat muda */
    min-height: calc(100vh - 60px);
    font-family: 'Inter', sans-serif;
    color: #333;
}

.page-title {
    font-size: 24px;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 24px;
}

/* Dashboard Cards Layout */
.dashboard-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 24px;
    margin-bottom: 32px;
}

/* Modern Card Styling */
.card-box {
    background: #ffffff;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    display: flex;
    flex-direction: column;
}

.card-box:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.card-title {
    font-size: 14px;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.card-value {
    font-size: 36px;
    font-weight: 700;
    color: #111827;
}

/* Aksen warna di bagian bawah card */
.card-green { border-bottom: 4px solid #10b981; }
.card-red { border-bottom: 4px solid #ef4444; }
.card-blue { border-bottom: 4px solid #3b82f6; }

/* Warna teks khusus jika diperlukan */
.text-green { color: #10b981; }
.text-red { color: #ef4444; }
.text-blue { color: #3b82f6; }

/* Chart Container */
.chart-box {
    background: #ffffff;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    height: 450px; /* Tinggi yang pas untuk chart */
}

.chart-header {
    font-size: 18px;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 20px;
}

.chart-box canvas {
    max-height: calc(100% - 40px);
}
</style>

<div class="page-container">
    <h2 class="page-title">Dashboard Summary</h2>

    <div class="dashboard-cards">
        <div class="card-box card-green">
            <div class="card-title">Checked Today</div>
            <div class="card-value text-green"><?= $checkedItem ?></div>
        </div>
        
        <div class="card-box card-red">
            <div class="card-title">Not Checked</div>
            <div class="card-value text-red"><?= $notCheckedItem ?></div>
        </div>
        
        <div class="card-box card-blue">
            <div class="card-title">Total Items</div>
            <div class="card-value text-blue"><?= $totalItem ?></div>
        </div>
    </div>

    <div class="chart-box">
        <h3 class="chart-header">Daily Checksheet Progress per Category</h3>
        <canvas id="checksheetChart"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Konfigurasi default Chart.js agar menggunakan font Inter
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#6b7280';

new Chart(document.getElementById('checksheetChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [
            {
                label: 'Checked',
                data: <?= json_encode($checked) ?>,
                backgroundColor: 'rgba(16, 185, 129, 0.85)', /* Warna hijau modern */
                borderColor: '#10b981',
                borderWidth: 1,
                borderRadius: 4 /* Membuat ujung bar melengkung */
            },
            {
                label: 'Not Checked',
                data: <?= json_encode($notChecked) ?>,
                backgroundColor: 'rgba(239, 68, 68, 0.85)', /* Warna merah modern */
                borderColor: '#ef4444',
                borderWidth: 1,
                borderRadius: 4
            },
            {
                label: 'Total',
                data: <?= json_encode($total) ?>,
                backgroundColor: 'rgba(59, 130, 246, 0.85)', /* Warna biru modern */
                borderColor: '#3b82f6',
                borderWidth: 1,
                borderRadius: 4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    usePointStyle: true,
                    padding: 20
                }
            },
            tooltip: {
                backgroundColor: 'rgba(17, 24, 39, 0.9)',
                titleFont: { size: 13 },
                bodyFont: { size: 13 },
                padding: 12,
                cornerRadius: 8
            }
        },
        scales: {
            y: { 
                beginAtZero: true,
                grid: {
                    color: '#e5e7eb',
                    drawBorder: false
                }
            },
            x: {
                grid: {
                    display: false /* Menghilangkan garis grid vertikal agar lebih bersih */
                }
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>