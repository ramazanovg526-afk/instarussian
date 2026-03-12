<?php
require_once __DIR__ . '/includes/config.php';
$uname = trim($_GET['u']??'');
$prof  = find_user($uname);
if (!$prof) { http_response_code(404); echo '<p style="font-family:sans-serif;padding:40px;color:#888">Пользователь не найден</p>'; exit; }
$page_title = e($prof['display_name']?:$prof['username']).' — ИНСТАРУСС';
$cur    = current_user();
$is_own = $cur && $cur['id']===$prof['id'];

if ($_SERVER['REQUEST_METHOD']==='POST' && $is_own) {
    $users=get_users();
    foreach ($users as &$u) {
        if ($u['id']!==$prof['id']) continue;
        $u['display_name']=trim($_POST['display_name']??$u['display_name']);
        $u['bio']=trim($_POST['bio']??'');
        foreach (['avatar'=>'avatars','banner'=>'banners'] as $f=>$sub) {
            if (!empty($_FILES[$f]['name'])&&$_FILES[$f]['error']===0) {
                $ok_m=['image/jpeg','image/png','image/gif','image/webp'];
                if (in_array(mime_content_type($_FILES[$f]['tmp_name']),$ok_m)) {
                    $ext=strtolower(pathinfo($_FILES[$f]['name'],PATHINFO_EXTENSION));
                    $fn=$f.'_'.$u['username'].'.'.$ext;
                    move_uploaded_file($_FILES[$f]['tmp_name'],UPLOAD_DIR.$sub.'/'.$fn);
                    $u[$f]=$sub.'/'.$fn;
                }
            }
        }
        break;
    }
    save_users($users);
    redirect(SITE_URL.'/profile.php?u='.urlencode($uname));
}

