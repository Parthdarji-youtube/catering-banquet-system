<?php
require '../includes/auth.php';
$u = require_role('caterer');
$id = (int)param('id');
$m = $id ? (row('SELECT * FROM catering_menus WHERE id=? AND caterer_id=?', [$id, $u['id']]) ?? not_found())
    : ['name' => '', 'description' => '', 'menu_type' => 'veg', 'price_per_plate' => '', 'image' => null, 'is_active' => 1];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = input('action'); $self = "caterer/menu_form.php?id=$id";
    if ($id && $a === 'delitem') {
        q('DELETE FROM menu_items WHERE id=? AND menu_id=?', [(int)input('item_id'), $id]);
        back($self, 'Item removed.');
    }
    if ($id && $a === 'item') {
        $name = input('item_name'); $cat = input('category'); $qty = input('qty'); $unit = input('unit'); $item = (int)input('item_id');
        if ($name === '' || mb_strlen($name) > 100 || !in_array($cat, CATEGORIES, true) || !is_numeric($qty) || $qty <= 0 || $qty > 1000 || $unit === '' || mb_strlen($unit) > 20) back($self, 'Enter valid item details.', 'danger');
        if ($item) q('UPDATE menu_items SET name=?,category=?,qty_per_guest=?,unit=? WHERE id=? AND menu_id=?', [$name, $cat, $qty, $unit, $item, $id]);
        else q('INSERT INTO menu_items (menu_id,name,category,qty_per_guest,unit) VALUES (?,?,?,?,?)', [$id, $name, $cat, $qty, $unit]);
        back($self, 'Item saved.');
    }
    foreach (['name', 'description', 'menu_type', 'price_per_plate'] as $k) $m[$k] = input($k);
    $m['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    if (mb_strlen($m['name']) < 3 || mb_strlen($m['name']) > 120) $errors[] = 'Name must be 3 to 120 characters.';
    if ($m['description'] === '') $errors[] = 'Description is required.';
    if (!in_array($m['menu_type'], ['veg', 'nonveg'], true)) $errors[] = 'Choose Veg or Non-Veg.';
    if (!is_numeric($m['price_per_plate']) || $m['price_per_plate'] <= 0 || $m['price_per_plate'] > 999999) $errors[] = 'Enter a valid price.';
    $old = null;
    if (!$errors) {
        try {
            if ($p = upload_image($_FILES['image'] ?? null, 'menus')) { $old = $m['image']; $m['image'] = $p; }
        } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
    }
    if (!$errors) {
        $vals = [$m['name'], $m['description'], $m['menu_type'], $m['price_per_plate'], $m['image'], $m['is_active']];
        if ($id) q('UPDATE catering_menus SET name=?,description=?,menu_type=?,price_per_plate=?,image=?,is_active=? WHERE id=?', [...$vals, $id]);
        else { q('INSERT INTO catering_menus (name,description,menu_type,price_per_plate,image,is_active,caterer_id) VALUES (?,?,?,?,?,?,?)', [...$vals, $u['id']]); $id = db()->lastInsertId(); }
        delete_upload($old);
        back("caterer/menu_form.php?id=$id", 'Menu saved. Add food items below.');
    }
}
$dash = true; $title = $id ? 'Edit Menu' : 'Add Menu';
include '../includes/header.php';
function item_row(array $i): void { ?>
 <form method="post" class="row g-2 mb-2"><?= csrf() ?><input type="hidden" name="item_id" value="<?= (int)$i['id'] ?>">
  <div class="col-md-3"><input class="form-control" name="item_name" value="<?= e($i['name']) ?>" placeholder="Food item" required maxlength="100"></div>
  <div class="col-md-3"><select class="form-select" name="category" aria-label="Category"><?php foreach (CATEGORIES as $c): ?><option <?= $i['category'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
  <div class="col-4 col-md-2"><input class="form-control" type="number" step="0.001" min="0.001" name="qty" value="<?= e($i['qty_per_guest']) ?>" placeholder="Qty/guest" required></div>
  <div class="col-4 col-md-2"><input class="form-control" name="unit" value="<?= e($i['unit']) ?>" placeholder="pcs/kg/L" required maxlength="20"></div>
  <div class="col-4 col-md-2 d-flex gap-1"><button class="btn btn-primary btn-sm" name="action" value="item"><?= $i['id'] ? 'Save' : 'Add' ?></button><?php if ($i['id']): ?><button class="btn btn-outline-danger btn-sm" name="action" value="delitem" formnovalidate data-confirm="Remove item?">Delete</button><?php endif; ?></div>
 </form>
<?php }
?>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="card p-4 mb-4"><?= csrf() ?><div class="row g-3">
 <div class="col-md-6"><label class="form-label">Menu name</label><input class="form-control" name="name" value="<?= e($m['name']) ?>" required maxlength="120"></div>
 <div class="col-md-3"><label class="form-label">Type</label><select class="form-select" name="menu_type"><option value="veg">Veg</option><option value="nonveg" <?= $m['menu_type'] === 'nonveg' ? 'selected' : '' ?>>Non-Veg</option></select></div>
 <div class="col-md-3"><label class="form-label">Price per plate (₹)</label><input class="form-control" type="number" min="1" step="0.01" name="price_per_plate" value="<?= e($m['price_per_plate']) ?>" required></div>
 <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" required><?= e($m['description']) ?></textarea></div>
 <div class="col-md-6"><label class="form-label">Image (max 2 MB)</label><input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
 <div class="col-md-6 align-self-end"><label><input type="checkbox" name="is_active" <?= $m['is_active'] ? 'checked' : '' ?>> Visible to clients</label></div>
 <div class="col-12"><button class="btn btn-primary">Save menu</button></div>
</div></form>
<?php if ($id): ?><div class="card p-3"><h2 class="h5">Food items</h2>
<?php foreach (rows('SELECT * FROM menu_items WHERE menu_id=? ORDER BY category,name', [$id]) as $i) item_row($i);
item_row(['id' => 0, 'name' => '', 'category' => 'Starters', 'qty_per_guest' => '', 'unit' => '']); ?></div><?php endif; ?>
<?php include '../includes/footer.php'; ?>
