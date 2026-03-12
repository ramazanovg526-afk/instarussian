<?php
$page_title = 'Лента — ИНСТАРУСС';
require_once __DIR__ . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD']==='POST' && is_logged_in()) {
    $text = trim($_POST['text'] ?? '');
    if ($text) {
        $u = current_user(); $img = '';
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error']===0) {
            $ok_m=['image/jpeg','image/png','image/gif','image/webp'];
            $mime=mime_content_type($_FILES['image']['tmp_name']);
            if (in_array($mime,$ok_m)) {
                $ext=strtolower(pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION));
                $fn=uniqid('img_').'.'.$ext;
                move_uploaded_file($_FILES['image']['tmp_name'],UPLOAD_DIR.'posts/'.$fn);
                $img='posts/'.$fn;
            }
        }
        $poll_id='';
        $opts=array_filter(array_map('trim',$_POST['poll_options']??[]),fn($o)=>$o!=='');
        if (count($opts)>=2) {
            $polls=get_polls(); $poll_id=uniqid('poll_');
            $polls[]=['id'=>$poll_id,'options'=>array_values($opts),'votes'=>array_fill(0,count($opts),0),'voters'=>[]];
            save_polls($polls);
        }
        $posts=get_posts();
        $posts[]=['id'=>uniqid('p_'),'author'=>$u['username'],'text'=>$text,'image'=>$img,'poll_id'=>$poll_id,'likes'=>[],'pinned'=>false,'created'=>time()];
        save_posts($posts);
        redirect(SITE_URL.'/index.php');
    }
}

require_once __DIR__ . '/includes/header.php';
$cur   = current_user();
$posts = get_posts();
usort($posts,function($a,$b){if(($a['pinned']??0)&&!($b['pinned']??0))return -1;if(!($a['pinned']??0)&&($b['pinned']??0))return 1;return $b['created']-$a['created'];});
$polls_all=get_polls(); $polls_map=[];
foreach ($polls_all as $po) $polls_map[$po['id']]=$po;

/* hashtag filter */
$htag_filter = '';
$q = trim($_GET['q'] ?? '');
if ($q && $q[0]==='#') $htag_filter = ltrim($q,'#');

/* trending tags for bar */
$all_tags=[];
foreach ($posts as $p){preg_match_all('/#([\wа-яёА-ЯЁ]+)/u',$p['text']??'',$m);foreach($m[1] as $t)$all_tags[$t]=($all_tags[$t]??0)+1;}
arsort($all_tags); $top_tags=array_slice($all_tags,0,8,true);

