<?php
const SHIFTS = ['morning' => 'Morning', 'evening' => 'Evening'];
const CATEGORIES = ['Welcome Drinks', 'Starters', 'Main Course', 'Desserts', 'Beverages', 'Other Items'];
const EVENT_TYPES = ['Wedding', 'Reception', 'Engagement', 'Birthday', 'Corporate', 'Anniversary', 'Other'];
const PAY_METHODS = ['Cash', 'UPI', 'Card', 'Bank Transfer', 'Cheque'];
const DEFAULT_TASKS = ['Ingredients arrangement', 'Food preparation', 'Staff arrangement', 'Serving equipment', 'Transportation', 'Final kitchen preparation'];

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($v): string
{
    // Indian digit grouping: 2,60,000.00
    [$i, $d] = explode('.', number_format((float)$v, 2, '.', ''));
    if (strlen($i) > 3) $i = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($i, 0, -3)) . ',' . substr($i, -3);
    return '₹' . $i . '.' . $d;
}
function nice_date($d): string { return date('d M Y', strtotime($d)); }
function today(): string { return date('Y-m-d'); }
function input(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function param(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function valid_date(string $d): bool { $x = DateTime::createFromFormat('!Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }

function base_url(): string
{
    static $b;
    if ($b === null) {
        $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $file = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME']));
        $rel = substr($file, strlen($root)); // e.g. /admin/index.php
        $script = $_SERVER['SCRIPT_NAME'];
        $b = rtrim(substr($script, 0, strlen($script) - strlen($rel)), '/') . '/';
    }
    return $b;
}
function url(string $p = ''): string { return base_url() . $p; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }
function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $msg]; }
function back(string $p, string $msg, string $type = 'success'): never { flash($msg, $type); redirect($p); }
function not_found(): never { http_response_code(404); exit('Record not found.'); }

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }

function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? row('SELECT id,name,email,phone,role,is_active FROM users WHERE id=?', [$_SESSION['uid']]) : null;
        if ($u && !$u['is_active']) { unset($_SESSION['uid']); $u = null; }
    }
    return $u;
}
function require_role(string ...$roles): array
{
    $u = user();
    if (!$u) back('login.php', 'Please log in to continue.', 'warning');
    if (!in_array($u['role'], $roles, true)) back($u['role'] . '/index.php', 'You are not authorised to view that page.', 'danger');
    return $u;
}

function badge(string $s): string
{
    $c = ['pending' => 'warning', 'approved' => 'info', 'confirmed' => 'success', 'completed' => 'primary', 'rejected' => 'danger',
        'cancelled' => 'secondary', 'sent' => 'info', 'locked' => 'dark', 'booked' => 'success', 'held' => 'warning',
        'active' => 'success', 'inactive' => 'secondary', 'paid' => 'success', 'partial' => 'warning', 'unpaid' => 'danger'][$s] ?? 'secondary';
    return '<span class="badge text-bg-' . $c . '">' . e(ucfirst($s)) . '</span>';
}

/** Validates and stores an uploaded image. Returns relative path, null if no file; throws on invalid. */
function upload_image(?array $f, string $dir): ?string
{
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (file may be too large).');
    if ($f['size'] > 2 * 1024 * 1024) throw new RuntimeException('Image must be 2 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !getimagesize($f['tmp_name'])) throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    $path = "uploads/$dir/" . bin2hex(random_bytes(12)) . ".$ext";
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . "/../$path")) throw new RuntimeException('Cannot save file. Check uploads folder permission.');
    return $path;
}
function delete_upload(?string $p): void
{
    if ($p && str_starts_with($p, 'uploads/') && is_file(__DIR__ . "/../$p")) unlink(__DIR__ . "/../$p");
}
function img(?string $p): string { return e(url($p ?: 'assets/images/hall1.jpg')); }

/** Booked amount summary for a booking. */
function money_summary(int $bookingId): array
{
    $total = (float)val("SELECT COALESCE(SUM(final_total),0) FROM quotations WHERE booking_id=? AND status='approved'", [$bookingId]);
    $paid = (float)val('SELECT COALESCE(SUM(amount),0) FROM advance_payments WHERE booking_id=?', [$bookingId]);
    $due = max(0, round($total - $paid, 2));
    return ['total' => $total, 'paid' => $paid, 'due' => $due, 'status' => $paid <= 0 ? 'unpaid' : ($total > 0 && $due <= 0 ? 'paid' : 'partial')];
}

