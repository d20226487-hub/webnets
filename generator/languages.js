/* Languages pages of the generator: list, add (translated with Vertex AI), texts of one language. Inlined by index.php;
   uses the helpers index.php shares on window.GEN. */
(function () {
  var G = window.GEN, api = G.api, esc = G.esc, L = G.L, main = G.main, timer = null;
  Object.assign(G.RU, {
    'Add language': 'Добавить язык', 'New language': 'Новый язык', '← Languages': '← Языки', 'built in': 'встроенный', 'added': 'добавлен',
    'The languages sites can be built in. A new language gets every built-in text of the blocks (menus, buttons, table headings, notices), translated with Vertex AI. The text of the pages themselves is written on the job page («Write the text», «Translate»).':
      'Языки, на которых можно собирать сайты. Для нового языка Vertex AI переводит все встроенные тексты блоков: меню, кнопки, заголовки таблиц, уведомления. Тексты самих страниц пишутся на странице задания («Написать тексты», «Перевести»).',
    'Texts': 'Тексты', 'all {0} translated': 'переведены все ({0})', '{0} of {1} translated': 'переведено {0} из {1}', '{0} to check': 'проверить: {0}', '{0} changed in English': 'изменились в английском: {0}',
    'jobs: {0}': 'заданий: {0}', 'not in a market yet': 'пока нет ни в одном рынке', 'Choose…': 'Выберите…', 'Another language…': 'Другой язык…', 'Language code': 'Код языка', 'Name in English': 'Название по-английски', 'Its own name': 'Название на самом языке',
    'Shown in the language switcher of the sites.': 'Показывается в переключателе языков на сайтах.',
    'Style note for the translator (optional)': 'Пожелания к переводу (необязательно)', 'For example: Argentine Spanish, address the reader as «vos».': 'Например: аргентинский испанский, обращение на «vos».',
    'Add it to markets': 'Добавить в рынки', 'The market’s compliance texts are translated too. You can do this later.': 'Тексты о соответствии этого рынка тоже переведутся. Это можно сделать и позже.',
    'Make it the main language of these markets': 'Сделать основным языком этих рынков', 'Add and translate': 'Добавить и перевести', 'Vertex AI is not connected.': 'Vertex AI не подключён.', 'Connect it': 'Подключить',
    'Waiting to start…': 'Ожидает запуска…', 'Choosing the main words…': 'Подбираем основные термины…', 'Translated: {0} of {1} texts': 'Переведено: {0} из {1} текстов', 'Asking again for the texts that failed a check': 'Повторяем тексты, не прошедшие проверку',
    'Second reading: {0} of {1} texts': 'Вычитка: {0} из {1} текстов', 'You can leave this page: the translation goes on.': 'Страницу можно закрыть: перевод продолжится.',
    'Translation failed: {0}': 'Ошибка перевода: {0}', 'Translated {0} texts, {1}.': 'Переведено текстов: {0}, {1}.', '{0} could not be translated: press «Translate the missing texts»': 'не удалось перевести: {0}, нажмите «Перевести недостающие»', 'none left out': 'пропущенных нет',
    'Translate the missing texts ({0})': 'Перевести недостающие ({0})', 'Translate everything again': 'Перевести всё заново', 'Translate again': 'Перевести заново',
    'Translate every text again? Texts you edited by hand and page addresses stay.': 'Перевести все тексты заново? Тексты, исправленные вручную, и адреса страниц останутся.',
    'Delete language': 'Удалить язык', 'Delete {0} and its translations?': 'Удалить язык «{0}» и его переводы?', 'Add to a market': 'Добавить в рынок', 'Translate its compliance texts and add': 'Перевести тексты рынка и добавить',
    'main language': 'основной язык', 'Compliance texts are legal notices: have a native speaker read them in Markets before real sites use them.': 'Тексты о соответствии — юридические уведомления: перед использованием на реальных сайтах пусть их прочитает носитель языка (раздел «Рынки»).',
    'Show': 'Показать', 'All texts': 'Все тексты', 'One word': 'Одно слово', 'To check': 'Проверить', 'Missing': 'Нет перевода', 'Same as English': 'Как в английском', 'Edited by hand': 'Исправлены вручную', 'Changed in English': 'Изменились в английском',
    'Search the texts': 'Поиск по текстам', '{0} texts': 'Текстов: {0}', 'Source': 'Исходный текст', 'Translation': 'Перевод', 'Save changes ({0})': 'Сохранить изменения ({0})', 'Saved. Built sites get the new texts when you rebuild their jobs.': 'Сохранено. Собранные сайты получат новые тексты после пересборки заданий.',
    'edited by hand': 'исправлен вручную', 'the English text has changed since': 'английский текст с тех пор изменился', 'missing': 'нет перевода', 'Style note': 'Пожелания к переводу', 'Main words': 'Основные термины',
    'English is the source of every translation and is not changed here.': 'Английский — источник всех переводов, здесь он не меняется.', 'This language is already there.': 'Этот язык уже есть.', 'New languages': 'Новые языки',
    'Languages written from right to left are not supported yet: the blocks’ layouts are made for left to right.': 'Языки с письмом справа налево пока не поддерживаются: макеты блоков рассчитаны на письмо слева направо.',
    'Use the two- or three-letter language code, e.g. "es".': 'Укажите код языка из двух или трёх букв, например «es».', 'Give the language’s name in English and its own name.': 'Укажите название языка по-английски и на самом языке.',
    'This language is being translated. Wait until it is done.': 'Этот язык сейчас переводится. Дождитесь окончания.', 'Choose a market.': 'Выберите рынок.', 'languages': 'языки',
    'Sent with every request that translates the built-in texts into a language added on the Languages page.': 'Отправляется с каждым запросом на перевод встроенных текстов на язык, добавленный на странице «Языки».',
    'The first request for a new language: the main betting and casino words, so every later request uses the same translations.': 'Первый запрос для нового языка: основные термины ставок и казино, чтобы все следующие запросы переводили их одинаково.',
    'One request per batch of texts; sent once more for the texts that failed a check.': 'Один запрос на группу текстов; тексты, не прошедшие проверку, отправляются ещё раз.',
    'Add a variation': 'Добавить вариант', 'Variation of {0}': 'Вариант языка {0}', 'variation': 'вариант', 'New variation of {0}': 'Новый вариант языка {0}', 'Country': 'Страна', 'Another country…': 'Другая страна…',
    'Two-letter country code': 'Двухбуквенный код страны', 'The same language as one country writes it. The AI adapts the finished {0} texts to the country: form of address, words, spelling. The first language stays as it is.': 'Тот же язык, но так, как на нём пишут в одной стране. ИИ адаптирует готовые тексты ({0}) под страну: обращение, слова, написание. Исходный язык не меняется.',
    'Page language tag': 'Языковой тег страниц', 'Style note for the AI': 'Пожелания для ИИ', 'The AI follows it in the built-in texts and in the texts of the pages. Name the country, the form of address and the main words: have a local speaker check them.': 'ИИ следует им и во встроенных текстах, и в текстах страниц. Укажите страну, обращение и основные слова; пусть их проверит местный носитель языка.',
    'Name in English and its own name are shown in lists and in the language switcher of the sites.': 'Названия показываются в списках и в переключателе языков на сайтах.', 'Add and adapt': 'Добавить и адаптировать', 'Use this code anyway': 'Всё равно использовать этот код',
    'Choose a country, or type its two-letter code.': 'Выберите страну или укажите её двухбуквенный код.', 'Delete its variations first.': 'Сначала удалите варианты этого языка.', 'No such language.': 'Такого языка нет.',
    'After all texts are translated: an editor reads them and corrects what is wrong or unnatural.': 'После перевода всех текстов: редактор читает их и исправляет ошибки и неестественные фразы.', 'Second reading': 'Вычитка'
  });
  var CSS = '<style>.lgt td{vertical-align:top}.lgt textarea{box-sizing:border-box;width:100%;min-width:180px;font:inherit;resize:vertical}.lgt .src{overflow-wrap:anywhere}.lgt small{display:block;color:var(--muted)}.lgt tr.ch td{background:var(--accent-2)}.lgbar{margin:12px 0}.lgbar .bar{height:10px}.lgsave{position:sticky;bottom:0;padding:10px 0;background:var(--bg)}'
    + '@media (max-width:720px){.lgt thead{display:none}.lgt,.lgt tbody,.lgt tr,.lgt td{display:block;width:auto;border:0;padding:4px 0}.lgt tr{padding:10px 0;border-bottom:1px solid var(--line)}}</style>';

  function busy(r) { return r && (r.state === 'queued' || r.state === 'running'); }
  function pct(r) { return r.total ? Math.round(100 * Math.min(1, 0.7 * (r.done || 0) / r.total + 0.3 * (r.read || 0) / r.total)) : 0; }
  function runView(r) {
    if (!r) return '';
    if (r.state === 'error') return '<p class="err">' + L('Translation failed: {0}', esc(L(r.error || ''))) + '</p>';
    if (!busy(r)) return '';
    var p = pct(r), s = r.state === 'queued' ? L('Waiting to start…') : r.step === 'terms' ? L('Choosing the main words…')
      : r.step === 'review' ? L('Second reading: {0} of {1} texts', r.read || 0, r.total) : L('Translated: {0} of {1} texts', r.done || 0, r.total);
    return '<div class="lgbar" role="status"><b>' + s + '</b>' + (r.step === 'retry' ? ' <span class="muted">' + L('Asking again for the texts that failed a check') + '</span>' : '')
      + '<div class="bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + p + '"><i style="width:' + p + '%"></i></div><span class="muted" style="font-size:13px">' + p + '% · ' + L('You can leave this page: the translation goes on.') + '</span></div>';
  }
  function counts(c) {
    return (c.missing ? L('{0} of {1} translated', c.total - c.missing, c.total) : L('all {0} translated', c.total))
      + (c.check ? ' <span class="chip warn">' + L('{0} to check', c.check) + '</span>' : '') + (c.old ? ' <span class="chip warn">' + L('{0} changed in English', c.old) + '</span>' : '');
  }
  function noAi(ok) { return ok ? '' : '<p class="note">' + L('Vertex AI is not connected.') + ' <a href="#/settings/vertex">' + L('Connect it') + '</a></p>'; }
  function here(h) { return location.hash.replace(/^#\/?/, '') === h; }
  function say(id, x) { var e = document.getElementById(id); if (e) { e.hidden = false; e.className = 'err'; e.textContent = L.apply(null, [x.message || String(x)].concat((x.data || {}).args || [])); } }

  function list() {
    api('languages').then(function (d) {
      if (!here('languages')) return;
      main.innerHTML = CSS + '<div class="row"><h2>' + L('Languages') + '</h2><span class="sp"></span><a class="btn primary" href="#/languages/new">' + L('Add language') + '</a></div>'
        + '<p class="muted" style="max-width:820px">' + L('The languages sites can be built in. A new language gets every built-in text of the blocks (menus, buttons, table headings, notices), translated with Vertex AI. The text of the pages themselves is written on the job page («Write the text», «Translate»).') + '</p>' + noAi(d.ai)
        + '<div class="card" style="overflow-x:auto"><table><thead><tr><th>' + L('Language') + '</th><th>' + L('Texts') + '</th><th>' + L('Used by') + '</th></tr></thead><tbody>'
        + d.languages.map(function (l) {
          return '<tr><td' + (l.base !== l.code ? ' style="padding-left:34px"' : '') + '><a href="#/languages/' + l.code + '"><b>' + esc(l.native) + '</b></a> <span class="muted">' + esc(L(l.name)) + ' (' + l.code + ')</span> <span class="chip' + (l.added ? ' ok' : '') + '">' + L(l.base !== l.code ? 'variation' : l.added ? 'added' : 'built in') + '</span>' + (l.tag_problem || l.usage.tags.length ? ' <span class="chip warn" title="' + esc((l.tag_problem ? [l.tag_problem] : l.usage.tags).map(G.tagMsg).join(' ')) + '">⚠ ' + L('Language tag not recognized') + '</span>' : '') + '</td>'
            + '<td style="min-width:240px">' + (busy(l.run) ? runView(l.run) : counts(l.counts) + runView(l.run)) + '</td>'
            + '<td>' + (l.usage.markets.length ? l.usage.markets.map(function (m) { return '<a href="#/markets/' + m + '">' + m.toUpperCase() + '</a>'; }).join(', ') : '<span class="muted">' + L('not in a market yet') + '</span>') + (l.usage.jobs.length ? ' · ' + L('jobs: {0}', l.usage.jobs.length) : '') + '</td></tr>';
        }).join('') + '</tbody></table></div>';
      if (d.languages.some(function (l) { return busy(l.run); })) timer = setTimeout(list, 2500);
    }).catch(G.fail);
  }

  function mkChecks(ms, code) {
    return ms.map(function (m) { var on = (m.locales || []).indexOf(code) >= 0; return on ? '' : '<label class="inl" style="display:inline-flex;gap:6px;margin:0 14px 6px 0"><input type="checkbox" class="lg-mk" value="' + m.id + '"> ' + esc(L(m.name)) + ' (' + m.id.toUpperCase() + ')</label>'; }).join('');
  }
  function picked() { return [].map.call(document.querySelectorAll('.lg-mk:checked'), function (x) { return x.value; }); }

  function add() {
    api('languages').then(function (d) {
      if (!here('languages/new')) return;
      main.innerHTML = '<p><a href="#/languages">' + L('← Languages') + '</a></p><h2>' + L('New language') + '</h2>' + noAi(d.ai)
        + '<form class="card" id="lgnew" style="max-width:680px">'
        + '<div class="field"><label class="lbl" for="lg-pick">' + L('Language') + '</label><select id="lg-pick" required><option value="">' + L('Choose…') + '</option>'
        + Object.keys(d.offer).map(function (c) { return '<option value="' + c + '">' + esc(d.offer[c][1] + ' — ' + d.offer[c][0]) + ' (' + c + ')</option>'; }).join('') + '<option value="*">' + L('Another language…') + '</option></select></div>'
        + '<div id="lg-own" hidden><div class="field"><label class="lbl" for="lg-code">' + L('Language code') + '</label><input type="text" id="lg-code" maxlength="3" style="width:110px"></div>'
        + '<div class="field"><label class="lbl" for="lg-name">' + L('Name in English') + '</label><input type="text" id="lg-name"></div></div>'
        + '<div class="field"><label class="lbl" for="lg-native">' + L('Its own name') + '</label><input type="text" id="lg-native" required><span class="muted">' + L('Shown in the language switcher of the sites.') + '</span></div>'
        + '<div class="field"><label class="lbl" for="lg-note">' + L('Style note for the translator (optional)') + '</label><textarea id="lg-note" rows="2"></textarea><span class="muted">' + L('For example: Argentine Spanish, address the reader as «vos».') + '</span></div>'
        + '<div class="field"><span class="lbl">' + L('Add it to markets') + '</span><div>' + mkChecks(d.markets, '') + '</div><label class="inl" style="display:inline-flex;gap:6px"><input type="checkbox" id="lg-main"> ' + L('Make it the main language of these markets') + '</label><span class="muted">' + L('The market’s compliance texts are translated too. You can do this later.') + '</span></div>'
        + '<div class="row"><button class="primary"' + (d.ai ? '' : ' disabled') + '>' + L('Add and translate') + '</button></div><div id="lg-tag"></div><p class="err" id="lg-err" hidden></p></form>';
      var pick = document.getElementById('lg-pick'), own = document.getElementById('lg-own'), code = document.getElementById('lg-code'), name = document.getElementById('lg-name'), native = document.getElementById('lg-native');
      pick.onchange = function () { var o = d.offer[pick.value]; own.hidden = pick.value !== '*'; code.value = o ? pick.value : ''; name.value = o ? o[0] : ''; native.value = o ? o[1] : ''; };
      var last = '';
      var check = function () { // the code is checked while it is typed; an unrecognized one needs a tick
        var c = code.value.trim().toLowerCase();
        if (c === last) return;
        last = c;
        if (c.length < 2) { document.getElementById('lg-tag').innerHTML = ''; return; }
        api('languages/check?tag=' + encodeURIComponent(c)).then(function (r) {
          var box = document.getElementById('lg-tag');
          if (box && c === last) box.innerHTML = r.problem ? G.tagWarn([r.problem], true) + '<label class="inl" style="display:inline-flex;gap:6px"><input type="checkbox" id="lg-any"> ' + L('Use this code anyway') + '</label>' : '';
        }).catch(function () {});
      };
      code.oninput = check;
      pick.addEventListener('change', check);
      document.getElementById('lgnew').onsubmit = function (e) {
        e.preventDefault();
        var b = this.querySelector('button.primary'), any = document.getElementById('lg-any'); b.disabled = true;
        api('languages', { anyway: !!(any && any.checked), code: code.value, name: name.value, native: native.value, note: document.getElementById('lg-note').value, markets: picked(), main: document.getElementById('lg-main').checked })
          .then(function (r) { location.hash = '#/languages/' + r.code; }).catch(function (x) { b.disabled = false; say('lg-err', x); });
      };
    }).catch(G.fail);
  }

  function variant(base) {
    Promise.all([api('languages/' + base), api('languages')]).then(function (all) {
      var d = all[0], v = d.variants;
      if (!here('languages/' + base + '/variant')) return;
      main.innerHTML = '<p><a href="#/languages/' + base + '">← ' + esc(d.native) + '</a></p><h2>' + L('New variation of {0}', esc(d.native)) + '</h2>' + noAi(d.ai)
        + '<p class="muted" style="max-width:680px">' + L('The same language as one country writes it. The AI adapts the finished {0} texts to the country: form of address, words, spelling. The first language stays as it is.', esc(d.native)) + '</p>'
        + '<form class="card" id="lgnew" style="max-width:680px">'
        + '<div class="field"><label class="lbl" for="lv-pick">' + L('Country') + '</label><select id="lv-pick" required><option value="">' + L('Choose…') + '</option>'
        + Object.keys(v).map(function (c) { return '<option value="' + c + '">' + esc(v[c][1] === v[c][0] ? v[c][0] : v[c][1] + ' — ' + v[c][0]) + '</option>'; }).join('') + '<option value="*">' + L('Another country…') + '</option></select></div>'
        + '<div class="field" id="lv-own" hidden><label class="lbl" for="lv-region">' + L('Two-letter country code') + '</label><input type="text" id="lv-region" maxlength="2" style="width:90px"></div>'
        + '<p class="muted" id="lv-tagp" hidden>' + L('Page language tag') + ': <b id="lv-tag"></b></p><div id="lg-tag"></div>'
        + '<div class="field"><label class="lbl" for="lg-name">' + L('Name in English') + '</label><input type="text" id="lg-name" required></div>'
        + '<div class="field"><label class="lbl" for="lg-native">' + L('Its own name') + '</label><input type="text" id="lg-native" required><span class="muted">' + L('Name in English and its own name are shown in lists and in the language switcher of the sites.') + '</span></div>'
        + '<div class="field"><label class="lbl" for="lg-note">' + L('Style note for the AI') + '</label><textarea id="lg-note" rows="4" required></textarea><span class="muted">' + L('The AI follows it in the built-in texts and in the texts of the pages. Name the country, the form of address and the main words: have a local speaker check them.') + '</span></div>'
        + '<div class="field"><span class="lbl">' + L('Add it to markets') + '</span><div>' + mkChecks(d.markets, '') + '</div><label class="inl" style="display:inline-flex;gap:6px"><input type="checkbox" id="lg-main"> ' + L('Make it the main language of these markets') + '</label><span class="muted">' + L('The market’s compliance texts are translated too. You can do this later.') + '</span></div>'
        + '<div class="row"><button class="primary"' + (d.ai ? '' : ' disabled') + '>' + L('Add and adapt') + '</button></div><p class="err" id="lg-err" hidden></p></form>';
      var $ = function (i) { return document.getElementById(i); };
      var tag = function () {
        var r = $('lv-region').value.trim().toUpperCase(), t = base + '-' + r;
        $('lv-tagp').hidden = r.length < 2; $('lv-tag').textContent = t; $('lg-tag').innerHTML = '';
        if (r.length === 2) api('languages/check?tag=' + encodeURIComponent(t)).then(function (x) { if ($('lv-tag') && $('lv-tag').textContent === t) $('lg-tag').innerHTML = x.problem ? G.tagWarn([x.problem], true) : ''; }).catch(function () {});
      };
      $('lv-pick').onchange = function () {
        var o = v[this.value];
        $('lv-own').hidden = this.value !== '*';
        $('lv-region').value = o ? this.value : '';
        $('lg-name').value = d.name + (o ? ' (' + o[0] + ')' : ''); $('lg-native').value = d.native + (o ? ' (' + o[1] + ')' : ''); $('lg-note').value = o ? o[2] : '';
        tag();
      };
      $('lv-region').oninput = tag;
      $('lgnew').onsubmit = function (e) {
        e.preventDefault();
        var b = this.querySelector('button.primary'); b.disabled = true;
        api('languages', { base: base, region: $('lv-region').value, name: $('lg-name').value, native: $('lg-native').value, note: $('lg-note').value, markets: picked(), main: $('lg-main').checked })
          .then(function (r) { location.hash = '#/languages/' + r.code; }).catch(function (x) { b.disabled = false; say('lg-err', x); });
      };
    }).catch(G.fail);
  }

  function one(code) {
    api('languages/' + code).then(function (d) {
      if (!here('languages/' + code)) return;
      var edits = {}, filter = 'all', q = '', b = busy(d.run), en = code === 'en';
      var tests = { all: function () { return true; }, word: function (t) { return !/\s/.test(t.en.trim()); }, check: function (t) { return t.state === 'check'; }, missing: function (t) { return t.state === 'missing'; },
        same: function (t) { return t.t && t.t.trim() === t.en.trim(); }, user: function (t) { return t.by === 'user'; }, old: function (t) { return t.state === 'old'; } };
      var names = { all: 'All texts', word: 'One word', check: 'To check', missing: 'Missing', same: 'Same as English', user: 'Edited by hand', old: 'Changed in English' };
      var r = d.run, todo = d.counts.missing + d.texts.filter(function (t) { return t.state === 'old' && t.by !== 'user'; }).length, gl = Object.keys(d.glossary || {}), free = mkChecks(d.markets, code);
      main.innerHTML = CSS + '<p><a href="#/languages">' + L('← Languages') + '</a></p><div class="row"><h2>' + esc(d.native) + ' <span class="muted">' + esc(L(d.name)) + ' (' + code + ')</span></h2>' + (d.base !== code ? '<a class="chip" href="#/languages/' + d.base + '">' + L('Variation of {0}', esc(d.base_native)) + '</a>' : '') + '<span class="sp"></span>'
        + (d.base === code && !b ? '<a class="btn" href="#/languages/' + code + '/variant">' + L('Add a variation') + '</a> ' : '')
        + (en || b ? '' : (todo ? '<button class="primary" id="lg-miss">' + L('Translate the missing texts ({0})', todo) + '</button>' : '') + (d.added ? ' <button id="lg-all">' + L('Translate everything again') + '</button> <button id="lg-del">' + L('Delete language') + '</button>' : '')) + '</div>'
        + G.tagWarn(d.usage.tags.length ? d.usage.tags : d.tag_problem ? [d.tag_problem] : [], !d.usage.tags.length)
        + '<p id="lg-cnt">' + counts(d.counts) + '</p><div id="lg-run">' + runView(r) + '</div>'
        + (r && r.state === 'done' ? '<p class="muted">' + L('Translated {0} texts, {1}.', r.total - (r.failed || 0), r.failed ? L('{0} could not be translated: press «Translate the missing texts»', r.failed) : L('none left out')) + '</p>' + (r.warnings || []).map(function (w) { return '<p class="note">' + esc(w) + '</p>'; }).join('')
          + ((r.markets || []).length ? '<p class="note">' + L('Compliance texts are legal notices: have a native speaker read them in Markets before real sites use them.') + ' ' + r.markets.map(function (m) { return '<a href="#/markets/' + m + '">' + m.toUpperCase() + '</a>'; }).join(', ') + '</p>' : '') : '')
        + '<p class="err" id="lg-err" hidden></p><p class="ok" id="lg-ok" hidden></p>' + noAi(d.ai)
        + (en ? '<p class="muted">' + L('English is the source of every translation and is not changed here.') + '</p>' : '')
        + (!en && !b && free ? '<details class="card" style="margin:12px 0"><summary><b>' + L('Add to a market') + '</b></summary><div style="margin-top:10px">' + free + '</div><label class="inl" style="display:inline-flex;gap:6px;margin:6px 0 12px"><input type="checkbox" id="lg-main"> ' + L('Make it the main language of these markets') + '</label><div><button id="lg-addmk">' + L('Translate its compliance texts and add') + '</button></div></details>' : '')
        + (d.added ? '<details class="card" style="margin:12px 0"><summary><b>' + L('Style note') + '</b>' + (gl.length ? ' · ' + L('Main words') : '') + '</summary><textarea id="lg-note" rows="2" style="width:100%;margin-top:10px"' + (b ? ' disabled' : '') + '>' + esc(d.note) + '</textarea>' + (gl.length ? '<p class="muted">' + gl.map(function (k) { return esc(k) + ' — <b>' + esc(d.glossary[k]) + '</b>'; }).join(' · ') + '</p>' : '') + '</details>' : '')
        + '<div class="row" style="margin-top:14px"><label>' + L('Show') + ' <select id="lg-f">' + Object.keys(names).map(function (k) { return '<option value="' + k + '">' + L(names[k]) + ' (' + d.texts.filter(tests[k]).length + ')</option>'; }).join('') + '</select></label>'
        + '<input type="search" id="lg-q" placeholder="' + L('Search the texts') + '" aria-label="' + L('Search the texts') + '"><span class="muted" id="lg-n"></span></div><div class="card" style="margin-top:10px"><table class="lgt"><thead><tr><th style="width:42%">' + L('Source') + '</th><th>' + L('Translation') + '</th></tr></thead><tbody id="lg-t"></tbody></table></div>'
        + (en || b ? '' : '<div class="lgsave"><button class="primary" id="lg-save" disabled>' + L('Save changes ({0})', 0) + '</button></div>');
      var $ = function (i) { return document.getElementById(i); };
      var dirty = function () { var n = Object.keys(edits).length + ($('lg-note') && $('lg-note').value !== d.note ? 1 : 0), s = $('lg-save'); if (s) { s.disabled = !n; s.textContent = L('Save changes ({0})', n); } };
      var draw = function () {
        var rows = d.texts.filter(function (t) { return tests[filter](t) && (!q || (t.en + ' ' + t.ru + ' ' + t.t + ' ' + t.id).toLowerCase().indexOf(q) >= 0); });
        $('lg-n').textContent = L('{0} texts', rows.length);
        $('lg-t').innerHTML = rows.map(function (t) {
          var v = edits[t.id] !== undefined ? edits[t.id] : t.t, note = [t.flag ? '<span class="chip warn">' + L('To check') + '</span> ' + esc(t.flag) : '', t.state === 'old' ? '<span class="chip warn">' + L('the English text has changed since') + '</span>' : '', t.state === 'missing' ? '<span class="chip bad">' + L('missing') + '</span>' : '', t.by === 'user' ? '<span class="chip">' + L('edited by hand') + '</span>' : ''].filter(Boolean).join(' ');
          return '<tr data-id="' + esc(t.id) + '"' + (edits[t.id] !== undefined ? ' class="ch"' : '') + '><td class="src">' + esc(t.en) + (t.ru && G.lang() === 'ru' ? '<small>' + esc(t.ru) + '</small>' : '') + '<small>' + esc(t.where) + '</small></td><td>'
            + (en || b ? esc(t.t) : '<textarea rows="' + Math.min(6, Math.max(1, Math.ceil(Math.max(v.length, 1) / 55))) + '" aria-label="' + esc(t.en) + '">' + esc(v) + '</textarea>') + (note ? '<small>' + note + '</small>' : '') + (en || b || !d.ai || !d.added && t.by !== 'ai' && t.state !== 'missing' ? '' : '<button type="button" class="lg-re" style="padding:3px 9px;font-size:12px;margin-top:4px">' + L('Translate again') + '</button>') + '</td></tr>';
        }).join('');
      };
      draw();
      $('lg-f').onchange = function () { filter = this.value; draw(); };
      $('lg-q').oninput = function () { q = this.value.trim().toLowerCase(); draw(); };
      if ($('lg-note')) $('lg-note').oninput = dirty;
      $('lg-t').oninput = function (e) {
        var tr = e.target.closest('tr'), id = tr.dataset.id, t = d.texts.filter(function (x) { return x.id === id; })[0];
        if (e.target.value === t.t) delete edits[id]; else edits[id] = e.target.value;
        tr.className = edits[id] !== undefined ? 'ch' : '';
        dirty();
      };
      var start = function (body) { api('languages/' + code + '/run', body).then(function () { one(code); }).catch(function (x) { say('lg-err', x); }); };
      $('lg-t').onclick = function (e) { if (e.target.classList.contains('lg-re')) { if (Object.keys(edits).length) return $('lg-save').focus(); start({ mode: 'ids', ids: [e.target.closest('tr').dataset.id] }); } };
      if ($('lg-miss')) $('lg-miss').onclick = function () { start({ mode: 'missing' }); };
      if ($('lg-all')) $('lg-all').onclick = function () { if (confirm(L('Translate every text again? Texts you edited by hand and page addresses stay.'))) start({ mode: 'all' }); };
      if ($('lg-addmk')) $('lg-addmk').onclick = function () { start({ mode: 'none', markets: picked(), main: $('lg-main').checked }); };
      if ($('lg-del')) $('lg-del').onclick = function () { if (confirm(L('Delete {0} and its translations?', d.native))) api('languages/' + code, null, 'DELETE').then(function () { location.hash = '#/languages'; }).catch(function (x) { say('lg-err', x); }); };
      if ($('lg-save')) $('lg-save').onclick = function () {
        this.disabled = true;
        var body = { texts: edits };
        if ($('lg-note')) body.note = $('lg-note').value;
        api('languages/' + code, body, 'PUT').then(function () { one(code); setTimeout(function () { var o = $('lg-ok'); if (o) { o.hidden = false; o.textContent = L('Saved. Built sites get the new texts when you rebuild their jobs.'); } }, 400); }).catch(function (x) { dirty(); say('lg-err', x); });
      };
      if (b) (function tick() {
        timer = setTimeout(function () {
          api('languages/' + code + '/state').then(function (s) {
            if (!here('languages/' + code)) return;
            if (!busy(s.run)) return one(code);
            $('lg-run').innerHTML = runView(s.run);
            $('lg-cnt').innerHTML = counts(s.counts);
            tick();
          }).catch(function () { if (here('languages/' + code)) tick(); });
        }, 1500);
      })();
    }).catch(G.fail);
  }

  G.languages = function (h) { clearTimeout(timer); if (!h[1]) return list(); if (h[1] === 'new') return add(); if (h[2] === 'variant') return variant(h[1]); one(h[1]); };
})();
