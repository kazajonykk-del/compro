<?php
/**
 * Umumiy sarlavha: <head>, scroll progress, navbar.
 * Ishlatishdan oldin: $pageTitle (ixtiyoriy), $showSearch (ixtiyoriy) o'zgaruvchilarini belgilang.
 */
require_once __DIR__ . '/functions.php';
$pageTitle  = $pageTitle  ?? 'Neon Tech Store | TechNoVa';
$showSearch = $showSearch ?? false;
$user = current_user();
$flash = flash();
?><!DOCTYPE html>
<html lang="uz">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf" content="<?= e(csrf_token()) ?>" />
  <meta name="base-url" content="<?= e(BASE_URL) ?>" />
  <title><?= e($pageTitle) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="<?= url('style.css') ?>" rel="stylesheet" />
</head>
<body>
<div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>

<div class="container">
  <!-- ================= NAVBAR ================= -->
  <header class="neon-navbar rounded-4 px-3 px-md-4 py-2 d-flex flex-wrap align-items-center gap-3 gap-md-4">
    <a href="<?= url('index.php') ?>" class="nav-brand text-decoration-none me-auto">✦ TechNoVa</a>

    <?php if ($showSearch): ?>
    <form class="neon-search d-flex align-items-center px-3" action="<?= url('index.php') ?>" method="get" id="searchForm" role="search">
      <input type="text" name="q" id="searchInput" class="form-control border-0 p-0 pe-2" placeholder="Qidirish"
             value="<?= e($_GET['q'] ?? '') ?>" aria-label="Qidirish" />
      <?php if (!empty($_GET['cat'])): ?><input type="hidden" name="cat" value="<?= e($_GET['cat']) ?>"><?php endif; ?>
      <?php if (!empty($_GET['sort'])): ?><input type="hidden" name="sort" value="<?= e($_GET['sort']) ?>"><?php endif; ?>
      <button type="submit" class="btn p-0 border-0 search-icon-btn d-flex align-items-center" aria-label="Qidirish">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="20" y1="20" x2="16.2" y2="16.2"></line></svg>
      </button>
    </form>
    <?php endif; ?>

    <div class="d-flex align-items-center gap-3 gap-md-4">
      <!-- Profil -->
      <div class="dropdown">
        <button type="button" class="btn p-0 border-0 neon-icon-btn d-flex align-items-center" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Profil">
          <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M5 20c0-3.8 3.1-6.5 7-6.5s7 2.7 7 6.5"></path></svg>
          <?php if ($user): ?><span class="ms-2 small d-none d-md-inline text-white"><?= e($user['name']) ?></span><?php endif; ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end neon-dropdown">
          <?php if ($user): ?>
            <li><span class="dropdown-item-text small text-secondary"><?= e($user['email']) ?></span></li>
            <?php if (is_admin()): ?><li><a class="dropdown-item" href="<?= url('dashboard.php') ?>">Admin panel</a></li><?php endif; ?>
            <li><a class="dropdown-item" href="<?= url('logout.php') ?>">Chiqish</a></li>
          <?php else: ?>
            <li><a class="dropdown-item" href="<?= url('login.php') ?>">Kirish</a></li>
            <li><a class="dropdown-item" href="<?= url('register.php') ?>">Ro'yxatdan o'tish</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- Savatcha -->
      <a href="<?= url('cart.php') ?>" class="btn p-0 border-0 neon-icon-btn position-relative d-flex align-items-center" aria-label="Savatcha">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle><path d="M2.5 4h3l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.8a1.5 1.5 0 0 0 1.4-1.1L21.5 8H6.5"></path></svg>
        <span class="position-absolute rounded-circle text-white d-flex align-items-center justify-content-center neon-badge" id="cartCount"><?= cart_count() ?></span>
      </a>

      <!-- Sevimlilar -->
      <button type="button" id="wishBtn" class="btn p-0 border-0 neon-icon-btn position-relative d-flex align-items-center" data-bs-toggle="offcanvas" data-bs-target="#wishPanel" aria-label="Sevimlilar">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5s-7.5-4.8-9.3-9.3C1.4 8 3.5 4.8 6.8 4.8c2 0 3.7 1.1 5.2 2.9 1.5-1.8 3.2-2.9 5.2-2.9 3.3 0 5.4 3.2 4.1 6.4-1.8 4.5-9.3 9.3-9.3 9.3z"></path></svg>
        <span class="position-absolute rounded-circle text-white d-flex align-items-center justify-content-center neon-badge" id="wishCount">0</span>
      </button>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['t']) ?> mt-3 mb-0" role="alert"><?= e($flash['m']) ?></div>
  <?php endif; ?>