$EMOJIS=['😀','😂','🥰','😎','🤔','😅','🔥','💜','👀','✨','💯','🎉','👍','🙌','💀','😭','🤣','😍','🥳','🎯'];
?>
<main class="main">
  <div class="tabs">
    <a href="<?php echo SITE_URL; ?>/index.php" class="tab <?php echo !$htag_filter?'active':''; ?>">Для вас</a>
    <button class="tab" onclick="showToast('Скоро!')">Кланы</button>
    <button class="tab" onclick="showToast('Скоро!')">Подписки</button>
  </div>

  <?php if (!empty($top_tags)): ?>
  <div class="hashtag-bar">
    <?php foreach ($top_tags as $tg=>$tc): ?>
    <a href="<?php echo SITE_URL; ?>/index.php?q=%23<?php echo e($tg); ?>" class="htag <?php echo ($htag_filter===$tg)?'active':''; ?>">#<?php echo e($tg); ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($htag_filter): ?>
  <div style="margin-bottom:14px;display:flex;align-items:center;gap:10px">
    <div style="font-family:'Unbounded',sans-serif;font-size:14px;font-weight:600;">Посты по <span style="color:var(--accent)">#<?php echo e($htag_filter); ?></span></div>
    <a href="<?php echo SITE_URL; ?>/index.php" style="font-size:12px;color:var(--muted);">× сброс</a>
  </div>
  <?php endif; ?>

  <?php if ($cur): ?>
  <form class="composer" method="POST" enctype="multipart/form-data">
    <div class="composer-top">
      <?php if($cur['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($cur['avatar']); ?>" class="av" alt=""><?php else: ?><div class="av"><?php echo mb_strtoupper(mb_substr($cur['display_name']?:$cur['username'],0,1)); ?></div><?php endif; ?>
      <textarea name="text" id="cTxt" placeholder="Что нового? Используй #хештег" rows="2" required></textarea>
    </div>
    <div class="emoji-panel" id="emojiPanel">
      <?php foreach($EMOJIS as $em): ?><button type="button" class="emoji-btn" onclick="insertEmoji('<?php echo $em; ?>','cTxt')"><?php echo $em; ?></button><?php endforeach; ?>
    </div>
    <div class="poll-builder" id="pollBuilder">
      <div style="font-size:13px;font-weight:600;color:var(--muted);margin-bottom:10px;">📊 Варианты опроса</div>
      <div id="pollOpts">
        <input type="text" name="poll_options[]" class="poll-option-input" placeholder="Вариант 1">
        <input type="text" name="poll_options[]" class="poll-option-input" placeholder="Вариант 2">
      </div>
      <button type="button" class="btn btn-outline btn-xs" onclick="addPollOption('pollOpts')">+ Добавить вариант</button>
    </div>
    <div class="composer-actions">
      <label class="c-btn" title="Фото" style="cursor:pointer"><input type="file" name="image" accept="image/*" style="display:none" onchange="showToast('Изображение выбрано ✓')"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></label>
      <button type="button" class="c-btn" title="Эмодзи" onclick="toggleEmoji('emojiPanel')"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg></button>
      <button type="button" class="c-btn" title="Опрос" onclick="togglePoll('pollBuilder')"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></button>
      <button type="submit" class="btn btn-primary" style="margin-left:auto">Опубликовать</button>
    </div>
  </form>
  <?php else: ?>
  <div class="card" style="text-align:center;padding:28px"><div style="font-size:36px;margin-bottom:10px">👋</div><div style="font-weight:600;margin-bottom:12px">Войдите, чтобы публиковать посты</div><a href="<?php echo SITE_URL; ?>/login.php" class="btn btn-primary btn-sm">Войти</a> <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-outline btn-sm">Регистрация</a></div>
  <?php endif; ?>

  <?php
  $shown=0;
  foreach ($posts as $post) {
    if ($htag_filter && stripos($post['text']??'','#'.$htag_filter)===false) continue;
    $author=find_user($post['author']); if(!$author)continue;
    $init=mb_strtoupper(mb_substr($author['display_name']?:$author['username'],0,1));
    $liked=$cur&&in_array($cur['username'],$post['likes']??[]);
    $lc=count($post['likes']??[]);
    $views=increment_view($post['id']);
    $poll=!empty($post['poll_id'])?($polls_map[$post['poll_id']]??null):null;
    $tv=$poll?array_sum($poll['votes']):0;
    $uv=$poll&&$cur&&in_array($cur['username'],$poll['voters']??[]);
    $shown++;
  ?>
  <div class="post">
    <?php if(!empty($post['pinned'])): ?><div class="pinned-lbl">📌 Закреплённый пост</div><?php endif; ?>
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
      <?php if($cur&&(is_admin()||$cur['username']===$post['author'])): ?>
      <div class="dd-wrap">
        <button data-dd="dd<?php echo e($post['id']); ?>" style="width:32px;height:32px;border-radius:8px;border:none;background:none;color:var(--muted);cursor:pointer;font-size:20px;line-height:1">···</button>
        <div class="dd-menu" id="dd<?php echo e($post['id']); ?>">
          <?php if(is_admin()): ?><a href="<?php echo SITE_URL; ?>/pin_post.php?id=<?php echo e($post['id']); ?>" class="dd-item">📌 <?php echo empty($post['pinned'])?'Закрепить':'Открепить'; ?></a><?php endif; ?>
          <a href="<?php echo SITE_URL; ?>/delete_post.php?id=<?php echo e($post['id']); ?>" onclick="return confirm('Удалить?')" class="dd-item danger">🗑 Удалить</a>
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
    <?php $pcoms = post_comments($post['id']); $pcc = count($pcoms); ?>
    <div class="post-footer">
      <?php if($cur): ?><button class="act-btn like-btn <?php echo $liked?'liked':''; ?>" data-post="<?php echo e($post['id']); ?>"><svg fill="<?php echo $liked?'currentColor':'none'; ?>" stroke="<?php echo $liked?'none':'currentColor'; ?>" stroke-width="2" viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg><span class="lc"><?php echo $lc; ?></span></button><?php else: ?><a href="<?php echo SITE_URL; ?>/login.php" class="act-btn">❤ <?php echo $lc; ?></a><?php endif; ?>
      <button class="act-btn" onclick="toggleComments('<?php echo e($post['id']); ?>')">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span class="cmt-count" data-post="<?php echo e($post['id']); ?>"><?php echo $pcc; ?></span>
      </button>
      <div class="views-c"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg><?php echo $views; ?></div>
    </div>
    <div class="comments-box" id="cbox-<?php echo e($post['id']); ?>" style="display:none">
      <div class="cmt-list" id="clist-<?php echo e($post['id']); ?>">
        <?php foreach($pcoms as $cm): $cau=find_user($cm['author']); if(!$cau) continue; ?>
        <div class="cmt-item" id="cmt-<?php echo e($cm['id']); ?>">
          <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($cau['username']); ?>">
            <?php if($cau['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($cau['avatar']); ?>" class="av av-xs" alt=""><?php else: ?><div class="av av-xs"><?php echo mb_strtoupper(mb_substr($cau['display_name']?:$cau['username'],0,1)); ?></div><?php endif; ?>
          </a>
          <div class="cmt-body">
            <div class="cmt-meta">
              <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($cau['username']); ?>" class="cmt-author"><?php echo e($cau['display_name']?:$cau['username']); ?></a>
              <?php if(!empty($cau['is_admin'])): echo abadge(13); elseif(!empty($cau['verified'])): echo vbadge(13); endif; ?>
              <span class="cmt-time"><?php echo time_ago($cm['created']); ?></span>
              <?php if($cur && ($cur['username']===$cm['author'] || is_admin())): ?>
              <button class="cmt-del" onclick="deleteCmt('<?php echo e($cm['id']); ?>','<?php echo e($post['id']); ?>')">✕</button>
              <?php endif; ?>
            </div>
            <div class="cmt-text"><?php echo nl2br(e($cm['text'])); ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if($cur): $ci=mb_strtoupper(mb_substr($cur['display_name']?:$cur['username'],0,1)); ?>
      <form class="cmt-form" onsubmit="submitComment(event,'<?php echo e($post['id']); ?>')">
        <?php if($cur['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($cur['avatar']); ?>" class="av av-xs" alt=""><?php else: ?><div class="av av-xs"><?php echo $ci; ?></div><?php endif; ?>
        <input class="cmt-input" placeholder="Написать комментарий..." maxlength="500" required>
        <button type="submit" class="btn btn-primary btn-xs">→</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <?php } if($shown===0): ?>
  <div class="empty-state"><div class="icon"><?php echo $htag_filter?'🔍':'🌐'; ?></div><?php echo $htag_filter?'Нет постов с #'.e($htag_filter):'Постов пока нет — будьте первым!'; ?></div>
  <?php endif; ?>
</main>
<?php require_once __DIR__ . '/includes/rightbar.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
