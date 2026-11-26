<?php
/**
 * Asosiy katalog: qidiruv, filtr, saralash, to'plamlar, tavsiya bloki, FAQ.
 */
require_once __DIR__ . '/functions.php';

$pageTitle  = 'Neon Tech Store | TechNoVa';
$showSearch = true;

/* ---------- Filtr / qidiruv / saralash (GET) ---------- */
$q    = trim((string)($_GET['q'] ?? ''));
$cat  = (string)($_GET['cat'] ?? 'all');
$sort = (string)($_GET['sort'] ?? 'new');
if ($cat !== 'all' && !isset(CATEGORIES[$cat])) $cat = 'all';
if (!in_array($sort, ['new', 'price_asc', 'price_desc'], true)) $sort = 'new';

$sql = 'SELECT * FROM products WHERE 1=1';
$args = [];
if ($cat !== 'all') { $sql .= ' AND category = ?'; $args[] = $cat; }
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= ' AND (name LIKE ? OR description LIKE ? OR specs LIKE ? OR badges LIKE ?)';
    array_push($args, $like, $like, $like, $like);
}
$st = $pdo->prepare($sql);
$st->execute($args);
$products = $st->fetchAll();

usort($products, function ($a, $b) use ($sort) {
    return match ($sort) {
        'price_asc'  => effective_price($a) <=> effective_price($b),
        'price_desc' => effective_price($b) <=> effective_price($a),
        default      => [$b['created_at'], $b['id']] <=> [$a['created_at'], $a['id']],
    };
});

$allProducts = all_products();
$bundles = all_bundles();

/* JS uchun ma'lumotlar */
$pageData = [
    'products' => array_map('product_for_js', $allProducts),
    'bundles'  => array_map(fn($b) => [
        'id' => (int)$b['id'], 'title' => $b['title'],
        'sum' => $b['sum'], 'price' => $b['bundle_price'], 'discount' => (int)$b['discount_percent'],
    ], $bundles),
    'promoEnd' => promo_end_ts(),
    'now'      => time(),
    'loggedUser' => is_logged() ? ['name' => current_user()['name']] : null,
];

function qs(array $over = []): string {
    $p = array_merge(array_filter([
        'q' => $_GET['q'] ?? '', 'cat' => $_GET['cat'] ?? '', 'sort' => $_GET['sort'] ?? '',
    ], fn($v) => $v !== '' && $v !== 'all'), $over);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== 'all' && $v !== null);
    return $p ? '?' . http_build_query($p) : '';
}

