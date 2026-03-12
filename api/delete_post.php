<?php
require_once __DIR__ . '/includes/config.php';
if (!is_logged_in()) { redirect(SITE_URL.'/login.php'); }
$pid=trim($_GET['id']??''); $cur=current_user(); $posts=get_posts();
foreach ($posts as $i=>$p){
    if ($p['id']===$pid&&($p['author']===$cur['username']||is_admin())){
        if(!empty($p['image']))@unlink(UPLOAD_DIR.$p['image']);
        array_splice($posts,$i,1); save_posts($posts); break;
    }
}
$back=$_GET['back']??''; $u=$_GET['u']??'';
if ($back==='profile'&&$u) redirect(SITE_URL.'/profile.php?u='.urlencode($u));
elseif ($back==='admin')   redirect(SITE_URL.'/admin/index.php');
else                        redirect(SITE_URL.'/index.php');
