<?php
require_once __DIR__ . '/includes/config.php';

// Уже залогинен — сразу на главную
    if (is_logged_in()) {
    echo '<script>window.location.replace("' . SITE_URL . '/index.php");</script>';
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uname = trim($_POST['username'] ?? '');
    $pw    = $_POST['password'] ?? '';
    $found = find_user($uname);
    if (!$found || !password_verify($pw, $found['password'])) {
        $err = 'Неверный юзернейм или пароль.';
    } else {
        auth_login($found['id']);
        echo '<script>window.location.replace("' . SITE_URL . '/index.php");</script>';
        exit;
    }
}
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Войти — ИНСТАРУСС</title>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
<style>
body{display:block}
.ap{min-height:100vh;display:grid;grid-template-columns:1fr 1fr}
.al{background:linear-gradient(135deg,#0f0f1a,#1a1a2e,#0f3460);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:60px 40px;position:relative;overflow:hidden}
.al::before{content:'';position:absolute;width:400px;height:400px;background:radial-gradient(circle,rgba(124,111,255,.25),transparent 70%);top:10%;left:10%}
.al-inner{position:relative;z-index:1;text-align:center}
.brand{font-family:'Unbounded',sans-serif;font-size:28px;font-weight:700;color:#fff;margin-bottom:8px}
.brand .ac{color:#7c6fff}
.tagline{color:rgba(255,255,255,.5);font-size:14px;max-width:260px;line-height:1.6}
.cards{position:relative;z-index:1;margin-top:32px;display:flex;flex-direction:column;gap:10px;width:260px}
.dc{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:12px;padding:12px 14px;display:flex;align-items:center;gap:10px;animation:fl 3s ease-in-out infinite}
.dc:nth-child(2){animation-delay:.5s}.dc:nth-child(3){animation-delay:1s}
@keyframes fl{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}
.dav{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;color:#fff;flex-shrink:0}
.dt strong{color:#fff;display:block;font-size:11px}.dt span{font-size:11px;color:rgba(255,255,255,.55)}
.ar{background:#0e0e10;display:flex;align-items:center;justify-content:center;padding:40px 60px}
.fw{width:100%;max-width:380px}
.ft{font-family:'Unbounded',sans-serif;font-size:20px;font-weight:700;margin-bottom:5px;color:#e8e8f0}
.fs{color:#6b6b7a;font-size:14px;margin-bottom:24px}
.ig{position:relative;margin-bottom:12px}
.ii{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#6b6b7a;pointer-events:none}
.ii svg{width:16px;height:16px}
.inp{width:100%;padding:11px 14px 11px 40px;background:#1e1e22;border:1px solid rgba(255,255,255,.07);border-radius:10px;color:#e8e8f0;font-family:'Onest',sans-serif;font-size:14px;outline:none;transition:border-color .2s}
.inp:focus{border-color:#7c6fff}
.inp::placeholder{color:#6b6b7a}
.er{background:rgba(255,107,107,.1);border:1px solid rgba(255,107,107,.2);border-radius:10px;padding:10px 14px;font-size:13px;color:#ff6b6b;margin-bottom:14px}
.div{display:flex;align-items:center;gap:12px;margin:14px 0;color:#6b6b7a;font-size:12px}
.div::before,.div::after{content:'';flex:1;height:1px;background:rgba(255,255,255,.07)}
.hint{text-align:center;font-size:11px;color:#6b6b7a;margin-top:16px}
.hint code{color:#7c6fff}
@media(max-width:768px){.ap{grid-template-columns:1fr}.al{display:none}.ar{padding:32px 20px}}
</style>
</head>
<body>
<div class="ap">
  <div class="al">
    <div class="al-inner">
      <div style="font-size:64px;margin-bottom:18px;filter:drop-shadow(0 0 24px rgba(124,111,255,.5))">🌟</div>
      <div class="brand">ИНСТА<span class="ac">РУСС</span></div>
      <div class="tagline">Общение, посты и хештеги для вашего сообщества</div>
    </div>
    <div class="cards">
      <div class="dc"><div class="dav" style="background:linear-gradient(135deg,#7c6fff,#ff6b6b)">Ш</div><div class="dt"><strong>Шаурма ✓</strong><span>Новый пост #еда 🍕</span></div></div>
      <div class="dc"><div class="dav" style="background:linear-gradient(135deg,#f7971e,#ffd200)">А</div><div class="dt"><strong>Ангел 🌹</strong><span>#вопрос дня ☀️</span></div></div>
      <div class="dc"><div class="dav" style="background:linear-gradient(135deg,#00b4db,#0083b0)">Д</div><div class="dt"><strong>Дракон 🐉 ✓</strong><span>#клан обновление!</span></div></div>
    </div>
  </div>
  <div class="ar">
    <div class="fw">
      <div class="ft">С возвращением! 👋</div>
      <div class="fs">Войдите в аккаунт ИНСТАРУСС</div>
      <?php if ($err): ?><div class="er">❌ <?php echo e($err); ?></div><?php endif; ?>
      <form method="POST" action="<?php echo SITE_URL; ?>/login.php" autocomplete="off">
        <div class="ig">
          <span class="ii"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
          <input type="text" name="username" class="inp" placeholder="Юзернейм" value="<?php echo e($_POST['username'] ?? ''); ?>" required autofocus>
        </div>
        <div class="ig">
          <span class="ii"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
          <input type="password" name="password" class="inp" placeholder="Пароль" required>
        </div>
        <button type="submit" style="width:100%;padding:13px;background:#7c6fff;color:#fff;border:none;border-radius:10px;font-family:'Onest',sans-serif;font-size:15px;font-weight:700;cursor:pointer;margin-top:4px;">Войти →</button>
      </form>
      <div class="div">или</div>
      <a href="register.php" style="display:block;width:100%;padding:12px;background:none;color:#e8e8f0;border:1px solid rgba(255,255,255,.07);border-radius:10px;font-family:'Onest',sans-serif;font-size:14px;font-weight:600;text-align:center;text-decoration:none;">Создать аккаунт</a>

    </div>
  </div>
</div>
</body>
</html>
