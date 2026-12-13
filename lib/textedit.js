/* Text pencils on a generated site's preview (the network generator only; the download cuts this out, generator/export.php):
   a pencil on each block with texts of its own opens a panel with those texts, saved through the generator's API
   (PUT sites/<id>/texts, generator/texts.php) — the same edits as the site's «Texts in blocks» page. Main language only. */
(function () {
  if (window.top !== window || window.name === 'sx-phone' || /[?&]sxm=1/.test(location.search)) return;
  var m = /\/generated\/([^\/]+)\/(.*)$/.exec(location.pathname);
  var dd = document.getElementById('sx-devdata');
  if (!m || !dd) return;
  var SITE = decodeURIComponent(m[1]), FILE = m[2] || 'index.html', API = '/generator/api/sites/' + encodeURIComponent(SITE) + '/texts', ASSIST = '/generator/api/sites/' + encodeURIComponent(SITE) + '/assist';
  var D = JSON.parse(dd.textContent);
  var RU = false;
  try { RU = localStorage.getItem('gen-lang') === 'ru'; } catch (e) {}
  var W = RU ? {
    edit: 'Изменить тексты блока', title: 'Тексты блока', shared: 'Этот блок на всех страницах: изменения появятся везде.', tpl: 'Шаблон: один текст для всех таких страниц ({item} — бренд или статья).',
    brands: 'Тексты брендов', labels: 'Надписи блока', offer: 'Бонус', offerT: 'название', offerE: 'кто может получить', menu: 'Пункт меню', data: 'Бонусы, факты, отзывы и другие данные в этом блоке берутся из данных брендов и задания — их меняют там, а не здесь.', labelsNote: 'Надписи общие для сайта: меняются везде, где встречаются. {name} и похожее подставляется само — оставьте как есть.', label: 'Надпись', save: 'Сохранить и обновить', saveN: 'Сохранить ({0}) и обновить', saving: 'Сохраняем…', building: 'Сайт обновляется…', close: 'Закрыть', reset: 'Вернуть',
    edited: 'изменён', none: 'Изменений нет.', all: 'Все тексты сайта', main: 'Открыть редактор главного текста', toggle: 'Карандаши', ai: 'ИИ Помощник', aiBlock: 'ИИ Помощник для этого блока', aiSite: 'ИИ Помощник: тексты всего сайта', ask: 'Спросить', aiWait: 'Думаю…', apply: 'Применить', applied: 'Применено', applyAll: 'Применить всё', aiNone: 'Изменений не предложено.', every: 'На всех страницах', pages: 'Страницы', here: '— вы здесь', allPages: 'Все страницы', tplPages: '(шаблон для многих страниц)', brandTexts: 'Тексты брендов (оценки, плюсы и минусы)', pagesNote: 'ИИ правит тексты отмеченных страниц и надписи сайта; по умолчанию — страницу, на которой вы. Меньше страниц — быстрее и дешевле.', mem: 'Чат хранится в этом браузере: он остаётся после сохранения и перезагрузки страницы, и ИИ помнит разговор. «Очистить чат» начинает заново.', clear: 'Очистить чат', h2s: 'Заголовки разделов — они же пункты содержания', h2: 'Пункт', siteLabels: 'Надписи сайта', skipped: 'Не принято (сломало бы страницу): ',
    aiPh: 'Что изменить в текстах блока? Например: «короче и живее» или «добавь про быстрый вывод»', aiPhSite: 'Что изменить на сайте? Например: «сделай все кнопки короче» или «тон дружелюбнее на главной»', aiNote: 'ИИ предлагает — вы решаете. «Применить» ставит текст в поле выше; сохраните кнопкой внизу.', aiSiteNote: 'ИИ знает проект и видит тексты отмеченных страниц. «Применить» добавляет изменение к сохранению; сохраните кнопкой внизу — сайт обновится.', fail: 'Не удалось: ', busy: 'Задание ещё собирается. Измените тексты, когда сборка закончится.',
    K: { title: 'Заголовок', subtitle: 'Подзаголовок', eyebrow: 'Надзаголовок', text: 'Текст', intro: 'Вступление', note: 'Примечание', q: 'Вопрос', a: 'Ответ', label: 'Надпись', cta: 'Кнопка', button: 'Кнопка',
      secondary: 'Вторая кнопка', description: 'Описание', summary: 'Кратко', verdict: 'Вывод', pros: 'Плюс', cons: 'Минус', scores: 'Причина оценки', items: 'Пункт', rows: 'Строка', tabs: 'Вкладка',
      tiles: 'Плитка', name: 'Название', site_name: 'Название сайта (везде: логотип, подвал, заголовки страниц)', body: 'Текст', caption: 'Подпись', alt: 'Описание картинки', html: 'Текст' }
  } : {
    edit: 'Edit this block’s texts', title: 'Block texts', shared: 'This block is on every page: the change shows everywhere.', tpl: 'Template: one text for all such pages ({item} is the brand or article).',
    brands: 'Brand texts', labels: 'Block labels', offer: 'Offer', offerT: 'title', offerE: 'who can claim', menu: 'Menu item', data: 'Bonuses, facts, reviews and other data in this block come from the brands’ data and the job: change them there, not here.', labelsNote: 'Labels are shared by the whole site: the change shows wherever they appear. {name} and the like are filled in by themselves: keep them.', label: 'Label', save: 'Save and update', saveN: 'Save ({0}) and update', saving: 'Saving…', building: 'Updating the site…', close: 'Close', reset: 'Reset',
    edited: 'edited', none: 'No changes.', all: 'All the site’s texts', main: 'Open the main text editor', toggle: 'Pencils', ai: 'AI assistant', aiBlock: 'AI assistant for this block', aiSite: 'AI assistant: the whole site’s texts', ask: 'Ask', aiWait: 'Thinking…', apply: 'Apply', applied: 'Applied', applyAll: 'Apply all', aiNone: 'No changes suggested.', every: 'Every page', pages: 'Pages', here: '— you are here', allPages: 'All pages', tplPages: '(template for many pages)', brandTexts: 'Brand texts (ratings, pros and cons)', pagesNote: 'The AI edits the ticked pages’ texts and the site labels; by default, the page you are on. Fewer pages are faster and cheaper.', mem: 'The chat is kept in this browser: it stays after saving and reloading, and the AI remembers the conversation. «Clear chat» starts over.', clear: 'Clear chat', h2s: 'Section headings (also the contents list)', h2: 'Item', siteLabels: 'Site labels', skipped: 'Not taken (would break the page): ',
    aiPh: 'What should change in this block’s texts? For example: “shorter and livelier”', aiPhSite: 'What should change on the site? For example: “make all buttons shorter”', aiNote: 'The AI suggests, you decide. «Apply» puts the text in its field above; save with the button below.', aiSiteNote: 'The AI knows the project and sees the ticked pages’ texts. «Apply» adds a change to the save; save with the button below and the site updates.', fail: 'Failed: ', busy: 'The job is still building. Edit the texts when it is done.',
    K: { title: 'Heading', subtitle: 'Subheading', eyebrow: 'Small heading', text: 'Text', intro: 'Intro', note: 'Note', q: 'Question', a: 'Answer', label: 'Label', cta: 'Button', button: 'Button',
      secondary: 'Second button', description: 'Description', summary: 'Summary', verdict: 'Verdict', pros: 'Pros', cons: 'Cons', scores: 'Score reason', items: 'Item', rows: 'Row', tabs: 'Tab',
      tiles: 'Tile', name: 'Name', site_name: 'Site name (everywhere: logo, footer, page titles)', body: 'Text', caption: 'Caption', alt: 'Picture description', html: 'Text' }
  };
  var DATA = { 'promo-list': 1, 'promo-terms': 1, 'facts-table': 1, 'app-info': 1, 'trust-bar': 1, 'review-list': 1, 'editor-box': 1, 'topic-scores': 1, 'rating-summary': 1, 'payments': 1, 'offer-hero': 1, 'bonus-card': 1, 'toplist': 1, 'compare-table': 1, 'game-grid': 1 };
  var BRAND_ALL = { toplist: 1, 'compare-table': 1 }, BRAND_ONE = { 'brand-header': 1, 'pros-cons': 1, 'score-box': 1, 'rating-summary': 1 };
  var page = (D.pages || []).filter(function (p) { return p.f === FILE; })[0];
  var PID = (page && page.i) || 'home';
  var F = null, FP = {}, LANGS = [], CH = {}, open = null, shown = true;

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function label(f) {
    if (/^@promo\./.test(f.key || '')) return W.offer + ' · ' + (/\.title$/.test(f.key) ? W.offerT : W.offerE);
    if (/^@nav\./.test(f.key || '')) return W.menu + ': «' + f.original + '»';
    if (f.group === 'strings') return W.label + ': «' + (f.original.length > 40 ? f.original.slice(0, 40) + '…' : f.original) + '»';
    var out = [];
    f.field.forEach(function (k) {
      if (/^\d+$/.test(String(k))) { if (out.length) out[out.length - 1] += ' ' + (+k + 1); else out.push('#' + (+k + 1)); }
      else out.push(W.K[k] || String(k));
    });
    return out.join(' · ') || W.K.text;
  }
  function pageGroup() { // this page's group, or the template its pages are made from (review-<brand> → review)
    var g = 'page:' + PID;
    if (F.some(function (f) { return f.group === g; })) return { g: g, brand: null, tpl: false };
    var t = F.filter(function (f) { return f.template && PID.indexOf(f.group.slice(5) + '-') === 0; })[0];
    return t ? { g: t.group, brand: PID.slice(t.group.length - 4), tpl: true } : { g: g, brand: null, tpl: false };
  }
  function fieldsOf(it) { // [{title, fields, note}] for a block
    var pg = pageGroup(), s = it.s, out = [];
    var own = F.filter(function (f) { return (f.group === pg.g || f.group === 'shared') && (f.section === s || (f.section === 'cta_label' && (s === 'header' || s === 'sticky-cta')) || (f.section === 'site' && (s === 'header' || s === 'footer'))); });
    var keys = it.t || {}, seen = it.el ? (it.el.textContent + ' ' + [].map.call(it.el.querySelectorAll('input[placeholder],textarea[placeholder]'), function (x) { return x.getAttribute('placeholder'); }).join(' ')).replace(/\s+/g, ' ') : ''; // the block's text, not screen-reader labels (aria-label); textContent: innerText is empty while the age gate hides the page
    if (s === 'header') { var side = document.querySelector('aside'); if (side) seen += ' ' + side.textContent.replace(/\s+/g, ' '); } // the sidebar's menu goes with the header
    var shows = function (f) { // the label is in the block on this page (the block may only look it up); edited ones always
      if (f.edited) return true;
      var parts = f.original.split(/\{\w+\}/).map(function (x) { return x.trim(); }).filter(Boolean).sort(function (a, b) { return b.length - a.length; });
      return !parts.length || seen.indexOf(parts[0].replace(/\s+/g, ' ')) >= 0;
    };
    var labels = F.filter(function (f) { return f.group === 'strings' && keys[f.key] && shows(f); });
    var at = function (f) { var p = f.original.split(/\{\w+\}/).map(function (x) { return x.trim(); }).filter(Boolean)[0] || ''; var i = p ? seen.indexOf(p.replace(/\s+/g, ' ')) : -1; return i < 0 ? 1e9 : i; };
    labels.sort(function (a, b) { return at(a) - at(b); }); // in the block's reading order
    if (own.length) out.push({ fields: own, note: own[0].group === 'shared' ? W.shared : pg.tpl ? W.tpl : '' });
    var brands = BRAND_ONE[it.b] && pg.brand ? ['brand:' + pg.brand] : BRAND_ALL[it.b] || (BRAND_ONE[it.b] && !pg.brand) ? F.reduce(function (a, f) { if (f.group.indexOf('brand:') === 0 && a.indexOf(f.group) < 0) a.push(f.group); return a; }, []) : [];
    brands.forEach(function (g) {
      var fs = F.filter(function (f) { return f.group === g; });
      if (fs.length) out.push({ title: W.brands + ': ' + fs[0].group_label, fields: fs, fold: brands.length > 1 });
    });
    if (labels.length) out.push({ title: W.labels, fields: labels, note: W.labelsNote, fold: out.length > 0 && labels.length > 4 });
    return out;
  }

  var host = document.createElement('div');
  host.id = 'sx-textedit';
  host.style.cssText = 'position:fixed;inset:0 auto auto 0;width:0;height:0;z-index:2147483500';
  var sh = host.attachShadow({ mode: 'open' });
  sh.innerHTML = '<style>'
    + ':host{all:initial}*{box-sizing:border-box;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}'
    + '.pen{position:fixed;width:34px;height:34px;border-radius:50%;border:2px solid #fff;background:#4F46E5;color:#fff;display:grid;place-items:center;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.35);padding:0;transition:transform .12s}'
    + '.pen:hover,.pen:focus-visible{transform:scale(1.12);outline:none;background:#4338CA}.pen svg{width:16px;height:16px}'
    + '.hl{position:fixed;border:2px dashed #4F46E5;border-radius:6px;pointer-events:none;display:none}'
    + '.tg{position:fixed;right:20px;bottom:20px;padding:10px 16px;border-radius:999px;border:0;background:#111827;color:#fff;font-size:14px;cursor:pointer;box-shadow:0 6px 20px rgba(0,0,0,.35)}'
    + '.tg[aria-pressed=false]{opacity:.7}'
    + '.pn{position:fixed;top:0;right:0;bottom:0;width:min(460px,100vw);background:#fff;color:#111827;box-shadow:-10px 0 40px rgba(0,0,0,.3);display:flex;flex-direction:column;font-size:14px}'
    + '.hd{display:flex;align-items:center;gap:10px;padding:14px 16px;border-bottom:1px solid #E5E7EB}.hd b{flex:1;font-size:16px}.hd small{color:#6B7280;font-weight:400}'
    + '.bd{flex:1;overflow:auto;padding:14px 16px;display:grid;gap:12px;align-content:start}'
    + '.ft{padding:12px 16px;border-top:1px solid #E5E7EB;display:flex;gap:10px;align-items:center;flex-wrap:wrap}'
    + 'label{display:flex;gap:8px;align-items:center;font-weight:600;font-size:13px;margin-bottom:4px}label span.sp{flex:1}'
    + 'textarea{width:100%;font:14px/1.45 system-ui,sans-serif;padding:8px 10px;border:1px solid #D1D5DB;border-radius:8px;resize:vertical;color:#111827;background:#fff}'
    + 'textarea:focus{outline:2px solid #4F46E5;border-color:transparent}'
    + 'button.b{padding:8px 14px;border-radius:8px;border:1px solid #D1D5DB;background:#fff;color:#111827;cursor:pointer;font-size:14px}'
    + 'button.p{background:#4F46E5;border-color:#4F46E5;color:#fff}button.b:disabled{opacity:.5;cursor:default}'
    + 'button.r{padding:2px 8px;font-size:12px;border-radius:6px;border:1px solid #D1D5DB;background:#fff;cursor:pointer;font-weight:400}'
    + '.chip{font-size:11px;font-weight:600;padding:1px 7px;border-radius:999px;background:#FEF3C7;color:#92400E}'
    + '.note{color:#6B7280;font-size:13px;margin:0}.err{color:#B91C1C;margin:0}a{color:#4F46E5}'
    + 'details{border:1px solid #E5E7EB;border-radius:8px;padding:8px 10px}summary{cursor:pointer;font-weight:600}details>div{display:grid;gap:12px;margin-top:10px}'
    + 'h4{margin:4px 0 0;font-size:14px}'
    + '.ai{border:1px solid #C7D2FE;background:#EEF2FF;border-radius:10px;padding:10px 12px;display:grid;gap:8px}.ai h4{margin:0;color:#3730A3;flex:1}.ah{display:flex;gap:8px;align-items:center}.mem{font-size:12px}'
    + '.log{display:grid;gap:8px}.msg{padding:8px 10px;border-radius:8px;background:#fff;white-space:pre-wrap;word-wrap:break-word}.msg.u{background:#4F46E5;color:#fff;justify-self:end;max-width:90%}.msg.w{color:#6B7280;font-style:italic}.msg.e{color:#B91C1C}'
    + '.sug{border-top:1px solid #E5E7EB;padding-top:6px;margin-top:6px;display:grid;gap:4px}.sug .wh{font-size:12px;font-weight:600;color:#4B5563}.sug .old{color:#9CA3AF;text-decoration:line-through;font-size:13px}.sug .new{color:#065F46}'
    + '.row{display:grid;gap:8px}.row textarea{min-height:96px;max-height:300px;font-size:15px;resize:none;overflow-y:auto}.row .ask{justify-self:end}'
    + '.pgs{border:1px solid #E5E7EB;border-radius:10px;padding:8px 12px 4px;margin:0 0 12px;display:flex;flex-wrap:wrap;gap:4px 14px}.pgs legend{font-weight:600;padding:0 4px}.pgs label{display:flex;gap:6px;align-items:center;font-weight:400;margin:0;font-size:14px}.pgs label i{color:#6B7280;font-style:normal}.pgs .all{font-weight:600}.pgs .note{flex-basis:100%;margin:4px 0}'
    + '.h2s{display:grid;gap:6px;margin-top:8px;padding:8px 10px;background:#F9FAFB;border-radius:8px}label.h2l{display:grid;grid-template-columns:72px 1fr;font-weight:500;margin:0}'
    + '.h2s input{font:14px system-ui,sans-serif;padding:6px 8px;border:1px solid #D1D5DB;border-radius:6px;width:100%}'
    + '.aib{position:fixed;left:20px;bottom:232px;display:inline-flex;align-items:center;gap:10px;padding:13px 20px 13px 14px;border:2px solid rgba(255,255,255,.7);border-radius:999px;background:linear-gradient(135deg,#312E81 0%,#7C3AED 100%);color:#fff;font:800 15px/1 system-ui,-apple-system,"Segoe UI",sans-serif;box-shadow:0 10px 30px rgba(49,46,129,.45),0 2px 6px rgba(0,0,0,.25);cursor:pointer}'
    + '.aib .ic{display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:#FDE68A;color:#312E81;font-size:16px}.aib:hover{transform:translateY(-2px) scale(1.03)}'
    + '</style><div class="hl"></div><div id="pens"></div>';
  var pens = sh.getElementById('pens'), hl = sh.querySelector('.hl');
  var PEN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>';
  var items = [];

  function place() {
    items.forEach(function (it) {
      var r = it.el.getBoundingClientRect(), vis = shown && !open && r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < innerHeight;
      it.pen.style.display = vis ? '' : 'none';
      if (!vis) return;
      it.pen.style.top = Math.max(8, Math.min(innerHeight - 42, r.top + 10)) + 'px';
      it.pen.style.left = Math.max(8, Math.min(innerWidth - 42, r.right - 46)) + 'px';
    });
  }
  var queued = false;
  function later() { if (!queued) { queued = true; requestAnimationFrame(function () { queued = false; place(); }); } }

  function panel(it) {
    var groups = it.s === 'main-text' ? [] : fieldsOf(it);
    CH = {};
    var n = 0, idx = [];
    var fld = function (f) {
      var i = idx.push(f) - 1, rows = Math.min(10, Math.max(1, Math.ceil(f.text.length / 50) + (f.text.match(/\n/g) || []).length));
      return '<div class="f" data-i="' + i + '"><label for="x' + i + '">' + esc(label(f)) + '<span class="chip"' + (f.edited ? '' : ' hidden') + '>' + W.edited + '</span><span class="sp"></span>'
        + '<button type="button" class="r"' + (f.edited ? '' : ' hidden') + '>' + W.reset + '</button></label><textarea id="x' + i + '" rows="' + rows + '">' + esc(f.text) + '</textarea>'
        + (heads(f.text).length ? '<div class="h2s"><p class="note">' + esc(W.h2s) + '</p>' + heads(f.text).map(function (h, k) { return '<label class="h2l">' + W.h2 + ' ' + (k + 1) + '<input type="text" data-k="' + k + '" value="' + esc(h) + '"></label>'; }).join('') + '</div>' : '')
        + '</div>';
    };
    var name = (D.blocks[it.b] && D.blocks[it.b].s) || it.b;
    var body = it.s === 'main-text'
      ? '<p><a href="/generator/#/t/' + encodeURIComponent(SITE) + '/' + encodeURIComponent(PID) + '" target="_blank" rel="noopener">' + W.main + ' ↗</a></p>'
      : groups.map(function (g) {
        var inner = (g.note ? '<p class="note">' + esc(g.note) + '</p>' : '') + g.fields.map(fld).join('');
        return g.title ? (g.fold ? '<details><summary>' + esc(g.title) + '</summary><div>' + inner + '</div></details>' : '<h4>' + esc(g.title) + '</h4>' + inner) : inner;
      }).join('');
    open = document.createElement('div');
    open.className = 'pn';
    open.setAttribute('role', 'dialog');
    open.innerHTML = '<div class="hd"><b>' + W.title + ' <small>' + esc(name) + '</small></b><button type="button" class="b" id="cl">' + W.close + '</button></div>'
      + '<div class="bd">' + (DATA[it.b] ? '<p class="note">' + esc(W.data) + '</p>' : '') + body + (idx.length ? chatBox(W.aiBlock, W.aiNote, W.aiPh) : '') + '</div>'
      + '<div class="ft">' + (it.s === 'main-text' ? '' : '<button type="button" class="b p" id="sv" disabled>' + W.save + '</button>')
      + '<a href="/generator/#/x/' + encodeURIComponent(SITE) + '" target="_blank" rel="noopener">' + W.all + ' ↗</a><p class="err" id="er" hidden></p></div>';
    sh.appendChild(open);
    place();
    var r = it.el.getBoundingClientRect();
    hl.style.cssText = 'display:block;top:' + r.top + 'px;left:' + r.left + 'px;width:' + r.width + 'px;height:' + r.height + 'px';
    var sv = sh.getElementById('sv'), er = sh.getElementById('er');
    var count = function () { var k = Object.keys(CH).length; sv.disabled = !k; sv.textContent = k ? W.saveN.replace('{0}', k) : W.save; };
    [].forEach.call(open.querySelectorAll('.f'), function (box) {
      var f = idx[+box.dataset.i], ta = box.querySelector('textarea'), chip = box.querySelector('.chip'), rb = box.querySelector('.r');
      ta.oninput = function () {
        var v = ta.value;
        if (v === f.text) delete CH[f.path]; else CH[f.path] = v.trim() === '' || v === f.original ? null : v;
        if (CH[f.path] === null && !f.edited) delete CH[f.path];
        var ed = CH.hasOwnProperty(f.path) ? CH[f.path] !== null : f.edited;
        chip.hidden = rb.hidden = !ed;
        count();
      };
      rb.onclick = function () { ta.value = f.original; ta.oninput(); };
      var hs = box.querySelectorAll('.h2s input');
      if (hs.length) { // a heading edited on its own: the same heading in the text (and so in its contents list)
        var typed = ta.oninput;
        [].forEach.call(hs, function (inp) {
          inp.oninput = function () {
            var k = +inp.dataset.k, n = -1;
            ta.value = ta.value.replace(/(<h2\b[^>]*>)([^<]*)(<\/h2>)/gi, function (all, a, t, b) { n++; return n === k ? a + esc(inp.value).replace(/&quot;/g, '"') + b : all; });
            typed();
          };
        });
        ta.oninput = function () { // the text edited: the heading fields follow it
          typed();
          var h = heads(ta.value);
          [].forEach.call(hs, function (inp) { if (inp !== sh.activeElement && h[+inp.dataset.k] != null) inp.value = h[+inp.dataset.k]; });
        };
      }
    });
    sh.getElementById('cl').onclick = close;
    if (sv) sv.onclick = function () { save(sv, er, count); };
    var aiBox = open.querySelector('.ai');
    if (aiBox) chat(aiBox, idx.map(function (f) { return f.path; }), function (path, text) { // a suggestion goes into its field; saved with the others
      var i = -1;
      idx.forEach(function (f, k) { if (f.path === path) i = k; });
      var ta = i < 0 ? null : open.querySelector('#x' + i);
      if (ta) { ta.value = text; ta.oninput(); }
    }, 'b:' + PID + ':' + it.s + ':' + it.b);
    var first = open.querySelector('textarea');
    if (first) first.focus();
  }
  function save(sv, er, count) {
    sv.disabled = true; er.hidden = true; sv.textContent = W.saving;
    fetch(API, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ fields: CH }) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || r.status); return j; }); })
      .then(function () { sv.textContent = W.building; wait(0); })
      .catch(function (x) { count(); er.textContent = W.fail + (x.message === 'The job is still building. Edit the texts when it is done.' ? W.busy : x.message); er.hidden = false; });
  }
  function heads(html) { // the H2 headings of an HTML text (only plain ones: a heading with tags inside is edited in the text)
    var out = [], re = /<h2\b[^>]*>([^<]*)<\/h2>/gi, m;
    while ((m = re.exec(html))) out.push(m[1].replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&nbsp;/g, '\u00a0'));
    return out;
  }
  function chatBox(title, note, ph) {
    return '<div class="ai"><div class="ah"><h4>✦ ' + esc(title) + '</h4><button type="button" class="r clr" hidden>' + W.clear + '</button></div><p class="note">' + esc(note) + '</p><p class="note mem">↺ ' + esc(W.mem) + '</p><div class="log"></div>'
      + '<div class="row"><textarea rows="4" class="q" placeholder="' + esc(ph) + '"></textarea><button type="button" class="b p ask">' + W.ask + '</button></div></div>';
  }
  function scopes() { // the site panel's choices: each page (a template's pages as one), the brands' texts; this page ticked
    var pg = pageGroup(), seen = {}, out = [], brands = [];
    F.forEach(function (f) {
      if (f.group.indexOf('brand:') === 0) { if (!seen[f.group]) { seen[f.group] = 1; brands.push(f.group); } return; }
      if (f.group.indexOf('page:') !== 0 || seen[f.group]) return;
      seen[f.group] = 1;
      out.push({ label: (f.group_label || f.group.slice(5)) + (f.template ? ' ' + W.tplPages : ''), groups: [f.group], here: f.group === pg.g });
    });
    if (brands.length) out.push({ label: W.brandTexts, groups: brands, here: pg.tpl && !!pg.brand });
    if (!out.some(function (o) { return o.here; }) && out.length) out[0].here = true;
    return out;
  }
  function where(f) { // the site-wide list: which page or part a text is on
    var g = f.group.indexOf('page:') === 0 || f.group.indexOf('brand:') === 0 ? (f.group_label || f.group.slice(f.group.indexOf(':') + 1)) : f.group === 'strings' ? W.siteLabels : W.every;
    return g + (f.section && f.section !== 'site' ? ' · ' + f.section : '') + ' · ' + label(f);
  }
  /** The assistant chat in a box: paths = the block's texts, or a function giving the request's {paths, scope, page} (the site panel's pages); apply(path, text) takes a suggestion.
      The chat is kept in this browser per site and block (localStorage «sx-ai:<site>:<key>»), so it survives saves and reloads. */
  function chat(box, paths, apply, key) {
    var log = box.querySelector('.log'), q = box.querySelector('.q'), go = box.querySelector('.ask'), K = 'sx-ai:' + SITE + ':' + key, saved = [];
    try { saved = JSON.parse(localStorage.getItem(K) || '[]') || []; } catch (e) { saved = []; }
    var keep = function () { try { saved = saved.slice(-40); if (saved.length) localStorage.setItem(K, JSON.stringify(saved)); else localStorage.removeItem(K); } catch (e) {} };
    var add = function (cls, html) { var d = document.createElement('div'); d.className = 'msg ' + cls; d.innerHTML = html; log.appendChild(d); d.scrollIntoView({ block: 'nearest' }); return d; };
    var show = function (m) { // one saved message: the user's, or the assistant's reply with its suggestions
      if (m.role === 'user') { add('u', esc(m.text)); return; }
      var d = add('a', esc(m.text || ((m.changes || []).length ? '' : W.aiNone))), btns = [];
      (m.changes || []).forEach(function (c) {
        var f = FP[c.path];
        if (!f) return;
        var s = document.createElement('div');
        s.className = 'sug';
        s.innerHTML = '<div class="wh">' + esc(typeof paths === 'function' ? where(f) : label(f)) + '</div><div class="old">' + esc(c.old != null ? c.old : f.text) + '</div><div class="new">' + esc(c.text) + '</div>'
          + '<div><button type="button" class="r">' + W.apply + '</button></div>';
        var b = s.querySelector('button'), done = function () { b.textContent = '✓ ' + W.applied; b.disabled = true; };
        b.onclick = function () { apply(c.path, c.text); c.done = true; keep(); done(); };
        if (c.done && f.text === c.text) done(); // applied and saved since
        btns.push(b);
        d.appendChild(s);
      });
      if (btns.filter(function (b) { return !b.disabled; }).length > 1) {
        var all = document.createElement('div');
        all.innerHTML = '<button type="button" class="b">' + W.applyAll + '</button>';
        all.firstChild.onclick = function () { btns.forEach(function (b) { if (!b.disabled) b.onclick(); }); all.firstChild.disabled = true; };
        d.appendChild(all);
      }
      if (m.skipped && m.skipped.length) add('w', esc(W.skipped + m.skipped.map(function (x) { return FP[x.path] ? label(FP[x.path]) : x.path; }).join(', ')));
    };
    saved.forEach(show);
    var clr = box.querySelector('.clr');
    clr.hidden = !saved.length;
    clr.onclick = function () { saved = []; keep(); log.innerHTML = ''; clr.hidden = true; q.focus(); };
    var send = function () {
      var t = q.value.trim();
      if (!t || go.disabled) return;
      add('u', esc(t)); q.value = ''; go.disabled = true;
      var w = add('w', esc(W.aiWait));
      var hist = saved.map(function (m) { return { role: m.role, text: m.text }; });
      fetch(ASSIST, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(typeof paths === 'function' ? Object.assign({ message: t, history: hist }, paths()) : { message: t, history: hist, paths: paths }) })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || r.status); return j; }); })
        .then(function (j) {
          w.remove();
          saved.push({ role: 'user', text: t });
          var m = { role: 'assistant', text: j.reply || '', changes: j.changes.map(function (c) { return { path: c.path, text: c.text, old: FP[c.path] ? FP[c.path].text : null }; }), skipped: j.skipped || [] };
          saved.push(m);
          keep();
          clr.hidden = false;
          show(m);
        })
        .catch(function (x) { w.remove(); add('e', esc(W.fail + x.message)); })
        .then(function () { go.disabled = false; q.focus(); });
    };
    go.onclick = send;
    q.onkeydown = function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } };
    var grow = function () { q.style.height = 'auto'; q.style.height = Math.min(q.scrollHeight + 2, 300) + 'px'; }; // grows with the message, up to about 12 lines
    q.addEventListener('input', grow);
    go.addEventListener('click', function () { setTimeout(grow, 0); });
  }
  function sitePanel() { // «AI assistant»: the whole site's texts
    if (open) close();
    if (open) return;
    CH = {};
    open = document.createElement('div');
    open.className = 'pn';
    open.setAttribute('role', 'dialog');
    open.innerHTML = '<div class="hd"><b>✦ ' + esc(W.ai) + '</b><button type="button" class="b" id="cl">' + W.close + '</button></div>'
      + '<div class="bd"><fieldset class="pgs"><legend>' + esc(W.pages) + '</legend>' + scopes().map(function (o, k) {
        return '<label><input type="checkbox" data-k="' + k + '"' + (o.here ? ' checked' : '') + '> ' + esc(o.label) + (o.here ? ' <i>' + esc(W.here) + '</i>' : '') + '</label>';
      }).join('') + '<label class="all"><input type="checkbox" data-k="all"> ' + esc(W.allPages) + '</label><p class="note">' + esc(W.pagesNote) + '</p></fieldset>'
      + chatBox(W.aiSite, W.aiSiteNote, W.aiPhSite) + '</div>'
      + '<div class="ft"><button type="button" class="b p" id="sv" disabled>' + W.save + '</button>'
      + '<a href="/generator/#/x/' + encodeURIComponent(SITE) + '" target="_blank" rel="noopener">' + W.all + ' ↗</a><p class="err" id="er" hidden></p></div>';
    sh.appendChild(open);
    place();
    var sv = sh.getElementById('sv'), er = sh.getElementById('er');
    var count = function () { var k = Object.keys(CH).length; sv.disabled = !k; sv.textContent = k ? W.saveN.replace('{0}', k) : W.save; };
    sh.getElementById('cl').onclick = close;
    sv.onclick = function () { save(sv, er, count); };
    var SC = scopes(), boxes = open.querySelectorAll('.pgs input'), allBox = open.querySelector('.pgs input[data-k="all"]');
    [].forEach.call(boxes, function (b) {
      b.onchange = function () {
        if (b === allBox) [].forEach.call(boxes, function (x) { if (x !== allBox) x.checked = b.checked; });
        else allBox.checked = [].every.call(boxes, function (x) { return x === allBox || x.checked; });
        if (![].some.call(boxes, function (x) { return x.checked; })) { b.checked = true; } // at least one
      };
    });
    var scope = function () { // the texts the request is about: the ticked pages' (and the labels shared by every page), or all of them
      var on = SC.filter(function (o, k) { return open.querySelector('.pgs input[data-k="' + k + '"]').checked; });
      var here = SC.filter(function (o) { return o.here; })[0];
      if (allBox.checked || on.length === SC.length) return { paths: [], scope: 'the whole site', page: here ? here.label : '' };
      var gs = {}; on.forEach(function (o) { o.groups.forEach(function (g) { gs[g] = 1; }); });
      return { paths: F.filter(function (f) { return gs[f.group] || f.group === 'shared' || f.group === 'strings'; }).map(function (f) { return f.path; }),
        scope: on.map(function (o) { return o.label; }).join(', ') + ' + ' + W.siteLabels, page: here ? here.label : '' };
    };
    chat(open.querySelector('.ai'), scope, function (path, text) {
      var f = FP[path];
      if (text === f.text) delete CH[path]; else CH[path] = text === f.original ? null : text;
      count();
    }, 'site');
    open.querySelector('.q').focus();
  }
  function wait(n) { // the site is rebuilt in the background: reload once it is built again
    setTimeout(function () {
      fetch(API, { cache: 'no-store' }).then(function (r) { if (r.ok) { CH = {}; location.reload(); } else if (n < 60) wait(n + 1); }).catch(function () { if (n < 60) wait(n + 1); });
    }, 2500);
  }
  function close() {
    if (Object.keys(CH).length && !confirm(RU ? 'Закрыть без сохранения?' : 'Close without saving?')) return;
    CH = {};
    if (open) open.remove();
    open = null;
    hl.style.display = 'none';
    place();
  }
  addEventListener('keydown', function (e) { if (e.key === 'Escape' && open) close(); });
  addEventListener('beforeunload', function (e) { if (Object.keys(CH).length) { e.preventDefault(); e.returnValue = ''; } });

  fetch(API, { cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
    if (!d) return;
    F = d.fields; LANGS = d.langs || [];
    F.forEach(function (f) { FP[f.path] = f; });
    if (LANGS.length > 1 && LANGS.slice(1).some(function (l) { return FILE.indexOf(l + '/') === 0; })) return; // language versions: the texts are translated
    [].forEach.call(document.querySelectorAll('[data-sxdev]'), function (el) {
      var it = D.items[+el.getAttribute('data-sxdev')];
      if (!it || it.n !== 0 || !it.s) return;
      it = { b: it.b, s: it.s, t: it.t, el: el };
      if (it.s !== 'main-text' && !fieldsOf(it).length) return;
      it.pen = document.createElement('button');
      it.pen.type = 'button';
      it.pen.className = 'pen';
      it.pen.title = W.edit;
      it.pen.setAttribute('aria-label', W.edit);
      it.pen.innerHTML = PEN;
      it.pen.onclick = function () { if (open) close(); if (!open) panel(it); };
      it.pen.onmouseenter = function () { if (open) return; var r = el.getBoundingClientRect(); hl.style.cssText = 'display:block;top:' + r.top + 'px;left:' + r.left + 'px;width:' + r.width + 'px;height:' + r.height + 'px'; };
      it.pen.onmouseleave = function () { if (!open) hl.style.display = 'none'; };
      pens.appendChild(it.pen);
      items.push(it);
    });
    if (!items.length) return;
    var tg = document.createElement('button');
    tg.type = 'button'; tg.className = 'tg'; tg.setAttribute('aria-pressed', 'true'); tg.textContent = '✎ ' + W.toggle;
    tg.onclick = function () { shown = !shown; tg.setAttribute('aria-pressed', String(shown)); place(); };
    sh.appendChild(tg);
    var ab = document.createElement('button'); // «AI assistant», above «Developer skeleton»
    ab.type = 'button'; ab.className = 'aib'; ab.innerHTML = '<span class="ic">✦</span>' + esc(W.ai);
    ab.onclick = sitePanel;
    sh.appendChild(ab);
    document.body.appendChild(host);
    document.addEventListener('scroll', later, { passive: true, capture: true }); // any scrolling box (some layouts scroll the body, not the window)
    addEventListener('resize', later);
    if (window.ResizeObserver) new ResizeObserver(later).observe(document.body);
    place();
  });
})();
