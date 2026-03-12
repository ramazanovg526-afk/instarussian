<?php
require_once __DIR__ . '/includes/config.php';
header('Content-Type: application/json');
if (!is_logged_in() || $_SERVER['REQUEST_METHOD']!=='POST') { echo '{"ok":false}'; exit; }
$pid=trim($_POST['post_id']??''); $user=current_user(); $posts=get_posts();
foreach ($posts as &$p) {
    if ($p['id']!==$pid) continue;
    if (!isset($p['likes'])) $p['likes']=[];
    $i=array_search($user['username'],$p['likes']);
    if ($i!==false){array_splice($p['likes'],$i,1);$liked=false;}
    else{$p['likes'][]=$user['username'];$liked=true;}
    save_posts($posts);
    echo json_encode(['ok'=>true,'liked'=>$liked,'count'=>count($p['likes'])]);
    exit;
}
echo '{"ok":false}';
