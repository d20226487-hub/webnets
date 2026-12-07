/* Slot library page of the generator (#/slots): the popular slots in brands/slots/ with their thumbnails, searchable,
   by provider. Inlined by index.php; uses the helpers index.php shares on window.GEN (api, esc, L, fail, main, RU). */
(function () {
  var G = window.GEN, api = G.api, esc = G.esc, L = G.L, main = G.main;
  Object.assign(G.RU, {
    'Slots': 'Слоты', 'Slot library': 'Библиотека слотов',
    'Popular slots with their thumbnails. Casino sites show 8 of them in the game strip: drawn from the {0} most popular, a different set on every site. Rebuild a job to show them on its sites.':
      'Популярные слоты с картинками. Казино-сайты показывают 8 из них в ленте игр: из {0} самых популярных, на каждом сайте свой набор. Чтобы они появились на сайтах задания, пересоберите его.',
    'Source: {0}, its default ranking, collected {1}. The thumbnails are the providers’ game art: placeholders until licensed art replaces them.':
      'Источник: {0}, его рейтинг по умолчанию, собрано {1}. Картинки — арт провайдеров: это заглушки, пока их не заменит лицензированный арт.',
    'Search by title': 'Поиск по названию', 'All providers': 'Все провайдеры', '{0} slots': 'слотов: {0}', '{0} shown': 'показано: {0}',
    'in the pool sites draw from': 'в наборе, из которого берут сайты', 'The library is empty.': 'Библиотека пуста.', 'Show more': 'Показать ещё'
  });

  G.slots = function () {
    main.innerHTML = '<p class="muted">' + L('Loading…') + '</p>';
    api('slots').then(function (d) {
      var games = d.games || [], provs = {};
      games.forEach(function (g) { provs[g.provider] = (provs[g.provider] || 0) + 1; });
      var plist = Object.keys(provs).sort(function (a, b) { return provs[b] - provs[a] || a.localeCompare(b); });
      main.innerHTML = '<div class="row"><h2>' + L('Slot library') + '</h2><span class="sp"></span><span class="chip">' + L('{0} slots', games.length) + '</span></div>'
        + '<p class="muted">' + L('Popular slots with their thumbnails. Casino sites show 8 of them in the game strip: drawn from the {0} most popular, a different set on every site. Rebuild a job to show them on its sites.', d.pool) + '</p>'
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
          return '<figure class="slcard' + (g.rank <= d.pool ? ' pool' : '') + '"' + (g.rank <= d.pool ? ' title="' + esc(L('in the pool sites draw from')) + '"' : '') + '>'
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
