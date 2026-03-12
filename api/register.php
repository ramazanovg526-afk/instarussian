<?php
require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    echo '<script>window.location.replace("' . SITE_URL . '/index.php");</script>';
    exit;
}

$err = $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $display  = trim($_POST['display_name'] ?? '');
    $pw       = $_POST['password'] ?? '';
    $pw2      = $_POST['password2'] ?? '';
    if (!$username || !$pw)
        $err = 'Заполните все поля.';
    elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username))
        $err = 'Юзернейм: 3–20 символов, только латиница, цифры, _.';
    elseif (strlen($pw) < 6)
        $err = 'Пароль минимум 6 символов.';
    elseif ($pw !== $pw2)
        $err = 'Пароли не совпадают.';
    elseif (find_user($username))
        $err = 'Юзернейм уже занят.';
    else {
        $users = get_users();
        $users[] = [
            'id'=>uniqid('u_',true), 'username'=>$username,
            'password'=>password_hash($pw, PASSWORD_DEFAULT),
            'display_name'=>$display?:$username, 'bio'=>'',
            'avatar'=>'', 'banner'=>'', 'verified'=>false, 'is_admin'=>false,
            'registered'=>time(), 'followers'=>[], 'following'=>[],
        ];
        save_users($users);
        $new_user = find_user($username);
        if ($new_user) {
            auth_login($new_user['id']);
            echo '<script>window.location.replace("' . SITE_URL . '/index.php");</script>';
            exit;
        }
        $ok = 'Аккаунт создан!';
    }
}
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Регистрация — ИНСТАРУСС</title>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
<style>
body{display:block}
.ap{min-height:100vh;display:grid;grid-template-columns:1fr 1fr}
.al{background:linear-gradient(135deg,#0f0f1a,#1a1a2e,#0f3460);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:60px 40px;position:relative;overflow:hidden}
.al::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 30% 30%,rgba(124,111,255,.3),transparent 60%),radial-gradient(ellipse at 70% 70%,rgba(61,214,140,.15),transparent 60%)}
.al-inner{position:relative;z-index:1;text-align:center}
.brand{font-family:'Unbounded',sans-serif;font-size:28px;font-weight:700;color:#fff;margin-bottom:8px}
.brand .ac{color:#7c6fff}
.steps{position:relative;z-index:1;margin-top:32px;display:flex;flex-direction:column;gap:12px;width:260px}
.step{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:12px;padding:12px 14px}
.sn{width:30px;height:30px;border-radius:50%;background:#7c6fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;color:#fff;flex-shrink:0}
.st{font-size:12px;color:rgba(255,255,255,.7);line-height:1.4}
.ar{background:#0e0e10;display:flex;align-items:center;justify-content:center;padding:40px 60px;overflow-y:auto}
.fw{width:100%;max-width:380px;padding:20px 0}
.ft{font-family:'Unbounded',sans-serif;font-size:19px;font-weight:700;margin-bottom:5px;color:#e8e8f0}
.fs{color:#6b6b7a;font-size:14px;margin-bottom:22px}
.ig{position:relative;margin-bottom:12px}
.ii{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#6b6b7a;pointer-events:none}
.ii svg{width:16px;height:16px}
.inp{width:100%;padding:11px 14px 11px 40px;background:#1e1e22;border:1px solid rgba(255,255,255,.07);border-radius:10px;color:#e8e8f0;font-family:'Onest',sans-serif;font-size:14px;outline:none;transition:border-color .2s}
.inp:focus{border-color:#7c6fff}.inp::placeholder{color:#6b6b7a}
.er{background:rgba(255,107,107,.1);border:1px solid rgba(255,107,107,.2);border-radius:10px;padding:10px 14px;font-size:13px;color:#ff6b6b;margin-bottom:14px}
.ok{background:rgba(61,214,140,.1);border:1px solid rgba(61,214,140,.2);border-radius:10px;padding:10px 14px;font-size:13px;color:#3dd68c;margin-bottom:14px}
.pb{height:3px;border-radius:2px;margin-top:5px;transition:all .3s;background:#1e1e22}
.div{display:flex;align-items:center;gap:12px;margin:14px 0;color:#6b6b7a;font-size:12px}
.div::before,.div::after{content:'';flex:1;height:1px;background:rgba(255,255,255,.07)}
@media(max-width:768px){.ap{grid-template-columns:1fr}.al{display:none}.ar{padding:32px 20px}}
</style>
</head>
<body>
<div class="ap">
  <div class="al">
    <div class="al-inner">
      <div style="font-size:64px;margin-bottom:18px;filter:drop-shadow(0 0 24px rgba(124,111,255,.5))">🚀</div>
      <div class="brand">ИНСТА<span class="ac">РУСС</span></div>
      <div style="color:rgba(255,255,255,.5);font-size:14px;max-width:250px;line-height:1.6">Присоединяйтесь к сообществу</div>
    </div>
    <div class="steps">
      <div class="step"><div class="sn">1</div><div class="st">Создайте аккаунт с юзернеймом и паролем</div></div>
      <div class="step"><div class="sn">2</div><div class="st">Оформите профиль и добавьте фото</div></div>
      <div class="step"><div class="sn">3</div><div class="st">Пишите посты с #хештегами и эмодзи!</div></div>
    </div>
  </div>
  <div class="ar">
    <div class="fw">
      <div class="ft">Создать аккаунт ✨</div>
      <div class="fs">Регистрация займёт меньше минуты</div>
      <?php if ($err): ?><div class="er">❌ <?php echo e($err); ?></div><?php endif; ?>
      <?php if ($ok): ?><div class="ok">✅ <?php echo e($ok); ?> <a href="login.php" style="color:#7c6fff;font-weight:600">Войти →</a></div><?php endif; ?>
      <?php if (!$ok): ?>
      <form method="POST" action="<?php echo SITE_URL; ?>/register.php" autocomplete="off">
        <div class="ig">
          <span class="ii"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
          <input type="text" name="username" class="inp" placeholder="Юзернейм (лат., цифры, _)" value="<?php echo e($_POST['username'] ?? ''); ?>" required autofocus>
        </div>
        <div class="ig">
          <span class="ii"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></span>
          <input type="text" name="display_name" class="inp" placeholder="Отображаемое имя (необязательно)" value="<?php echo e($_POST['display_name'] ?? ''); ?>">
        </div>
        <div class="ig">
          <span class="ii"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
          <input type="password" name="password" id="pwInp" class="inp" placeholder="Пароль (мин. 6 симв.)" required oninput="chkPw(this.value)">
          <div class="pb" id="pwBar"></div>
        </div>
        <div class="ig">
          <span class="ii"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
          <input type="password" name="password2" class="inp" placeholder="Повторите пароль" required>
        </div>
        <button type="submit" style="width:100%;padding:13px;background:#7c6fff;color:#fff;border:none;border-radius:10px;font-family:'Onest',sans-serif;font-size:15px;font-weight:700;cursor:pointer;margin-top:4px;">Зарегистрироваться</button>
      </form>
      <?php endif; ?>
      <div class="div">уже есть аккаунт?</div>
      <a href="login.php" style="display:block;width:100%;padding:12px;background:none;color:#e8e8f0;border:1px solid rgba(255,255,255,.07);border-radius:10px;font-family:'Onest',sans-serif;font-size:14px;font-weight:600;text-align:center;text-decoration:none;">Войти</a>
    </div>
  </div>
</div>
<script>
function chkPw(v){var b=document.getElementById('pwBar'),s=0;if(v.length>=6)s++;if(v.length>=10)s++;if(/[0-9]/.test(v))s++;if(/[A-Z]/.test(v))s++;if(/[^a-zA-Z0-9]/.test(v))s++;var c=['','#ff6b6b','#f7971e','#ffd200','#3dd68c','#7c6fff'],w=['0%','20%','40%','60%','80%','100%'];b.style.background=c[s]||'#ff6b6b';b.style.width=w[s]||'0%';}
</script>
</body>
</html>
