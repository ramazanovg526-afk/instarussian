<?php
error_reporting(E_ALL);
@ini_set("display_errors", 1);

// ── Vercel: файловая система read-only, используем /tmp для записи ──
// При первом запуске копируем seed-данные из api/db/ в /tmp/db/
define('DB_DIR_SEED', __DIR__ . '/../db/');
define('DB_DIR',      '/tmp/db/');

function db_init() {
    if (!is_dir(DB_DIR)) {
        mkdir(DB_DIR, 0777, true);
    }
    $files = ['users.json','posts.json','views.json','polls.json','comments.json','convs.json'];
    foreach ($files as $f) {
        $dest = DB_DIR . $f;
        $seed = DB_DIR_SEED . $f;
        if (!file_exists($dest) && file_exists($seed)) {
            copy($seed, $dest);
        } elseif (!file_exists($dest)) {
            file_put_contents($dest, '[]');
        }
    }
}
db_init();

define('DB_USERS',    DB_DIR . 'users.json');
define('DB_POSTS',    DB_DIR . 'posts.json');
define('DB_VIEWS',    DB_DIR . 'views.json');
define('DB_POLLS',    DB_DIR . 'polls.json');
define('DB_COMMENTS', DB_DIR . 'comments.json');
define('DB_MSGS',     DB_DIR);
define('DB_CONVS',    DB_DIR . 'convs.json');

define('SITE_NAME', 'ИНСТАРУСС');

if (!defined('SITE_URL')) {
    $scheme = 'https';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('SITE_URL', $scheme . '://' . $host);
}

define('ADMIN_USER','bibnaq');
define('UPLOAD_DIR', '/tmp/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');

// Создаём папки для загрузок в /tmp
foreach (['/tmp/uploads/', '/tmp/uploads/posts/', '/tmp/uploads/avatars/', '/tmp/uploads/banners/'] as $d) {
    if (!is_dir($d)) mkdir($d, 0777, true);
}

// ── Авторизация через cookie ──
define('AUTH_SECRET', 'instaross_s3cr3t_k3y_2026');
define('AUTH_COOKIE', 'ir_auth');

function auth_make_token($uid) {
    $exp  = time() + 86400 * 30;
    $data = $uid . '|' . $exp;
    $sig  = hash_hmac('sha256', $data, AUTH_SECRET);
    return base64_encode($data . '|' . $sig);
}
function auth_verify_token($token) {
    $raw = base64_decode($token);
    if (!$raw) return null;
    $parts = explode('|', $raw, 3);
    if (count($parts) !== 3) return null;
    [$uid, $exp, $sig] = $parts;
    if ((int)$exp < time()) return null;
    $expected = hash_hmac('sha256', $uid . '|' . $exp, AUTH_SECRET);
    if (!hash_equals($expected, $sig)) return null;
    return $uid;
}
function auth_login($uid) {
    $token = auth_make_token($uid);
    setcookie(AUTH_COOKIE, $token, time() + 86400 * 30, '/', '', true, true);
    $_COOKIE[AUTH_COOKIE] = $token;
}
function auth_logout() {
    setcookie(AUTH_COOKIE, '', time() - 3600, '/');
    unset($_COOKIE[AUTH_COOKIE]);
}
function is_logged_in() {
    if (empty($_COOKIE[AUTH_COOKIE])) return false;
    return auth_verify_token($_COOKIE[AUTH_COOKIE]) !== null;
}
function current_uid() {
    if (empty($_COOKIE[AUTH_COOKIE])) return null;
    return auth_verify_token($_COOKIE[AUTH_COOKIE]);
}

