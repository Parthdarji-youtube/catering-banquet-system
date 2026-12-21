<?php
require '../includes/auth.php';
header('Content-Type: application/json');
$h = (int)param('hall_id'); $d = param('date'); $s = param('shift');
$ok = $h && valid_date($d) && $d > today() && isset(SHIFTS[$s])
    && !val('SELECT COUNT(*) FROM hall_availability WHERE hall_id=? AND event_date=? AND shift=?', [$h, $d, $s]);
echo json_encode(['available' => (bool)$ok]);
