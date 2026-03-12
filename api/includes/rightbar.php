<?php
$_posts = get_posts();
$_tags  = [];
foreach ($_posts as $p) {
    preg_match_all('/#([\wа-яёА-ЯЁ]+)/u', $p['text'] ?? '', $m);
    foreach ($m[1] as $t) $_tags[$t] = ($_tags[$t] ?? 0) + 1;
}
arsort($_tags);
$_users = get_users();
?>
<aside class="rightbar">
  <div class="widget">
    <div class="widget-title">🔥 Тренды</div>
    <?php $n=0; foreach ($_tags as $tag=>$cnt): if($n++>=6)break; ?>
    <div class="trend-row">
      <a href="<?php echo SITE_URL; ?>/search.php?q=%23<?php echo e($tag); ?>" class="trend-tag">#<?php echo e($tag); ?></a>
      <span class="trend-cnt"><?php echo $cnt; ?> постов</span>
    </div>
    <?php endforeach; if(!$_tags): ?>
    <div style="font-size:13px;color:var(--muted)">Нет тегов</div>
    <?php endif; ?>
  </div>
  <div class="widget">
    <div class="widget-title">👥 Пользователи</div>
    <?php $n=0; foreach ($_users as $ru): if($n++>=5)break; $ri=mb_strtoupper(mb_substr($ru['display_name']?:$ru['username'],0,1)); ?>
    <div class="trend-row">
      <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($ru['username']); ?>" style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:500;color:var(--text)">
        <?php if($ru['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($ru['avatar']); ?>" style="width:24px;height:24px;border-radius:6px;object-fit:cover" alt=""><?php else: ?><div class="av" style="width:24px;height:24px;border-radius:6px;font-size:11px"><?php echo $ri; ?></div><?php endif; ?>
        <?php echo e($ru['display_name']?:$ru['username']); ?>
        <?php if(!empty($ru['verified'])): ?><?php echo vbadge(14); ?><?php endif; ?>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="footer-links">
    <span class="footer-link">О проекте</span>
    <span class="footer-link">Правила</span>
    <div class="footer-copy">© 2026 ИНСТАРУСС</div>
  </div>
</aside>
