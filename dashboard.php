<?php
/**
 * Admin panel: mahsulot qo'shish/tahrirlash/narx o'zgartirish, buyurtmalar, aksiya taymeri.
 * Faqat role = 'admin' bo'lgan foydalanuvchi uchun.
 */
require_once __DIR__ . '/functions.php';
require_admin();

const IMG_DIR = __DIR__ . '/';
const ORDER_STATUSES = ['new' => 'Yangi', 'processing' => 'Jarayonda', 'done' => 'Bajarildi', 'cancelled' => 'Bekor qilindi'];

/** Rasmni yuklaydi, fayl nomini qaytaradi (yoki null). Xato bo'lsa Exception. */
function handle_upload(string $field): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Rasm yuklashda xatolik.');
    if ($f['size'] > 5 * 1024 * 1024) throw new RuntimeException('Rasm 5 MB dan oshmasin.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Faqat JPG, PNG yoki WEBP rasm yuklash mumkin.');
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], IMG_DIR . $name)) throw new RuntimeException('Rasmni saqlab bo\'lmadi.');
    return $name;
}

/** Bir nechta rasm (gallery[]) — fayl nomlari ro'yxatini qaytaradi */
function handle_uploads(string $field): array {
    $out = [];
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return $out;
    foreach ($_FILES[$field]['name'] as $i => $n) {
        if ($_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $_FILES['__one'] = ['name' => $n, 'type' => $_FILES[$field]['type'][$i], 'tmp_name' => $_FILES[$field]['tmp_name'][$i],
                            'error' => $_FILES[$field]['error'][$i], 'size' => $_FILES[$field]['size'][$i]];
        $f = handle_upload('__one');
        if ($f) $out[] = $f;
    }
    return $out;
}

$tab = in_array($_GET['tab'] ?? '', ['products', 'orders', 'promo'], true) ? $_GET['tab'] : 'products';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Sessiya muddati tugagan.', 'danger'); redirect(url('dashboard.php')); }
    $a = $_POST['action'] ?? '';
    try {
        switch ($a) {
            case 'save_product': {
                $id = (int)($_POST['id'] ?? 0);
                $name = trim((string)$_POST['name']);
                $series = (string)$_POST['series'];
                $price = (float)$_POST['price'];
                $disc = max(0, min(90, (int)$_POST['discount']));
                $stock = max(0, (int)$_POST['stock']);
                if ($name === '' || !isset(SERIES[$series]) || $price <= 0) throw new RuntimeException("Nom, seriya va narxni to'g'ri kiriting.");
                $img = handle_upload('image');
                $newGallery = handle_uploads('gallery');
                $gallery = trim((string)($_POST['gallery_keep'] ?? ''));
                if ($newGallery) $gallery = trim($gallery . ',' . implode(',', $newGallery), ',');
                $fields = [
                    $name, $series, $price, $disc, $stock,
                    trim((string)$_POST['short_desc']), trim((string)$_POST['description']),
                    trim((string)$_POST['specs']), trim((string)$_POST['badges']), trim((string)$_POST['tags']),
                    trim((string)$_POST['colors']), $gallery,
                ];
                if ($id) {
                    $sql = 'UPDATE products SET name=?, series=?, price=?, discount=?, stock=?, short_desc=?, description=?, specs=?, badges=?, tags=?, colors=?, gallery=?' . ($img ? ', image=?' : '') . ' WHERE id=?';
                    if ($img) $fields[] = $img;
                    $fields[] = $id;
                    $pdo->prepare($sql)->execute($fields);
                    flash('Mahsulot yangilandi.', 'success');
                } else {
                    $fields[] = $img ?: '';
                    $pdo->prepare('INSERT INTO products (name, series, price, discount, stock, short_desc, description, specs, badges, tags, colors, gallery, image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($fields);
                    flash("Mahsulot qo'shildi.", 'success');
                }
                break;
            }
            case 'quick_update': {
                $pdo->prepare('UPDATE products SET price=?, discount=?, stock=? WHERE id=?')->execute([
                    max(0.01, (float)$_POST['price']), max(0, min(90, (int)$_POST['discount'])), max(0, (int)$_POST['stock']), (int)$_POST['id'],
                ]);
                flash('Saqlandi.', 'success');
                break;
            }
            case 'delete_product':
                $pdo->prepare('DELETE FROM products WHERE id=?')->execute([(int)$_POST['id']]);
                flash("Mahsulot o'chirildi.", 'success');
                break;
            case 'order_status':
                if (isset(ORDER_STATUSES[$_POST['status'] ?? ''])) {
                    $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$_POST['status'], (int)$_POST['id']]);
                    flash('Holat yangilandi.', 'success');
                }
                $tab = 'orders';
                break;
            case 'set_promo': {
                $dt = date_create((string)$_POST['promo_end']);
                if (!$dt) throw new RuntimeException("Sana noto'g'ri.");
                $pdo->prepare('REPLACE INTO settings (k, v) VALUES ("promo_end", ?)')->execute([$dt->format('Y-m-d H:i:s')]);
                flash('Aksiya tugash vaqti saqlandi.', 'success');
                $tab = 'promo';
                break;
            }
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect(url('dashboard.php?tab=' . $tab));
}

/* ---------- Ma'lumotlar ---------- */
$products = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM products WHERE id=?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null;
}
$orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 100')->fetchAll();
$itemsByOrder = [];
if ($orders) {
    $ids = implode(',', array_map('intval', array_column($orders, 'id')));
    foreach ($pdo->query("SELECT * FROM order_items WHERE order_id IN ($ids)") as $it) $itemsByOrder[$it['order_id']][] = $it;
}
$promoEnd = setting('promo_end');

