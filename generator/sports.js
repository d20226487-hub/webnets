/* Sports library page of the generator (#/sports): the sports of betting sections in brands/sports/, as a market's site would show them:
   names, icons, pictures, leagues and bet types in one of its languages. Inlined by index.php; uses the helpers on window.GEN (api, esc, L, fail, main, RU). */
(function () {
  var G = window.GEN, api = G.api, esc = G.esc, L = G.L, main = G.main;
  Object.assign(G.RU, {
    'Sports': 'Спорт', 'Sports library': 'Библиотека видов спорта', '{0} sports': 'видов спорта: {0}',
    'The sports of the betting sections, in each market’s order of popularity: names, icons, pictures, leagues and bet types. Which sports a site shows is set in the project or the job. Built sites change only when they are rebuilt.':
      'Виды спорта в разделах ставок в порядке популярности на рынке: названия, иконки, картинки, лиги и типы ставок. Какие из них показывает сайт, задаётся в проекте или задании. Готовые сайты меняются только при пересборке.',
    'Market': 'Рынок', 'Language of the names': 'Язык названий', 'Icon style': 'Стиль иконок', 'Outline': 'Контурные', 'Rounded': 'Округлые', 'Filled': 'Заливка',
    'Equipment': 'Инвентарь', 'Venue': 'Арена', 'Player': 'Спортсмен',
    'Leagues': 'Лиги', 'changed for this market': 'изменены для этого рынка', 'Edit': 'Изменить', 'Save': 'Сохранить', 'Cancel': 'Отмена', 'Delete': 'Удалить', 'Move up': 'Выше', 'Move down': 'Ниже',
    'New league': 'Новая лига', 'Add from the library…': 'Добавить из библиотеки…', 'Library list': 'Список библиотеки', 'Edit the leagues of {0}': 'Изменить лиги: {0}', 'League name': 'Название лиги', 'No leagues.': 'Лиг нет.',
    'Replace this market’s list with the library’s? Your changes to this sport’s leagues will be lost.': 'Вернуть список библиотеки для этого рынка? Ваши изменения лиг этого вида спорта пропадут.',
    'The leagues being edited are not saved. Leave them?': 'Изменения лиг не сохранены. Уйти без сохранения?',
    'These changes are only for this market. The order here is the order on the sites. An empty name in one language: the name in another one is used.': 'Изменения только для этого рынка. Порядок здесь — порядок на сайтах. Если название на одном из языков пустое, берётся название на другом.',
    'Give every league a name.': 'Укажите название каждой лиги.', 'A league is in the list twice.': 'Лига указана дважды.', 'A league name is at most 80 characters.': 'Название лиги — не длиннее 80 символов.', 'At most 60 leagues per sport.': 'Не больше 60 лиг на вид спорта.', 'Bet types': 'Типы ставок', 'Bold: the market’s own leagues and tournaments.': 'Жирным — лиги и турниры самого рынка.',
    'Main bet: with a draw': 'Основная ставка: с ничьей', 'Main bet: no draw': 'Основная ставка: без ничьей', 'Main bet: the winner of many': 'Основная ставка: победитель из многих',
    'Pinned sports: on every site, first, in this order': 'Закреплённые виды спорта: на каждом сайте, первыми, в этом порядке', 'None: every site gets random sports.': 'Нет: каждый сайт получает случайные виды спорта.',
    '+ Pin a sport…': '+ Закрепить вид спорта…', 'Unpin': 'Открепить', 'Add random others, up to': 'Добавлять случайные другие, всего', 'sports per site': 'видов спорта на сайте', 'Only the pinned sports': 'Только закреплённые',
    'Random sports come from the market’s 12 most popular ones, the more popular the more often. Each site has its own set, which stays the same when it is rebuilt.': 'Случайные виды спорта берутся из 12 самых популярных на рынке, более популярные чаще. У каждого сайта свой набор, при пересборке он не меняется.',
    'For example:': 'Например:', 'Site {0}': 'Сайт {0}', 'Sports in betting sections': 'Виды спорта в разделах ставок', 'As in the project': 'Как в проекте', 'Own for this job': 'Свои для этого задания',
    'pinned: {0}': 'закреплены: {0}', 'nothing pinned': 'ничего не закреплено', 'random others, {0} in all': 'случайные другие, всего {0}', 'no others': 'без других', 'not set: random sports, {0} per site': 'не заданы: случайные, по {0} на сайт',
    'The sports of the betting sections on the project’s sites. A job can have its own. Built sites change when they are rebuilt. The pinned sports also go to the AI.': 'Виды спорта в разделах ставок на сайтах проекта. В задании можно задать свои. Готовые сайты меняются при пересборке. Закреплённые виды спорта также передаются ИИ.',
    'Each site shows them in one of eight designs. The pinned sports also go to the AI.': 'Каждый сайт показывает их в одном из восьми дизайнов. Закреплённые виды спорта также передаются ИИ.',
    'Each site uses one icon style.': 'Каждый сайт использует один стиль иконок.'
  });
  var set = { market: '', lang: '', icons: 'outline' };
  var STYLES = [['outline', 'Outline'], ['rounded', 'Rounded'], ['filled', 'Filled']];
  var KINDS = { equipment: 'Equipment', venue: 'Venue', player: 'Player' };
  function pictures(s) {
    return s.pictures.length ? '<div class="sppics">' + s.pictures.map(function (p) {
      var u = '/generator/api/sports/img/' + esc(p.name) + '.webp?v=' + p.v, t = L(KINDS[p.kind] || p.kind);
      return '<a href="' + u + '" target="_blank" rel="noopener" title="' + esc(t + ': ' + p.about) + '"><img src="' + u + '&s=1" alt="' + esc(s.name + ', ' + t) + '" loading="lazy" width="624" height="416" style="object-position:' + p.focus[0] + '% ' + p.focus[1] + '%"></a>';
    }).join('') + '</div>' : '';
  }
  function options(list, on) { return list.map(function (x) { return '<option value="' + esc(x[0]) + '"' + (x[0] === on ? ' selected' : '') + '>' + esc(x[1]) + '</option>'; }).join(''); }

  function load() {
    return api('sports?market=' + encodeURIComponent(set.market) + '&lang=' + encodeURIComponent(set.lang)).then(function (d) {
      if (location.hash.indexOf('#/sports') !== 0) return;
      set.market = d.market; set.lang = d.lang;
      main.innerHTML = '<div class="row"><h2>' + L('Sports library') + '</h2><span class="sp"></span><span class="chip">' + L('{0} sports', d.sports.length) + '</span></div>'
        + '<p class="muted">' + L('The sports of the betting sections, in each market’s order of popularity: names, icons, pictures, leagues and bet types. Which sports a site shows is set in the project or the job. Built sites change only when they are rebuilt.') + '</p>'
        + '<div class="row"><label class="inl">' + L('Market') + ' <select id="sp-m">' + options(d.markets, d.market) + '</select></label>'
        + '<label class="inl">' + L('Language of the names') + ' <select id="sp-l">' + options(d.langs, d.lang) + '</select></label>'
        + '<label class="inl">' + L('Icon style') + ' <select id="sp-i">' + options(STYLES.map(function (s) { return [s[0], L(s[1])]; }), set.icons) + '</select></label></div>'
        + '<p class="muted" style="font-size:13px">' + L('Bold: the market’s own leagues and tournaments.') + ' ' + L('Each site uses one icon style.') + '</p>'
        + '<div class="spgrid" id="sp-grid"></div>';
      var ed = null; // the leagues being edited: { sport, rows: [{ id, names }] }
      var keep = function () { if (ed) [].forEach.call(document.querySelectorAll('.spl input'), function (x) { ed.rows[+x.dataset.r].names[x.dataset.l] = x.value; }); };
      var sure = function () { return !ed || confirm(L('The leagues being edited are not saved. Leave them?')); };
      var leagues = function (s) {
        if (!ed || ed.sport !== s.id) return '<div class="sphead" style="margin-top:10px"><b class="lbl">' + L('Leagues') + '</b>' + (s.edit.edited ? '<span class="chip">' + L('changed for this market') + '</span>' : '')
          + '<button data-edit="' + s.id + '" aria-label="' + esc(L('Edit the leagues of {0}', s.name)) + '">' + L('Edit') + '</button></div><p style="margin-top:4px">'
          + (s.leagues.map(function (l) { return l.local ? '<b>' + esc(l.name) + '</b>' : esc(l.name); }).join(' · ') || '<span class="muted">' + L('No leagues.') + '</span>') + '</p>';
        var many = d.locales.length > 1, free = s.edit.library.filter(function (l) { return !ed.rows.some(function (r) { return r.id === l.id; }); });
        return '<div class="spedit"><b class="lbl">' + L('Leagues') + '</b><span class="muted" style="font-size:12px">' + L('These changes are only for this market. The order here is the order on the sites. An empty name in one language: the name in another one is used.') + '</span>'
          + ed.rows.map(function (r, i) {
            return '<div class="spl"><div>' + d.locales.map(function (l) {
              return '<label>' + (many ? '<span class="muted" title="' + esc(l[1]) + '">' + esc(l[0]) + '</span>' : '') + '<input type="text" maxlength="80" data-r="' + i + '" data-l="' + esc(l[0]) + '" value="' + esc(r.names[l[0]] || '') + '" aria-label="' + esc(L('League name') + (many ? ', ' + l[1] : '')) + '"></label>';
            }).join('') + '</div><button data-up="' + i + '" title="' + L('Move up') + '" aria-label="' + L('Move up') + '"' + (i ? '' : ' disabled') + '>↑</button><button data-down="' + i + '" title="' + L('Move down') + '" aria-label="' + L('Move down') + '"' + (i < ed.rows.length - 1 ? '' : ' disabled') + '>↓</button>'
              + '<button class="danger" data-del="' + i + '" title="' + L('Delete') + '" aria-label="' + L('Delete') + '">×</button></div>';
          }).join('')
          + '<div class="row"><button data-new>+ ' + L('New league') + '</button></div>'
          + (free.length ? '<select data-lib aria-label="' + L('Add from the library…') + '"><option value="">' + L('Add from the library…') + '</option>' + options(free.map(function (l) { return [l.id, l.names[d.locales[0][0]]]; })) + '</select>' : '')
          + '<p class="err" data-err hidden></p><div class="row"><button class="primary" data-save>' + L('Save') + '</button><button data-cancel>' + L('Cancel') + '</button>' + (s.edit.edited ? '<button data-reset>' + L('Library list') + '</button>' : '') + '</div></div>';
      };
      var send = function (sport, list) {
        return api('sports/leagues', { market: set.market, sport: sport, leagues: list }).then(function () {
          var y = scrollY; ed = null;
          return load().then(function () { scrollTo(0, y); });
        }).catch(function (x) { var p = document.querySelector('[data-err]'); if (p) { p.hidden = false; p.textContent = L(x.message); } else G.fail(x); });
      };
      var click = function (e) {
        var b = e.target.closest('button'); if (!b) return;
        var k = b.dataset, s = ed && d.sports.filter(function (x) { return x.id === ed.sport; })[0];
        keep();
        if (k.edit) {
          if (!sure()) return;
          s = d.sports.filter(function (x) { return x.id === k.edit; })[0];
          ed = { sport: s.id, rows: JSON.parse(JSON.stringify(s.edit.rows)) };
        } else if (k.up || k.down) {
          var i = +(k.up || k.down), j = k.up ? i - 1 : i + 1, t = ed.rows[i]; ed.rows[i] = ed.rows[j]; ed.rows[j] = t;
        } else if (k.del) ed.rows.splice(+k.del, 1);
        else if ('new' in k) ed.rows.push({ id: '', names: {} });
        else if ('cancel' in k) ed = null;
        else if ('save' in k) return send(ed.sport, ed.rows);
        else if ('reset' in k) { if (confirm(L('Replace this market’s list with the library’s? Your changes to this sport’s leagues will be lost.'))) send(ed.sport, null); return; }
        else return;
        draw();
        var f = document.querySelectorAll('.spl input'); if ('new' in k && f.length) f[f.length - d.locales.length].focus();
      };
      var draw = function () {
        document.getElementById('sp-grid').innerHTML = d.sports.map(function (s, i) {
          return '<section class="spcard"><header><svg viewBox="0 0 24 24" width="40" height="40" aria-hidden="true">' + s.icons[set.icons] + '</svg><h3>' + esc(s.name) + '</h3><span class="muted">#' + (i + 1) + '</span></header>' + pictures(s)
            + leagues(s)
            + '<p><b class="lbl">' + L('Bet types') + '</b>' + s.bets.map(esc).join(' · ') + '</p>'
            + '<p class="muted">' + L(s.outcomes === 3 ? 'Main bet: with a draw' : (s.outcomes === 2 ? 'Main bet: no draw' : 'Main bet: the winner of many')) + '</p></section>';
        }).join('');
      };
      document.getElementById('sp-grid').onclick = click;
      document.getElementById('sp-grid').onchange = function (e) {
        if (!('lib' in e.target.dataset) || !e.target.value) return;
        keep();
        var l = d.sports.filter(function (x) { return x.id === ed.sport; })[0].edit.library.filter(function (x) { return x.id === e.target.value; })[0];
        ed.rows.push({ id: l.id, names: Object.assign({}, l.names) }); draw();
      };
      document.getElementById('sp-m').onchange = function () { if (!sure()) { this.value = set.market; return; } set.market = this.value; set.lang = ''; load(); };
      document.getElementById('sp-l').onchange = function () { if (!sure()) { this.value = set.lang; return; } set.lang = this.value; load(); };
      document.getElementById('sp-i').onchange = function () { set.icons = this.value; keep(); draw(); };
      draw();
    }).catch(G.fail);
  }
  /* The sport settings (generator/sports.php gen_sports_clean), in the project's information and in the job form */
  function svg(s) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' + s.icon + '</svg>'; }
  function form(market, val) { return api('sports/form', { market: market, lang: G.lang(), sports: val }, 'POST'); }
  function words(val, list) {
    var by = {}; list.forEach(function (s) { by[s.id] = s.name; });
    return (val.pins.length ? L('pinned: {0}', val.pins.map(function (p) { return by[p] || p; }).join(', ')) : L('nothing pinned')) + '; ' + (val.fill ? L('random others, {0} in all', val.count) : L('no others'));
  }
  G.sportsLine = function (el, val) { form('', val).then(function (d) { el.textContent = words(val, d.sports); }).catch(G.fail); };
  G.sportsBox = function (box, val, market) {
    var v = val ? { pins: val.pins.slice(), fill: val.fill, count: val.count } : { pins: [], fill: true, count: 8 }, d = null, asked = 0, touched = false;
    var name = 'spf' + Math.random().toString(36).slice(2, 7);
    function draw() {
      if (!d) { box.innerHTML = '<p class="muted">' + L('Loading…') + '</p>'; return; }
      var by = {}; d.sports.forEach(function (s) { by[s.id] = s; });
      var free = d.sports.filter(function (s) { return v.pins.indexOf(s.id) < 0; });
      if (!v.pins.length) v.fill = true;
      v.count = Math.min(d.sports.length, Math.max(3, v.pins.length, v.count || 3));
      box.innerHTML = '<div class="spset"><b style="font-size:14px">' + L('Pinned sports: on every site, first, in this order') + '</b>'
        + (v.pins.map(function (p, i) {
          return '<div class="sppin">' + svg(by[p]) + '<b>' + esc(by[p].name) + '</b><button type="button" data-up="' + i + '" aria-label="' + L('Move up') + '" title="' + L('Move up') + '"' + (i ? '' : ' disabled') + '>↑</button><button type="button" data-down="' + i + '" aria-label="' + L('Move down') + '" title="' + L('Move down') + '"' + (i < v.pins.length - 1 ? '' : ' disabled') + '>↓</button>'
            + '<button type="button" class="danger" data-del="' + i + '" aria-label="' + L('Unpin') + '" title="' + L('Unpin') + '">×</button></div>';
        }).join('') || '<span class="muted" style="font-size:13px">' + L('None: every site gets random sports.') + '</span>')
        + (free.length ? '<select data-pin aria-label="' + L('+ Pin a sport…') + '"><option value="">' + L('+ Pin a sport…') + '</option>' + options(free.map(function (s) { return [s.id, s.name]; })) + '</select>' : '')
        + '<label class="inl"><input type="radio" name="' + name + '" value="1"' + (v.fill ? ' checked' : '') + '> ' + L('Add random others, up to') + ' <input type="number" data-n min="' + Math.max(3, v.pins.length) + '" max="' + d.sports.length + '" value="' + v.count + '" style="width:76px" aria-label="' + L('sports per site') + '"> ' + L('sports per site') + '</label>'
        + '<label class="inl"><input type="radio" name="' + name + '" value=""' + (v.fill ? '' : ' checked') + (v.pins.length ? '' : ' disabled') + '> ' + L('Only the pinned sports') + '</label>'
        + '<span class="muted" style="font-size:13px">' + L('Random sports come from the market’s 12 most popular ones, the more popular the more often. Each site has its own set, which stays the same when it is rebuilt.') + '</span>'
        + (v.fill ? '<div class="spex muted"><b>' + L('For example:') + '</b>' + d.examples.map(function (x, i) { return '<span>' + L('Site {0}', i + 1) + ': ' + x.map(function (id) { return esc(by[id].name); }).join(', ') + '</span>'; }).join('') + '</div>' : '') + '</div>';
    }
    function load() {
      var n = ++asked;
      return form(market, v).then(function (r) { if (n === asked) { d = r; draw(); } }).catch(function (x) { if (n === asked) box.innerHTML = '<p class="err">' + esc(L(x.message || String(x))) + '</p>'; });
    }
    function changed() { touched = true; draw(); load(); }
    box.onclick = function (e) {
      var b = e.target.closest('button'), k = b && b.dataset;
      if (!k) return;
      if (k.up || k.down) { var i = +(k.up || k.down), j = k.up ? i - 1 : i + 1, t = v.pins[i]; v.pins[i] = v.pins[j]; v.pins[j] = t; } else if (k.del) v.pins.splice(+k.del, 1); else return;
      changed();
    };
    box.onchange = function (e) {
      e.stopPropagation();
      var t = e.target;
      if ('pin' in t.dataset) { if (!t.value) return; v.pins.push(t.value); } else if ('n' in t.dataset) { v.count = +t.value; v.fill = true; } else if (t.type === 'radio') v.fill = !!t.value; else return;
      changed();
    };
    draw(); load();
    return { touched: function () { return touched; }, value: function () { var n = box.querySelector('[data-n]'); if (n) v.count = +n.value || v.count; return { pins: v.pins.slice(), fill: v.fill, count: v.count }; }, market: function (m) { if (m !== market) { market = m; load(); } } };
  };
  // the job form: as in the project, or the job's own
  G.jobSports = function (box, proj, own, market) {
    var inner = null, line;
    box.innerHTML = '<span class="lbl">' + L('Sports in betting sections') + ' <span class="muted tset-for">' + L('for every branded landing and satellite of this job') + '</span></span>'
      + '<label class="inl"><input type="radio" name="jspmode" value=""' + (own ? '' : ' checked') + '> ' + L('As in the project') + ' <span class="muted" id="jspline"></span></label>'
      + '<label class="inl"><input type="radio" name="jspmode" value="1"' + (own ? ' checked' : '') + '> ' + L('Own for this job') + '</label><div id="jspbox" hidden></div>'
      + '<span class="muted" style="font-size:13px">' + L('Each site shows them in one of eight designs. The pinned sports also go to the AI.') + '</span>';
    line = box.querySelector('#jspline');
    if (proj) form('', proj).then(function (d) { line.textContent = '(' + words(proj, d.sports) + ')'; }).catch(function () {}); else line.textContent = '(' + L('not set: random sports, {0} per site', 8) + ')';
    var on = function () { return !!box.querySelector('[name=jspmode]:checked').value; };
    var sync = function () {
      box.querySelector('#jspbox').hidden = !on();
      if (on() && !inner) inner = G.sportsBox(box.querySelector('#jspbox'), own || proj, market());
    };
    [].forEach.call(box.querySelectorAll('[name=jspmode]'), function (r) { r.onchange = sync; });
    sync();
    return { value: function () { return on() ? inner.value() : null; }, market: function () { if (inner) inner.market(market()); } };
  };
  G.sports = function () { main.innerHTML = '<p class="muted">' + L('Loading…') + '</p>'; load(); };
})();
