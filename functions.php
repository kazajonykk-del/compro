<?php
/**
 * Umumiy yordamchi funksiyalar: sessiya, CSRF, narx, ombor holati, savatcha.
 */
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- Umumiy ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function money($n): string {
    $n = (float)$n;
    return '$' . number_format($n, floor($n) == $n ? 0 : 2, '.', ',');
}
function redirect(string $path): never { header('Location: ' . $path); exit; }

function flash(?string $msg = null, string $type = 'info') {
    if ($msg !== null) { $_SESSION['flash'] = ['m' => $msg, 't' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(): bool {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && hash_equals($_SESSION['csrf'] ?? '', $t);
}

/* ---------- Foydalanuvchi ---------- */
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_logged(): bool { return isset($_SESSION['user']); }
function is_admin(): bool { return (current_user()['role'] ?? '') === 'admin'; }
function require_admin(): void {
    if (!is_admin()) {
        flash('Bu sahifaga faqat admin kira oladi.', 'danger');
        redirect(url('login.php?next=' . urlencode('dashboard.php')));
    }
}
/** Faqat sayt ichidagi nisbiy yo'lga qaytishga ruxsat (open-redirect himoyasi) */
function safe_next(?string $next): string {
    $next = (string)$next;
    if ($next === '' || preg_match('~^(https?:)?//|\\\\|\.\.~i', $next)) return url('index.php');
    return url($next);
}

/* ---------- Aksiya (chegirma taymeri) ---------- */
function setting(string $key, $default = null) {
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$key] ?? $default;
}
function promo_end_ts(): ?int {
    $v = setting('promo_end');
    $t = $v ? strtotime($v) : false;
    return $t ?: null;
}
function promo_active(): bool { $t = promo_end_ts(); return $t !== null && $t > time(); }

/* ---------- Mahsulot ---------- */
function effective_price(array $p): float {
    $d = (int)$p['discount'];
    if ($d > 0 && promo_active()) return round($p['price'] * (100 - $d) / 100, 2);
    return (float)$p['price'];
}
function active_discount(array $p): int { return (promo_active() ? (int)$p['discount'] : 0); }

/** Ombordagi holat: [matn, css sinfi] */
function stock_info(array $p): array {
    $s = (int)$p['stock'];
    if ($s <= 0) return ['Buyurtma asosida', 'st-order'];
    if ($s <= 3) return ["Oxirgi {$s} dona qoldi", 'st-low'];
    return ['Sotuvda bor', 'st-ok'];
}

function parse_specs(?string $raw): array {
    $out = [];
    foreach (explode('|', (string)$raw) as $part) {
        if (strpos($part, ':') === false) continue;
        [$k, $v] = array_map('trim', explode(':', $part, 2));
        if ($k !== '' && $v !== '') $out[$k] = $v;
    }
    return $out;
}
function parse_badges(?string $raw): array {
    return array_values(array_filter(array_map('trim', explode(',', (string)$raw))));
}

const CATEGORIES = [
    'laptops'     => 'Noutbuklar',
    'phones'      => 'Smartfonlar',
    'tablets'     => 'Planshetlar',
    'audio'       => 'Quloqchinlar',
    'accessories' => 'Aksessuarlar',
];

function all_products(): array {
    global $pdo;
    return $pdo->query('SELECT * FROM products ORDER BY id')->fetchAll();
}

/** Brauzer JS i uchun xavfsiz ma'lumot */
function product_for_js(array $p): array {
    [$stTxt, $stCls] = stock_info($p);
    return [
        'id'       => (int)$p['id'],
        'name'     => $p['name'],
        'category' => $p['category'],
        'catLabel' => CATEGORIES[$p['category']] ?? $p['category'],
        'price'    => effective_price($p),
        'oldPrice' => active_discount($p) ? (float)$p['price'] : null,
        'discount' => active_discount($p),
        'image'    => url('' . $p['image']),
        'desc'     => $p['description'],
        'specs'    => parse_specs($p['specs']),
        'badges'   => parse_badges($p['badges']),
        'tags'     => array_map('trim', explode(',', (string)$p['tags'])),
        'stock'    => (int)$p['stock'],
        'stockTxt' => $stTxt,
        'stockCls' => $stCls,
        'credit'   => in_array($p['category'], ['laptops', 'phones', 'tablets'], true),
    ];
}

/* ---------- Savatcha (sessiyada) ---------- */
function cart(): array {
    return $_SESSION['cart'] ?? ['items' => [], 'bundles' => []];
}
function cart_save(array $c): void { $_SESSION['cart'] = $c; }

function cart_count(): int {
    $c = cart();
    return array_sum($c['items']) + array_sum($c['bundles']);
}

/**
 * Savatchadagi qatorlar. Har bir qator:
 * key, name, image, unit (narx), qty, max (0 = cheklanmagan), parts [product_id => dona]
 */
function cart_lines(): array {
    global $pdo;
    $c = cart();
    $lines = [];

    if ($c['items']) {
        $ids = array_map('intval', array_keys($c['items']));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT * FROM products WHERE id IN ($in)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $p) {
            $lines[] = [
                'key' => 'p' . $p['id'], 'type' => 'p', 'id' => (int)$p['id'],
                'name' => $p['name'], 'image' => $p['image'],
                'unit' => effective_price($p), 'qty' => (int)$c['items'][$p['id']],
                'max' => (int)$p['stock'], 'parts' => [(int)$p['id'] => 1],
            ];
        }
    }
    if ($c['bundles']) {
        foreach ($c['bundles'] as $bid => $qty) {
            $b = bundle_get((int)$bid);
            if (!$b) continue;
            $lines[] = [
                'key' => 'b' . $b['id'], 'type' => 'b', 'id' => (int)$b['id'],
                'name' => "To'plam: " . $b['title'], 'image' => $b['image_a'],
                'unit' => $b['bundle_price'], 'qty' => (int)$qty,
                'max' => $b['max'], 'parts' => [(int)$b['product_a'] => 1, (int)$b['product_b'] => 1],
            ];
        }
    }
    return $lines;
}

function cart_total(array $lines): float {
    $t = 0;
    foreach ($lines as $l) $t += $l['unit'] * $l['qty'];
    return round($t, 2);
}

/* ---------- To'plamlar ---------- */
function bundle_get(int $id): ?array {
    global $pdo;
    $st = $pdo->prepare('SELECT b.*, a.name AS name_a, a.price AS price_a, a.discount AS disc_a, a.image AS image_a, a.stock AS stock_a,
                                c.name AS name_b, c.price AS price_b, c.discount AS disc_b, c.image AS image_b, c.stock AS stock_b
                         FROM bundles b
                         JOIN products a ON a.id = b.product_a
                         JOIN products c ON c.id = b.product_b
                         WHERE b.id = ?');
    $st->execute([$id]);
    $b = $st->fetch();
    return $b ? bundle_prepare($b) : null;
}
function bundle_prepare(array $b): array {
    $pa = ['price' => $b['price_a'], 'discount' => $b['disc_a']];
    $pb = ['price' => $b['price_b'], 'discount' => $b['disc_b']];
    $b['sum'] = round(effective_price($pa) + effective_price($pb), 2);
    $b['bundle_price'] = round($b['sum'] * (100 - (int)$b['discount_percent']) / 100, 2);
    // Ombor: ikkalasi ham cheklangan bo'lsa, kichigi; birortasi "buyurtma asosida" bo'lsa cheklanmaydi
    $sa = (int)$b['stock_a']; $sb = (int)$b['stock_b'];
    $b['max'] = ($sa > 0 && $sb > 0) ? min($sa, $sb) : max($sa, $sb);
    return $b;
}
function all_bundles(): array {
    global $pdo;
    $rows = $pdo->query('SELECT b.*, a.name AS name_a, a.price AS price_a, a.discount AS disc_a, a.image AS image_a, a.stock AS stock_a,
                                c.name AS name_b, c.price AS price_b, c.discount AS disc_b, c.image AS image_b, c.stock AS stock_b
                         FROM bundles b
                         JOIN products a ON a.id = b.product_a
                         JOIN products c ON c.id = b.product_b
                         ORDER BY b.id')->fetchAll();
    return array_map('bundle_prepare', $rows);
}

/* ---------- Telefon ---------- */
function clean_phone(string $raw): ?string {
    $digits = preg_replace('/\D+/', '', $raw);
    if (strlen($digits) === 9) $digits = '998' . $digits;       // 901234567
    if (strlen($digits) !== 12 || !str_starts_with($digits, '998')) return null;
    return '+' . $digits;
}