$pageTitle = 'Admin panel | TechNoVa';
require __DIR__ . '/header.php';
$tabUrl = fn($t) => url('dashboard.php?tab=' . $t);
?>
<div class="mt-4">
  <h2 class="section-title mb-3">Admin panel</h2>
  <ul class="nav nav-pills admin-tabs gap-2 mb-4">
    <li class="nav-item"><a class="nav-link <?= $tab === 'products' ? 'active' : '' ?>" href="<?= $tabUrl('products') ?>">Mahsulotlar</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'orders' ? 'active' : '' ?>" href="<?= $tabUrl('orders') ?>">Buyurtmalar (<?= count($orders) ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'promo' ? 'active' : '' ?>" href="<?= $tabUrl('promo') ?>">Aksiya taymeri</a></li>
  </ul>

<?php if ($tab === 'products'): ?>
  <div class="panel-neon mb-4">
    <h5 class="mb-3"><?= $edit ? 'Mahsulotni tahrirlash: ' . e($edit['name']) : "Yangi mahsulot qo'shish" ?></h5>
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_product"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="col-md-6"><label class="form-label">Nomi</label><input name="name" class="form-control neon-input" required value="<?= e($edit['name'] ?? '') ?>"></div>
      <div class="col-md-3"><label class="form-label">Seriya (navbar bo'limi)</label>
        <select name="series" class="form-select neon-input"><?php foreach (SERIES as $k => $sv): ?><option value="<?= e($k) ?>" <?= ($edit['series'] ?? '') === (string)$k ? 'selected' : '' ?>>iPhone <?= e($sv['nav']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label class="form-label">Asosiy rasm <?= $edit ? '(almashtirish uchun)' : '(ixtiyoriy)' ?></label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control neon-input"></div>
      <div class="col-md-3"><label class="form-label">Narx ($, eng arzon xotira)</label><input name="price" type="number" step="0.01" min="0.01" class="form-control neon-input" required value="<?= e($edit['price'] ?? '') ?>"></div>
      <div class="col-md-3"><label class="form-label">Chegirma (%)</label><input name="discount" type="number" min="0" max="90" class="form-control neon-input" value="<?= e($edit['discount'] ?? 0) ?>"></div>
      <div class="col-md-3"><label class="form-label">Ombordagi soni (0 = buyurtma asosida)</label><input name="stock" type="number" min="0" class="form-control neon-input" value="<?= e($edit['stock'] ?? 0) ?>"></div>
      <div class="col-md-3"><label class="form-label">Belgilar (vergul bilan)</label><input name="badges" class="form-control neon-input" placeholder="Pro, OLED, 5G, Top" value="<?= e($edit['badges'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">Qo'shimcha rasmlar (bir nechtasini tanlash mumkin)</label><input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control neon-input"></div>
      <div class="col-md-6"><label class="form-label">Mavjud galereya fayllari (vergul bilan; keraksizini o'chiring)</label><input name="gallery_keep" class="form-control neon-input" value="<?= e($edit['gallery'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">Qisqa tavsif (kartochkada)</label><input name="short_desc" class="form-control neon-input" maxlength="255" value="<?= e($edit['short_desc'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">Tavsiya teglari (study, game, work)</label><input name="tags" class="form-control neon-input" value="<?= e($edit['tags'] ?? '') ?>"></div>
      <div class="col-12"><label class="form-label">Ranglar — <code>Nomi:#hex | Nomi:#hex</code></label>
        <input name="colors" class="form-control neon-input" placeholder="Silver:#e3e4e6|Space Gray:#535150" value="<?= e($edit['colors'] ?? '') ?>"></div>
      <div class="col-12"><label class="form-label">Texnik xususiyatlar — <code>Nomi: qiymat | Nomi: qiymat</code> (birinchi 6 tasi kartochkada, qolgani «Barcha xususiyatlar» ichida)</label>
        <textarea name="specs" rows="3" class="form-control neon-input"><?= e($edit['specs'] ?? '') ?></textarea></div>
      <div class="col-12"><label class="form-label">To'liq tavsif</label><textarea name="description" rows="2" class="form-control neon-input"><?= e($edit['description'] ?? '') ?></textarea></div>
      <div class="col-12 d-flex gap-2">
        <button class="btn-neon" type="submit">Saqlash</button>
        <?php if ($edit): ?><a class="btn-neon btn-neon-pink" href="<?= $tabUrl('products') ?>">Bekor qilish</a><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="panel-neon table-responsive">
    <table class="table table-neon align-middle mb-0">
      <thead><tr><th></th><th>Nomi</th><th>Narx ($)</th><th>Chegirma %</th><th>Ombor</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><?php if ($p['image']): ?><img src="<?= url($p['image']) ?>" alt="" width="56" height="42" style="object-fit:contain;border-radius:8px"><?php endif; ?></td>
          <td><?= e($p['name']) ?><div class="small text-secondary">iPhone <?= e(SERIES[$p['series']]['nav'] ?? $p['series']) ?></div></td>
          <?php $fid = 'qf' . (int)$p['id']; ?>
          <td><input form="<?= $fid ?>" name="price" type="number" step="0.01" min="0.01" class="form-control form-control-sm neon-input" style="width:110px" value="<?= e($p['price']) ?>"></td>
          <td><input form="<?= $fid ?>" name="discount" type="number" min="0" max="90" class="form-control form-control-sm neon-input" style="width:80px" value="<?= (int)$p['discount'] ?>"></td>
          <td><input form="<?= $fid ?>" name="stock" type="number" min="0" class="form-control form-control-sm neon-input" style="width:80px" value="<?= (int)$p['stock'] ?>"></td>
          <td class="text-nowrap">
            <form id="<?= $fid ?>" method="post" class="d-inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="quick_update"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="btn btn-sm btn-neon py-1">Saqlash</button>
            </form>
            <a class="btn btn-sm text-secondary" href="<?= url('dashboard.php?tab=products&edit=' . (int)$p['id']) ?>">Tahrirlash</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Rostdan ham o\'chirasizmi?')">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete_product"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="btn btn-sm text-danger">O'chirish</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'orders'): ?>
  <?php if (!$orders): ?>
    <div class="empty-state panel-neon"><h5 class="text-white-50">Hozircha buyurtmalar yo'q</h5></div>
  <?php endif; ?>
  <?php foreach ($orders as $o): ?>
    <div class="panel-neon mb-3">
      <div class="d-flex flex-wrap justify-content-between gap-2">
        <div>
          <b>№<?= (int)$o['id'] ?></b> · <?= e($o['customer_name']) ?> · <a href="tel:<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a>
          <span class="badge text-bg-secondary ms-1"><?= $o['type'] === 'quick' ? '1 klik' : 'Savatcha' ?></span>
          <div class="small text-secondary"><?= e($o['created_at']) ?><?= $o['address'] ? ' · ' . e($o['address']) : '' ?></div>
          <?php if ($o['note']): ?><div class="small">Izoh: <?= e($o['note']) ?></div><?php endif; ?>
        </div>
        <form method="post" class="d-flex gap-2 align-items-start">
          <?= csrf_field() ?><input type="hidden" name="action" value="order_status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
          <select name="status" class="form-select form-select-sm neon-input" onchange="this.form.submit()">
            <?php foreach (ORDER_STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
          </select>
        </form>
      </div>
      <ul class="small mt-2 mb-1 ps-3">
        <?php foreach ($itemsByOrder[$o['id']] ?? [] as $it): ?>
          <li><?= e($it['product_name']) ?> × <?= (int)$it['qty'] ?> — <?= money($it['unit_price'] * $it['qty']) ?></li>
        <?php endforeach; ?>
      </ul>
      <div class="text-end fw-bold">Jami: <?= money($o['total']) ?></div>
    </div>
  <?php endforeach; ?>

<?php else: ?>
  <div class="panel-neon" style="max-width:520px">
    <h5 class="mb-2">Chegirma taymeri</h5>
    <p class="small text-secondary">Taymer tugagach mahsulotlardagi chegirmalar avtomatik o'chadi (narxlar asl holiga qaytadi). Chegirma foizini mahsulotlar bo'limida belgilaysiz.</p>
    <form method="post" class="d-flex gap-2 flex-wrap">
      <?= csrf_field() ?><input type="hidden" name="action" value="set_promo">
      <input type="datetime-local" name="promo_end" class="form-control neon-input" style="max-width:260px" required value="<?= $promoEnd ? e(date('Y-m-d\TH:i', strtotime($promoEnd))) : '' ?>">
      <button class="btn-neon">Saqlash</button>
    </form>
    <p class="small mt-3 mb-0">Hozirgi holat: <b><?= promo_active() ? 'faol' : 'tugagan' ?></b></p>
  </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/footer.php'; ?>
