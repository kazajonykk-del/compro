<?php
/**
 * Savatcha va buyurtma rasmiylashtirish.
 * POST amallari: add, add_bundle, update, remove, clear, checkout, quick
 */
require_once __DIR__ . '/functions.php';

$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

function respond(bool $ok, array $extra = [], string $back = 'cart.php'): never {
    global $isAjax;
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge(['ok' => $ok, 'count' => cart_count()], $extra), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!$ok && !empty($extra['error'])) flash($extra['error'], 'danger');
    redirect(url($back));
}

/** Buyurtmani bazaga yozadi. $lines — cart_lines() formatida. Xato bo'lsa Exception tashlaydi. */
function create_order(array $lines, string $name, string $phone, string $address, string $note, string $type): int {
    global $pdo;
    $pdo->beginTransaction();
    try {
        // Ombor tekshiruvi: stock > 0 bo'lsa kamaytiriladi; stock = 0 — "buyurtma asosida", kamaytirilmaydi
        foreach ($lines as $l) {
            foreach ($l['parts'] as $pid => $per) {
                $need = $per * $l['qty'];
                $s = $pdo->prepare('SELECT name, stock FROM products WHERE id = ? FOR UPDATE');
                $s->execute([$pid]);
                $p = $s->fetch();
                if (!$p) throw new RuntimeException('Mahsulot topilmadi.');
                if ((int)$p['stock'] > 0) {
                    if ((int)$p['stock'] < $need) throw new RuntimeException("«{$p['name']}» omborda yetarli emas (qoldi: {$p['stock']}).");
                    $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')->execute([$need, $pid]);
                }
            }
        }
        $total = cart_total($lines);
        $pdo->prepare('INSERT INTO orders (user_id, customer_name, phone, address, note, total, type) VALUES (?,?,?,?,?,?,?)')
            ->execute([current_user()['id'] ?? null, $name, $phone, $address, $note, $total, $type]);
        $oid = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_name, unit_price, qty) VALUES (?,?,?,?)');
        foreach ($lines as $l) $ins->execute([$oid, $l['name'], $l['unit'], $l['qty']]);
        $pdo->commit();
        return $oid;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* ======================= POST ======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) respond(false, ['error' => 'Sessiya muddati tugagan. Sahifani yangilang.']);
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $c = cart();

    switch ($action) {
        case 'add': {
            $st = $pdo->prepare('SELECT id, stock FROM products WHERE id = ?');
            $st->execute([$id]);
            $p = $st->fetch();
            if (!$p) respond(false, ['error' => 'Mahsulot topilmadi.']);
            $new = ($c['items'][$id] ?? 0) + 1;
            if ((int)$p['stock'] > 0 && $new > (int)$p['stock']) {
                respond(false, ['error' => 'Omborda faqat ' . $p['stock'] . ' dona bor.']);
            }
            $c['items'][$id] = $new;
            cart_save($c);
            respond(true, [], 'index.php');
        }
        case 'add_bundle': {
            $b = bundle_get($id);
            if (!$b) respond(false, ['error' => "To'plam topilmadi."]);
            $new = ($c['bundles'][$id] ?? 0) + 1;
            if ($b['max'] > 0 && $new > $b['max']) respond(false, ['error' => "Omborda yetarli emas."]);
            $c['bundles'][$id] = $new;
            cart_save($c);
            respond(true, [], 'index.php');
        }
        case 'update': {
            $key = (string)($_POST['key'] ?? '');
            $delta = (int)($_POST['delta'] ?? 0);
            $type = $key[0] ?? ''; $kid = (int)substr($key, 1);
            $bag = $type === 'b' ? 'bundles' : 'items';
            if (isset($c[$bag][$kid])) {
                $new = $c[$bag][$kid] + $delta;
                if ($new <= 0) unset($c[$bag][$kid]);
                else {
                    foreach (cart_lines() as $l) {
                        if ($l['key'] === $key && $l['max'] > 0 && $new > $l['max']) { cart_save($c); respond(false, ['error' => 'Omborda faqat ' . $l['max'] . ' dona bor.']); }
                    }
                    $c[$bag][$kid] = $new;
                }
                cart_save($c);
            }
            respond(true);
        }
        case 'remove': {
            $key = (string)($_POST['key'] ?? '');
            $kid = (int)substr($key, 1);
            unset($c[($key[0] ?? '') === 'b' ? 'bundles' : 'items'][$kid]);
            cart_save($c);
            respond(true);
        }
        case 'clear':
            cart_save(['items' => [], 'bundles' => []]);
            respond(true);

        case 'checkout': {
            $lines = cart_lines();
            if (!$lines) respond(false, ['error' => "Savatcha bo'sh."]);
            $name = trim((string)($_POST['name'] ?? ''));
            $phone = clean_phone((string)($_POST['phone'] ?? ''));
            $addr = trim((string)($_POST['address'] ?? ''));
            $note = trim((string)($_POST['note'] ?? ''));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) respond(false, ['error' => 'Ismingizni kiriting.']);
            if (!$phone) respond(false, ['error' => "Telefon raqami noto'g'ri. Masalan: +998 90 123 45 67"]);
            if (mb_strlen($addr) < 5) respond(false, ['error' => 'Yetkazib berish manzilini kiriting.']);
            try {
                $oid = create_order($lines, $name, $phone, $addr, mb_substr($note, 0, 500), 'cart');
            } catch (RuntimeException $e) {
                respond(false, ['error' => $e->getMessage()]);
            }
            cart_save(['items' => [], 'bundles' => []]);
            $_SESSION['last_order'] = $oid;
            redirect(url('cart.php?done=' . $oid));
        }
        case 'quick': {    // 1 klik buyurtma: faqat telefon raqami
            $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
            $st->execute([$id]);
            $p = $st->fetch();
            if (!$p) respond(false, ['error' => 'Mahsulot topilmadi.']);
            $phone = clean_phone((string)($_POST['phone'] ?? ''));
            if (!$phone) respond(false, ['error' => "Telefon raqami noto'g'ri. Masalan: +998 90 123 45 67"]);
            $line = [[
                'key' => 'p' . $p['id'], 'type' => 'p', 'id' => (int)$p['id'], 'name' => $p['name'], 'image' => $p['image'],
                'unit' => effective_price($p), 'qty' => 1, 'max' => (int)$p['stock'], 'parts' => [(int)$p['id'] => 1],
            ]];
            try {
                $oid = create_order($line, current_user()['name'] ?? '1 klik buyurtma', $phone, '', '', 'quick');
            } catch (RuntimeException $e) {
                respond(false, ['error' => $e->getMessage()]);
            }
            respond(true, ['order' => $oid]);
        }
    }
    respond(false, ['error' => "Noma'lum amal."]);
}

