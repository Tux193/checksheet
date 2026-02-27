<?php
include '../includes/auth_check.php';
include '../config/database.php';
include '../includes/header.php';
include '../includes/sidebar.php';

$month = $_GET['month'] ?? date('Y-m');
$category_id = $_GET['category'] ?? '';

$categories = $conn->query("SELECT * FROM checksheet_category ORDER BY sort_order");
$days = date('t', strtotime($month . '-01'));

$monthName = date('F', strtotime($month . '-01'));
$yearName  = date('Y', strtotime($month . '-01'));
?>

<!DOCTYPE html>
<html>
<head>
<title>Report IT Daily Checksheet</title>

<style>
body { font-family: Arial, sans-serif; }

.report-header {
  text-align: center;
  margin-bottom: 10px;
}
.report-header h1 {
  margin: 0;
  font-size: 18px;
  letter-spacing: 1px;
}
.report-info {
  width: 20%;
  margin-bottom: 15px;
  font-size: 13px;
}
.report-info td {
  padding: 3px 5px;
  border: none;
  text-align: left;
}

table {
  border-collapse: collapse;
  font-size: 12px;
  width: 100%;
}
th, td {
  border: 1px solid #333;
  padding: 4px;
  text-align: center;
  white-space: nowrap;
}
th {
  background: #eee;
}
.ok { background: #c8e6c9; }
.notok { background: #ffcdd2; }

.section-row {
  background: #f0f0f0;
  font-weight: bold;
  text-align: left;
}
td.item {
  text-align: left;
}

/* TANDA TANGAN */
.signature {
  margin-top: 50px;
  width: 100%;
  font-size: 13px;
}
.signature td {
  width: 33%;
  text-align: center;
  vertical-align: top;
}
.signature .name {
  height: 60px;
}

@media print {

  /* sembunyikan semua */
  body * {
    visibility: hidden;
  }

  /* tampilkan hanya area report */
  #print-area, #print-area * {
    visibility: visible;
  }

  /* posisikan report ke kiri atas */
  #print-area {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
  }

  /* sembunyikan elemen UI */
  form,
  header,
  nav,
  aside,
  .sidebar,
  .navbar {
    display: none !important;
  }
}

@media print {
  @page {
    size: A4 landscape;
    margin: 10mm;
  }
}

@media print {
  table {
    page-break-inside: avoid;
  }

  tr {
    page-break-inside: avoid;
    page-break-after: auto;
  }

  thead {
    display: table-header-group;
  }
}
</style>
</head>

<body>

<!-- ================= FILTER ================= -->
<form id="filterForm">
  <input type="hidden" name="month" value="<?= $month ?>">

  Kategori:
  <select name="category" required>
    <option value="">-- Pilih Kategori --</option>
    <?php while ($c = $categories->fetch_assoc()): ?>
      <option value="<?= $c['id'] ?>">
        <?= $c['name'] ?>
      </option>
    <?php endwhile; ?>
  </select>

  <button type="submit">Tampilkan</button>
  <button type="button" onclick="window.print()">🖨️ Cetak</button>
</form>

<br>

<div id="print-area">
<!-- ================= HEADER ================= -->
<div class="report-header">
  <h1>IT DAILY CHECKSHEET</h1>
</div>

<table class="report-info">
<tr>
  <td width="15%">Kategori</td>
  <td width="35%">: <span id="labelCategory">-</span></td>
</tr>
<tr>
  <td width="15%">Bulan</td>
  <td width="35%">: <?= $monthName ?></td>
</tr>
<tr>
  <td>Tahun</td>
  <td>: <?= $yearName ?></td>
</tr>
</table>

<!-- ================= TABLE ================= -->
<table>
<thead>
<tr>
  <th rowspan="2">Item Check</th>
  <th rowspan="2">Standart</th>
  <th colspan="<?= $days ?>">Tanggal</th>
  <th rowspan="2">Comment</th>
</tr>
<tr>
<?php for ($d=1; $d<=$days; $d++): ?>
  <th width="1.5%"><?= $d ?></th>
<?php endfor; ?>
</tr>
</thead>

<tbody id="reportBody">
<tr>
  <td colspan="<?= $days + 3 ?>">Silakan pilih kategori</td>
</tr>
</tbody>
</table>

<!-- ================= TANDA TANGAN ================= -->
<table class="signature">
<tr>
  <td>
    Petugas<br><br>
    <div class="name"></div>
    <b>IT Staff</b>
  </td>
  <td>
    Diperiksa<br><br>
    <div class="name"></div>
    <b>IT Section Head</b>
  </td>
  <td>
    Disetujui<br><br>
    <div class="name"></div>
    <b>IT Manager</b>
  </td>
</tr>
</table>
</div>

<script>
const form = document.getElementById('filterForm');
const tbody = document.getElementById('reportBody');
const labelCategory = document.getElementById('labelCategory');
const days = <?= $days ?>;

form.addEventListener('submit', function(e){
  e.preventDefault();
  loadReport();
});

function loadReport() {
  const categorySelect = form.category;
  const category = categorySelect.value;
  const categoryText = categorySelect.options[categorySelect.selectedIndex].text;

  if (!category) return;

  labelCategory.innerText = categoryText;

  fetch(`../process/get_report.php?month=<?= $month ?>&category=${category}`)
    .then(res => res.json())
    .then(res => {
      tbody.innerHTML = '';

      if (res.status !== 'success') {
        tbody.innerHTML = `<tr><td colspan="${days+3}">Data tidak ditemukan</td></tr>`;
        return;
      }

      res.sections.forEach(sec => {

        tbody.insertAdjacentHTML('beforeend', `
          <tr class="section-row">
            <td colspan="${days+3}">${sec.section}</td>
          </tr>
        `);

sec.items.forEach(item => {

  let tr = `<tr>
    <td class="item">${item.item}</td>
    <td>${item.standard ?? '-'}</td>
  `;

  let rowComment = '';

  for (let d = 1; d <= days; d++) {
    if (item.checks && item.checks[d]) {
      const cls = item.checks[d] === 'OK' ? 'ok' : 'notok';
      const comment = item.comments && item.comments[d] ? item.comments[d] : '';
      rowComment = comment || rowComment;
      tr += `<td class="${cls}" title="${comment}">${item.checks[d]}</td>`;
    } else {
      tr += `<td>-</td>`;
    }
  }

  tr += `<td>${rowComment || '-'}</td></tr>`;
  tbody.insertAdjacentHTML('beforeend', tr);

});

      });
    })
    .catch(() => {
      tbody.innerHTML = `<tr><td colspan="${days+1}">Gagal koneksi</td></tr>`;
    });
}
</script>

</body>
</html>

<?php include '../includes/footer.php'; ?>
