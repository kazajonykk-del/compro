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

/* ---------- iPhone seriyalari (navbar bo'limlari va papkadagi aniq videolar) ---------- */
const SERIES = [
    'x'     => ['nav' => 'X',      'title' => 'iPhone X · XS · XS Max',          'sub' => 'Face ID va OLED ekran davri shu yerdan boshlandi.', 'video' => 'ipx'],
    '11'    => ['nav' => '11',     'title' => 'iPhone 11',                       'sub' => 'Ikki kamerali yangi avlod, Night mode.',           'video' => '11'],
    '11pro' => ['nav' => '11 Pro', 'title' => 'iPhone 11 Pro · 11 Pro Max',      'sub' => 'Uch kamerali professional tizim va po‘lat korpus.', 'video' => '11pro'],
    '12'    => ['nav' => '12',     'title' => 'iPhone 12',                       'sub' => '5G, MagSafe va yassi qirrali yangi dizayn.',       'video' => '12pro'],
    '12pro' => ['nav' => '12 Pro', 'title' => 'iPhone 12 Pro · 12 Pro Max',      'sub' => 'LiDAR skaner va ProRAW suratga olish.',              'video' => '12pro'],
    '13'    => ['nav' => '13',     'title' => 'iPhone 13',                       'sub' => 'Yangi avlod kamera va A15 Bionic protsessori.',     'video' => '13'],
    '13pro' => ['nav' => '13 Pro', 'title' => 'iPhone 13 Pro · 13 Pro Max',      'sub' => '120Hz ProMotion ekran va Macro kamera.',            'video' => '13pro'],
    '14'    => ['nav' => '14',     'title' => 'iPhone 14',                       'sub' => 'Photonic Engine va favqulodda aloqa imkoniyati.',  'video' => '14'],
    '14pro' => ['nav' => '14 Pro', 'title' => 'iPhone 14 Pro · 14 Pro Max',      'sub' => 'Dynamic Island va 48 MP asosiy kamera.',           'video' => '14pro'],
    '15'    => ['nav' => '15',     'title' => 'iPhone 15',                       'sub' => 'Dynamic Island va USB-C porti.',                   'video' => '15'],
    '15pro' => ['nav' => '15 Pro', 'title' => 'iPhone 15 Pro · 15 Pro Max',      'sub' => 'Titanium korpus va A17 Pro chipi.',                'video' => '15pro'],
    '16'    => ['nav' => '16',     'title' => 'iPhone 16',                       'sub' => 'Camera Control tugmasi va Apple Intelligence.',     'video' => '16'],
    '16pro' => ['nav' => '16 Pro', 'title' => 'iPhone 16 Pro · 16 Pro Max',      'sub' => '4K 120fps Dolby Vision va katta titan ekran.',      'video' => '16pro'],
    '17'    => ['nav' => '17',     'title' => 'iPhone 17',                       'sub' => 'Yangi dizayn va yanada kuchliroq batareya.',        'video' => '17'],
    '17pro' => ['nav' => '17 Pro', 'title' => 'iPhone 17 Pro · 17 Pro Max',      'sub' => 'A19 Pro unumdorligi va ilg‘or kamera tizimi.',     'video' => '17pro'],
    '18'    => ['nav' => '18',     'title' => 'iPhone 18',                       'sub' => 'Kelajak texnologiyalari bir qurilmada.',             'video' => '18pro'],
    '18pro' => ['nav' => '18 Pro', 'title' => 'iPhone 18 Pro · 18 Pro Max',      'sub' => 'Eng ilg‘or Pro avlod imkoniyatlari.',              'video' => '18pro'],
];

/** Video fayl bor bo'lsa uning URL ini qaytaradi: [url, mime]; yo'q bo'lsa null */
function find_video(string $base): ?array {
    foreach (['mp4' => 'video/mp4', 'webm' => 'video/webm'] as $ext => $mime) {
        if (is_file(__DIR__ . '/' . $base . '.' . $ext)) return [url($base . '.' . $ext), $mime];
    }
    return null;
}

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

/** "Nomi: qiymat | Nomi: qiymat" -> ['Nomi' => 'qiymat'] */
function parse_specs(?string $raw): array {
    $out = [];
    foreach (explode('|', (string)$raw) as $part) {
        if (strpos($part, ':') === false) continue;
        [$k, $v] = array_map('trim', explode(':', $part, 2));
        if ($k !== '' && $v !== '') $out[$k] = $v;
    }
    return $out;
}
/** "Silver:#e3e4e6|Space Gray:#535150" -> [['name'=>..,'hex'=>..], ...] */
function parse_colors(?string $raw): array {
    $out = [];
    foreach (explode('|', (string)$raw) as $part) {
        if (strpos($part, ':') === false) continue;
        [$n, $h] = array_map('trim', explode(':', $part, 2));
        if ($n !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $h)) $out[] = ['name' => $n, 'hex' => $h];
    }
    return $out;
}
function parse_badges(?string $raw): array {
    return array_values(array_filter(array_map('trim', explode(',', (string)$raw))));
}

/**
 * Arxivdagi barcha telefon rasmlari ro'yxati
 */
