<?php
$page_title = 'Админ-панель — ИНСТАРУСС';
require_once __DIR__ . '/../includes/config.php';
if (!is_logged_in()||!is_admin()) { redirect(SITE_URL.'/index.php'); }
$users=get_users(); $posts=get_posts();
$total_u=count($users); $total_p=count($posts);
$total_l=array_sum(array_map(fn($p)=>count($p['likes']??[]),$posts));
$total_v=0; foreach(get_views() as $v) $total_v+=(int)($v['count']??0);
require_once __DIR__ . '/../includes/header.php';
$tab=$_GET['tab']??'users';
?>
<main class="main-wide">
  <div style="display:flex;align-items:center;gap:14px;margin-bottom:24px;background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px">
    <div style="width:56px;height:56px;border-radius:16px;background:linear-gradient(135deg,#f7971e,#ffd200);display:flex;align-items:center;justify-content:center;font-size:28px;flex-shrink:0;box-shadow:0 4px 20px rgba(247,151,30,.35)">👑</div>
    <div style="flex:1">
      <div style="font-family:'Unbounded',sans-serif;font-size:17px;font-weight:700;display:flex;align-items:center;gap:8px">
        Админ-панель <?php echo abadge(20); ?>
      </div>
      <div style="font-size:13px;color:var(--muted);margin-top:2px">Добро пожаловать, <strong style="color:var(--accent)">@<?php echo e(ADMIN_USER); ?></strong></div>
    </div>
    <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-outline btn-sm">← Лента</a>
  </div>

  <div class="admin-grid">
    <div class="stat-card"><div class="stat-val" style="color:var(--accent)"><?php echo $total_u; ?></div><div class="stat-lbl">👥 Пользователей</div></div>
    <div class="stat-card"><div class="stat-val" style="color:var(--green)"><?php echo $total_p; ?></div><div class="stat-lbl">📝 Постов</div></div>
    <div class="stat-card"><div class="stat-val" style="color:#ff6b6b"><?php echo $total_l; ?></div><div class="stat-lbl">❤️ Лайков</div></div>
    <div class="stat-card"><div class="stat-val" style="color:#f7971e"><?php echo $total_v; ?></div><div class="stat-lbl">👁 Просмотров</div></div>
  </div>

  <div class="tabs" style="max-width:420px;margin-bottom:20px">
    <a href="?tab=users" class="tab <?php echo $tab==='users'?'active':''; ?>">👥 Пользователи</a>
    <a href="?tab=posts" class="tab <?php echo $tab==='posts'?'active':''; ?>">📝 Посты</a>
  </div>

  <?php if ($tab==='users'): ?>
  <div class="tbl-wrap">
    <table>
      <thead><tr><th>Пользователь</th><th>Постов</th><th>Регистрация</th><th>Статус</th><th>Действия</th></tr></thead>
      <tbody>
      <?php foreach($users as $u): $ui=mb_strtoupper(mb_substr($u['display_name']?:$u['username'],0,1)); $up=count(array_filter($posts,fn($p)=>$p['author']===$u['username'])); ?>
      <tr>
        <td><div style="display:flex;align-items:center;gap:9px">
          <?php if($u['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($u['avatar']); ?>" style="width:32px;height:32px;border-radius:8px;object-fit:cover" alt=""><?php else: ?><div class="av" style="width:32px;height:32px;border-radius:8px;font-size:12px"><?php echo $ui; ?></div><?php endif; ?>
          <div>
            <div style="display:flex;align-items:center;gap:5px;font-weight:600"><a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($u['username']); ?>"><?php echo e($u['display_name']?:$u['username']); ?></a><?php if(!empty($u['verified'])): ?><?php echo vbadge(14); ?><?php endif; ?><?php if(!empty($u['is_admin'])): ?><?php echo abadge(14); ?><?php endif; ?></div>
            <div style="font-size:12px;color:var(--muted)">@<?php echo e($u['username']); ?></div>
          </div>
        </div></td>
        <td><?php echo $up; ?></td>
        <td style="color:var(--muted);font-size:12px"><?php echo date('d.m.Y',$u['registered']??time()); ?></td>
        <td><?php if(!empty($u['is_admin'])): ?><span style="background:rgba(255,184,0,.1);color:#FFB800;padding:3px 9px;border-radius:6px;font-size:12px;font-weight:600">Админ</span><?php elseif(!empty($u['verified'])): ?><span style="background:rgba(56,151,240,.1);color:#3897f0;padding:3px 9px;border-radius:6px;font-size:12px;font-weight:600">Верифицирован</span><?php else: ?><span style="background:var(--bg3);color:var(--muted);padding:3px 9px;border-radius:6px;font-size:12px">Обычный</span><?php endif; ?></td>
        <td><div style="display:flex;gap:6px">
          <a href="<?php echo SITE_URL; ?>/admin/verify.php?id=<?php echo e($u['id']); ?>" class="btn btn-outline btn-xs"><?php echo empty($u['verified'])?'✓ Верифицировать':'✗ Снять'; ?></a>
          <?php if($u['username']!==ADMIN_USER): ?><a href="<?php echo SITE_URL; ?>/admin/del_user.php?id=<?php echo e($u['id']); ?>" onclick="return confirm('Удалить?')" class="btn btn-danger btn-xs">🗑</a><?php endif; ?>
        </div></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="tbl-wrap">
    <table>
      <thead><tr><th>Автор</th><th>Текст</th><th>Лайки</th><th>Просм.</th><th>Дата</th><th>Действия</th></tr></thead>
      <tbody>
      <?php $sp=$posts; usort($sp,fn($a,$b)=>$b['created']-$a['created']); foreach($sp as $p): $pv=get_view_count($p['id']); ?>
      <tr>
        <td><a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($p['author']); ?>">@<?php echo e($p['author']); ?></a></td>
        <td style="max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo e(mb_substr($p['text']??'',0,70)); ?><?php echo mb_strlen($p['text']??'')>70?'…':''; ?></td>
        <td>❤ <?php echo count($p['likes']??[]); ?></td>
        <td>👁 <?php echo $pv; ?></td>
        <td style="color:var(--muted);font-size:12px;white-space:nowrap"><?php echo date('d.m.Y H:i',$p['created']); ?></td>
        <td><div style="display:flex;gap:6px">
          <a href="<?php echo SITE_URL; ?>/pin_post.php?id=<?php echo e($p['id']); ?>&back=admin" class="btn btn-outline btn-xs">📌</a>
          <a href="<?php echo SITE_URL; ?>/delete_post.php?id=<?php echo e($p['id']); ?>&back=admin" onclick="return confirm('Удалить?')" class="btn btn-danger btn-xs">🗑</a>
        </div></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
