<?php
/**
 * chat.php — личный чат между двумя пользователями
 * GET  ?u=username   — открыть/создать чат
 * POST conv_id+text  — отправить сообщение (AJAX, возвращает JSON)
 */
require_once __DIR__ . '/includes/config.php';
if (!is_logged_in()) { redirect(SITE_URL . '/login.php'); }

$cur         = current_user();
$other_name  = trim($_GET['u'] ?? '');
$other       = find_user($other_name);

if (!$other || $other['id'] === $cur['id']) { redirect(SITE_URL . '/messages.php'); }

/* ── AJAX: send message ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conv_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    $cid  = trim($_POST['conv_id'] ?? '');
    $text = trim($_POST['text']    ?? '');
    if (!$text || mb_strlen($text) > 2000) {
        echo json_encode(['ok'=>false,'error'=>'Сообщение пустое или слишком длинное']); exit;
    }
    // Verify user belongs to this conv
    $ok = false;
    foreach (get_convs() as $cv) if ($cv['id']===$cid && in_array($cur['username'],$cv['members'])) { $ok=true; break; }
    if (!$ok) { echo json_encode(['ok'=>false,'error'=>'Нет доступа']); exit; }

    $mid = uniqid('m_',true);
    $msg = ['id'=>$mid,'from'=>$cur['username'],'text'=>$text,'created'=>time(),'read'=>[$cur['username']]];
    $msgs = conv_msgs($cid);
    $msgs[] = $msg;
    save_conv_msgs($cid, $msgs);

    $init = mb_strtoupper(mb_substr($cur['display_name'] ?: $cur['username'], 0, 1));
    ob_start(); ?>
    <div class="msg-row msg-mine" id="msg-<?php echo e($mid); ?>">
      <div class="msg-wrap">
        <div class="msg-bubble"><?php echo nl2br(e($text)); ?></div>
        <span class="msg-time">только что</span>
      </div>
    </div>
    <?php $html = ob_get_clean();
    echo json_encode(['ok'=>true,'html'=>$html]); exit;
}

/* ── Page load ── */
$page_title = 'Чат с '.($other['display_name'] ?: $other['username']).' — ИНСТАРУСС';
$conv  = get_or_create_conv($cur['username'], $other['username']);
$msgs  = conv_msgs($conv['id']);

// Mark incoming as read
$changed = false;
foreach ($msgs as &$m) {
    if ($m['from'] !== $cur['username'] && !in_array($cur['username'], $m['read'] ?? [])) {
        $m['read'][] = $cur['username']; $changed = true;
    }
}
unset($m);
if ($changed) save_conv_msgs($conv['id'], $msgs);

$oinit = mb_strtoupper(mb_substr($other['display_name'] ?: $other['username'], 0, 1));
require_once __DIR__ . '/includes/header.php';
?>
<main class="main chat-wrap">

  <!-- Chat header bar -->
  <div class="chat-bar">
    <a href="<?php echo SITE_URL; ?>/messages.php" class="chat-back">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" width="18" height="18"><path d="m15 18-6-6 6-6"/></svg>
    </a>
    <a href="<?php echo SITE_URL; ?>/profile.php?u=<?php echo e($other['username']); ?>" class="chat-user">
      <?php if ($other['avatar']): ?>
        <img src="<?php echo SITE_URL.'/uploads/'.e($other['avatar']); ?>" class="av" style="width:36px;height:36px;object-fit:cover" alt="">
      <?php else: ?>
        <div class="av" style="width:36px;height:36px;font-size:14px"><?php echo $oinit; ?></div>
      <?php endif; ?>
      <div>
        <div style="font-weight:600;font-size:14px;display:flex;align-items:center;gap:5px">
          <?php echo e($other['display_name'] ?: $other['username']); ?>
          <?php if (!empty($other['is_admin'])): echo abadge(14); elseif (!empty($other['verified'])): echo vbadge(14); endif; ?>
        </div>
        <div style="font-size:12px;color:var(--muted)">@<?php echo e($other['username']); ?></div>
      </div>
    </a>
  </div>

  <!-- Messages scroll area -->
  <div class="chat-msgs" id="chatMsgs">
    <?php if (empty($msgs)): ?>
    <div style="text-align:center;color:var(--muted);font-size:13px;padding:40px 20px">
      Начните переписку — напишите первое сообщение 👋
    </div>
    <?php else: foreach ($msgs as $m):
      $mine   = $m['from'] === $cur['username'];
      $sender = find_user($m['from']);
      if (!$sender) continue;
      $sinit  = mb_strtoupper(mb_substr($sender['display_name'] ?: $sender['username'], 0, 1));
    ?>
    <div class="msg-row <?php echo $mine ? 'msg-mine' : 'msg-theirs'; ?>" id="msg-<?php echo e($m['id']); ?>">
      <?php if (!$mine): ?>
        <?php if ($sender['avatar']): ?><img src="<?php echo SITE_URL.'/uploads/'.e($sender['avatar']); ?>" class="av" style="width:30px;height:30px;object-fit:cover" alt=""><?php else: ?><div class="av" style="width:30px;height:30px;font-size:12px"><?php echo $sinit; ?></div><?php endif; ?>
      <?php endif; ?>
      <div class="msg-wrap">
        <div class="msg-bubble"><?php echo nl2br(e($m['text'])); ?></div>
        <span class="msg-time"><?php echo time_ago($m['created']); ?></span>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Input bar -->
  <form class="chat-input-bar" onsubmit="chatSend(event,'<?php echo e($conv['id']); ?>')">
    <textarea id="chatInput" class="chat-input" placeholder="Напишите сообщение…" rows="1" required></textarea>
    <button type="submit" class="btn btn-primary chat-send-btn">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" width="16" height="16"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
    </button>
  </form>
</main>

<script>
// Auto-scroll to bottom on load
(function(){ var m=document.getElementById('chatMsgs'); if(m) m.scrollTop=m.scrollHeight; })();

// Send on Enter (Shift+Enter = newline)
document.getElementById('chatInput').addEventListener('keydown',function(e){
  if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();this.closest('form').dispatchEvent(new Event('submit',{bubbles:true}));}
});

function chatSend(e, convId) {
  e.preventDefault();
  var inp = document.getElementById('chatInput');
  var text = inp.value.trim();
  if (!text) return;
  inp.disabled = true;
  var xhr = new XMLHttpRequest();
  xhr.open('POST','<?php echo SITE_URL; ?>/chat.php?u=<?php echo e($other['username']); ?>');
  xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
  xhr.onload = function(){
    inp.disabled = false; inp.focus();
    try {
      var d = JSON.parse(xhr.responseText);
      if (d.ok) {
        inp.value = ''; inp.style.height='auto';
        var msgs = document.getElementById('chatMsgs');
        msgs.insertAdjacentHTML('beforeend', d.html);
        msgs.scrollTop = msgs.scrollHeight;
      } else { showToast(d.error||'Ошибка'); }
    } catch(err) { showToast('Ошибка'); }
  };
  xhr.onerror = function(){ inp.disabled=false; showToast('Ошибка сети'); };
  xhr.send('conv_id='+encodeURIComponent(convId)+'&text='+encodeURIComponent(text));
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
