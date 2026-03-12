<?php
/**
 * comment.php — AJAX-обработчик комментариев
 * POST action=add  : post_id, text
 * POST action=delete: comment_id, post_id
 */
require_once __DIR__ . '/includes/config.php';
header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) { echo json_encode(['ok'=>false,'error'=>'Нужна авторизация']); exit; }
$cur    = current_user();
$action = $_POST['action'] ?? 'add';

/* ── DELETE ── */
if ($action === 'delete') {
    $cid    = trim($_POST['comment_id'] ?? '');
    $pid    = trim($_POST['post_id']    ?? '');
    $coms   = get_comments();
    $target = null;
    foreach ($coms as $c) if ($c['id'] === $cid) { $target = $c; break; }
    if (!$target) { echo json_encode(['ok'=>false,'error'=>'Не найден']); exit; }
    if ($target['author'] !== $cur['username'] && !is_admin()) {
        echo json_encode(['ok'=>false,'error'=>'Нет прав']); exit;
    }
    $coms = array_values(array_filter($coms, fn($c) => $c['id'] !== $cid));
    save_comments($coms);
    echo json_encode(['ok'=>true,'total'=>comment_count($pid)]);
    exit;
}

/* ── ADD ── */
$pid  = trim($_POST['post_id'] ?? '');
$text = trim($_POST['text']    ?? '');
if (!$pid || !$text)               { echo json_encode(['ok'=>false,'error'=>'Пустой текст']); exit; }
if (mb_strlen($text) > 500)        { echo json_encode(['ok'=>false,'error'=>'Слишком длинно']); exit; }

// Check post exists
$exists = false;
foreach (get_posts() as $p) if ($p['id']===$pid) { $exists=true; break; }
if (!$exists) { echo json_encode(['ok'=>false,'error'=>'Пост не найден']); exit; }

$cm = [
    'id'      => uniqid('c_',true),
    'post_id' => $pid,
    'author'  => $cur['username'],
    'text'    => $text,
    'created' => time(),
];
$all = get_comments();
$all[] = $cm;
save_comments($all);

// Build HTML snippet for the new comment
$init = mb_strtoupper(mb_substr($cur['display_name'] ?: $cur['username'], 0, 1));
$av   = $cur['avatar']
    ? '<img src="'.SITE_URL.'/uploads/'.e($cur['avatar']).'" class="av av-xs" alt="">'
    : '<div class="av av-xs">'.$init.'</div>';
$badge = !empty($cur['is_admin']) ? abadge(13) : (!empty($cur['verified']) ? vbadge(13) : '');

ob_start(); ?>
<div class="cmt-item" id="cmt-<?php echo e($cm['id']); ?>">
  <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($cur['username']); ?>"><?php echo $av; ?></a>
  <div class="cmt-body">
    <div class="cmt-meta">
      <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($cur['username']); ?>" class="cmt-author"><?php echo e($cur['display_name'] ?: $cur['username']); ?></a>
      <?php echo $badge; ?>
      <span class="cmt-time">только что</span>
      <button class="cmt-del" onclick="deleteCmt('<?php echo e($cm['id']); ?>','<?php echo e($pid); ?>')">✕</button>
    </div>
    <div class="cmt-text"><?php echo nl2br(e($text)); ?></div>
  </div>
</div>
<?php
$html = ob_get_clean();
echo json_encode(['ok'=>true,'html'=>$html,'total'=>comment_count($pid),'id'=>$cm['id']]);
