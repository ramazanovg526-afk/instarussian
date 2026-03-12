<?php
require_once __DIR__ . '/config.php';
$_cur    = current_user();
$_cp     = basename($_SERVER['PHP_SELF'],'.php');
$_unread = $_cur ? unread_count($_cur['username']) : 0;
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo e($page_title ?? SITE_NAME); ?></title>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
</head>
<body>
<aside class="sidebar">
  <div class="logo">
    <span class="logo-text">ИНСТА<span class="ac">РУСС</span></span>
    <span class="logo-v">v2</span>
  </div>
  <nav class="nav">
    <a href="<?php echo SITE_URL; ?>/index.php" class="nav-item <?php echo $_cp==='index'?'active':''; ?>">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
      <span>Лента</span>
    </a>
    <a href="<?php echo SITE_URL; ?>/search.php" class="nav-item <?php echo $_cp==='search'?'active':''; ?>">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <span>Поиск</span>
    </a>
    <?php if ($_cur): ?>
    <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($_cur['username']); ?>" class="nav-item <?php echo $_cp==='profile'?'active':''; ?>">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      <span>Профиль</span>
    </a>
    <a href="<?php echo SITE_URL; ?>/messages.php" class="nav-item <?php echo in_array($_cp,['messages','chat'])?'active':''; ?>" style="position:relative">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <span>Сообщения</span>
      <?php if ($_unread > 0): ?><span class="nav-badge"><?php echo min($_unread,99); ?></span><?php endif; ?>
    </a>
    <?php if (!empty($_cur['is_admin'])): ?>
    <a href="<?php echo SITE_URL; ?>/admin/index.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'],'admin')!==false?'active':''; ?>">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
      <span>Админ</span>
    </a>
    <?php endif; ?>
    <?php endif; ?>
  </nav>
  <div class="sidebar-footer">
    <?php if ($_cur): ?>
    <a href="<?php echo SITE_URL; ?>/logout.php" class="logout-btn">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      <span>Выйти</span>
    </a>
    <?php else: ?>
    <a href="<?php echo SITE_URL; ?>/login.php" class="nav-item">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10,17 15,12 10,7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
      <span>Войти</span>
    </a>
    <?php endif; ?>
  </div>
</aside>
