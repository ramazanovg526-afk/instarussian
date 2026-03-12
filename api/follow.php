<?php
require_once __DIR__ . '/includes/config.php';
header('Content-Type: application/json');
if (!is_logged_in() || $_SERVER['REQUEST_METHOD']!=='POST') { echo '{"ok":false}'; exit; }
$target=trim($_POST['username']??''); $me=current_user();
if ($me['username']===$target){echo '{"ok":false}';exit;}
$users=get_users(); $following=false;
foreach ($users as &$u){
    if ($u['id']===$me['id']){if(!isset($u['following']))$u['following']=[];$i=array_search($target,$u['following']);if($i!==false){array_splice($u['following'],$i,1);$following=false;}else{$u['following'][]=$target;$following=true;}}
    if ($u['username']===$target){if(!isset($u['followers']))$u['followers']=[];$i=array_search($me['username'],$u['followers']);if($following&&$i===false)$u['followers'][]=$me['username'];elseif(!$following&&$i!==false)array_splice($u['followers'],$i,1);}
}
save_users($users);
echo json_encode(['ok'=>true,'following'=>$following]);
