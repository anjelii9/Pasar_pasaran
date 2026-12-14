/* Pasar Pasaran — perilaku halaman.
   Aturan validasi di sini SAMA dengan fungsi PHP di fungsi.php. Server tetap memeriksa ulang. */
(function () {
  'use strict';

  var REGEX_NAMA = /^[\p{L}][\p{L}\s.'\-]{2,59}$/u;
  var REGEX_BRAND = /^[\p{L}\p{N}][\p{L}\p{N}\s.,&'\-]{1,79}$/u;
  var REGEX_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var REGEX_STAND = /^[A-Z0-9][A-Z0-9\-]{0,9}$/;
  var BATAS_UKURAN_NAMA = 'File';

  function normalWa(v) {
    v = v.replace(/[\s\-().]/g, '');
    if (v.indexOf('+62') === 0) { v = '0' + v.slice(3); }
    else if (v.indexOf('62') === 0) { v = '0' + v.slice(2); }
    return v;
  }
  function rapikan(v) { return v.replace(/\s+/g, ' ').trim(); }

  /* Mengembalikan pesan galat, atau '' kalau valid. */
  function periksa(el, form) {
    var aturan = el.getAttribute('data-aturan');
    if (!aturan) { return ''; }
    var label = el.getAttribute('data-label') || 'Isian ini';
    var v = (el.value || '');
    var min = parseInt(el.getAttribute('data-min') || el.getAttribute('minlength') || '0', 10);
    var maks = parseInt(el.getAttribute('data-max') || el.getAttribute('maxlength') || '0', 10);

    if (aturan === 'cek') {
      return el.checked ? '' : 'Centang ' + label + ' dulu sebelum mengirim.';
    }
    if (aturan === 'berkas') {
      var f = el.files && el.files[0];
      if (!f) { return el.getAttribute('data-wajib') ? label + ' wajib dipilih.' : ''; }
      var mb = parseFloat(el.getAttribute('data-maks-mb') || '0');
      if (mb && f.size > mb * 1048576) { return 'File terlalu besar. Maksimal ' + mb + ' MB.'; }
      var tipe = (el.getAttribute('data-tipe') || '').split(',');
      var ext = (f.name.split('.').pop() || '').toLowerCase();
      if (tipe[0] && tipe.indexOf(ext) === -1) { return 'Format tidak didukung. Gunakan ' + tipe.join(', ').toUpperCase() + '.'; }
      return '';
    }

    var kosong = rapikan(v) === '';
    if (aturan === 'teks-opsional') {
      return (maks && v.length > maks) ? label + ' maksimal ' + maks + ' karakter.' : '';
    }
    if (kosong) {
      return el.required ? (aturan === 'pilih' || el.tagName === 'SELECT' ? 'Pilih ' + label.toLowerCase() + '.' : label + ' wajib diisi.') : '';
    }

    switch (aturan) {
      case 'nama':
        v = rapikan(v);
        return REGEX_NAMA.test(v) ? '' : label + ' 3–60 huruf (boleh titik, apostrof, tanda hubung).';
      case 'brand':
        v = rapikan(v);
        return REGEX_BRAND.test(v) ? '' : 'Nama brand 2–80 karakter: huruf, angka, atau . , & \' -';
      case 'email':
        return REGEX_EMAIL.test(v.trim()) && v.length <= 120 ? '' : 'Format email belum benar. Contoh: nama@gmail.com';
      case 'wa':
        return /^08[1-9][0-9]{7,10}$/.test(normalWa(v)) ? '' : 'Nomor tidak valid. Contoh: 081234567890';
      case 'password':
        if (v.length < 8) { return 'Password minimal 8 karakter.'; }
        if (v.length > 72) { return 'Password maksimal 72 karakter.'; }
        return (/[A-Za-z]/.test(v) && /\d/.test(v)) ? '' : 'Password harus mengandung huruf dan angka.';
      case 'ulang':
        var asal = form.querySelector('[name="' + el.getAttribute('data-sama') + '"]');
        return (asal && asal.value === v) ? '' : 'Password dan ulangi password belum sama.';
      case 'teks':
        v = rapikan(v);
        if (min && v.length < min) { return label + ' minimal ' + min + ' karakter (sekarang ' + v.length + ').'; }
        if (maks && el.value.length > maks) { return label + ' maksimal ' + maks + ' karakter.'; }
        return '';
      case 'angka':
        if (!/^\d+$/.test(v.trim())) { return label + ' berupa angka bulat.'; }
        var n = parseInt(v, 10);
        var mn = el.getAttribute('data-min'), mx = el.getAttribute('data-max');
        if (mn !== null && n < parseInt(mn, 10)) { return label + ' minimal ' + mn + '.'; }
        if (mx !== null && n > parseInt(mx, 10)) { return label + ' maksimal ' + mx + '.'; }
        return '';
      case 'stand':
        return REGEX_STAND.test(v.trim().toUpperCase()) ? '' : 'Nomor stand 1–10 karakter: huruf, angka, atau tanda hubung. Contoh: P-07';
      case 'wajib':
      case 'pilih':
        return '';
    }
    return '';
  }

  function tampilkanGalat(el, pesan) {
    var kotak = document.getElementById('err-' + el.id);
    if (kotak) { kotak.textContent = pesan; }
    if (pesan) { el.setAttribute('aria-invalid', 'true'); } else { el.removeAttribute('aria-invalid'); }
  }

  /* ---------- Validasi formulir ---------- */
  document.querySelectorAll('form[data-validasi]').forEach(function (form) {
    var kontrol = function () { return Array.prototype.slice.call(form.querySelectorAll('[data-aturan]')); };

    kontrol().forEach(function (el) {
      var cek = function () { tampilkanGalat(el, periksa(el, form)); };
      el.addEventListener('blur', function () { if (el.type !== 'file') { cek(); } });
      el.addEventListener('change', cek);
      el.addEventListener('input', function () { if (el.getAttribute('aria-invalid') === 'true') { cek(); } });
    });

    form.addEventListener('submit', function (ev) {
      var pertama = null;
      kontrol().forEach(function (el) {
        var g = periksa(el, form);
        tampilkanGalat(el, g);
        if (g && !pertama) { pertama = el; }
      });
      var grup = form.querySelector('[role="radiogroup"]');
      if (grup) {
        var radios = grup.querySelectorAll('input[type="radio"]');
        var ada = Array.prototype.some.call(radios, function (r) { return r.checked; });
        var kotakGrup = document.getElementById('err-keputusan');
        if (kotakGrup) { kotakGrup.textContent = ada ? '' : 'Pilih dulu: setujui atau tolak.'; }
        if (!ada && !pertama) { pertama = radios[0]; }
      }
      if (pertama) {
        ev.preventDefault();
        pertama.focus();
        return;
      }
      var tanya = form.getAttribute('data-konfirmasi');
      if (tanya && !window.confirm(tanya)) { ev.preventDefault(); return; }
      cegahKirimGanda(form);
    });
  });

  /* ---------- Konfirmasi untuk form tanpa validasi (hapus, kirim ulang, dll) ---------- */
  document.querySelectorAll('form[data-konfirmasi]:not([data-validasi])').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-konfirmasi'))) { ev.preventDefault(); return; }
      cegahKirimGanda(form);
    });
  });

  /* ---------- Cegah kirim ganda ---------- */
  function cegahKirimGanda(form) {
    var tombol = form.querySelectorAll('button[type="submit"]');
    setTimeout(function () {
      tombol.forEach(function (b) {
        b.setAttribute('aria-disabled', 'true');
        b.disabled = true;
        b.dataset.teksAsli = b.textContent;
        b.textContent = 'Memproses…';
      });
    }, 0);
  }
  // Tombol Kembali di browser memulihkan halaman dari cache: kembalikan tombol seperti semula.
  window.addEventListener('pageshow', function (ev) {
    if (!ev.persisted) { return; }
    document.querySelectorAll('button[data-teks-asli]').forEach(function (b) {
      b.disabled = false; b.removeAttribute('aria-disabled'); b.textContent = b.dataset.teksAsli;
    });
  });

  /* ---------- Penghitung karakter ---------- */
  document.querySelectorAll('[data-hitung]').forEach(function (angka) {
    var el = document.getElementById(angka.getAttribute('data-hitung'));
    if (!el) { return; }
    var maks = parseInt(el.getAttribute('maxlength') || '0', 10);
    var perbarui = function () {
      angka.textContent = el.value.length;
      if (angka.parentNode) { angka.parentNode.classList.toggle('lewat', maks > 0 && el.value.length > maks); }
    };
    el.addEventListener('input', perbarui);
    perbarui();
  });

  /* ---------- Admin: kolom nomor stand hanya untuk keputusan "setujui" ---------- */
  var blokStand = document.getElementById('blok-stand');
  if (blokStand) {
    var radios = document.querySelectorAll('#form-keputusan input[name="keputusan"]');
    var atur = function () {
      var pilih = document.querySelector('#form-keputusan input[name="keputusan"]:checked');
      var tampil = !pilih || pilih.value === 'setujui';
      blokStand.hidden = !tampil;
      var input = blokStand.querySelector('input');
      if (input) {
        input.disabled = !tampil;
        if (tampil) { input.setAttribute('data-aturan', 'stand'); input.required = true; }
        else { input.removeAttribute('data-aturan'); input.required = false; tampilkanGalat(input, ''); }
      }
    };
    // Pesan otomatis: terisi saat admin memilih Setujui / Tolak. Teks yang sudah diedit admin tidak ditimpa.
    var kotakPesan = document.getElementById('alasan');
    var pesanTerakhir = '';
    var isiPesan = function () {
      var pilih = document.querySelector('#form-keputusan input[name="keputusan"]:checked');
      if (!kotakPesan || !pilih) { return; }
      var baru = kotakPesan.getAttribute(pilih.value === 'setujui' ? 'data-pesan-setujui' : 'data-pesan-tolak') || '';
      if (kotakPesan.value.trim() === '' || kotakPesan.value === pesanTerakhir) {
        kotakPesan.value = baru; pesanTerakhir = baru;
        kotakPesan.dispatchEvent(new Event('input', { bubbles: true }));
        tampilkanGalat(kotakPesan, '');
      }
    };
    radios.forEach(function (r) { r.addEventListener('change', function () { atur(); isiPesan(); }); });
    atur();
    isiPesan();
  }

  /* ---------- Menu samping (HP) ---------- */
  (function () {
    var tombol = document.querySelector('.menu-tombol');
    var panel = document.getElementById('menu-panel');
    var latar = document.querySelector('.menu-latar');
    if (!tombol || !panel) { return; }
    var layarKecil = window.matchMedia('(max-width: 47.99em)');
    var buka = function () {
      document.body.classList.add('menu-buka');
      tombol.setAttribute('aria-expanded', 'true'); tombol.setAttribute('aria-label', 'Tutup menu');
      if (latar) { latar.hidden = false; window.requestAnimationFrame(function () { latar.classList.add('tampil'); }); }
      var pertama = panel.querySelector('a, button'); if (pertama) { setTimeout(function () { pertama.focus(); }, 50); }
    };
    var tutup = function (kembaliFokus) {
      document.body.classList.remove('menu-buka');
      tombol.setAttribute('aria-expanded', 'false'); tombol.setAttribute('aria-label', 'Buka menu');
      if (latar) { latar.hidden = true; }
      if (kembaliFokus) { tombol.focus(); }
    };
    tombol.addEventListener('click', function () { if (document.body.classList.contains('menu-buka')) { tutup(true); } else { buka(); } });
    document.querySelectorAll('[data-tutup-menu]').forEach(function (el) { el.addEventListener('click', function () { tutup(true); }); });
    panel.addEventListener('click', function (ev) { if (ev.target.closest('a')) { tutup(false); } });
    document.addEventListener('keydown', function (ev) {
      if (!document.body.classList.contains('menu-buka')) { return; }
      if (ev.key === 'Escape') { tutup(true); return; }
      if (ev.key === 'Tab') {   // fokus tetap berputar di dalam menu
        var item = panel.querySelectorAll('a, button'); if (!item.length) { return; }
        var awal = item[0], akhir = item[item.length - 1];
        if (ev.shiftKey && document.activeElement === awal) { ev.preventDefault(); akhir.focus(); }
        else if (!ev.shiftKey && document.activeElement === akhir) { ev.preventDefault(); awal.focus(); }
      }
    });
    var saatUbah = function () { if (!layarKecil.matches) { tutup(false); } };
    if (layarKecil.addEventListener) { layarKecil.addEventListener('change', saatUbah); } else { layarKecil.addListener(saatUbah); }
  })();

  /* ---------- Carousel ---------- */
  document.querySelectorAll('[data-carousel]').forEach(function (c) {
    var jalur = c.querySelector('.carousel__jalur');
    var slide = c.querySelectorAll('.slide');
    var titik = c.querySelectorAll('.carousel__titik button');
    if (!jalur || !slide.length) { return; }

    var aktif = function () {
      var tengah = jalur.scrollLeft + jalur.clientWidth / 2, terdekat = 0, jarak = Infinity;
      slide.forEach(function (s, i) {
        var d = Math.abs(s.offsetLeft + s.offsetWidth / 2 - tengah);
        if (d < jarak) { jarak = d; terdekat = i; }
      });
      return terdekat;
    };
    var ke = function (i) {
      i = Math.max(0, Math.min(slide.length - 1, i));
      jalur.scrollTo({ left: slide[i].offsetLeft - (jalur.clientWidth - slide[i].offsetWidth) / 2, behavior: 'smooth' });
    };
    var tandai = function () {
      var a = aktif();
      titik.forEach(function (t, i) { if (i === a) { t.setAttribute('aria-current', 'true'); } else { t.removeAttribute('aria-current'); } });
    };
    c.querySelectorAll('[data-arah]').forEach(function (b) {
      b.addEventListener('click', function () { ke(aktif() + parseInt(b.getAttribute('data-arah'), 10)); });
    });
    titik.forEach(function (t) { t.addEventListener('click', function () { ke(parseInt(t.getAttribute('data-ke'), 10)); }); });
    jalur.addEventListener('scroll', function () { window.requestAnimationFrame(tandai); }, { passive: true });
    jalur.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowRight') { ev.preventDefault(); ke(aktif() + 1); }
      if (ev.key === 'ArrowLeft') { ev.preventDefault(); ke(aktif() - 1); }
    });
  });

  /* ---------- Muncul saat di-scroll ---------- */
  var elemen = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var io = new IntersectionObserver(function (daftar) {
      daftar.forEach(function (d) { if (d.isIntersecting) { d.target.classList.add('tampil'); io.unobserve(d.target); } });
    }, { threshold: 0.12 });
    elemen.forEach(function (el) { io.observe(el); });
  } else {
    elemen.forEach(function (el) { el.classList.add('tampil'); });
  }
})();