$all_posts=get_posts();
$user_posts=array_values(array_filter($all_posts,fn($p)=>$p['author']===$prof['username']));
usort($user_posts,fn($a,$b)=>$b['created']-$a['created']);
$follower_c=count($prof['followers']??[]);
$following_c=count($prof['following']??[]);
$is_following=$cur&&in_array($prof['username'],$cur['following']??[]);
$polls_all=get_polls();$polls_map=[];foreach($polls_all as $po)$polls_map[$po['id']]=$po;
$EMOJIS=['😀','😂','🥰','😎','🤔','😅','🔥','💜','👀','✨','💯','🎉','👍','🙌','💀','😭','🤣','😍','🥳','🎯'];
require_once __DIR__ . '/includes/header.php';
$init=mb_strtoupper(mb_substr($prof['display_name']?:$prof['username'],0,1));
?>
<main class="main">
  <div class="profile-card">
    <?php if($prof['banner']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($prof['banner']); ?>" class="profile-banner" alt=""><?php else: ?><div class="profile-banner"></div><?php endif; ?>
    <div class="profile-inner">
      <div class="profile-av-row">
        <?php if($prof['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($prof['avatar']); ?>" class="profile-av" style="object-fit:cover" alt=""><?php else: ?><div class="profile-av"><?php echo $init; ?></div><?php endif; ?>
        <div class="profile-btns">
          <?php if($is_own): ?>
          <button onclick="document.getElementById('editModal').style.display='flex'" class="btn btn-outline btn-sm">✏️ Редактировать</button>
          <?php elseif($cur): ?>
          <button class="btn <?php echo $is_following?'btn-outline':'btn-primary'; ?> btn-sm follow-btn" data-user="<?php echo e($prof['username']); ?>"><?php echo $is_following?'Отписаться':'Подписаться'; ?></button>
          <a href="<?php echo SITE_URL; ?>/chat.php?u=<?php echo e($prof['username']); ?>" class="btn btn-outline btn-sm">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" width="14" height="14"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg> Написать
          </a>
          <?php endif; ?>
        </div>
      </div>
      <div class="profile-name">
        <?php echo e($prof['display_name']?:$prof['username']); ?>
        <?php if(!empty($prof['verified'])): ?><?php echo vbadge(20); ?><?php endif; ?>
        <?php if(!empty($prof['is_admin'])): ?><?php echo abadge(20); ?><?php endif; ?>
      </div>
      <div class="profile-handle">@<?php echo e($prof['username']); ?></div>
      <?php if($prof['bio']): ?><div class="profile-bio"><?php echo linkify($prof['bio']); ?></div><?php endif; ?>
      <div class="profile-stats">
        <div class="pstat"><strong><?php echo $follower_c; ?></strong> <span>подписчиков</span></div>
        <div class="pstat"><strong><?php echo $following_c; ?></strong> <span>подписок</span></div>
        <div class="pstat"><strong><?php echo count($user_posts); ?></strong> <span>постов</span></div>
      </div>
      <div class="profile-reg"><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg> Регистрация: <?php echo date('d.m.Y',$prof['registered']??time()); ?></div>
    </div>
  </div>

  <?php if($is_own): ?>
  <form class="composer" method="POST" enctype="multipart/form-data" action="<?php echo SITE_URL; ?>/index.php">
    <div class="composer-top">
      <?php if($prof['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($prof['avatar']); ?>" class="av" alt=""><?php else: ?><div class="av"><?php echo $init; ?></div><?php endif; ?>
      <textarea name="text" id="pTxt" placeholder="Что нового? #хештег" rows="2" required></textarea>
    </div>
    <div class="emoji-panel" id="pEmoji">
      <?php foreach($EMOJIS as $em): ?><button type="button" class="emoji-btn" onclick="insertEmoji('<?php echo $em; ?>','pTxt')"><?php echo $em; ?></button><?php endforeach; ?>
    </div>
    <div class="composer-actions">
      <label class="c-btn" style="cursor:pointer"><input type="file" name="image" accept="image/*" style="display:none" onchange="showToast('Выбрано ✓')"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></label>
      <button type="button" class="c-btn" onclick="toggleEmoji('pEmoji')"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg></button>
      <button type="submit" class="btn btn-primary" style="margin-left:auto">Опубликовать</button>
    </div>
  </form>
  <?php endif; ?>

  <?php if(empty($user_posts)): ?>
  <div class="empty-state"><div class="icon">📭</div>Постов пока нет</div>
  <?php else: foreach($user_posts as $post):
    $liked=$cur&&in_array($cur['username'],$post['likes']??[]);
    $lc=count($post['likes']??[]);
    $views=get_view_count($post['id']);
    $poll=!empty($post['poll_id'])?($polls_map[$post['poll_id']]??null):null;
    $tv=$poll?array_sum($poll['votes']):0;
    $uv=$poll&&$cur&&in_array($cur['username'],$poll['voters']??[]);
  ?>
  <div class="post">
    <?php if(!empty($post['pinned'])): ?><div class="pinned-lbl">📌 Закреплённый</div><?php endif; ?>
    <div class="post-header">
      <?php if($prof['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($prof['avatar']); ?>" class="av" alt=""><?php else: ?><div class="av"><?php echo $init; ?></div><?php endif; ?>
      <div class="post-meta">
        <div class="post-author">
          <?php echo e($prof['display_name']?:$prof['username']); ?>
          <?php if(!empty($prof['verified'])): ?><?php echo vbadge(16); ?><?php endif; ?>
          <?php if(!empty($prof['is_admin'])): ?><?php echo abadge(16); ?><?php endif; ?>
        </div>
        <div class="post-time"><?php echo time_ago($post['created']); ?></div>
      </div>
      <?php if($is_own||is_admin()): ?>
      <div class="dd-wrap">
        <button data-dd="pdd<?php echo e($post['id']); ?>" style="width:32px;height:32px;border-radius:8px;border:none;background:none;color:var(--muted);cursor:pointer;font-size:20px;line-height:1">···</button>
        <div class="dd-menu" id="pdd<?php echo e($post['id']); ?>">
          <?php if(is_admin()): ?><a href="<?php echo SITE_URL; ?>/pin_post.php?id=<?php echo e($post['id']); ?>&back=profile&u=<?php echo urlencode($uname); ?>" class="dd-item">📌 <?php echo empty($post['pinned'])?'Закрепить':'Открепить'; ?></a><?php endif; ?>
          <a href="<?php echo SITE_URL; ?>/delete_post.php?id=<?php echo e($post['id']); ?>&back=profile&u=<?php echo urlencode($uname); ?>" onclick="return confirm('Удалить?')" class="dd-item danger">🗑 Удалить</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div class="post-text"><?php echo linkify($post['text']); ?></div>
    <?php if(!empty($post['image'])): ?><img src="<?php echo SITE_URL.'/uploads/'.e($post['image']); ?>" class="post-image" alt=""><?php endif; ?>
    <?php if($poll): ?>
    <div class="poll-container" style="margin-bottom:12px">
      <?php foreach($poll['options'] as $i=>$opt): $pct=$tv>0?round($poll['votes'][$i]/$tv*100):0; ?>
      <div class="poll-vote <?php echo $uv?'voted':''; ?>" data-poll="<?php echo e($poll['id']); ?>" data-opt="<?php echo $i; ?>" <?php echo $uv?"data-voted='1'":""; ?>>
        <div class="poll-bar" style="width:<?php echo $uv?$pct:0; ?>%"></div>
        <div class="poll-label"><span><?php echo e($opt); ?></span><?php if($uv): ?><span class="poll-pct"><?php echo $pct; ?>%</span><?php endif; ?></div>
      </div>
      <?php endforeach; ?>
      <div style="font-size:12px;color:var(--muted);margin-top:6px">🗳 <?php echo $tv; ?> голосов</div>
    </div>
    <?php endif; ?>
    <div class="post-footer">
      <?php if($cur): ?><button class="act-btn like-btn <?php echo $liked?'liked':''; ?>" data-post="<?php echo e($post['id']); ?>"><svg fill="<?php echo $liked?'currentColor':'none'; ?>" stroke="<?php echo $liked?'none':'currentColor'; ?>" stroke-width="2" viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg><span class="lc"><?php echo $lc; ?></span></button><?php else: ?><a href="login.php" class="act-btn">❤ <?php echo $lc; ?></a><?php endif; ?>
      <div class="views-c"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg><?php echo $views; ?></div>
    </div>
  </div>
  <?php endforeach; endif; ?>
</main>

<?php if($is_own): ?>
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:500;align-items:center;justify-content:center;backdrop-filter:blur(5px)">
  <div style="background:var(--bg2);border:1px solid var(--border);border-radius:20px;padding:28px;width:100%;max-width:440px;margin:20px">
    <div style="font-family:'Unbounded',sans-serif;font-size:15px;font-weight:600;margin-bottom:18px">✏️ Редактировать профиль</div>
    <form method="POST" enctype="multipart/form-data">
      <div class="form-group"><label class="form-label">Отображаемое имя</label><input type="text" name="display_name" class="form-input" value="<?php echo e($prof['display_name']); ?>"></div>
      <div class="form-group"><label class="form-label">О себе</label><textarea name="bio" class="form-input" rows="3" style="resize:vertical"><?php echo e($prof['bio']); ?></textarea></div>
      <div class="form-group"><label class="form-label">Аватар</label><input type="file" name="avatar" accept="image/*" class="form-input" style="padding:8px"></div>
      <div class="form-group"><label class="form-label">Баннер</label><input type="file" name="banner" accept="image/*" class="form-input" style="padding:8px"></div>
      <div style="display:flex;gap:8px;margin-top:4px">
        <button type="submit" class="btn btn-primary">Сохранить</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').style.display='none'">Отмена</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/rightbar.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
