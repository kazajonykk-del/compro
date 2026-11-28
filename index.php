<?php
/**
 * Asosiy sahifa: to'liq ekran video, iPhone seriyalari (X → 18), kartochkalar, FAQ.
 */
require_once __DIR__ . '/functions.php';

$pageTitle  = "TechNoVa | iPhone X dan 18 gacha";
$showSearch = true;
$heroPage   = true;

/* ---------- Qidiruv / saralash (GET) ---------- */
$q    = trim((string)($_GET['q'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'default');
if (!in_array($sort, ['default', 'price_asc', 'price_desc', 'new'], true)) $sort = 'default';

$sql = 'SELECT * FROM products WHERE 1=1';
$args = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= ' AND (name LIKE ? OR description LIKE ? OR specs LIKE ? OR badges LIKE ?)';
    array_push($args, $like, $like, $like, $like);
}
$st = $pdo->prepare($sql);
$st->execute($args);
$found = $st->fetchAll();

usort($found, fn($a, $b) => match ($sort) {
    'price_asc'  => effective_price($a) <=> effective_price($b),
    'price_desc' => effective_price($b) <=> effective_price($a),
    'new'        => [$b['created_at'], $b['id']] <=> [$a['created_at'], $a['id']],
    default      => $a['id'] <=> $b['id'],
});
$bySeries = [];
foreach ($found as $p) $bySeries[$p['series']][] = $p;

$pageData = [
    'products'   => array_map('product_for_js', all_products()),
    'promoEnd'   => promo_end_ts(),
    'now'        => time(),
];

$heroVideo = find_video('18pro');
$posterUrl = url('hero-banner-hd.jpg');

require __DIR__ . '/header.php';
?>

<!-- ================= HERO: TO'LIQ EKRAN VIDEO (18pro) ================= -->
<section class="hero-video" id="top">
  <div class="hero-aura"></div>
  <?php if ($heroVideo): ?>
    <video class="frameless-video" id="heroVideo" data-autoplay data-hero autoplay muted loop playsinline preload="auto"
           poster="<?= e($posterUrl) ?>" disablePictureInPicture controlsList="nodownload nofullscreen noremoteplayback">
      <source src="<?= e($heroVideo[0]) ?>" type="<?= e($heroVideo[1]) ?>">
    </video>
  <?php else: ?>
    <img class="frameless-video" src="<?= e($posterUrl) ?>" alt="">
  <?php endif; ?>
  <div class="hero-shade"></div>

  <div class="hero-content">
    <div>
      <span class="hero-eyebrow">iPhone X dan 18 gacha</span>
      <h1>Barcha iPhone modellari<br>bir joyda.</h1>
      <p>Original qurilmalar, to'liq texnik xususiyatlar va rasmiy kafolat.</p>
    </div>
    <div class="hero-bottom">
      <div class="d-flex flex-wrap gap-3 justify-content-center">
        <a href="#s-x" class="hero-btn primary">Katalogni ko'rish</a>
        <a href="#quizSection" class="hero-btn">Menga mosini tanlab bering</a>
      </div>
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
  </div>
  <?php if (!$heroVideo): ?><div class="video-hint">Video joyi: <b>18pro.mp4</b> faylini shu papkaga qo'ying — o'zi avtomatik o'ynaydi</div><?php endif; ?>
</section>

<div class="container">

  <!-- ================= MENGA MOSINI TANLAB BERING ================= -->
  <section class="mt-5" id="quizSection">
    <div class="panel-neon">
      <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-5">
          <h2 class="block-title">Menga mosini tanlab bering</h2>
          <p class="block-sub mb-0">Ikkita savolga javob bering — maqsad va byudjetingizga mos iPhone ni ko'rsatamiz.</p>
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
              <button type="button" class="chip" data-v="300">$300 gacha</button>
              <button type="button" class="chip" data-v="500">$500 gacha</button>
              <button type="button" class="chip" data-v="0">Farqi yo'q</button>
            </div>
          </div>
          <div id="quizOut" class="d-grid gap-2" aria-live="polite"></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= SARALASH ================= -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-5" id="catalogBar">
    <div>
      <h2 class="section-title mb-1">iPhone <span>kolleksiyasi</span></h2>
      <?php if ($q !== ''): ?>
        <p class="small text-secondary mb-0">«<?= e($q) ?>» bo'yicha natijalar: <?= count($found) ?> ta ·
          <a href="<?= e(url('index.php') . ($sort !== 'default' ? '?sort=' . $sort : '')) ?>">tozalash</a></p>
      <?php else: ?>
        <p class="text-secondary small mb-0">Yuqoridagi menyudan kerakli seriyaga o'ting</p>
      <?php endif; ?>
    </div>
    <form method="get" action="#catalogBar" class="d-flex align-items-center gap-2">
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
      <label for="sortSel" class="small text-secondary mb-0">Saralash:</label>
      <select name="sort" id="sortSel" class="form-select form-select-sm neon-select" onchange="this.form.submit()">
        <option value="default"    <?= $sort === 'default' ? 'selected' : '' ?>>Standart</option>
        <option value="price_asc"  <?= $sort === 'price_asc' ? 'selected' : '' ?>>Narx: arzonidan qimmatiga</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Narx: qimmatidan arzoniga</option>
        <option value="new"        <?= $sort === 'new' ? 'selected' : '' ?>>Yangilari</option>
      </select>
      <noscript><button class="btn btn-sm btn-neon">OK</button></noscript>
    </form>
  </div>

  <?php if ($q !== '' && !$found): ?>
    <div class="empty-state">
      <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#8a86b0" stroke-width="1.6"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
      <h5 class="text-white-50">Kechirasiz, hech narsa topilmadi</h5>
      <p class="text-secondary small">Boshqa kalit so'z bilan qidirib ko'ring.</p>
      <a href="<?= url('index.php') ?>" class="btn-neon">Barcha iPhone lar</a>
    </div>
  <?php endif; ?>

  <!-- ================= SERIYALAR ================= -->
  <?php foreach (SERIES as $key => $s):
      $items = $bySeries[$key] ?? [];
      if ($q !== '' && !$items) continue;
      $vid = find_video($s['video']);
  ?>
  <section class="series-block" id="s-<?= e($key) ?>" data-series-section="<?= e($key) ?>">
    <div class="series-head">
      <span class="eyebrow">iPhone</span>
      <h2><?= e($s['title']) ?></h2>
      <?php if ($s['sub']): ?><p><?= e($s['sub']) ?></p><?php endif; ?>
    </div>

    <!-- Seriya videosi (avtomatik o'ynaydi, kontrolsiz) -->
    <div class="series-video <?= $vid ? '' : 'is-empty' ?>">
      <?php if ($vid): ?>
        <video class="frameless-video" data-autoplay muted loop playsinline preload="metadata" disablePictureInPicture controlsList="nodownload nofullscreen noremoteplayback">
          <source src="<?= e($vid[0]) ?>" type="<?= e($vid[1]) ?>">
        </video>
        <div class="hero-shade"></div>
        <div class="series-video-title"><?= e($s['title']) ?></div>
      <?php else: ?>
        <div class="video-slot">
          <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="15" height="14" rx="3"/><path d="m17 10 5-3v10l-5-3z"/></svg>
          <b><?= e($s['title']) ?> — video joyi</b>
          <span><code><?= e($s['video']) ?>.mp4</code> faylini shu papkaga qo'ying</span>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!$items): ?>
      <div class="soon-panel">Tez orada — bu seriya modellari qo'shiladi.</div>
    <?php else: ?>
    <div class="row g-4 mt-1">
      <?php foreach ($items as $p):
        $js     = product_for_js($p);
        $specs  = $js['specs'];
        $key6   = array_slice($specs, 0, 6, true);
        $rest   = array_slice($specs, 6, null, true);
        $imgs   = $js['images'];
        $glow   = $js['colors'][0]['hex'] ?? '#2ae8ff';
      ?>
      <div class="col-12 col-md-6 col-xl-4">
        <article class="phone-card" style="--glow: <?= e($glow) ?>">
          <div class="pc-media">
            <div class="badge-stack">
              <?php if ($js['discount']): ?><span class="card-badge b-disc">-<?= $js['discount'] ?>%</span><?php endif; ?>
              <?php foreach ($js['badges'] as $b): ?><span class="card-badge"><?= e($b) ?></span><?php endforeach; ?>
            </div>
            <button type="button" class="btn fav-btn" data-wish="<?= (int)$p['id'] ?>" aria-label="Sevimlilarga qo'shish" aria-pressed="false">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5s-7.5-4.8-9.3-9.3C1.4 8 3.5 4.8 6.8 4.8c2 0 3.7 1.1 5.2 2.9 1.5-1.8 3.2-2.9 5.2-2.9 3.3 0 5.4 3.2 4.1 6.4-1.8 4.5-9.3 9.3-9.3 9.3z"></path></svg>
            </button>
            <?php if ($imgs): ?>
              <img src="<?= e($imgs[0]) ?>" alt="<?= e($p['name']) ?>" class="pc-img" loading="lazy" data-open="<?= (int)$p['id'] ?>">
            <?php else: ?>
              <div class="phone-ph" data-open="<?= (int)$p['id'] ?>" role="img" aria-label="Rasm tez orada">
                <div class="phone-ph-body"><i></i><span><?= e($p['name']) ?></span><em>Rasm tez orada</em></div>
              </div>
            <?php endif; ?>
          </div>

          <div class="pc-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <h3 class="pc-title"><a href="#" data-open="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
              <span class="stock <?= e($js['stockCls']) ?>"><?= e($js['stockTxt']) ?></span>
            </div>
            <p class="pc-tag"><?= e($p['short_desc']) ?></p>

            <?php if ($js['colors']): ?>
            <div class="pc-colors" aria-label="Ranglar">
              <?php foreach ($js['colors'] as $c): ?><span class="sw" style="background:<?= e($c['hex']) ?>" title="<?= e($c['name']) ?>"></span><?php endforeach; ?>
              <small><?= count($js['colors']) ?> rang</small>
            </div>
            <?php endif; ?>

            <dl class="pc-specs">
              <?php foreach ($key6 as $k => $v): ?>
                <div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
              <?php endforeach; ?>
            </dl>

            <?php if ($rest): ?>
            <details class="pc-more">
              <summary>Barcha xususiyatlar (<?= count($specs) + ($js['colors'] ? 1 : 0) ?>)</summary>
              <table>
                <?php foreach ($rest as $k => $v): ?><tr><th><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach; ?>
                <?php if ($js['colors']): ?><tr><th>Ranglar</th><td><?= e(implode(', ', array_column($js['colors'], 'name'))) ?></td></tr><?php endif; ?>
              </table>
            </details>
            <?php endif; ?>

            <div class="credit" data-credit data-price="<?= e($js['price']) ?>">
              <div class="months" role="group" aria-label="Muddatli to'lov">
                <?php foreach ([3, 6, 9, 12] as $i => $m): ?>
                  <button type="button" class="m-btn <?= $i === 0 ? 'active' : '' ?>" data-m="<?= $m ?>"><?= $m ?> oy</button>
                <?php endforeach; ?>
              </div>
              <div class="monthly">Oyiga: <b data-out>—</b></div>
            </div>

            <div class="pc-buy">
              <div class="d-flex align-items-end justify-content-between mb-2">
                <div>
                  <span class="text-secondary small d-block">dan</span>
                  <span class="card-price"><?= money($js['price']) ?></span>
                  <?php if ($js['oldPrice']): ?><span class="old-price"><?= money($js['oldPrice']) ?></span><?php endif; ?>
                </div>
              </div>
              <div class="d-flex gap-2">
                <form method="post" action="<?= url('cart.php') ?>" class="flex-grow-1 m-0" data-add-form data-title="<?= e($p['name']) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="add">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button class="btn add-to-cart-btn w-100 justify-content-center" type="submit"><span>Savatga</span></button>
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
  <?php endforeach; ?>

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
        ['Kafolat shartlari qanday?', 'Barcha qurilmalarga do\'kon kafolati beriladi. Muddatini buyurtma paytida operator aytadi. Zavod nuqsoni aniqlansa — bepul ta\'mirlaymiz yoki almashtirib beramiz. Mexanik shikast va suyuqlik tekkan holatlar kafolatga kirmaydi.'],
        ['Yetkazib berish qancha vaqt oladi?', 'Ombordagi qurilmalar buyurtma kuni yoki ertasiga yetkaziladi. "Buyurtma asosida" belgisi bor modellar uchun muddatni operator buyurtmani tasdiqlaganda aytadi.'],
        ['Muddatli to\'lovga olsam bo\'ladimi?', 'Ha, iPhone ni 3, 6, 9 yoki 12 oyga olish mumkin. Kartochkadagi hisoblagich taxminiy oylik to\'lovni ko\'rsatadi; yakuniy shartlarni operator tasdiqlaydi.'],
        ['Narx qaysi xotira uchun ko\'rsatilgan?', 'Kartochkadagi narx eng arzon xotira varianti uchun ("dan"). Katta xotirali variantlar narxini buyurtma paytida operator aytadi.'],
        ['"1 klik" buyurtma qanday ishlaydi?', 'Kartochkada telefon raqamingizni qoldirasiz — savatchaga o\'tmasdan buyurtma yaratiladi va operator siz bilan bog\'lanadi.'],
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
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="pmTitle">iPhone</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Yopish"></button>
        </div>
        <div class="modal-body">
          <div class="row g-4">
            <div class="col-12 col-lg-5">
              <div class="pm-stage"><img id="pmImg" class="modal-img" src="" alt=""><div class="phone-ph d-none" id="pmPh"><div class="phone-ph-body"><i></i><span id="pmPhName"></span><em>Rasm tez orada</em></div></div></div>
              <div class="pm-thumbs" id="pmThumbs"></div>
              <div class="mt-2"><span id="pmStock" class="stock"></span></div>
            </div>
            <div class="col-12 col-lg-7">
              <div class="mb-2"><span class="card-price" id="pmPrice"></span><span class="old-price" id="pmOld"></span> <small class="text-secondary">dan</small></div>
              <div class="pc-colors mb-2" id="pmColors"></div>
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

</div><!-- /.container -->

<?php require __DIR__ . '/footer.php'; ?>