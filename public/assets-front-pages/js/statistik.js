(function () {
  var DATA = window.STAT_DATA || { kabkota: 0, angkatan: [], wilayah: [] };
  var CONFIG = window.STAT_CONFIG || { detailUrl: '/statistik/detail' };
  var W = Array.isArray(DATA.wilayah) ? DATA.wilayah : [];

  function $(id) { return document.getElementById(id); }

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function fmt(n) {
    return Number(n || 0).toLocaleString('id-ID');
  }

  function sumA(list) {
    return (list || []).reduce(function (s, k) { return s + (Number(k.a) || 0); }, 0);
  }

  function wStats(w) {
    var ks = Array.isArray(w.kampus) ? w.kampus : [];
    return { k: ks.length, a: sumA(ks) };
  }

  function totals() {
    var wil = 0, k = 0, a = 0;
    W.forEach(function (w) {
      var s = wStats(w);
      wil += (Array.isArray(w.zonaList) && w.zonaList.length) ? w.zonaList.length : 1;
      k += s.k;
      a += s.a;
    });
    return { wil: wil, prov: W.length, kab: Number(DATA.kabkota) || 0, k: k, a: a };
  }

  var T = totals();
  $('k-wilayah').textContent = fmt(T.wil);
  $('k-prov').textContent = fmt(T.prov);
  $('k-kab').textContent = fmt(T.kab);
  $('k-kampus').textContent = fmt(T.k);
  $('k-anggota').textContent = fmt(T.a);

  var TABS = ['wilayah', 'kampus', 'anggota'];
  var tab = new URLSearchParams(window.location.search).get('tab');
  if (TABS.indexOf(tab) < 0) tab = 'wilayah';

  var S = {
    wilayah: { q: '', key: '', dir: 1 },
    kampus: { q: '', w: '', key: '', dir: 1 }
  };
  var current = [];

  function wilayahRows() {
    var r = [];
    W.forEach(function (w) {
      var ksAll = Array.isArray(w.kampus) ? w.kampus : [];
      if (Array.isArray(w.zonaList) && w.zonaList.length) {
        w.zonaList.forEach(function (z, i) {
          var ks = ksAll.filter(function (k) { return k.zona === z; });
          r.push({
            nama: w.nama + ' · ' + z,
            k: ks.length,
            a: sumA(ks),
            href: CONFIG.detailUrl + '?w=' + encodeURIComponent(w.slug) + '#zona-' + (i + 1)
          });
        });
      } else {
        var s = wStats(w);
        r.push({
          nama: w.nama,
          k: s.k,
          a: s.a,
          href: CONFIG.detailUrl + '?w=' + encodeURIComponent(w.slug)
        });
      }
    });
    return r;
  }

  function kampusRows() {
    var r = [];
    W.forEach(function (w) {
      var ks = Array.isArray(w.kampus) ? w.kampus : [];
      ks.forEach(function (k) {
        r.push({
          n: k.n,
          w: w.nama + (k.zona ? ' · ' + k.zona : ''),
          slug: w.slug,
          a: Number(k.a) || 0
        });
      });
    });
    return r;
  }

  function cmp(key, dir) {
    return function (x, y) {
      var a = x[key], b = y[key];
      var d = (typeof a === 'number' && typeof b === 'number')
        ? a - b
        : String(a).localeCompare(String(b), 'id');
      return d * dir;
    };
  }

  function th(label, key, st) {
    var active = st.key === key;
    var arrow = active ? (st.dir === 1 ? '▲' : '▼') : '';
    var isNum = key !== 'n' && key !== 'nama' && key !== 'w';
    return '<th scope="col" aria-sort="' + (active ? (st.dir === 1 ? 'ascending' : 'descending') : 'none') + '"' +
           (isNum ? ' class="num"' : '') + '>' +
           '<button type="button" class="sort" data-key="' + esc(key) + '">' + esc(label) +
           ' <span class="ar" aria-hidden="true">' + arrow + '</span></button></th>';
  }

  function renderTabs() {
    TABS.forEach(function (t) {
      var b = $('tab-' + t);
      if (!b) return;
      b.setAttribute('aria-selected', t === tab ? 'true' : 'false');
      b.setAttribute('aria-controls', 'panel');
    });
    $('panel').setAttribute('aria-labelledby', 'tab-' + tab);
  }

  function renderPanel() {
    renderTabs();
    var p = $('panel');
    if (tab === 'anggota') {
      p.innerHTML = anggotaHTML();
      current = [];
      return;
    }

    var isW = tab === 'wilayah', st = S[tab];
    var html = '<div class="box"><div class="toolbar"><h2>' + (isW ? 'Daftar Wilayah' : 'Daftar Kampus') + '</h2><div class="filters">';
    if (!isW) {
      html += '<label for="fw">Wilayah</label><select id="fw"><option value="">Semua wilayah</option>' +
        W.map(function (w) {
          return '<option value="' + esc(w.slug) + '">' + esc(w.nama) + '</option>';
        }).join('') + '</select>';
    }
    html += '<label for="q">Cari</label><input id="q" type="search" placeholder="' + (isW ? 'Nama wilayah…' : 'Nama kampus…') + '"></div></div>';
    html += '<div class="tbl-wrap"><table class="tbl"><thead><tr id="thead"></tr></thead><tbody id="tb"></tbody><tfoot id="tf"></tfoot></table></div></div>';
    p.innerHTML = html;

    $('q').value = st.q;
    $('q').addEventListener('input', function (e) { st.q = e.target.value; updateRows(); });
    if (!isW) {
      $('fw').value = st.w;
      $('fw').addEventListener('change', function (e) { st.w = e.target.value; updateRows(); });
    }
    $('thead').addEventListener('click', function (e) {
      var b = e.target.closest('.sort');
      if (!b) return;
      var key = b.getAttribute('data-key');
      if (st.key === key) st.dir = -st.dir; else { st.key = key; st.dir = 1; }
      updateRows();
    });
    updateRows();
  }

  function updateRows() {
    var isW = tab === 'wilayah', st = S[tab];
    var rows = isW ? wilayahRows() : kampusRows();
    var q = st.q.trim().toLowerCase();
    if (q) {
      rows = rows.filter(function (r) {
        return (isW ? r.nama : r.n + ' ' + r.w).toLowerCase().indexOf(q) >= 0;
      });
    }
    if (!isW && st.w) {
      rows = rows.filter(function (r) { return r.slug === st.w; });
    }
    if (st.key) {
      rows = rows.slice().sort(cmp(st.key, st.dir));
    }
    current = rows;

    $('thead').innerHTML = isW
      ? '<th scope="col" class="no">No</th>' + th('Wilayah', 'nama', st) + th('Kampus', 'k', st) + th('Anggota aktif', 'a', st) + '<th scope="col"><span class="no-print">Rincian</span></th>'
      : '<th scope="col" class="no">No</th>' + th('Kampus', 'n', st) + th('Wilayah', 'w', st) + th('Anggota aktif', 'a', st);

    var cols = isW ? 5 : 4;
    if (!rows.length) {
      $('tb').innerHTML = '<tr><td colspan="' + cols + '" class="empty">Tidak ada data yang cocok.</td></tr>';
      $('tf').innerHTML = '';
      return;
    }

    $('tb').innerHTML = rows.map(function (r, i) {
      return isW
        ? '<tr><td class="no">' + (i + 1) + '</td><td class="bold">' + esc(r.nama) + '</td><td class="num">' + fmt(r.k) + '</td><td class="num">' + fmt(r.a) + '</td><td class="no-print"><a href="' + esc(r.href) + '">Lihat detail →</a></td></tr>'
        : '<tr><td class="no">' + (i + 1) + '</td><td class="bold">' + esc(r.n) + '</td><td>' + esc(r.w) + '</td><td class="num">' + fmt(r.a) + '</td></tr>';
    }).join('');

    var totA = rows.reduce(function (s, r) { return s + r.a; }, 0);
    var totK = rows.reduce(function (s, r) { return s + (r.k || 0); }, 0);
    $('tf').innerHTML = isW
      ? '<tr><td></td><td>Total (' + rows.length + ' baris)</td><td class="num">' + fmt(totK) + '</td><td class="num">' + fmt(totA) + '</td><td class="no-print"></td></tr>'
      : '<tr><td></td><td>Total (' + rows.length + ' kampus)</td><td></td><td class="num">' + fmt(totA) + '</td></tr>';
  }

  function anggotaHTML() {
    var list = W.map(function (w) { return { n: w.nama, a: wStats(w).a }; })
                .sort(function (x, y) { return y.a - x.a; });

    var barsHtml;
    if (!list.length) {
      barsHtml = '<p class="empty-state">Belum ada data anggota per wilayah.</p>';
    } else {
      var max = Math.max(list[0].a, 1);
      barsHtml = '<div class="bars">' + list.map(function (b) {
        return '<div class="bar-row">' +
          '<div class="bar-name">' + esc(b.n) + '</div>' +
          '<div class="bar-track"><div class="bar-fill" style="width:' + (b.a / max * 100) + '%"></div></div>' +
          '<div class="bar-val">' + fmt(b.a) + '</div>' +
        '</div>';
      }).join('') + '</div>';
    }

    var ang = Array.isArray(DATA.angkatan) ? DATA.angkatan : [];
    var angHtml;
    if (!ang.length) {
      angHtml = '<p class="empty-state">Belum ada data anggota per tahun masuk.</p>';
    } else {
      var mx = Math.max.apply(null, ang.map(function (x) { return Number(x[1]) || 0; }).concat([1]));
      var cols = ang.map(function (x) {
        var val = Number(x[1]) || 0;
        return '<div class="stat-col"><div class="col-val">' + fmt(val) + '</div>' +
               '<div class="col-bar" style="height:' + Math.round(val / mx * 150) + 'px"></div></div>';
      }).join('');
      var labs = ang.map(function (x) { return '<div>' + esc(x[0]) + '</div>'; }).join('');
      angHtml = '<div class="cols">' + cols + '</div><div class="col-labs">' + labs + '</div>';
    }

    return '<div class="two">' +
      '<div class="box"><h2>Anggota aktif per wilayah</h2>' + barsHtml + '</div>' +
      '<div class="box"><h2>Anggota aktif per tahun masuk</h2>' + angHtml +
      '<p class="privacy">Halaman publik hanya menampilkan jumlah (agregat). Nama anggota hanya tampil di area admin setelah login.</p></div>' +
    '</div>';
  }



  document.querySelectorAll('.stat-page .tab').forEach(function (b) {
    b.addEventListener('click', function () {
      tab = b.getAttribute('data-tab');
      try {
        window.history.replaceState(null, '', window.location.pathname + '?tab=' + encodeURIComponent(tab));
      } catch (e) {}
      renderPanel();
    });
  });


  renderPanel();
})();