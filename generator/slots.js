/* Slot library page of the generator (#/slots), and the job form's slot settings (G.slotsBox): the popular slots in brands/slots/ with their thumbnails, searchable,
   by provider. Inlined by index.php; uses the helpers index.php shares on window.GEN (api, esc, L, fail, main, RU). */
(function () {
  var G = window.GEN, api = G.api, esc = G.esc, L = G.L, main = G.main;
  Object.assign(G.RU, {
    'Slots': 'Слоты', 'Slot library': 'Библиотека слотов',
    'Source: {0}, its default ranking, collected {1}. The thumbnails are the providers’ game art: placeholders until licensed art replaces them.':
      'Источник: {0}, его рейтинг по умолчанию, собрано {1}. Картинки — арт провайдеров: это заглушки, пока их не заменит лицензированный арт.',
    'Search by title': 'Поиск по названию', 'All providers': 'Все провайдеры', '{0} slots': 'слотов: {0}', '{0} shown': 'показано: {0}',
    'in the default places sites draw from': 'в местах, из которых сайты берут слоты по умолчанию', 'The library is empty.': 'Библиотека пуста.', 'Show more': 'Показать ещё',
    'Popular slots with their thumbnails. Casino sites show them in the game strip (the branded landing, the satellite’s home and casino pages): how many and which is set in each job, by default 8 drawn from places 1–{0}, a different set on every site. Rebuild a job to show them on its sites.':
      'Популярные слоты с картинками. Казино-сайты показывают их в ленте игр (брендовый лендинг, главная и страница казино сателлита): сколько и какие — задаётся в каждом задании, по умолчанию 8 из мест 1–{0}, на каждом сайте свой набор. Чтобы они появились на сайтах задания, пересоберите его.',
    'Slots in the game strip': 'Слоты в ленте игр', 'for every branded landing and satellite of this job': 'для всех брендовых лендингов и сателлитов этого задания',
    'Slots per site': 'Слотов на сайте', 'Random from the library’s places': 'Случайные из мест библиотеки', 'to': 'до', 'The slots I pick': 'Слоты, которые я выберу',
    'Search the library by title or provider': 'Поиск в библиотеке по названию или провайдеру', 'Picked: {0}': 'Выбрано: {0}', 'Clear': 'Очистить', 'Remove': 'Убрать',
    'Loading the library…': 'Загружаю библиотеку…', 'No slots found.': 'Слоты не найдены.',
    'Each site shows {0} slots: 2 per row on phones, {1} per row on wider screens (in a stacked grid). Each site draws its own set and order from places {2}–{3} of the library ({4} slots).':
      'Каждый сайт показывает слотов: {0} — по 2 в ряд на телефоне и по {1} на широком экране (в сетке). Каждый сайт берёт свой набор в своём порядке из мест {2}–{3} библиотеки (слотов: {4}).',
    'Each site shows {0} slots: 2 per row on phones, {1} per row on wider screens (in a stacked grid). {2} picked: each site shows them in the order you picked them; with more picked than it shows, each site draws its own set.':
      'Каждый сайт показывает слотов: {0} — по 2 в ряд на телефоне и по {1} на широком экране (в сетке). Выбрано: {2}. Сайт показывает их в порядке выбора; если выбрано больше, каждый сайт берёт свой набор.',
    'Slots per site: an even number up to 48 that fills every row of the grid (2 per row on phones, 3 to 6 on wider screens), such as 8, 12, 16, 20, 24, 30, 36, 40 or 48.':
      'Слотов на сайте: чётное число до 48, которое заполняет каждый ряд сетки (2 в ряд на телефоне, от 3 до 6 на широком экране), например 8, 12, 16, 20, 24, 30, 36, 40 или 48.',
    'Slot places: from 1 to the size of the library, the first number not above the second.': 'Места слотов: от 1 до размера библиотеки, первое число не больше второго.',
    'The places hold fewer slots than each site shows: widen them or show fewer slots.': 'В этих местах меньше слотов, чем показывает каждый сайт: расширьте места или показывайте меньше слотов.',
    'Pick at least as many slots as each site shows, or show fewer.': 'Выберите не меньше слотов, чем показывает каждый сайт, или показывайте меньше.',
    'Counts such as 14, 22 or 26 are left out: they would leave the last row of the grid half empty.': 'Числа вроде 14, 22 или 26 не предлагаются: последний ряд сетки остался бы полупустым.',
    'Show the slots': 'Как показывать слоты', 'Like the bonuses and reviews on the same site (the «Rows of cards» setting)': 'Так же, как бонусы и отзывы на этом сайте (настройка «Ряды карточек»)', 'A grid on every site': 'Сеткой на всех сайтах',
    'A slider on every site': 'Слайдером на всех сайтах', 'Both: a slider on some sites, a grid on others': 'Оба: на одних сайтах слайдер, на других сетка'
  });

  // tiles per row of the stacked grid on wide screens; 0: a row would stay half empty (the server's gen_slots_cols)
  function cols(n) { if (n === 2) return 2; for (var c = 6; c >= 3; c--) if (n % 2 === 0 && n % c === 0) return c; return 0; }
  var COUNTS = []; for (var n = 2; n <= 48; n += 2) if (cols(n)) COUNTS.push(n);
  var LIB = null; // the library, loaded once for the job form
  function thumb(g) { return '/generator/api/slots/img/' + esc(g.image.replace(/^img\//, '')); }

  /* The job form's «Slots in the game strip» box (spec "slots", checked again by generator/slots.php gen_slots_input):
     how many each site shows, and from where: random from places of the library, or the slots picked here. */
  G.slotsBox = function (box) {
    var set = { count: 8, mode: 'range', from: 1, to: 150, picks: [], layout: 'rows' };
    var LAYOUTS = [['rows', 'Like the bonuses and reviews on the same site (the «Rows of cards» setting)'], ['stack', 'A grid on every site'], ['swipe', 'A slider on every site'], ['both', 'Both: a slider on some sites, a grid on others']];
    box.innerHTML = '<span class="lbl">' + L('Slots in the game strip') + ' <span class="muted tset-for">' + L('for every branded landing and satellite of this job') + '</span></span>'
      + '<div class="row jrrow"><label class="inl">' + L('Slots per site') + ' <select id="jslcount">' + COUNTS.map(function (n) { return '<option value="' + n + '"' + (n === set.count ? ' selected' : '') + '>' + n + '</option>'; }).join('') + '</select></label>'
      + '<label class="inl">' + L('Show the slots') + ' <select id="jsllayout">' + LAYOUTS.map(function (x) { return '<option value="' + x[0] + '">' + esc(L(x[1])) + '</option>'; }).join('') + '</select></label></div>'
      + '<div class="row jrrow"><label class="inl"><input type="radio" name="jslmode" value="range" checked> ' + L('Random from the library’s places') + '</label> <input type="number" id="jslfrom" min="1" value="1"> ' + L('to') + ' <input type="number" id="jslto" min="1" value="150"></div>'
      + '<div class="row jrrow"><label class="inl"><input type="radio" name="jslmode" value="pick"> ' + L('The slots I pick') + '</label></div>'
      + '<div id="jslpick" hidden><div class="row"><input type="search" id="jslq" placeholder="' + esc(L('Search the library by title or provider')) + '" style="flex:1;min-width:200px"></div>'
      + '<div id="jslres" class="slres"></div><div class="row" style="margin-top:8px"><b id="jsln"></b><span class="sp"></span><button type="button" id="jslclear">' + L('Clear') + '</button></div><div id="jslsel" class="slsel"></div></div>'
      + '<p class="muted" id="jslmsg" style="margin:4px 0 0;font-size:13px"></p>'
      + '<span class="muted" style="font-size:13px">' + L('Counts such as 14, 22 or 26 are left out: they would leave the last row of the grid half empty.') + '</span>';
    var $ = function (id) { return document.getElementById(id); };
    function read() {
      set.count = +$('jslcount').value;
      set.mode = box.querySelector('[name=jslmode]:checked').value;
      set.from = +$('jslfrom').value || 0;
      set.to = +$('jslto').value || 0;
      set.layout = $('jsllayout').value;
    }
    function bySlug() { var m = {}; (LIB || []).forEach(function (g) { m[g.slug] = g; }); return m; }
    function drawPicked() {
      var m = bySlug();
      $('jsln').textContent = L('Picked: {0}', set.picks.length);
      $('jslsel').innerHTML = set.picks.map(function (s) {
        var g = m[s];
        return '<span class="slchip">' + (g ? '<img src="' + thumb(g) + '" alt="" width="48" height="33">' : '') + '<span>' + esc(g ? g.title : s) + '</span><button type="button" data-rm="' + esc(s) + '" aria-label="' + esc(L('Remove')) + '">×</button></span>';
      }).join('');
    }
    function drawResults() {
      if (!LIB) { $('jslres').innerHTML = '<p class="muted">' + L('Loading the library…') + '</p>'; return; }
      var q = $('jslq').value.trim().toLowerCase();
      var list = LIB.filter(function (g) { return !q || g.title.toLowerCase().indexOf(q) >= 0 || g.provider.toLowerCase().indexOf(q) >= 0; }).slice(0, 30);
      $('jslres').innerHTML = list.length ? list.map(function (g) {
        var on = set.picks.indexOf(g.slug) >= 0;
        return '<button type="button" class="slopt' + (on ? ' on' : '') + '" data-slug="' + esc(g.slug) + '" aria-pressed="' + on + '"><img src="' + thumb(g) + '" alt="" loading="lazy" width="96" height="67"><span><b>' + esc(g.title) + '</b><span class="muted">#' + g.rank + ' · ' + esc(g.provider) + '</span></span></button>';
      }).join('') : '<p class="muted">' + L('No slots found.') + '</p>';
    }
    function check() {
      read();
      var msg = $('jslmsg'), max = LIB ? LIB.length : 1000, err = null;
      $('jslpick').hidden = set.mode !== 'pick';
      if (cols(set.count) === 0 || set.count > 48) err = 'Slots per site: an even number up to 48 that fills every row of the grid (2 per row on phones, 3 to 6 on wider screens), such as 8, 12, 16, 20, 24, 30, 36, 40 or 48.';
      else if (set.mode === 'range' && (set.from < 1 || set.to > max || set.from > set.to)) err = 'Slot places: from 1 to the size of the library, the first number not above the second.';
      else if (set.mode === 'range' && set.to - set.from + 1 < set.count) err = 'The places hold fewer slots than each site shows: widen them or show fewer slots.';
      else if (set.mode === 'pick' && set.picks.length < set.count) err = 'Pick at least as many slots as each site shows, or show fewer.';
      msg.className = err ? 'err' : 'muted';
      msg.textContent = err ? L(err) : set.mode === 'range'
        ? L('Each site shows {0} slots: 2 per row on phones, {1} per row on wider screens (in a stacked grid). Each site draws its own set and order from places {2}–{3} of the library ({4} slots).', set.count, cols(set.count), set.from, set.to, set.to - set.from + 1)
        : L('Each site shows {0} slots: 2 per row on phones, {1} per row on wider screens (in a stacked grid). {2} picked: each site shows them in the order you picked them; with more picked than it shows, each site draws its own set.', set.count, cols(set.count), set.picks.length);
      return !err;
    }
    $('jslcount').onchange = check;
    $('jslfrom').oninput = check;
    $('jslto').oninput = check;
    [].forEach.call(box.querySelectorAll('[name=jslmode]'), function (r) { r.onchange = function () { check(); drawResults(); }; });
    $('jslq').oninput = drawResults;
    $('jslres').onclick = function (e) {
      var b = e.target.closest('.slopt');
      if (!b) return;
      var i = set.picks.indexOf(b.dataset.slug);
      if (i >= 0) set.picks.splice(i, 1); else set.picks.push(b.dataset.slug);
      drawResults(); drawPicked(); check();
    };
    $('jslsel').onclick = function (e) {
      var b = e.target.closest('[data-rm]');
      if (!b) return;
      set.picks.splice(set.picks.indexOf(b.dataset.rm), 1);
      drawResults(); drawPicked(); check();
    };
    $('jslclear').onclick = function () { set.picks = []; drawResults(); drawPicked(); check(); };
    if (!LIB) api('slots').then(function (d) { LIB = d.games || []; $('jslto').max = LIB.length; drawResults(); drawPicked(); check(); }).catch(function () { LIB = []; drawResults(); });
    else $('jslto').max = LIB.length;
    drawResults(); drawPicked(); check();
    return {
      set: function (v) { // a saved job's settings
        if (!v) return;
        if (COUNTS.indexOf(+v.count) >= 0) $('jslcount').value = v.count;
        box.querySelector('[name=jslmode][value=' + (v.mode === 'pick' ? 'pick' : 'range') + ']').checked = true;
        $('jslfrom').value = v.from || 1;
        $('jslto').value = v.to || 150;
        $('jsllayout').value = LAYOUTS.some(function (x) { return x[0] === v.layout; }) ? v.layout : 'rows';
        set.picks = (v.picks || []).slice();
        drawResults(); drawPicked(); check();
      },
      check: check,
      message: function () { return $('jslmsg').textContent; },
      value: function () { read(); return { count: set.count, mode: set.mode, from: set.from, to: set.to, picks: set.picks.slice(), layout: set.layout }; }
    };
  };

  G.slots = function () {
    main.innerHTML = '<p class="muted">' + L('Loading…') + '</p>';
    api('slots').then(function (d) {
      var games = d.games || [], provs = {};
      games.forEach(function (g) { provs[g.provider] = (provs[g.provider] || 0) + 1; });
      var plist = Object.keys(provs).sort(function (a, b) { return provs[b] - provs[a] || a.localeCompare(b); });
      main.innerHTML = '<div class="row"><h2>' + L('Slot library') + '</h2><span class="sp"></span><span class="chip">' + L('{0} slots', games.length) + '</span></div>'
        + '<p class="muted">' + L('Popular slots with their thumbnails. Casino sites show them in the game strip (the branded landing, the satellite’s home and casino pages): how many and which is set in each job, by default 8 drawn from places 1–{0}, a different set on every site. Rebuild a job to show them on its sites.', d.pool) + '</p>'
        + (d.source ? '<p class="muted" style="font-size:13px">' + L('Source: {0}, its default ranking, collected {1}. The thumbnails are the providers’ game art: placeholders until licensed art replaces them.', '<a href="' + esc(d.source) + '" target="_blank" rel="noopener">' + esc(d.source.replace(/^https?:\/\//, '').replace(/\/$/, '')) + '</a>', esc((d.collected || '').slice(0, 10))) + '</p>' : '')
        + (games.length ? '<div class="row"><input type="search" id="sl-q" placeholder="' + esc(L('Search by title')) + '" style="max-width:280px"><select id="sl-p"><option value="">' + esc(L('All providers')) + '</option>'
          + plist.map(function (p) { return '<option value="' + esc(p) + '">' + esc(p) + ' (' + provs[p] + ')</option>'; }).join('') + '</select><span id="sl-n" class="muted"></span></div>'
          + '<div class="slgrid" id="sl-grid"></div><div class="row"><button type="button" id="sl-more" hidden>' + L('Show more') + '</button></div>'
          : '<p class="muted">' + L('The library is empty.') + '</p>');
      if (!games.length) return;
      var limit = 120, list = [];
      function draw() {
        var q = document.getElementById('sl-q').value.trim().toLowerCase(), p = document.getElementById('sl-p').value;
        list = games.filter(function (g) { return (!p || g.provider === p) && (!q || g.title.toLowerCase().indexOf(q) >= 0); });
        document.getElementById('sl-n').textContent = L('{0} shown', list.length);
        document.getElementById('sl-grid').innerHTML = list.slice(0, limit).map(function (g) {
          return '<figure class="slcard' + (g.rank <= d.pool ? ' pool' : '') + '"' + (g.rank <= d.pool ? ' title="' + esc(L('in the default places sites draw from')) + '"' : '') + '>'
            + '<img src="/generator/api/slots/img/' + esc(g.image.replace(/^img\//, '')) + '" alt="" loading="lazy" width="360" height="250">'
            + '<figcaption><b>' + esc(g.title) + '</b><span class="muted">#' + g.rank + ' · ' + esc(g.provider) + '</span></figcaption></figure>';
        }).join('');
        document.getElementById('sl-more').hidden = list.length <= limit;
      }
      document.getElementById('sl-q').oninput = function () { limit = 120; draw(); };
      document.getElementById('sl-p').onchange = function () { limit = 120; draw(); };
      document.getElementById('sl-more').onclick = function () { limit += 240; draw(); };
      draw();
    }).catch(G.fail);
  };
})();
