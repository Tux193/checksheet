<?php
include '../includes/auth_check.php';
include '../config/database.php';
include '../includes/header.php';
include '../includes/sidebar.php';

$editType = $_GET['edit_type'] ?? '';
$editId   = $_GET['edit_id'] ?? '';
$editData = null;

if ($editType && $editId) {
    $table = match($editType) {
        'category' => 'checksheet_category',
        'section'  => 'checksheet_section',
        'item'     => 'checksheet_item',
        default    => ''
    };
    if ($table) {
        $stmt = $conn->prepare("SELECT * FROM $table WHERE id=?");
        $stmt->bind_param("i", $editId);
        $stmt->execute();
        $editData = $stmt->get_result()->fetch_assoc();
    }
}
?>

<style>
.page-container{padding:20px}
.card{background:#fff;border:1px solid #ddd;border-radius:6px;padding:15px;margin-bottom:20px}
.form-row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.form-row input,.form-row select{padding:6px;min-width:200px}
.btn{padding:6px 12px;border:none;border-radius:4px;cursor:pointer}
.btn-primary{background:#1976d2;color:#fff}
.btn-danger{background:#d32f2f;color:#fff}
.btn-secondary{background:#555;color:#fff}

.structure table{width:100%;border-collapse:collapse;table-layout:fixed;margin-top:5px}
.structure th,.structure td{border:1px solid #ccc;padding:6px;font-size:13px}
.structure th{background:#f3f3f3}

.col-item{width:40%}
.col-standard{width:40%}
.col-action{width:20%;text-align:center}

.actions{display:flex;justify-content:center;gap:8px}
.inline-form{display:inline}
</style>

<div class="page-container">
<h2>Master Checksheet</h2>

<!-- CATEGORY -->
<div class="card">
<h3>Kategori</h3>
<form method="POST" action="../process/save_master.php">
<input type="hidden" name="type" value="category">
<input type="hidden" name="action" value="<?= $editType=='category'?'update':'insert' ?>">
<input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">
<div class="form-row">
<input name="name" placeholder="Nama Kategori" required value="<?= $editData['name'] ?? '' ?>">
<input type="number" name="sort_order" value="<?= $editData['sort_order'] ?? 0 ?>">
<button class="btn btn-primary">Simpan</button>
</div>
</form>
</div>

<!-- SECTION -->
<div class="card">
<h3>Section</h3>
<form method="POST" action="../process/save_master.php">
<input type="hidden" name="type" value="section">
<input type="hidden" name="action" value="<?= $editType=='section'?'update':'insert' ?>">
<input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">
<div class="form-row">
<select name="category_id" required>
<option value="">-- Kategori --</option>
<?php
$cats=$conn->query("SELECT * FROM checksheet_category ORDER BY sort_order");
while($c=$cats->fetch_assoc()):
?>
<option value="<?= $c['id'] ?>" <?= ($editData['category_id'] ?? '')==$c['id']?'selected':'' ?>>
<?= $c['name'] ?>
</option>
<?php endwhile; ?>
</select>
<input name="section_name" placeholder="Nama Section" required value="<?= $editData['section_name'] ?? '' ?>">
<input type="number" name="sort_order" value="<?= $editData['sort_order'] ?? 0 ?>">
<button class="btn btn-primary">Simpan</button>
</div>
</form>
</div>

<!-- ITEM MULTI -->
<div class="card">
<h3>Item</h3>
<form method="POST" action="../process/save_master.php">
<input type="hidden" name="type" value="item">
<input type="hidden" name="action" value="insert_multi">

<div class="form-row">
<select name="section_id" required>
<option value="">-- Section --</option>
<?php
$sec=$conn->query("
SELECT s.id,c.name cat,s.section_name
FROM checksheet_section s
JOIN checksheet_category c ON c.id=s.category_id
ORDER BY c.sort_order,s.sort_order
");
while($s=$sec->fetch_assoc()):
?>
<option value="<?= $s['id'] ?>"><?= $s['cat'] ?> → <?= $s['section_name'] ?></option>
<?php endwhile; ?>
</select>
</div>

<div id="items">
<div class="form-row">
<input name="item_name[]" placeholder="Item" required>
<input name="standard[]" placeholder="Standard">
<input type="number" name="sort_order[]" value="0">
<button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
</div>
</div>

<button type="button" class="btn btn-secondary" onclick="addRow()">+ Item</button>
<button class="btn btn-primary">Simpan</button>
</form>
</div>

<!-- STRUCTURE -->
<div class="card structure">
<h3>Struktur</h3>

<?php
$cats=$conn->query("SELECT * FROM checksheet_category ORDER BY sort_order");
while($c=$cats->fetch_assoc()):
?>
<h4>
<?= $c['name'] ?>
<a href="?edit_type=category&edit_id=<?= $c['id'] ?>">✏️</a>
<form class="inline-form" method="POST" action="../process/save_master.php" onsubmit="return confirm('Hapus kategori?')">
<input type="hidden" name="type" value="category">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="id" value="<?= $c['id'] ?>">
<button class="btn btn-danger">🗑️</button>
</form>
</h4>

<?php
$secs=$conn->query("SELECT * FROM checksheet_section WHERE category_id={$c['id']} ORDER BY sort_order");
while($s=$secs->fetch_assoc()):
?>
<b>
<?= $s['section_name'] ?>
<a href="?edit_type=section&edit_id=<?= $s['id'] ?>">✏️</a>

<form class="inline-form"
      method="POST"
      action="../process/save_master.php"
      onsubmit="return confirm('Hapus section ini? Pastikan tidak ada item!')">

    <input type="hidden" name="type" value="section">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $s['id'] ?>">

    <button class="btn btn-danger">🗑️</button>
</form>
</b>

<table>
<tr>
<th class="col-item">Item</th>
<th class="col-standard">Standard</th>
<th class="col-action">Aksi</th>
</tr>

<?php
$items=$conn->query("SELECT * FROM checksheet_item WHERE section_id={$s['id']} ORDER BY sort_order");
while($i=$items->fetch_assoc()):
?>
<tr>
<td><?= htmlspecialchars($i['item_name']) ?></td>
<td><?= htmlspecialchars($i['standard']) ?></td>
<td class="actions">
<a href="?edit_type=item&edit_id=<?= $i['id'] ?>">✏️</a>
<form class="inline-form" method="POST" action="../process/save_master.php" onsubmit="return confirm('Hapus item?')">
<input type="hidden" name="type" value="item">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="id" value="<?= $i['id'] ?>">
<button class="btn btn-danger">🗑️</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>
<?php endwhile; ?>
<?php endwhile; ?>
</div>
</div>

<script>
function addRow(){
document.getElementById('items').insertAdjacentHTML('beforeend',`
<div class="form-row">
<input name="item_name[]" required>
<input name="standard[]">
<input type="number" name="sort_order[]" value="0">
<button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
</div>`);
}
function removeRow(btn){btn.parentElement.remove();}
</script>

<?php include '../includes/footer.php'; ?>