function booking(int $id): ?array
{
    return row('SELECT b.*, h.name hall, h.location, h.rent, m.name menu, m.price_per_plate, m.menu_type, m.caterer_id, u.name client, u.email
        FROM bookings b JOIN banquet_halls h ON h.id=b.hall_id JOIN catering_menus m ON m.id=b.menu_id JOIN users u ON u.id=b.client_id WHERE b.id=?', [$id]);
}

/** Creates the booking and holds the slot atomically. UNIQUE(hall,date,shift) stops double booking. */
function create_booking(int $clientId, array $d): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $h = row('SELECT * FROM banquet_halls WHERE id=? AND is_active=1 FOR UPDATE', [$d['hall_id']]);
        if (!$h) throw new RuntimeException('Selected hall is not available.');
        if ($d['guest_count'] > $h['capacity']) throw new RuntimeException("Guest count exceeds hall capacity of {$h['capacity']}.");
        $m = row('SELECT * FROM catering_menus WHERE id=? AND is_active=1', [$d['menu_id']]);
        if (!$m) throw new RuntimeException('Selected menu is not available.');
        if (!$h[$m['menu_type'] === 'veg' ? 'serves_veg' : 'serves_nonveg']) throw new RuntimeException('This hall does not allow that menu type.');
        q('INSERT INTO bookings (client_id,hall_id,menu_id,event_name,event_type,event_date,shift,guest_count,requirements,contact_name,contact_phone,contact_email)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [$clientId, $d['hall_id'], $d['menu_id'], $d['event_name'], $d['event_type'], $d['event_date'], $d['shift'],
            $d['guest_count'], $d['requirements'], $d['contact_name'], $d['contact_phone'], $d['contact_email']]);
        $id = (int)$pdo->lastInsertId();
        q("INSERT INTO hall_availability (hall_id,event_date,shift,status,booking_id) VALUES (?,?,?,'held',?)", [$d['hall_id'], $d['event_date'], $d['shift'], $id]);
        $pdo->commit();
        return $id;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        if ($ex instanceof PDOException && str_starts_with((string)$ex->getCode(), '23')) {
            throw new RuntimeException('Sorry, this hall is already booked or locked for that date and shift.');
        }
        throw $ex;
    }
}

/** Status changes with allowed transitions; keeps the slot table in step. */
function set_booking_status(int $id, string $new): void
{
    $allowed = ['pending' => ['approved', 'rejected', 'cancelled'], 'approved' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['completed', 'cancelled']];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $b = row('SELECT * FROM bookings WHERE id=? FOR UPDATE', [$id]);
        if (!$b || !in_array($new, $allowed[$b['status']] ?? [], true)) throw new RuntimeException('That status change is not allowed.');
        if ($new === 'confirmed' && !val("SELECT COUNT(*) FROM quotations WHERE booking_id=? AND status='approved'", [$id])) {
            throw new RuntimeException('The client must approve the quotation before confirmation.');
        }
        if ($new === 'completed' && $b['event_date'] > today()) throw new RuntimeException('The event date has not arrived yet.');
        q('UPDATE bookings SET status=? WHERE id=?', [$new, $id]);
        if (in_array($new, ['rejected', 'cancelled'], true)) q('DELETE FROM hall_availability WHERE booking_id=?', [$id]);
        if ($new === 'confirmed') {
            q("UPDATE hall_availability SET status='booked' WHERE booking_id=?", [$id]);
            foreach (rows('SELECT * FROM menu_items WHERE menu_id=?', [$b['menu_id']]) as $i) {
                q('INSERT INTO kitchen_prep_sheets (booking_id,item_name,category,quantity,unit) VALUES (?,?,?,?,?)',
                    [$id, $i['name'], $i['category'], round($i['qty_per_guest'] * $b['guest_count'], 2), $i['unit']]);
            }
            foreach (DEFAULT_TASKS as $t) q('INSERT INTO event_checklists (booking_id,task) VALUES (?,?)', [$id, $t]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}