function db_read($file) {
    if (!file_exists($file)) return [];
    $raw = file_get_contents($file);
    return json_decode($raw, true) ?: [];
}
function db_write($file, $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function get_users()   { return db_read(DB_USERS); }
function save_users($d){ db_write(DB_USERS, $d); }
function get_posts()   { return db_read(DB_POSTS); }
function save_posts($d){ db_write(DB_POSTS, $d); }
function get_views()   { return db_read(DB_VIEWS); }
function save_views($d){ db_write(DB_VIEWS, $d); }
function get_polls()   { return db_read(DB_POLLS); }
function save_polls($d){ db_write(DB_POLLS, $d); }

function find_user($username) {
    foreach (get_users() as $u)
        if (mb_strtolower($u['username']) === mb_strtolower(trim($username))) return $u;
    return null;
}
function find_user_by_id($id) {
    foreach (get_users() as $u)
        if ($u['id'] === $id) return $u;
    return null;
}
function current_user() {
    $uid = current_uid();
    if (!$uid) return null;
    return find_user_by_id($uid);
}
function is_admin() {
    $u = current_user();
    return $u && !empty($u['is_admin']);
}
function redirect($url) {
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit;
    }
    echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES) . '">';
    echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    exit;
}
function e($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
function time_ago($ts) {
    $d = time() - (int)$ts;
    if ($d < 60)     return 'только что';
    if ($d < 3600)   return floor($d/60)   . ' мин. назад';
    if ($d < 86400)  return floor($d/3600) . ' ч. назад';
    if ($d < 604800) return floor($d/86400). ' дн. назад';
    return date('d.m.Y', $ts);
}
function get_view_count($pid) {
    $v = get_views();
    return isset($v[$pid]) ? (int)$v[$pid]['count'] : 0;
}
function increment_view($pid) {
    $key = md5(($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'x') . date('Ymd') . $pid);
    $v = get_views();
    if (!isset($v[$pid])) $v[$pid] = ['count'=>0,'seen'=>[]];
    if (!in_array($key, $v[$pid]['seen'], true)) {
        $v[$pid]['count']++;
        $v[$pid]['seen'][] = $key;
        if (count($v[$pid]['seen']) > 300)
            $v[$pid]['seen'] = array_slice($v[$pid]['seen'], -150);
        save_views($v);
    }
    return (int)$v[$pid]['count'];
}

function vbadge($size=17) {
    $s = (int)$size;
    return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" style="width:'.$s.'px;height:'.$s.'px;min-width:'.$s.'px;max-width:'.$s.'px;flex-shrink:0;vertical-align:middle;display:inline-block"><path fill="#3897f0" d="M22.25 12c0-1.43-.88-2.67-2.19-3.34.46-1.39.2-2.9-.81-3.91s-2.52-1.27-3.91-.81c-.66-1.31-1.91-2.19-3.34-2.19s-2.67.88-3.33 2.19c-1.4-.46-2.91-.2-3.92.81s-1.26 2.52-.8 3.91C1.88 9.33 1 10.57 1 12s.88 2.67 2.2 3.34c-.46 1.39-.21 2.9.8 3.91s2.52 1.26 3.91.81c.67 1.31 1.91 2.19 3.34 2.19s2.68-.88 3.34-2.19c1.39.45 2.9.2 3.91-.81s1.26-2.52.81-3.91C21.37 14.67 22.25 13.43 22.25 12zm-6.44-3.06l-4.1 6a.75.75 0 01-1.13.09L8.5 12.9a.75.75 0 011.06-1.06l1.8 1.8 3.56-5.22a.75.75 0 011.23.85l-.34.47z"/></svg>';
}
function abadge($size=17) {
    $s = (int)$size;
    return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" style="width:'.$s.'px;height:'.$s.'px;min-width:'.$s.'px;max-width:'.$s.'px;flex-shrink:0;vertical-align:middle;display:inline-block"><path fill="#FFB800" d="M22.25 12c0-1.43-.88-2.67-2.19-3.34.46-1.39.2-2.9-.81-3.91s-2.52-1.27-3.91-.81c-.66-1.31-1.91-2.19-3.34-2.19s-2.67.88-3.33 2.19c-1.4-.46-2.91-.2-3.92.81s-1.26 2.52-.8 3.91C1.88 9.33 1 10.57 1 12s.88 2.67 2.2 3.34c-.46 1.39-.21 2.9.8 3.91s2.52 1.26 3.91.81c.67 1.31 1.91 2.19 3.34 2.19s2.68-.88 3.34-2.19c1.39.45 2.9.2 3.91-.81s1.26-2.52.81-3.91C21.37 14.67 22.25 13.43 22.25 12zm-6.44-3.06l-4.1 6a.75.75 0 01-1.13.09L8.5 12.9a.75.75 0 011.06-1.06l1.8 1.8 3.56-5.22a.75.75 0 011.23.85l-.34.47z"/></svg>';
}

/* ── Comments ── */
function get_comments()    { return db_read(DB_COMMENTS); }
function save_comments($d) { db_write(DB_COMMENTS, $d); }
function post_comments($pid) {
    return array_values(array_filter(get_comments(), fn($c)=>$c['post_id']===$pid));
}
function comment_count($pid) { return count(post_comments($pid)); }

/* ── Conversations / DM ── */
function get_convs()       { return db_read(DB_CONVS); }
function save_convs($d)    { db_write(DB_CONVS, $d); }
function conv_id($a,$b)    { $m=[$a,$b]; sort($m); return md5(implode('|',$m)); }
function get_or_create_conv($a,$b) {
    $id = conv_id($a,$b);
    $convs = get_convs();
    foreach ($convs as $c) if ($c['id']===$id) return $c;
    $conv = ['id'=>$id,'members'=>[$a,$b],'created'=>time()];
    $convs[] = $conv; save_convs($convs);
    return $conv;
}
function conv_msgs($cid) {
    foreach (get_convs() as $c) {
        if ($c['id'] === $cid) return $c['messages'] ?? [];
    }
    return [];
}
function save_conv_msgs($cid, $msgs) {
    $convs = get_convs();
    foreach ($convs as &$c) {
        if ($c['id'] === $cid) { $c['messages'] = $msgs; break; }
    }
    unset($c);
    save_convs($convs);
}
function unread_count($username) {
    $total=0;
    foreach (get_convs() as $conv) {
        if (!in_array($username,$conv['members'])) continue;
        foreach (conv_msgs($conv['id']) as $m)
            if ($m['from']!==$username && !in_array($username,$m['read']??[])) $total++;
    }
    return $total;
}

/* Hashtag linkify */
function linkify($text) {
    $safe = htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
    $safe = preg_replace('/#([\wа-яёА-ЯЁ]+)/u',
        '<a href="'.SITE_URL.'/search.php?q=%23$1" style="color:var(--accent);font-weight:500">#$1</a>',
        $safe);
    return nl2br($safe);
}

/* Seed admin */
$_su = get_users(); $_ha = false;
foreach ($_su as $_u) if ($_u['username']===ADMIN_USER){$_ha=true;break;}
if (!$_ha) {
    $_su[] = [
        'id'=>uniqid('u_',true), 'username'=>ADMIN_USER,
        'password'=>password_hash('admin123',PASSWORD_DEFAULT),
        'display_name'=>'/\_/ bibnaq \_\\', 'bio'=>'Администратор сети',
        'avatar'=>'', 'banner'=>'', 'verified'=>true, 'is_admin'=>true,
        'registered'=>mktime(10,45,0,1,30,2026), 'followers'=>[], 'following'=>[],
    ];
    save_users($_su);
}
unset($_su,$_ha,$_u);
