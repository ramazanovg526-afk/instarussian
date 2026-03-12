<?php
$page_title = 'Поиск — ИНСТАРУСС';
require_once __DIR__ . '/includes/config.php';
$q = trim($_GET['q'] ?? '');
$is_htag = ($q && $q[0]==='#');
$users=[]; $posts=[];
if ($q) {
    if ($is_htag) {
        $tag = ltrim($q,'#');
        foreach (get_posts() as $p)
            if (stripos($p['text']??'','#'.$tag)!==false) $posts[]=$p;
    } else {
        foreach (get_users() as $u)
            if (stripos($u['username'],$q)!==false||stripos($u['display_name']??'',$q)!==false) $users[]=$u;
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<main class="main">
  <div class="sec-title">🔍 Поиск</div>
  <form method="GET" style="margin-bottom:18px;display:flex;gap:8px">
    <input type="text" name="q" class="form-input" placeholder="Найти пользователя или #хештег..." value="<?php echo e($q); ?>" autofocus>
    <button type="submit" class="btn btn-primary">Найти</button>
  </form>
  <?php if ($q && empty($users) && empty($posts)): ?>
  <div class="empty-state"><div class="icon">🔎</div>Ничего не найдено</div>
  <?php endif; ?>
  <?php if ($is_htag && $posts): ?>
  <div style="margin-bottom:14px;font-size:14px;font-weight:600;font-family:'Unbounded',sans-serif">Посты по <span style="color:var(--accent)"><?php echo e($q); ?></span></div>
  <?php $polls_all=get_polls();$polls_map=[];foreach($polls_all as $po)$polls_map[$po['id']]=$po; $cur=current_user(); ?>
  <?php foreach($posts as $post): $author=find_user($post['author']); if(!$author)continue; $init=mb_strtoupper(mb_substr($author['display_name']?:$author['username'],0,1)); $views=get_view_count($post['id']); $lc=count($post['likes']??[]); ?>
  <div class="post">
    <div class="post-header">
      <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($author['username']); ?>">
        <?php if($author['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($author['avatar']); ?>" class="av" alt=""><?php else: ?><div class="av"><?php echo $init; ?></div><?php endif; ?>
      </a>
      <div class="post-meta">
        <div class="post-author">
          <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($author['username']); ?>"><?php echo e($author['display_name']?:$author['username']); ?></a>
          <?php if(!empty($author['verified'])): ?><?php echo vbadge(16); ?><?php endif; ?>
          <?php if(!empty($author['is_admin'])): ?><?php echo abadge(16); ?><?php endif; ?>
        </div>
        <div class="post-time"><?php echo time_ago($post['created']); ?></div>
      </div>
    </div>
    <div class="post-text"><?php echo linkify($post['text']); ?></div>
    <?php if(!empty($post['image'])): ?><img src="<?php echo SITE_URL.'/uploads/'.e($post['image']); ?>" class="post-image" alt=""><?php endif; ?>
    <div class="post-footer"><span class="act-btn">❤ <?php echo $lc; ?></span><div class="views-c"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg><?php echo $views; ?></div></div>
  </div>
  <?php endforeach; endif; ?>
  <?php foreach($users as $u): $i=mb_strtoupper(mb_substr($u['display_name']?:$u['username'],0,1)); ?>
  <div class="card" style="display:flex;align-items:center;gap:14px">
    <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($u['username']); ?>">
      <?php if($u['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($u['avatar']); ?>" class="av av-lg" style="object-fit:cover" alt=""><?php else: ?><div class="av av-lg"><?php echo $i; ?></div><?php endif; ?>
    </a>
    <div style="flex:1">
      <div class="post-author" style="font-size:15px">
        <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($u['username']); ?>"><?php echo e($u['display_name']?:$u['username']); ?></a>
        <?php if(!empty($u['verified'])): ?><?php echo vbadge(17); ?><?php endif; ?>
        <?php if(!empty($u['is_admin'])): ?><?php echo abadge(17); ?><?php endif; ?>
      </div>
      <div style="color:var(--muted);font-size:13px">@<?php echo e($u['username']); ?></div>
      <?php if($u['bio']): ?><div style="font-size:13px;margin-top:3px"><?php echo e($u['bio']); ?></div><?php endif; ?>
    </div>
    <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($u['username']); ?>" class="btn btn-outline btn-sm">Профиль →</a>
  </div>
  <?php endforeach; ?>
</main>
<?php require_once __DIR__ . '/includes/rightbar.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