require __DIR__ . '/header.php';
?>

  <!-- ================= HERO ================= -->
  <section class="hero-wrapper" id="heroSection">
    <div class="hero-banner-box">
      <span class="banner-badge-tag">✦ NEON EDITION 2026</span>
      <img src="<?= url('hero-banner-hd.jpg') ?>" alt="Neon Tech Hero Banner" class="hero-banner-img" />
      <a href="#productsSection" class="banner-cta-btn"><span>LEARN NOW</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
      </a>
      <div class="promo-timer" id="promoTimer" <?= promo_active() ? '' : 'hidden' ?>>
        <small>Chegirma tugashiga qoldi:</small>
        <div class="timer-cells">
          <div class="timer-cell"><b data-t="d">00</b><span>kun</span></div>
          <div class="timer-cell"><b data-t="h">00</b><span>soat</span></div>
          <div class="timer-cell"><b data-t="m">00</b><span>daqiqa</span></div>
          <div class="timer-cell"><b data-t="s">00</b><span>soniya</span></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= MENGA MOSINI TANLAB BERING ================= -->
  <section class="mt-5" id="quizSection">
    <div class="panel-neon">
      <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-5">
          <h2 class="block-title">Menga mosini tanlab bering</h2>
          <p class="block-sub mb-0">Ikkita savolga javob bering — maqsad va byudjetingizga mos qurilmani ko'rsatamiz.</p>
        </div>
        <div class="col-12 col-lg-7">
          <div class="quiz-step" id="quizPurpose">
            <span class="lbl">Nima uchun kerak?</span>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="chip" data-v="study">O'qish uchun</button>
              <button type="button" class="chip" data-v="game">O'yin uchun</button>
              <button type="button" class="chip" data-v="work">Ish uchun</button>
            </div>
          </div>
          <div class="quiz-step" id="quizBudget">
            <span class="lbl">Byudjet</span>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="chip" data-v="1000">$1 000 gacha</button>
              <button type="button" class="chip" data-v="2000">$2 000 gacha</button>
              <button type="button" class="chip" data-v="0">Farqi yo'q</button>
            </div>
          </div>
          <div id="quizOut" class="d-grid gap-2" aria-live="polite"></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= MAHSULOTLAR ================= -->
  <section class="mt-5 pt-3" id="productsSection">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
      <div>
        <h2 class="section-title mb-1">Eng So'nggi Gadjetlar</h2>
        <p class="text-secondary small mb-0">Original va yuqori sifatli zamonaviy texnikalar</p>
      </div>
      <form method="get" action="#productsSection" class="d-flex align-items-center gap-2">
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <?php if ($cat !== 'all'): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
        <label for="sortSel" class="small text-secondary mb-0">Saralash:</label>
        <select name="sort" id="sortSel" class="form-select form-select-sm neon-select" onchange="this.form.submit()">
          <option value="new"        <?= $sort === 'new' ? 'selected' : '' ?>>Yangilari</option>
          <option value="price_asc"  <?= $sort === 'price_asc' ? 'selected' : '' ?>>Narx: arzonidan qimmatiga</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Narx: qimmatidan arzoniga</option>
        </select>
        <noscript><button class="btn btn-sm btn-neon">OK</button></noscript>
      </form>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
      <a class="btn filter-btn <?= $cat === 'all' ? 'active' : '' ?>" href="<?= e(url('index.php') . qs(['cat' => 'all']) . '#productsSection') ?>">Barchasi</a>
      <?php foreach (CATEGORIES as $key => $label): ?>
        <a class="btn filter-btn <?= $cat === $key ? 'active' : '' ?>" href="<?= e(url('index.php') . qs(['cat' => $key]) . '#productsSection') ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($q !== ''): ?>
      <p class="small text-secondary">«<?= e($q) ?>» bo'yicha natijalar: <?= count($products) ?> ta
        · <a href="<?= e(url('index.php') . qs(['q' => ''])) ?>#productsSection">tozalash</a></p>
    <?php endif; ?>

    <?php if (!$products): ?>
      <!-- Bo'sh holat -->
      <div class="empty-state">
        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#8a86b0" stroke-width="1.6"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        <h5 class="text-white-50">Kechirasiz, mahsulot topilmadi</h5>
        <p class="text-secondary small">Boshqa kalit so'z bilan qidirib ko'ring yoki filtrni tozalang.</p>
        <a href="<?= url('index.php') ?>#productsSection" class="btn-neon">Barcha mahsulotlar</a>
      </div>
    <?php else: ?>
    <div class="row g-4" id="productsGrid">
      <?php foreach ($products as $p):
        $js = product_for_js($p);
        $specs = parse_specs($p['specs']);
        $line = array_slice($specs, 0, 3, true);
        $badges = parse_badges($p['badges']);
        $isNew = in_array('New', $badges, true);
        [$stTxt, $stCls] = stock_info($p);
      ?>
      <div class="col-12 col-md-6 col-lg-4 product-item">
        <article class="tech-card h-100 d-flex flex-column">
          <div class="tech-card-img-wrap">
            <div class="badge-stack">
              <?php if ($js['discount']): ?><span class="card-badge b-disc">-<?= $js['discount'] ?>%</span><?php endif; ?>
              <?php foreach ($badges as $b): ?>
                <span class="card-badge <?= $b === 'New' ? 'b-new' : '' ?>"><?= e($b) ?></span>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn fav-btn" data-wish="<?= (int)$p['id'] ?>" aria-label="Sevimlilarga qo'shish" aria-pressed="false">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5s-7.5-4.8-9.3-9.3C1.4 8 3.5 4.8 6.8 4.8c2 0 3.7 1.1 5.2 2.9 1.5-1.8 3.2-2.9 5.2-2.9 3.3 0 5.4 3.2 4.1 6.4-1.8 4.5-9.3 9.3-9.3 9.3z"></path></svg>
            </button>
            <img src="<?= url('' . $p['image']) ?>" alt="<?= e($p['name']) ?>" class="tech-card-img" loading="lazy" data-open="<?= (int)$p['id'] ?>" style="cursor:pointer" />
            <div class="hover-specs">
              <dl>
                <?php foreach ($specs as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd><?php endforeach; ?>
              </dl>
            </div>
          </div>

          <div class="tech-card-body d-flex flex-column flex-grow-1 justify-content-between">
            <div>
              <h3 class="card-prod-title"><a href="#" data-open="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
              <?php if ($line): ?>
              <div class="spec-line">
                <?php foreach ($line as $k => $v): ?><span class="spec-chip" title="<?= e($k) ?>"><?= e($v) ?></span><?php endforeach; ?>
              </div>
              <?php endif; ?>
              <p class="card-prod-desc mb-2"><?= e($p['short_desc']) ?></p>
              <span class="stock <?= $stCls ?>"><?= e($stTxt) ?></span>

              <?php if ($js['credit']): ?>
              <div class="credit" data-credit data-price="<?= e($js['price']) ?>">
                <div class="months" role="group" aria-label="Muddatli to'lov">
                  <?php foreach ([3, 6, 9, 12] as $i => $m): ?>
                    <button type="button" class="m-btn <?= $i === 0 ? 'active' : '' ?>" data-m="<?= $m ?>"><?= $m ?> oy</button>
                  <?php endforeach; ?>
                </div>
                <div class="monthly">Oyiga: <b data-out>—</b></div>
              </div>
              <?php endif; ?>
            </div>

            <div class="pt-3 border-top border-secondary border-opacity-25 mt-3">
              <div class="d-flex align-items-end justify-content-between mb-2">
                <div>
                  <span class="text-secondary small d-block">Narxi:</span>
                  <span class="card-price"><?= money($js['price']) ?></span>
                  <?php if ($js['oldPrice']): ?><span class="old-price"><?= money($js['oldPrice']) ?></span><?php endif; ?>
                </div>
              </div>
              <div class="d-flex gap-2">
                <form method="post" action="<?= url('cart.php') ?>" class="flex-grow-1 m-0" data-add-form data-title="<?= e($p['name']) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="add">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button class="btn add-to-cart-btn w-100 justify-content-center" type="submit">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle><path d="M2.5 4h3l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.8a1.5 1.5 0 0 0 1.4-1.1L21.5 8H6.5"></path></svg>
                    <span>Savatga</span>
                  </button>
                </form>
                <button type="button" class="btn btn-quick" data-open="<?= (int)$p['id'] ?>" data-focus-phone="1" title="Telefon raqamni qoldiring — o'zimiz qo'ng'iroq qilamiz">⚡ 1 klik</button>
              </div>
            </div>
          </div>
        </article>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- ================= TO'PLAM BILAN ARZONROQ ================= -->
  <?php if ($bundles): ?>
  <section class="mt-5 pt-3" id="bundlesSection">
    <h2 class="block-title">To'plam bilan arzonroq</h2>
    <p class="block-sub mb-4">Ikki mahsulotni birga olsangiz, alohida olgandan arzon tushadi.</p>
    <div class="row g-4">
      <?php foreach ($bundles as $b): ?>
      <div class="col-12 col-md-6 col-lg-4">
        <div class="tech-card bundle-card p-3">
          <div class="bundle-imgs">
            <img src="<?= url('' . $b['image_a']) ?>" alt="<?= e($b['name_a']) ?>" loading="lazy">
            <span class="bundle-plus">+</span>
            <img src="<?= url('' . $b['image_b']) ?>" alt="<?= e($b['name_b']) ?>" loading="lazy">
          </div>
          <h3 class="card-prod-title"><?= e($b['title']) ?></h3>
          <p class="card-prod-desc mb-2"><?= e($b['name_a']) ?> + <?= e($b['name_b']) ?></p>
          <div class="mt-auto d-flex align-items-end justify-content-between pt-2">
            <div>
              <span class="card-price"><?= money($b['bundle_price']) ?></span>
              <span class="old-price"><?= money($b['sum']) ?></span>
              <div class="small" style="color:var(--warn)">Tejaysiz: <?= money($b['sum'] - $b['bundle_price']) ?> (-<?= (int)$b['discount_percent'] ?>%)</div>
            </div>
            <form method="post" action="<?= url('cart.php') ?>" data-add-form data-title="To'plam: <?= e($b['title']) ?>" class="m-0">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="add_bundle">
              <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
              <button class="btn add-to-cart-btn" type="submit"><span>To'plamni olish</span></button>
            </form>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- ================= YAQINDA KO'RILGANLAR (JS to'ldiradi) ================= -->
  <section class="mt-5 pt-3" id="recentSection" hidden>
    <h2 class="block-title">Yaqinda ko'rilganlar</h2>
    <div class="rv-row mt-3" id="recentRow"></div>
  </section>

  <!-- ================= FAQ ================= -->
  <section class="mt-5 pt-3 faq" id="faqSection">
    <h2 class="block-title mb-3">Ko'p beriladigan savollar</h2>
    <div class="accordion" id="faqAcc">
      <?php
      $faq = [
        ['Kafolat shartlari qanday?', 'Barcha mahsulotlarga rasmiy kafolat beriladi. Muddati mahsulotga qarab 12 oygacha. Zavod nuqsoni aniqlansa — bepul ta\'mirlaymiz yoki almashtirib beramiz. Mexanik shikast va suyuqlik tekkan holatlar kafolatga kirmaydi.'],
        ['Yetkazib berish qancha vaqt oladi?', 'Ombordagi mahsulotlar buyurtma kuni yoki ertasiga yetkaziladi. "Buyurtma asosida" belgisi bor mahsulotlar uchun muddatni operator buyurtmani tasdiqlaganda aytadi.'],
        ['Muddatli to\'lovga olsam bo\'ladimi?', 'Ha, noutbuk, smartfon va planshetlarni 3, 6, 9 yoki 12 oyga olish mumkin. Kartochkadagi hisoblagich taxminiy oylik to\'lovni ko\'rsatadi; yakuniy shartlarni operator tasdiqlaydi.'],
        ['Mahsulotni almashtirish yoki qaytarish mumkinmi?', 'Qadog\'i ochilmagan va ko\'rinishi buzilmagan mahsulotni 7 kun ichida qaytarish mumkin. Nuqsonli mahsulot esa kafolat bo\'yicha almashtiriladi.'],
        ['"1 klik" buyurtma qanday ishlaydi?', 'Mahsulot kartochkasida telefon raqamingizni qoldirasiz — savatchaga o\'tmasdan buyurtma yaratiladi va operator siz bilan bog\'lanadi.'],
      ];
      foreach ($faq as $i => [$qq, $aa]): ?>
      <div class="accordion-item">
        <h3 class="accordion-header">
          <button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>" aria-expanded="<?= $i ? 'false' : 'true' ?>"><?= e($qq) ?></button>
        </h3>
        <div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faqAcc">
          <div class="accordion-body"><?= e($aa) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ================= MODAL: mahsulot tafsiloti ================= -->
  <div class="modal fade neon-modal" id="productModal" tabindex="-1" aria-labelledby="pmTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="pmTitle">Mahsulot</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Yopish"></button>
        </div>
        <div class="modal-body">
          <div class="row g-4">
            <div class="col-12 col-md-5">
              <img id="pmImg" class="modal-img" src="" alt="">
              <div class="mt-2"><span id="pmStock" class="stock"></span></div>
            </div>
            <div class="col-12 col-md-7">
              <div class="mb-2"><span class="card-price" id="pmPrice"></span><span class="old-price" id="pmOld"></span></div>
              <p class="small text-secondary" id="pmDesc"></p>
              <table class="spec-table mb-3"><tbody id="pmSpecs"></tbody></table>
              <div class="credit mb-3" id="pmCredit" data-credit>
                <div class="months">
                  <button type="button" class="m-btn active" data-m="3">3 oy</button>
                  <button type="button" class="m-btn" data-m="6">6 oy</button>
                  <button type="button" class="m-btn" data-m="9">9 oy</button>
                  <button type="button" class="m-btn" data-m="12">12 oy</button>
                </div>
                <div class="monthly">Oyiga: <b data-out>—</b> <span class="text-secondary">(taxminiy)</span></div>
              </div>

              <form method="post" action="<?= url('cart.php') ?>" id="pmAddForm" data-add-form class="mb-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="id" id="pmAddId" value="">
                <button class="btn add-to-cart-btn" type="submit">Savatga qo'shish</button>
              </form>

              <!-- 1 klik buyurtma -->
              <form id="quickForm" class="panel-neon p-3" novalidate>
                <label class="form-label mb-1" for="quickPhone">⚡ Tezkor buyurtma — telefon raqamingiz</label>
                <div class="d-flex gap-2">
                  <input type="tel" id="quickPhone" class="form-control neon-input" placeholder="+998 90 123 45 67" autocomplete="tel" required>
                  <button class="btn btn-neon btn-neon-pink text-nowrap" type="submit">Buyurtma</button>
                </div>
                <div class="small mt-2" id="quickMsg" role="status"></div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ================= SEVIMLILAR PANELI ================= -->
  <div class="offcanvas offcanvas-end neon-offcanvas" tabindex="-1" id="wishPanel" aria-labelledby="wishTitle">
    <div class="offcanvas-header">
      <h5 class="offcanvas-title" id="wishTitle">Sevimlilar</h5>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Yopish"></button>
    </div>
    <div class="offcanvas-body" id="wishBody"></div>
  </div>

<?php require __DIR__ . '/footer.php'; ?>
