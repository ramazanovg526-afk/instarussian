<?php
require_once __DIR__ . '/../includes/config.php';
if (!is_logged_in()||!is_admin()) { redirect(SITE_URL.'/index.php'); }
$id=$_GET['id']??''; $users=get_users(); $del='';
foreach ($users as $i=>$u){
    if ($u['id']===$id&&$u['username']!==ADMIN_USER){$del=$u['username'];array_splice($users,$i,1);break;}
}
save_users($users);
if ($del){$p=get_posts();save_posts(array_values(array_filter($p,fn($x)=>$x['author']!==$del)));}
redirect(SITE_URL.'/admin/index.php?tab=users');
