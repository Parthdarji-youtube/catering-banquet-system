<?php /* expects $u; sets $events and $b (selected, owned by this caterer) */
$events = rows("SELECT b.*, m.name menu FROM bookings b JOIN catering_menus m ON m.id=b.menu_id WHERE m.caterer_id=? AND b.status IN ('confirmed','completed') ORDER BY b.event_date DESC", [$u['id']]);
$sel = (int)(param('id') ?: ($events[0]['id'] ?? 0));
$b = null;
foreach ($events as $x) if ($x['id'] == $sel) $b = $x;
if (param('id') && !$b) not_found();
function event_picker(array $events, ?array $b): void { if (!$events) { echo '<p class="text-muted">No confirmed events yet.</p>'; return; } ?>
 <form class="mb-3"><select class="form-select" name="id" onchange="this.form.submit()" aria-label="Event"><?php foreach ($events as $x): ?><option value="<?= $x['id'] ?>" <?= $x['id'] == $b['id'] ? 'selected' : '' ?>><?= e($x['event_name']) ?> — <?= nice_date($x['event_date']) ?></option><?php endforeach; ?></select></form>
<?php }
