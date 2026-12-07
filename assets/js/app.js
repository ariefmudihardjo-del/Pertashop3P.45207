(function () {
  'use strict';

  // Menu mobile
  var menuBtn = document.getElementById('menuBtn');
  var sidebar = document.getElementById('sidebar');
  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', function () { sidebar.classList.toggle('open'); });
  }

  // Konfirmasi hapus
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // Form transaksi shift: kalkulasi langsung + meteran awal otomatis
  var form = document.getElementById('shiftForm');
  if (!form) return;

  var bbm = document.getElementById('bbm_id');
  var awal = document.getElementById('awal');
  var akhir = document.getElementById('akhir');
  var tera = document.getElementById('tera');
  var uang = document.getElementById('uang');
  var teraHint = document.getElementById('teraHint');
  var awalHint = document.getElementById('awalHint');

  var rp = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
  var lt = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function opt() { return bbm.options[bbm.selectedIndex]; }

  function hitung() {
    var o = opt();
    var harga = parseFloat(o.dataset.harga) || 0;
    var tmin = parseFloat(o.dataset.tmin), tmax = parseFloat(o.dataset.tmax);
    var a = parseFloat(awal.value) || 0;
    var b = parseFloat(akhir.value) || 0;
    var t = parseFloat(tera.value) || 0;
    var u = parseFloat(uang.value) || 0;

    var literM = Math.max(0, b - a);
    var literT = Math.max(0, literM - t);
    var total = literT * harga;
    var selisih = u - total;

    document.getElementById('cLiterM').textContent = lt.format(literM) + ' L';
    document.getElementById('cLiterT').textContent = lt.format(literT) + ' L';
    document.getElementById('cTotal').textContent = rp.format(total);
    var s = document.getElementById('cSelisih');
    s.textContent = rp.format(selisih);
    s.className = Math.abs(selisih) > 0.5 ? 'neg' : 'pos';

    teraHint.textContent = 'Kuota: ' + tmin + ' - ' + tmax + ' L';
    teraHint.style.color = (t < tmin || t > tmax) ? '#c62828' : '';
    if (b < a && akhir.value !== '') akhir.setCustomValidity('Meteran akhir tidak boleh lebih kecil dari meteran awal');
    else akhir.setCustomValidity('');
    tera.min = tmin; tera.max = tmax;
  }

  function muatMeteranAwal() {
    awalHint.textContent = '';
    fetch('shift.php?last_meter=' + encodeURIComponent(bbm.value), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.meter !== null) {
          awalHint.textContent = 'Meteran akhir shift sebelumnya: ' + lt.format(d.meter);
          if (awal.value === '') { awal.value = d.meter; hitung(); }
        }
      })
      .catch(function () {});
  }

  [bbm, awal, akhir, tera, uang].forEach(function (el) {
    el.addEventListener('input', hitung);
    el.addEventListener('change', hitung);
  });
  bbm.addEventListener('change', function () { awal.value = ''; muatMeteranAwal(); });

  hitung();
  muatMeteranAwal();
})();
