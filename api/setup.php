<?php
// Удали этот файл после установки!
$checks = [];

// PHP version
$checks['PHP версия'] = [PHP_VERSION >= '7.4', 'PHP ' . PHP_VERSION, 'Нужен PHP 7.4+'];

// Write permissions
foreach (['db', 'uploads', 'uploads/avatars', 'uploads/banners', 'uploads/posts'] as $dir) {
    $path = __DIR__ . '/' . $dir;
    $writable = is_writable($path);
    $checks["Папка $dir"] = [$writable, $writable ? '✓ Запись разрешена' : '✗ Нет прав на запись', 'chmod 755 ' . $dir];
}

// DB files
foreach (['db/users.json','db/posts.json','db/comments.json','db/convs.json'] as $f) {
    $path = __DIR__ . '/' . $f;
    $ok = file_exists($path) && is_writable($path);
    $checks["Файл $f"] = [$ok, $ok ? '✓ Доступен' : '✗ Не доступен', 'Нет файла или прав'];
}

// Session test
session_start();
$_SESSION['test'] = 1;
$checks['Сессии'] = [isset($_SESSION['test']), '✓ Работают', 'Сессии не работают'];

// SITE_URL
$sn = $_SERVER['SCRIPT_NAME'] ?? '';
$dir = dirname($sn);
if (basename($dir) === 'admin') $dir = dirname($dir);
$site_url = rtrim($dir === '/' ? '' : $dir, '/');
$checks['SITE_URL'] = [true, '"' . ($site_url ?: '(корень сайта)') . '"', ''];
?><!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Проверка установки — ИНСТАРУСС</title>
<style>body{font-family:sans-serif;background:#0e0e10;color:#e8e8f0;padding:32px;max-width:600px;margin:0 auto}
h1{color:#7c6fff;margin-bottom:24px}.row{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-radius:8px;margin-bottom:8px;background:#18181c;border:1px solid rgba(255,255,255,.07)}
.ok{color:#3dd68c}.fail{color:#ff6b6b}.warn{font-size:12px;color:#6b6b7a}
.fix{background:#1a1a2e;border-radius:6px;padding:8px 12px;font-size:12px;color:#7c6fff;font-family:monospace;margin-top:4px}
.btn{display:inline-block;margin-top:20px;padding:12px 24px;background:#7c6fff;color:#fff;border-radius:8px;text-decoration:none;font-weight:700}
</style></head>
<body>
<h1>⚙️ Проверка установки ИНСТАРУСС</h1>
<?php foreach ($checks as $name => $info): [$ok, $msg, $hint] = $info; ?>
<div class="row">
  <span><?php echo htmlspecialchars($name); ?></span>
  <span class="<?php echo $ok ? 'ok' : 'fail'; ?>"><?php echo htmlspecialchars($msg); ?></span>
</div>
<?php if (!$ok && $hint): ?><div class="fix">Команда: <?php echo htmlspecialchars($hint); ?></div><?php endif; ?>
<?php endforeach; ?>
<a href="index.php" class="btn">→ Открыть сайт</a>
<p style="margin-top:24px;font-size:12px;color:#6b6b7a">⚠️ Удали файл setup.php после проверки!</p>
<p style="font-size:12px;color:#6b6b7a">Логин админа: <code style="color:#7c6fff">bibnaq</code> / Пароль: <code style="color:#7c6fff">admin123</code></p>
</body></html>
