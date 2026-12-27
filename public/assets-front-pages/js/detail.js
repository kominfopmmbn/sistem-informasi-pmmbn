(function () {
  var DATA = window.STAT_DATA || { kabkota: 0, angkatan: [], wilayah: [] };
  var CONFIG = window.DETAIL_CONFIG || { detailUrl: '/statistik/detail', selectedSlug: '' };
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
    var k = 0, a = 0;
    W.forEach(function (w) {
      var s = wStats(w);
      k += s.k;
      a += s.a;
    });
    return { prov: W.length, kab: Number(DATA.kabkota) || 0, k: k, a: a };
  }

  if (!W.length) {
    $('judul').textContent = 'Data belum tersedia';
    $('zones').innerHTML = '<section class="box zone"><p class="empty-state">Belum ada data provinsi untuk ditampilkan.</p></section>';
    $('pilih').disabled = true;
    return;
  }

  var T = totals();
  var slug = new URLSearchParams(window.location.search).get('w') || CONFIG.selectedSlug;
  var w = W.filter(function (x) { return x.slug === slug; })[0] || W[0];
  var s = wStats(w);
  var kampusAll = Array.isArray(w.kampus) ? w.kampus : [];

  document.title = 'Detail ' + w.nama;
  $('crumb').textContent = w.nama;
  $('judul').textContent = w.nama;

  var porsiVal = T.a > 0 ? (s.a / T.a * 100) : 0;
  var porsi = porsiVal.toFixed(1).replace('.', ',') + '%';
  var hasZona = Array.isArray(w.zonaList) && w.zonaList.length > 0;

  var kpis = [[fmt(s.k), 'Kampus'], [fmt(s.a), 'Anggota aktif']];
  kpis.push([fmt(w.jumlahWilayah), 'Wilayah']);
  kpis.push([porsi, 'Dari total anggota nasional']);

  $('kpis').innerHTML = kpis.map(function (k) {
    return '<div class="kpi"><div class="v">' + esc(k[0]) + '</div><div class="k">' + esc(k[1]) + '</div></div>';
  }).join('');

  function table(list) {
    if (!list.length) {
      return '<div class="tbl-wrap"><table class="tbl"><tbody><tr><td class="empty">Belum ada data kampus di bagian ini.</td></tr></tbody></table></div>';
    }
    var rows = list.map(function (k, i) {
      return '<tr><td class="no">' + (i + 1) + '</td><td class="bold">' + esc(k.n) + '</td><td class="num">' + fmt(k.a) + '</td></tr>';
    }).join('');
    return '<div class="tbl-wrap"><table class="tbl"><thead><tr><th scope="col" class="no">No</th><th scope="col">Kampus</th><th scope="col" class="num">Anggota aktif</th></tr></thead>' +
      '<tbody>' + rows + '</tbody><tfoot><tr><td class="no"></td><td>Total</td><td class="num">' + fmt(sumA(list)) + '</td></tr></tfoot></table></div>';
  }

  var html;
  if (hasZona) {
    html = w.zonaList.map(function (z, i) {
      var ks = kampusAll.filter(function (k) { return k.zona === z; });
      return '<section class="box zone" id="zona-' + (i + 1) + '"><h2>' + esc(z) + '</h2>' +
        '<div class="sub">' + fmt(ks.length) + ' kampus · ' + fmt(sumA(ks)) + ' anggota aktif</div>' + table(ks) + '</section>';
    }).join('');
  } else {
    html = '<section class="box zone"><h2>Kampus di provinsi ini</h2>' + table(kampusAll) + '</section>';
  }
  $('zones').innerHTML = html;

  var sel = $('pilih');
  sel.innerHTML = W.map(function (x) {
    return '<option value="' + esc(x.slug) + '"' + (x === w ? ' selected' : '') + '>' + esc(x.nama) + '</option>';
  }).join('');
  sel.addEventListener('change', function () {
    window.location.href = CONFIG.detailUrl + '?w=' + encodeURIComponent(sel.value);
  });

  if (window.location.hash) {
    var targetId = decodeURIComponent(window.location.hash.slice(1));
    var targetEl = document.getElementById(targetId);
    if (targetEl) targetEl.scrollIntoView({ behavior: 'smooth' });
  }
})();