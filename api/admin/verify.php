<?php
require_once __DIR__ . '/../includes/config.php';
if (!is_logged_in()||!is_admin()) { redirect(SITE_URL.'/index.php'); }
$id=$_GET['id']??''; $users=get_users();
foreach ($users as &$u) if($u['id']===$id){$u['verified']=!($u['verified']??false);break;}
save_users($users);
redirect(SITE_URL.'/admin/index.php?tab=users');
