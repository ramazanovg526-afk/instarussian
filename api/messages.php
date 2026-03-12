<?php
/**
 * messages.php — список всех личных переписок пользователя
 */
$page_title = 'Сообщения — ИНСТАРУСС';
require_once __DIR__ . '/includes/config.php';
if (!is_logged_in()) { redirect(SITE_URL . '/login.php'); }

$cur   = current_user();
$convs = get_convs();

// Build sorted list of conversations with meta
$list = [];
foreach ($convs as $conv) {
    if (!in_array($cur['username'], $conv['members'])) continue;
    $other_name = $conv['members'][0] === $cur['username'] ? $conv['members'][1] : $conv['members'][0];
    $other = find_user($other_name);
    if (!$other) continue;
    $msgs   = conv_msgs($conv['id']);
    $last   = !empty($msgs) ? $msgs[count($msgs)-1] : null;
    $unread = 0;
    foreach ($msgs as $m)
        if ($m['from'] !== $cur['username'] && !in_array($cur['username'], $m['read'] ?? []))
            $unread++;
    $list[] = ['conv'=>$conv,'other'=>$other,'last'=>$last,'unread'=>$unread];
}
usort($list, fn($a,$b) =>
    ($b['last']['created'] ?? $b['conv']['created']) - ($a['last']['created'] ?? $a['conv']['created'])
);

require_once __DIR__ . '/includes/header.php';
?>
<main class="main">
  <div class="sec-title">💬 Личные сообщения</div>

  <?php if (empty($list)): ?>
  <div class="empty-state">
    <div class="icon">💬</div>
    Нет переписок. Зайдите в профиль пользователя и нажмите «Написать»!
  </div>
  <?php else: ?>
  <div class="conv-list">
    <?php foreach ($list as $row):
      $o    = $row['other'];
      $last = $row['last'];
      $init = mb_strtoupper(mb_substr($o['display_name'] ?: $o['username'], 0, 1));
    ?>
    <a href="<?php echo SITE_URL; ?>/chat.php?u=<?php echo e($o['username']); ?>"
       class="conv-item <?php echo $row['unread'] > 0 ? 'unread' : ''; ?>">
      <?php if ($o['avatar']): ?>
        <img src="<?php echo SITE_URL.'/uploads/'.e($o['avatar']); ?>" class="av" style="object-fit:cover" alt="">
      <?php else: ?>
        <div class="av"><?php echo $init; ?></div>
      <?php endif; ?>
      <div class="conv-info">
        <div class="conv-name">
          <?php echo e($o['display_name'] ?: $o['username']); ?>
          <?php if (!empty($o['is_admin'])): echo abadge(13); elseif (!empty($o['verified'])): echo vbadge(13); endif; ?>
          <?php if ($row['unread'] > 0): ?><span class="conv-badge"><?php echo $row['unread']; ?></span><?php endif; ?>
        </div>
        <div class="conv-preview">
          <?php if ($last): ?>
            <?php echo $last['from']===$cur['username'] ? '<span style="color:var(--muted)">Вы: </span>' : ''; ?>
            <?php echo e(mb_substr($last['text'],0,55)); ?><?php echo mb_strlen($last['text'])>55?'…':''; ?>
          <?php else: ?>
            <span style="font-style:italic;color:var(--muted)">Нет сообщений</span>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($last): ?><div class="conv-time"><?php echo time_ago($last['created']); ?></div><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
<?php require_once __DIR__ . '/includes/rightbar.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
