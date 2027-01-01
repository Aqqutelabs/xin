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
      if (await post($('#send button'), 'send', {body: input.value, recipient: $('#send').dataset.recipient})) {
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
  if (unlock) unlock.textContent = new Date(unlock.dateTime).toLocaleString();
  const form = $('#handle-form');
  if (form) {
    const edit = $('#edit-handle'), field = $('#xing-handle');
    const save = $('#save-handle'), cancel = $('#cancel-handle');
    const status = $('#handle-status');
    let timeout, revision = 0;
    function feedback(text, available = false) {
      status.textContent = text;
      status.dataset.ok = String(available);
      save.disabled = !available;
    }
    function toggle(show) {
      revision++;
      clearTimeout(timeout);
      form.reset();
      form.hidden = !show;
      edit.setAttribute('aria-expanded', String(show));
      feedback('');
      if (show) { field.focus(); field.select(); }
      else edit.focus();
    }
    edit.onclick = () => toggle(form.hidden);
    cancel.onclick = () => toggle(false);
    form.onkeydown = event => {
      if (event.key === 'Escape' && !cancel.disabled) toggle(false);
    };
    field.oninput = () => {
      clearTimeout(timeout);
      const serial = ++revision;
      field.value = field.value.toLowerCase();
      const slug = field.value;
      if (slug === field.defaultValue) return feedback('This is your current handle.');
      if (!/^[a-z0-9][a-z0-9_-]{1,62}[a-z0-9]$/.test(slug))
        return feedback('Use 3?64 letters, numbers, hyphens or underscores. Start and end with a letter or number.');
      feedback('Checking availability?');
      timeout = setTimeout(async () => {
        try {
          const response = await fetch('check_slug_post.php', {method:'POST', body:new URLSearchParams({slug})});
          const data = await response.json();
          if (serial !== revision) return;
          if (data.available && data.slug === slug) feedback('@' + slug + ' is available.', true);
          else if (data.error === 'rate_limited') feedback('Too many checks. Try again in a minute.');
          else feedback(data.error || 'That handle is unavailable.');
        } catch {
          if (serial === revision) feedback('Could not check availability. Try again.');
        }
      }, 450);
    };
    form.onsubmit = async event => {
      event.preventDefault();
      if (save.disabled) return;
      feedback('Saving?');
      field.readOnly = cancel.disabled = edit.disabled = true;
      try {
        const response = await fetch(form.action, {method:'POST',body:new FormData(form)});
        const data = await response.json();
        if (data.ok) return location.reload();
        feedback(['auth','csrf','forbidden'].includes(data.error) ? 'Refresh the page and sign in again.' :
          data.error === 'db' ? 'Could not save. Refresh and try again.' : data.error);
      } catch {
        feedback('Check your connection and refresh to confirm your handle.');
      }
      field.readOnly = cancel.disabled = edit.disabled = false;
    };
  }
  const link = $('#link');
  if (link) $('#copy').onclick = async () => {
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
    if (link) ctx.fillText(link.textContent,540,1630,925);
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