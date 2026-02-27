<?php
include '../config/database.php';

$month = $_GET['month'] ?? date('Y-m');
$days = date('t', strtotime($month . '-01'));
$today = date('Y-m-d');

/* LOGIKA TANGGAL MERAH (Manual/API)
   Anda bisa mengisi array ini dengan tanggal merah hasil dari API atau input manual
*/
$holiday_list = [
    '2026-01-01', // Tahun Baru
    '2026-02-17', // Isra Mikraj (Contoh)
    '2026-03-19', // Nyepi
    // Tambahkan tanggal merah lainnya di sini
];

$total_items = $conn->query("SELECT COUNT(*) c FROM checksheet_item WHERE is_active=1")->fetch_assoc()['c'];
$total_not_ok = $conn->query("SELECT COUNT(*) c FROM checksheet_daily WHERE status='NOT_OK' AND check_date='$today'")->fetch_assoc()['c'];
$hari_berjalan = date('d');
$outstanding = $total_not_ok; 
?>
<!DOCTYPE html>
<html>
<head>
<title>IT Daily Checksheet Display</title>
<meta http-equiv="refresh" content="300">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --bg: #0b0f19;
    --card-bg: #161b22;
    --border: #30363d;
    --text-dim: #8b949e;
    --accent: #58a6ff;
    --danger: #da3633;
    /* Warna khusus hari libur */
    --holiday-bg: rgba(218, 54, 51, 0.15); 
    --holiday-text: #ff7b72;
}

body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg); color: #e6edf3; }

/* Gaya Header & Summary tetap sama seperti sebelumnya */
.topbar { background: #161b22; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); }
.topbar h1 { margin: 0; font-size: 20px; color: var(--accent); }
.summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; padding: 20px 30px; }
.card { padding: 20px; border-radius: 12px; background: var(--card-bg); border: 1px solid var(--border); position: relative; }
.card.blue::after { content:''; position:absolute; top:0; left:0; width:100%; height:3px; background:var(--accent); border-radius:12px 12px 0 0; }

/* TABLE STYLES */
.table-wrap { padding: 0 30px; }
table { width: 100%; border-collapse: collapse; background: var(--card-bg); border-radius: 8px; overflow: hidden; table-layout: fixed; }
th, td { border: 1px solid var(--border); padding: 8px; text-align: center; font-size: 11px; }

/* PEWARNAAN TANGGAL MERAH / WEEKEND */
.is-holiday {
    background-color: var(--holiday-bg) !important;
    color: var(--holiday-text) !important;
}
th.is-holiday {
    border-bottom: 2px solid var(--danger);
}

.section-row td { background: #0d1117; color: var(--accent); font-weight: 700; text-align: left; font-size: 13px; }
td.item { text-align: left; font-weight: 500; padding-left: 10px; color: #f0f6fc; width: 220px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;}

/* ICONS */
.ok { color: #39d353; font-weight: bold; font-size: 14px; }
.notok { color: #ff7b72; font-weight: bold; font-size: 14px; animation: blink 2s infinite; }
@keyframes blink { 50% { opacity: 0.3; } }

.slide { display: none; }
.slide.active { display: block; }

.footer { padding: 15px 30px; font-size: 11px; color: var(--text-dim); display: flex; justify-content: space-between; }
</style>
</head>
<body>

<div class="topbar">
  <div>
    <h1>IT DAILY CHECKSHEET</h1>
    <small style="color:var(--text-dim)">Periode: <?= date('F Y', strtotime($month.'-01')) ?></small>
  </div>
  <div style="text-align:right; font-size: 12px;">
    <span style="color:var(--holiday-text)">●</span> Hari Libur/Weekend
  </div>
</div>

<div class="summary">
    <div class="card blue"><small>TOTAL ITEMS</small><h2><?= $total_items ?></h2></div>
    <div class="card" style="border-top: 3px solid var(--danger)"><small>NOT OK (TODAY)</small><h2><?= $total_not_ok ?></h2></div>
    <div class="card" style="border-top: 3px solid #39d353"><small>PROGRESS</small><h2><?= $hari_berjalan ?>/<?= $days ?></h2></div>
    <div class="card" style="border-top: 3px solid var(--warning)"><small>OUTSTANDING</small><h2><?= $outstanding ?></h2></div>
</div>

<div class="table-wrap">
<?php
$cat_q = $conn->query("SELECT id,name FROM checksheet_category ORDER BY sort_order");
while($cat = $cat_q->fetch_assoc()):
?>
<div class="slide">
<h3 style="margin-bottom:10px; font-weight:600; font-size: 16px;">Category: <?= $cat['name'] ?></h3>
<table>
<thead>
<tr>
  <th style="width:220px">Check Item</th>
  <?php 
  for($d=1;$d<=$days;$d++): 
    $full_date = $month.'-'.str_pad($d,2,'0',STR_PAD_LEFT);
    $day_name = date('N', strtotime($full_date)); // 6=Sabtu, 7=Minggu
    $is_red = ($day_name >= 6 || in_array($full_date, $holiday_list));
    $css_holiday = $is_red ? 'is-holiday' : '';
  ?>
    <th class="<?= $css_holiday ?>"><?= $d ?></th>
  <?php endfor; ?>
  <th style="width:150px">Notes</th>
</tr>
</thead>
<tbody>
<?php
$sql = "SELECT s.section_name, i.id item_id, i.item_name FROM checksheet_item i 
        JOIN checksheet_section s ON i.section_id=s.id 
        WHERE i.is_active=1 AND s.category_id={$cat['id']} ORDER BY s.sort_order";
$q = $conn->query($sql);
$last_section = '';
while($r = $q->fetch_assoc()):
  if($last_section != $r['section_name']):
?>
  <tr class="section-row"><td colspan="<?= $days+2 ?>"><?= $r['section_name'] ?></td></tr>
<?php $last_section = $r['section_name']; endif; ?>
<tr>
  <td class="item"><?= $item_name_clean = (strlen($r['item_name']) > 30) ? substr($r['item_name'],0,27).'...' : $r['item_name']; ?></td>
<?php
  $last_comment = "";
  for($d=1;$d<=$days;$d++):
    $full_date = $month.'-'.str_pad($d,2,'0',STR_PAD_LEFT);
    $day_name = date('N', strtotime($full_date));
    $is_red = ($day_name >= 6 || in_array($full_date, $holiday_list));
    $css_holiday = $is_red ? 'is-holiday' : '';

    $res = $conn->query("SELECT status,comment FROM checksheet_daily WHERE item_id={$r['item_id']} AND check_date='$full_date'");
    if($res->num_rows){
      $row=$res->fetch_assoc();
      echo "<td class='$css_holiday ".($row['status']=='OK'?'ok':'notok')."'>".($row['status']=='OK'?'●':'✖')."</td>";
      if($row['comment']) $last_comment = $row['comment'];
    } else {
      echo "<td class='$css_holiday' style='color:#30363d'>·</td>";
    }
  endfor;
?>
  <td style="text-align:left; color:var(--text-dim); font-size:10px; overflow:hidden;"><?= $last_comment ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
<?php endwhile; ?>
</div>

<script>
const slides = document.querySelectorAll('.slide');
let i = 0;
if(slides.length > 0){
    slides[0].classList.add('active');
    setInterval(() => {
        slides[i].classList.remove('active');
        i = (i + 1) % slides.length;
        slides[i].classList.add('active');
    }, 15000);
}
</script>

<div class="footer">
  <div>ID: IT-DS-<?= date('Ym') ?> • Verified System</div>
  <div><?= date('l, d F Y H:i') ?></div>
</div>

</body>
</html>