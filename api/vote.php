<?php
require_once __DIR__ . '/includes/config.php';
header('Content-Type: application/json');
if (!is_logged_in() || $_SERVER['REQUEST_METHOD']!=='POST'){echo '{"ok":false}';exit;}
$poll_id=trim($_POST['poll_id']??''); $opt=(int)($_POST['opt']??-1); $user=current_user();
$polls=get_polls();
foreach ($polls as &$p){
    if ($p['id']!==$poll_id) continue;
    if (in_array($user['username'],$p['voters']??[])){echo '{"ok":false,"msg":"already"}';exit;}
    if ($opt<0||$opt>=count($p['options'])){echo '{"ok":false}';exit;}
    $p['votes'][$opt]++; $p['voters'][]=$user['username'];
    save_polls($polls);
    echo json_encode(['ok'=>true,'totals'=>$p['votes']]);
    exit;
}
echo '{"ok":false}';