const DEFAULT_IPHONE_IMAGES = [
    'iphone-x'      => ['iphone-x.jpg', 'iphone-x-2.jpg', 'iphone-x-3.jpg', 'iphone-x-4.jpg', 'iphone-x-5.jpg', 'iphone-x-6.jpg', 'iphone-x-7.jpg'],
    'iphone-11'     => ['iphone-11.jpg', 'iphone-11-2.jpg', 'iphone-11-3.jpg', 'iphone-11-4.jpg', 'iphone-11-5.jpg', 'iphone-11-6.jpg', 'iphone-11-7.jpg'],
    'iphone-11-pro' => ['iphone-11-pro.jpg', 'iphone-11-pro-2.jpg', 'iphone-11-pro-3.jpg', 'iphone-11-pro-4.jpg', 'iphone-11-pro-5.jpg', 'iphone-11-pro-6.jpg'],
    'iphone-12'     => ['iphone-12.jpg', 'iphone-12-2.jpg', 'iphone-12-3.jpg', 'iphone-12-4.jpg', 'iphone-12-5.jpg', 'iphone-12-6.jpg'],
    'iphone-12-pro' => ['iphone-12-pro.jpg', 'iphone-12-pro-2.jpg', 'iphone-12-pro-3.jpg', 'iphone-12-pro-4.jpg', 'iphone-12-pro-5.jpg', 'iphone-12-pro-6.jpg'],
    'iphone-13'     => ['iphone-13.jpg', 'iphone-13-2.jpg', 'iphone-13-3.jpg', 'iphone-13-4.jpg', 'iphone-13-5.jpg'],
    'iphone-13-pro' => ['iphone-13-pro.jpg', 'iphone-13-pro-2.jpg', 'iphone-13-pro-3.jpg', 'iphone-13-pro-4.jpg', 'iphone-13-pro-5.jpg', 'iphone-13-pro-6.jpg'],
    'iphone-14'     => ['iphone-14.jpg', 'iphone-14-2.jpg', 'iphone-14-3.jpg', 'iphone-14-4.jpg', 'iphone-14-5.jpg', 'iphone-14-6.jpg', 'iphone-14-7.jpg'],
    'iphone-14-pro' => ['iphone-14-pro.jpg', 'iphone-14-pro-2.jpg', 'iphone-14-pro-3.jpg', 'iphone-14-pro-4.jpg'],
    'iphone-15'     => ['iphone-15.jpg', 'iphone-15-2.jpg', 'iphone-15-3.jpg', 'iphone-15-4.jpg', 'iphone-15-5.jpg'],
    'iphone-15-pro' => ['iphone-15-pro.jpg'],
    'iphone-16'     => ['iphone-16.jpg', 'iphone-16-2.jpg', 'iphone-16-3.jpg', 'iphone-16-4.jpg', 'iphone-16-5.jpg', 'iphone-16-6.jpg', 'iphone-16-7.jpg', 'iphone-16-8.jpg'],
    'iphone-17'     => ['iphone-17.jpg', 'iphone-17-2.jpg', 'iphone-17-3.jpg', 'iphone-17-4.jpg', 'iphone-17-5.jpg'],
];

/** Rasm faylini asosiy papkadan yoki promaz_named/ ichidan topadi */
function resolve_image_path(string $file): ?string {
    if (!preg_match('/^[\w.\-]+$/', $file)) return null;
    if (is_file(__DIR__ . '/' . $file)) return $file;
    if (is_file(__DIR__ . '/promaz_named/' . $file)) return 'promaz_named/' . $file;
    return null;
}

/** Asosiy rasm + galereya rasmlari (fayl yo'llari). Bazada bo'lmasa model nomidan o'zi topadi */
function product_images(array $p): array {
    $list = array_filter(array_map('trim', array_merge([(string)($p['image'] ?? '')], explode(',', (string)($p['gallery'] ?? '')))));
    $found = [];
    foreach ($list as $f) {
        if ($path = resolve_image_path($f)) $found[] = $path;
    }
    if ($found) return $found;

    $slug = strtolower(trim((string)($p['name'] ?? '')));
    $slug = preg_replace('/\s+(pro\s*max|max|plus|mini)$/i', '-pro', $slug);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');

    if (isset(DEFAULT_IPHONE_IMAGES[$slug])) {
        foreach (DEFAULT_IPHONE_IMAGES[$slug] as $f) {
            if ($path = resolve_image_path($f)) $found[] = $path;
        }
    }
    return $found;
}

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
        'series'   => $p['series'],
        'price'    => effective_price($p),
        'oldPrice' => active_discount($p) ? (float)$p['price'] : null,
        'discount' => active_discount($p),
        'images'   => array_map('url', product_images($p)),
        'colors'   => parse_colors($p['colors']),
        'desc'     => $p['description'],
        'specs'    => parse_specs($p['specs']),
        'badges'   => parse_badges($p['badges']),
        'tags'     => array_map('trim', explode(',', (string)$p['tags'])),
        'stock'    => (int)$p['stock'],
        'stockTxt' => $stTxt,
        'stockCls' => $stCls,
    ];
}

/* ---------- Savatcha (sessiyada) ---------- */
function cart(): array {
    return ['items' => $_SESSION['cart']['items'] ?? []];
}
function cart_save(array $c): void { $_SESSION['cart'] = ['items' => $c['items']]; }
function cart_count(): int { return array_sum(cart()['items']); }

/** Savatchadagi qatorlar: key, id, name, image, unit (narx), qty, max (0 = cheklanmagan), parts */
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
                'key' => 'p' . $p['id'], 'id' => (int)$p['id'],
                'name' => $p['name'], 'image' => product_images($p)[0] ?? '',
                'unit' => effective_price($p), 'qty' => (int)$c['items'][$p['id']],
                'max' => (int)$p['stock'], 'parts' => [(int)$p['id'] => 1],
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

/* ---------- Telefon ---------- */
function clean_phone(string $raw): ?string {
    $digits = preg_replace('/\D+/', '', $raw);
    if (strlen($digits) === 9) $digits = '998' . $digits;       // 901234567
    if (strlen($digits) !== 12 || !str_starts_with($digits, '998')) return null;
    return '+' . $digits;
}