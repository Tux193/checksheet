<?php
include '../includes/auth_check.php';
include '../config/database.php';
include '../includes/header.php';
include '../includes/sidebar.php';

$date = date('Y-m-d');
$selectedCategory = $_GET['category_id'] ?? '';

// Ambil kategori
$categories = $conn->query("SELECT * FROM checksheet_category ORDER BY sort_order");
?>

<?php if (isset($_GET['success'])): ?>
  <div id="notif" style="
      background:#d4edda;
      color:#155724;
      padding:10px;
      border:1px solid #c3e6cb;
      margin-bottom:15px;
      border-radius:5px;">
    ✅ Checksheet berhasil disimpan
  </div>

  <script>
    setTimeout(() => {
      document.getElementById('notif').remove();
    }, 3000);
  </script>
<?php endif; ?>

<style>
.category-select{
    margin-bottom:20px;
}
table{
    border-collapse:collapse;
    width:100%;
    margin-bottom:20px;
}
th, td{
    border:1px solid #ccc;
    padding:6px 8px;
}
th{
    background:#f2f2f2;
}
</style>

<div class="page-container">
<h2>Input IT Daily Checksheet</h2>

<form method="GET" class="category-select">
    <label><b>Tanggal:</b></label>
    <input type="date" value="<?= $date ?>" readonly>

    <label><b>Kategori:</b></label>
    <select name="category_id" onchange="this.form.submit()" required>
        <option value="">-- Pilih Kategori --</option>
        <?php while($cat=$categories->fetch_assoc()): ?>
        <option value="<?= $cat['id'] ?>" <?= $selectedCategory==$cat['id']?'selected':'' ?>>
            <?= $cat['name'] ?>
        </option>
        <?php endwhile; ?>
    </select>
</form>

<?php if ($selectedCategory): ?>

<form method="POST" action="../process/save_checksheet.php">

<input type="hidden" name="check_date" value="<?= $date ?>">
<input type="hidden" name="category_id" value="<?= $selectedCategory ?>">

<?php
$sections = $conn->query("
    SELECT * FROM checksheet_section 
    WHERE category_id=$selectedCategory 
    ORDER BY sort_order
");
?>

<?php while ($sec = $sections->fetch_assoc()): ?>

<h3><?= $sec['section_name']; ?></h3>

<table>
<tr>
    <th width="35%">Item</th>
    <th width="20%">Standard</th>
    <th width="15%">Status</th>
    <th width="30%">Catatan</th>
</tr>

<?php
$items = $conn->query("
    SELECT * FROM checksheet_item 
    WHERE section_id={$sec['id']} AND is_active=1
    ORDER BY sort_order
");
?>

<?php while ($item = $items->fetch_assoc()): ?>
<tr>
    <td><?= $item['item_name']; ?></td>
    <td><?= $item['standard']; ?></td>
    <td>
        <select name="status[<?= $item['id'] ?>]" required>
            <option value="">--</option>
            <option value="OK">OK</option>
            <option value="NOT_OK">NOT OK</option>
        </select>
    </td>
    <td>
        <input type="text" name="comment[<?= $item['id'] ?>]" style="width:100%">
    </td>
</tr>
<?php endwhile; ?>

</table>

<?php endwhile; ?>

<button class="btn btn-primary">SIMPAN CHECKSHEET</button>

</form>

<?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