/* ======================= GET: sahifa ======================= */
$pageTitle = 'Savatcha | TechNoVa';
$done = (int)($_GET['done'] ?? 0);
$lines = cart_lines();
$total = cart_total($lines);
$u = current_user();
require __DIR__ . '/header.php';
?>
<div class="page-wrap">
<?php if ($done && ($_SESSION['last_order'] ?? 0) === $done): ?>
  <div class="empty-state panel-neon">
    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="var(--ok)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="8 12.500 11 15.500 16.500 9"/></svg>
    <h4>Buyurtmangiz qabul qilindi!</h4>
    <p class="text-secondary">Buyurtma raqami: <b class="text-white">№<?= $done ?></b>. Operator tez orada siz bilan bog'lanadi.</p>
    <a href="<?= url('index.php') ?>" class="btn-neon">Xaridni davom ettirish</a>
  </div>

<?php elseif (!$lines): ?>
  <!-- Bo'sh savatcha -->
  <div class="empty-state panel-neon">
    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#8a86b0" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle><path d="M2.5 4h3l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.8a1.5 1.5 0 0 0 1.4-1.1L21.5 8H6.5"></path></svg>
    <h4>Savatchangiz bo'sh</h4>
    <p class="text-secondary">Katalogdan sizga yoqqan mahsulotni qo'shing.</p>
    <a href="<?= url('index.php#productsSection') ?>" class="btn-neon">Katalogga o'tish</a>
  </div>

<?php else: ?>
  <h2 class="section-title mb-4">Savatcha</h2>
  <div class="row g-4">
    <div class="col-12 col-lg-7">
      <div class="panel-neon py-2">
        <?php foreach ($lines as $l): ?>
        <div class="cart-line">
          <img src="<?= url('' . $l['image']) ?>" alt="">
          <div>
            <div class="fw-semibold"><?= e($l['name']) ?></div>
            <div class="small" style="color:var(--neon-cyan)"><?= money($l['unit']) ?></div>
            <div class="d-flex align-items-center gap-2 mt-2">
              <form method="post" class="qty m-0">
                <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
                <button name="delta" value="-1" aria-label="Kamaytirish">−</button>
                <span><?= $l['qty'] ?></span>
                <button name="delta" value="1" aria-label="Ko'paytirish">+</button>
              </form>
              <form method="post" class="m-0">
                <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
                <button class="btn btn-sm text-secondary p-0 ms-2">O'chirish</button>
              </form>
            </div>
          </div>
          <div class="fw-bold text-end"><?= money($l['unit'] * $l['qty']) ?></div>
        </div>
        <?php endforeach; ?>
        <div class="d-flex justify-content-between align-items-center pt-3 pb-2">
          <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-sm text-secondary p-0">Savatchani tozalash</button></form>
          <div class="fs-5">Jami: <b class="card-price"><?= money($total) ?></b></div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-5">
      <form method="post" class="panel-neon">
        <h5 class="mb-3">Buyurtma rasmiylashtirish</h5>
        <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
        <div class="mb-3"><label class="form-label" for="f-name">Ism</label>
          <input id="f-name" name="name" class="form-control neon-input" required maxlength="100" value="<?= e($_POST['name'] ?? $u['name'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="f-phone">Telefon</label>
          <input id="f-phone" name="phone" type="tel" class="form-control neon-input" placeholder="+998 90 123 45 67" required value="<?= e($_POST['phone'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="f-addr">Yetkazib berish manzili</label>
          <input id="f-addr" name="address" class="form-control neon-input" required value="<?= e($_POST['address'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="f-note">Izoh (ixtiyoriy)</label>
          <textarea id="f-note" name="note" rows="2" maxlength="500" class="form-control neon-input"><?= e($_POST['note'] ?? '') ?></textarea></div>
        <button class="btn-neon w-100" type="submit">Buyurtma berish — <?= money($total) ?></button>
        <p class="small text-secondary mt-2 mb-0">To'lov yetkazib berilganda yoki operator bilan kelishilgan usulda.</p>
      </form>
    </div>
  </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/footer.php'; ?>
