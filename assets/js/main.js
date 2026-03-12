function showToast(msg,dur){dur=dur||2500;var t=document.getElementById('toast');if(!t)return;t.textContent=msg;t.classList.add('show');clearTimeout(t._t);t._t=setTimeout(function(){t.classList.remove('show');},dur);}
document.addEventListener('click',function(e){var btn=e.target.closest('[data-dd]');if(btn){e.stopPropagation();var m=document.getElementById(btn.dataset.dd);if(!m)return;var o=m.classList.contains('open');document.querySelectorAll('.dd-menu.open').forEach(function(x){x.classList.remove('open');});if(!o)m.classList.add('open');return;}document.querySelectorAll('.dd-menu.open').forEach(function(x){x.classList.remove('open');});});
document.addEventListener('input',function(e){if(e.target.matches('textarea')){e.target.style.height='auto';e.target.style.height=e.target.scrollHeight+'px';}});

function makeXHR(method, url, data, callback) {
  var xhr = new XMLHttpRequest();
  xhr.open(method, url);
  xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
  xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
  xhr.onload = function() { callback(xhr); };
  xhr.onerror = function() { callback(null); };
  xhr.send(data);
}

document.addEventListener('click',function(e){
  var btn=e.target.closest('.like-btn');if(!btn)return;
  var pid=btn.dataset.post;
  makeXHR('POST', SITE_URL+'/like.php', 'post_id='+encodeURIComponent(pid), function(xhr){
    if(!xhr)return;
    try{var d=JSON.parse(xhr.responseText);if(d.ok){btn.querySelector('.lc').textContent=d.count;btn.classList.toggle('liked',d.liked);var svg=btn.querySelector('svg');if(svg){svg.setAttribute('fill',d.liked?'currentColor':'none');svg.setAttribute('stroke',d.liked?'none':'currentColor');}}}catch(err){}
  });
});

document.addEventListener('click',function(e){
  var btn=e.target.closest('.follow-btn');if(!btn)return;
  makeXHR('POST', SITE_URL+'/follow.php', 'username='+encodeURIComponent(btn.dataset.user), function(xhr){
    if(!xhr)return;
    try{var d=JSON.parse(xhr.responseText);if(d.ok){btn.textContent=d.following?'Отписаться':'Подписаться';btn.className=btn.className.replace(/btn-primary|btn-outline/g,'').trim();btn.classList.add(d.following?'btn-outline':'btn-primary');showToast(d.following?'Подписались! 👍':'Отписались');}}catch(err){}
  });
});

function toggleEmoji(id){var p=document.getElementById(id);if(p)p.classList.toggle('open');}
function insertEmoji(em,tid){var ta=document.getElementById(tid);if(!ta)return;var s=ta.selectionStart,e2=ta.selectionEnd;ta.value=ta.value.slice(0,s)+em+ta.value.slice(e2);ta.selectionStart=ta.selectionEnd=s+em.length;ta.focus();ta.dispatchEvent(new Event('input'));}
var pollOptionCount=2;
function togglePoll(id){var p=document.getElementById(id);if(p)p.classList.toggle('open');}
function addPollOption(cid){var c=document.getElementById(cid);if(!c)return;pollOptionCount++;if(pollOptionCount>6){showToast('Максимум 6 вариантов');return;}var inp=document.createElement('input');inp.type='text';inp.name='poll_options[]';inp.className='poll-option-input';inp.placeholder='Вариант '+pollOptionCount;c.appendChild(inp);}

document.addEventListener('click',function(e){
  var btn=e.target.closest('.poll-vote');if(!btn||btn.dataset.voted)return;
  var pid=btn.dataset.poll,opt=btn.dataset.opt;
  makeXHR('POST', SITE_URL+'/vote.php', 'poll_id='+encodeURIComponent(pid)+'&opt='+encodeURIComponent(opt), function(xhr){
    if(!xhr)return;
    try{var d=JSON.parse(xhr.responseText);if(d.ok){var cont=btn.closest('.poll-container'),total=d.totals.reduce(function(a,b){return a+b;},0);cont.querySelectorAll('.poll-vote').forEach(function(b2,i){b2.dataset.voted='1';var pct=total>0?Math.round(d.totals[i]/total*100):0;b2.querySelector('.poll-bar').style.width=pct+'%';b2.querySelector('.poll-pct').textContent=pct+'%';if(i===parseInt(opt))b2.classList.add('voted');});showToast('Голос учтён! 🗳️');}}catch(err){}
  });
});

/* ═══════════════════════════════
   COMMENTS
═══════════════════════════════ */
function toggleComments(pid) {
  var box = document.getElementById('cbox-'+pid);
  if (!box) return;
  var open = box.style.display !== 'none';
  box.style.display = open ? 'none' : 'block';
  if (!open) { var inp = box.querySelector('.cmt-input'); if (inp) inp.focus(); }
}

function submitComment(e, pid) {
  e.preventDefault();
  var form = e.target;
  var inp  = form.querySelector('.cmt-input');
  var text = inp.value.trim();
  if (!text) return;
  inp.disabled = true;
  makeXHR('POST', SITE_URL+'/comment.php', 'action=add&post_id='+encodeURIComponent(pid)+'&text='+encodeURIComponent(text), function(xhr){
    inp.disabled = false; inp.focus();
    if (!xhr) { showToast('Ошибка сети'); return; }
    try {
      var d = JSON.parse(xhr.responseText);
      if (d.ok) {
        inp.value = ''; inp.focus();
        var list = document.getElementById('clist-'+pid);
        if (list) list.insertAdjacentHTML('beforeend', d.html);
        var cnt = document.querySelector('.cmt-count[data-post="'+pid+'"]');
        if (cnt) cnt.textContent = d.total;
        showToast('Комментарий добавлен!');
      } else { showToast(d.error || 'Ошибка'); }
    } catch(err) { showToast('Ошибка'); }
  });
}

function deleteCmt(cid, pid) {
  if (!confirm('Удалить комментарий?')) return;
  var el  = document.getElementById('cmt-'+cid);
  makeXHR('POST', SITE_URL+'/comment.php', 'action=delete&comment_id='+encodeURIComponent(cid)+'&post_id='+encodeURIComponent(pid), function(xhr){
    if (!xhr) return;
    try {
      var d = JSON.parse(xhr.responseText);
      if (d.ok) {
        if (el) { el.style.opacity='0'; setTimeout(function(){ el.remove(); },200); }
        var cnt = document.querySelector('.cmt-count[data-post="'+pid+'"]');
        if (cnt) cnt.textContent = d.total;
        showToast('Удалено');
      }
    } catch(err) {}
  });
}
