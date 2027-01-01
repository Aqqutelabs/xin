(() => {
  const root = document.querySelector(".ask-inbox") || document;
  const $ = selector => selector === "#notice" ? document.querySelector(selector) : root.querySelector(selector);
  const dialog = $('dialog');
  let timer;
  function notify(text) {
    if (dialog?.open) {
      $('dialog p').textContent = text;
      return;
    }
    clearTimeout(timer);
    $('#notice').textContent = text;
    $('#notice').hidden = false;
    timer = setTimeout(() => $('#notice').hidden = true, 4000);
  }

  async function post(button, action, fields = {}) {
    const label = button.textContent;
    button.disabled = true;
    if (button.tagName === 'BUTTON') button.textContent = 'Saving…';
    try {
      const response = await fetch(location.pathname, {
        method: 'POST',
        body: new URLSearchParams({action, token: document.body.dataset.token, ...fields})
      });
      const text = await response.text();
      if (response.ok && text === 'OK') return true;
      notify(response.status >= 400 && response.status < 500 ? text : 'Please refresh and try again.');
    } catch {
      notify('Check your connection and try again.');
    } finally {
      button.disabled = false;
      button.textContent = label;
    }
    return false;
  }

  const input = $('textarea');
  if (!input) return;
  function count() {
    $('output').textContent = input.value.length + ' / 240';
  }
  input.oninput = count;
  if ($('#send')) {
    $('#send').onsubmit = async e => {
      e.preventDefault();
      if (await post($('#send button'), 'send', {body: input.value})) {
        $('#send').hidden = true;
        $('#sent').hidden = false;
        input.value = '';
        count();
      }
    };
    $('#again').onclick = () => {
      $('#sent').hidden = true;
      $('#send').hidden = false;
      input.focus();
    };
    return;
  }

  if (document.fonts) {
    document.fonts.load('900 16px "Font Awesome 6 Free"').catch(() => []).then(fonts => {
      if (fonts.length) return;
      document.querySelectorAll('.workspace-sidebar .nav-item').forEach(item => {
        const icon = item.querySelector('i');
        if (icon) icon.dataset.letter = item.title.charAt(0);
      });
      document.body.classList.add('ask-icons-offline');
    });
  }
  const unlock = $('#handle-unlock');
  if (unlock) {
    const date = new Date(unlock.dateTime);
    unlock.textContent = date.toLocaleString();
    // Refresh the controls at expiry without interrupting an answer in progress.
    const refreshHandle = () => {
      if (dialog.open || document.hidden) {
        (dialog.open ? dialog : document).addEventListener(dialog.open ? 'close' : 'visibilitychange', refreshHandle, {once:true});
      } else location.reload();
    };
    const delay = date.getTime() - Date.now();
    if (delay > 0 && delay < 2147480000) setTimeout(refreshHandle, delay + 1500);
  }
  const form = $('#handle-form');
  if (form) {
    const edit = $('#edit-handle');
    const field = $('#ask-handle');
    const save = $('#save-handle');
    const cancel = $('#cancel-handle');
    const status = $('#handle-status');
    let pending, version = 0;
    function feedback(text, available = false) {
      status.textContent = text;
      status.dataset.ok = String(available);
      save.disabled = !available;
    }
    function toggle(show) {
      clearTimeout(pending);
      version++;
      form.hidden = !show;
      edit.setAttribute('aria-expanded', String(show));
      form.reset();
      feedback('Use 3–30 letters, numbers, hyphens or underscores.');
      if (show) field.select();
      else edit.focus();
    }
    edit.onclick = () => toggle(form.hidden);
    cancel.onclick = () => toggle(false);
    async function requestHandle(commit, serial) {
      const handle = field.value.trim().toLowerCase();
      try {
        const response = await fetch(location.pathname, {
          method:'POST',
          body:new URLSearchParams({token:document.body.dataset.token,handle,
            action:commit ? 'change_handle' : 'check_handle'})
        });
        const result = await response.text();
        if (serial !== version) return;
        if (response.ok && result === 'OK') {
          if (commit) location.reload();
          else feedback('@' + handle + ' is available.',true);
        } else feedback(response.status >= 400 && response.status < 500 ? result : 'Refresh and try again.');
      } catch {
        if (serial === version) feedback('Check your connection and try again.');
      } finally {
        if (commit) field.disabled = cancel.disabled = edit.disabled = false;
      }
    }
    field.oninput = () => {
      clearTimeout(pending);
      const serial = ++version;
      field.value = field.value.toLowerCase();
      if (field.value.trim().length < 3) return feedback('Enter at least 3 characters.');
      feedback('Checking availability…');
      pending = setTimeout(() => requestHandle(false,serial),300);
    };
    form.onsubmit = e => {
      e.preventDefault();
      if (save.disabled) return;
      feedback('Saving…');
      field.disabled = cancel.disabled = edit.disabled = true;
      requestHandle(true,++version);
    };
  }

  const link = $('#link');
  $('#copy').onclick = async () => {
    try {
      await navigator.clipboard.writeText(link.href);
      notify('Link copied!');
    } catch {
      prompt('Copy your link', link.href);
    }
  };
  $('#accept').onchange = async ({target}) => {
    if (await post(target,'toggle',{open: Number(target.checked)})) location.reload();
    else target.checked = !target.checked;
  };
  root.querySelectorAll('[data-action]').forEach(button => {
    button.onclick = async () => {
      const action = button.dataset.action;
      if (!confirm(action === 'report' ? 'Report this message and remove it from your inbox?' : 'Permanently delete this message?')) return;
      if (await post(button,action,{id:button.closest('article').dataset.id})) location.reload();
    };
  });

  const canvas = $('canvas');
  const ctx = canvas.getContext('2d');
  const themes = {
    Lilac:['#b3caff','#dbbaff','#ffd0dc'],
    Sorbet:['#ffe5ac','#ffbfc9','#dfbcff'],
    Sky:['#c8f4ef','#a4caff','#d8c7ff'],
    Rose:['#ffcedc','#edd6ff','#ffc79f'],
    Dusk:['#9188ed','#c8b1ff','#f9c7eb']
  };
  let theme, article;
  function block(text, center, height) {
    const words = text.trim().split(/\s+/);
    let lines, size;
    for (size = 74; size >= 20; size -= 2) {
      ctx.font = 'bold '+size+'px system-ui';
      lines = [];
      let line = '';
      for (const word of words) {
        const next = line ? line+' '+word : word;
        if (ctx.measureText(next).width <= 838) {
          line = next;
          continue;
        }
        if (line) lines.push(line);
        line = '';
        for (const ch of word) {
          if (ctx.measureText(line+ch).width > 838) {
            lines.push(line);
            line = '';
          }
          line += ch;
        }
      }
      lines.push(line);
      if (lines.length*size*1.24 <= height) break;
    }
    lines.forEach((line,i) => ctx.fillText(line,540,center+(i-(lines.length-1)/2)*size*1.24,840));
  }
  function draw() {
    const gradient = ctx.createLinearGradient(0,0,1080,1920);
    theme.forEach((color,i) => gradient.addColorStop(i/2,color));
    ctx.fillStyle = gradient;
    ctx.fillRect(0,0,1080,1920);
    const glow = ctx.createRadialGradient(980,500,0,980,500,850);
    glow.addColorStop(0,'#fff9');
    glow.addColorStop(1,'#fff0');
    ctx.fillStyle = glow;
    ctx.fillRect(0,0,1080,1920);
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = '#291c49';
    ctx.font = 'bold 46px system-ui';
    ctx.fillText('✦  Ask',540,245);
    ctx.fillStyle = '#fff';
    ctx.beginPath();
    if (ctx.roundRect) ctx.roundRect(64,350,952,600,72);
    else ctx.rect(64,350,952,600);
    ctx.fill();
    ctx.fillStyle = '#664699';
    ctx.font = 'bold 30px system-ui';
    ctx.fillText('A N O N Y M O U S',540,430);
    ctx.fillStyle = '#291c49';
    block(article.querySelector('h2').textContent,687,420);
    block(input.value || 'Your answer…',1250,480);
    ctx.font = 'bold 40px system-ui';
    ctx.fillText(link.textContent,540,1630,925);
  }
  Object.entries(themes).forEach(([name,colors]) => {
    const swatch = document.createElement('button');
    swatch.setAttribute('aria-label',name);
    swatch.style.background = 'linear-gradient(140deg,'+colors.join(',')+')';
    swatch.onclick = () => {
      theme = colors;
      for (const b of $('#colors').children) b.setAttribute('aria-pressed',String(b === swatch));
      if (article) draw();
    };
    $('#colors').append(swatch);
  });
  $('#colors button').click();
  function refresh() {
    count();
    $('dialog p').textContent = '';
    const saved = input.value && input.value === article.querySelector('p').textContent;
    $('#export').hidden = !saved;
    $('#reply button').hidden = !!saved;
    draw();
  }
  input.oninput = refresh;
  root.querySelectorAll('.edit').forEach(button => {
    button.onclick = () => {
      article = button.closest('article');
      input.value = article.querySelector('p').textContent;
      refresh();
      dialog.showModal();
    };
  });
  $('#close').onclick = () => dialog.close();
  $('#reply').onsubmit = async e => {
    e.preventDefault();
    const body = input.value.trim().replace(/\s+/g,' ');
    const current = article;
    if (await post($('#reply button'),'answer',{body,id:current.dataset.id})) {
      current.querySelector('p').textContent = body;
      current.querySelector('.edit').textContent = 'Edit & share ↗';
      if (article === current) {
        input.value = body;
        refresh();
      }
    }
  };
  function exportCard(share) {
    canvas.toBlob(async blob => {
      if (!blob) return notify('Could not create the image. Please retry.');
      const name = 'xing-ask.png';
      if (share && navigator.share && navigator.canShare && window.File) {
        const data = {files:[new File([blob],name,{type:'image/png'})]};
        try {
          if (navigator.canShare(data)) {
            await navigator.share(data);
            return;
          }
        } catch (error) {
          if (error.name === 'AbortError') return;
        }
      }
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = name;
      a.click();
      setTimeout(() => URL.revokeObjectURL(a.href),60000);
    },'image/png');
  }
  $('#share').onclick = () => exportCard(true);
  $('#download').onclick = () => exportCard(false);
})();