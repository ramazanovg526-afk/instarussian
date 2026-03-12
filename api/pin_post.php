<?php
require_once __DIR__ . '/includes/config.php';
if (!is_logged_in()||!is_admin()) { redirect(SITE_URL.'/index.php'); }
$pid=trim($_GET['id']??''); $posts=get_posts();
foreach ($posts as &$p) if($p['id']===$pid){$p['pinned']=!($p['pinned']??false);break;}
save_posts($posts);
$back=$_GET['back']??''; $u=$_GET['u']??'';
if ($back==='profile'&&$u) redirect(SITE_URL.'/profile.php?u='.urlencode($u));
elseif ($back==='admin')   redirect(SITE_URL.'/admin/index.php');
else                        redirect(SITE_URL.'/index.php');
