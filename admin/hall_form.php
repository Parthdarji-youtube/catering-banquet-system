<?php
require '../includes/auth.php';
require_role('admin');
$id = (int)param('id');
$h = $id ? (row('SELECT * FROM banquet_halls WHERE id=?', [$id]) ?? not_found())
    : ['name' => '', 'description' => '', 'capacity' => '', 'rent' => '', 'location' => '', 'serves_veg' => 1, 'serves_nonveg' => 1, 'image' => null, 'floor_plan' => null];
$amen = $id ? implode(', ', array_column(rows('SELECT name FROM hall_amenities WHERE hall_id=?', [$id]), 'name')) : '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (input('action') === 'delimg') {
        $i = row('SELECT * FROM hall_images WHERE id=? AND hall_id=?', [(int)input('image_id'), $id]);
        if ($i) { q('DELETE FROM hall_images WHERE id=?', [$i['id']]); delete_upload($i['path']); }
        back("admin/hall_form.php?id=$id", 'Image removed.');
    }
    foreach (['name', 'description', 'capacity', 'rent', 'location'] as $k) $h[$k] = input($k);
    $h['serves_veg'] = isset($_POST['serves_veg']) ? 1 : 0;
    $h['serves_nonveg'] = isset($_POST['serves_nonveg']) ? 1 : 0;
    $amen = input('amenities');
    if (mb_strlen($h['name']) < 3 || mb_strlen($h['name']) > 120) $errors[] = 'Name must be 3 to 120 characters.';
    if ($h['description'] === '') $errors[] = 'Description is required.';
    if (!ctype_digit($h['capacity']) || $h['capacity'] < 1 || $h['capacity'] > 100000) $errors[] = 'Enter a valid capacity.';
    if (!is_numeric($h['rent']) || $h['rent'] < 0 || $h['rent'] > 99999999) $errors[] = 'Enter a valid rent.';
    if ($h['location'] === '' || mb_strlen($h['location']) > 150) $errors[] = 'Location is required.';
    if (!$h['serves_veg'] && !$h['serves_nonveg']) $errors[] = 'Select Veg and/or Non-Veg.';
    if (!$errors && val('SELECT COUNT(*) FROM banquet_halls WHERE name=? AND id<>?', [$h['name'], $id])) $errors[] = 'A hall with this name already exists.';
    $new = []; $gallery = [];
    if (!$errors) {
        try {
            foreach (['image' => 'halls', 'floor_plan' => 'floorplans'] as $k => $dir) if ($p = upload_image($_FILES[$k] ?? null, $dir)) $new[$k] = $p;
            foreach ($_FILES['gallery']['name'] ?? [] as $n => $x) {
                $one = [];
                foreach (['error', 'size', 'tmp_name'] as $key) $one[$key] = $_FILES['gallery'][$key][$n];
                if ($p = upload_image($one, 'halls')) $gallery[] = $p;
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
            foreach (array_merge(array_values($new), $gallery) as $p) delete_upload($p);
        }
    }
    if (!$errors) {
        $old = [];
        foreach ($new as $k => $p) { $old[] = $h[$k]; $h[$k] = $p; }
        $vals = [$h['name'], $h['description'], $h['capacity'], $h['rent'], $h['location'], $h['serves_veg'], $h['serves_nonveg'], $h['image'], $h['floor_plan']];
        db()->beginTransaction();
        if ($id) {
            q('UPDATE banquet_halls SET name=?,description=?,capacity=?,rent=?,location=?,serves_veg=?,serves_nonveg=?,image=?,floor_plan=? WHERE id=?', [...$vals, $id]);
        } else {
            q('INSERT INTO banquet_halls (name,description,capacity,rent,location,serves_veg,serves_nonveg,image,floor_plan) VALUES (?,?,?,?,?,?,?,?,?)', $vals);
            $id = (int)db()->lastInsertId();
        }
        q('DELETE FROM hall_amenities WHERE hall_id=?', [$id]);
        $names = [];
        foreach (explode(',', $amen) as $a) if (($a = trim(mb_substr($a, 0, 80))) !== '') $names[mb_strtolower($a)] = $a;
        foreach ($names as $a) q('INSERT INTO hall_amenities (hall_id,name) VALUES (?,?)', [$id, $a]);
        foreach ($gallery as $p) q('INSERT INTO hall_images (hall_id,path) VALUES (?,?)', [$id, $p]);
        db()->commit();
        foreach ($old as $p) delete_upload($p);
        back('admin/halls.php', 'Hall saved.');
    }
}
$dash = true; $title = $id ? 'Edit Hall' : 'Add Hall';
include '../includes/header.php';
?>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="card p-4"><?= csrf() ?><div class="row g-3">
 <div class="col-md-6"><label class="form-label">Hall name</label><input class="form-control" name="name" value="<?= e($h['name']) ?>" required maxlength="120"></div>
 <div class="col-md-6"><label class="form-label">Location</label><input class="form-control" name="location" value="<?= e($h['location']) ?>" required maxlength="150"></div>
 <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3" required><?= e($h['description']) ?></textarea></div>
 <div class="col-md-6"><label class="form-label">Capacity</label><input class="form-control" type="number" min="1" name="capacity" value="<?= e($h['capacity']) ?>" required></div>
 <div class="col-md-6"><label class="form-label">Rent per shift (₹)</label><input class="form-control" type="number" min="0" step="0.01" name="rent" value="<?= e($h['rent']) ?>" required></div>
 <div class="col-12"><label class="form-label">Amenities (comma separated)</label><input class="form-control" name="amenities" value="<?= e($amen) ?>" placeholder="AC, Parking, Stage"></div>
 <div class="col-12"><label class="me-3"><input type="checkbox" name="serves_veg" <?= $h['serves_veg'] ? 'checked' : '' ?>> Veg catering</label><label><input type="checkbox" name="serves_nonveg" <?= $h['serves_nonveg'] ? 'checked' : '' ?>> Non-Veg catering</label></div>
 <div class="col-md-4"><label class="form-label">Main image</label><input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
 <div class="col-md-4"><label class="form-label">Gallery images</label><input class="form-control" type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp"></div>
 <div class="col-md-4"><label class="form-label">Floor plan</label><input class="form-control" type="file" name="floor_plan" accept="image/jpeg,image/png,image/webp"></div>
 <div class="col-12"><small class="text-muted">JPG/PNG/WEBP, max 2 MB each.</small><br><button class="btn btn-primary mt-2">Save hall</button></div>
</div></form>
<?php if ($id): ?><div class="d-flex flex-wrap gap-3 mt-3"><?php foreach (rows('SELECT * FROM hall_images WHERE hall_id=?', [$id]) as $i): ?>
 <form method="post" data-confirm="Remove image?"><?= csrf() ?><input type="hidden" name="action" value="delimg"><input type="hidden" name="image_id" value="<?= $i['id'] ?>"><img class="thumb d-block mb-1" src="<?= img($i['path']) ?>" alt=""><button class="btn btn-sm btn-outline-danger">Remove</button></form>
<?php endforeach; ?></div><?php endif; ?>
<?php include '../includes/footer.php'; ?>
