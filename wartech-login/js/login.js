/* Halaman login & daftar WarTech (khusus Kasir/Admin dan Pemilik) */
(function () {
  var $ = function (i) { return document.getElementById(i); }, busy = false;
  WT.deco();
  function pesan(t) { var m = $('msg'); m.textContent = t || ''; m.classList.toggle('d-none', !t); }
  function tombol(s) {
    var b = $('btn'), t = { idle: ['bi-arrow-right', 'Login'], loading: ['spinner', 'Memproses...'], ok: ['bi-check-lg', 'Login berhasil'] }[s];
    b.disabled = s !== 'idle';
    b.innerHTML = (t[0] === 'spinner' ? '<span class="spinner-border spinner-border-sm me-2"></span>' : '<i class="bi ' + t[0] + ' me-2"></i>') + '<span>' + t[1] + '</span>';
  }
  $('lupaA').onclick = function (e) { e.preventDefault(); pesan('Reset password belum tersedia. Hubungi pemilik atau admin.'); };
  $('eye').onclick = function () {
    var p = $('pass'), h = p.type === 'password'; p.type = h ? 'text' : 'password';
    this.innerHTML = '<i class="bi bi-eye' + (h ? '' : '-slash') + '"></i>';
  };
  $('f').addEventListener('submit', function (e) {
    e.preventDefault(); if (busy) return; pesan('');
    var u = $('user').value.trim(), p = $('pass').value;
    if (!u || !p) return pesan('Isi email/username dan password.');
    busy = true; tombol('loading');
    setTimeout(async function () {
      try {
        var usr = await WT.login(u, p);
        tombol('ok');
        var next = new URLSearchParams(location.search).get('next') || '';
        setTimeout(function () {
          var ruang = usr.role === 'admin' || usr.role === 'pemilik' ? usr.role : '';
          location.href = ruang ? (next.indexOf(ruang + '/') === 0 && /^[\w-]+\/[\w-]+\.html$/.test(next) ? next : ruang + '/index.html') : 'index.html';
        }, 700);
      } catch (er) { busy = false; tombol('idle'); pesan(er.message); }
    }, 500);
  });

  /* ---- efek hero: count-up, laptop menyesuaikan lebar + miring, parallax mouse ---- */
  document.querySelectorAll('[data-cnt]').forEach(function (el) {
    var to = +el.dataset.cnt, t0 = null;
    function f(t) { if (!t0) t0 = t; var k = Math.min((t - t0) / 1800, 1); el.textContent = Math.round(to * (1 - Math.pow(1 - k, 3))).toLocaleString('id-ID'); if (k < 1) requestAnimationFrame(f); }
    setTimeout(function () { requestAnimationFrame(f); }, 1000);
  });
  var lw = $('lw'), lp = $('lp'), tilt = $('tilt');
  tilt.style.height = '100%'; tilt.style.transition = 'transform .15s';
  function fit() { var s = Math.min(1, lw.clientWidth / 600); lp.style.transform = 'scale(' + s + ')'; lw.style.height = Math.round(368 * s) + 'px'; }
  fit(); addEventListener('resize', fit);
  lw.addEventListener('mousemove', function (e) {
    var r = lw.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
    tilt.style.transform = 'rotateX(' + (-y * 12) + 'deg) rotateY(' + (x * 14) + 'deg)';
  });
  lw.addEventListener('mouseleave', function () { tilt.style.transform = ''; });
  var fcs = document.querySelectorAll('[data-px]'), b1 = document.querySelector('.b1');
  addEventListener('mousemove', function (e) {
    var x = e.clientX / innerWidth - .5, y = e.clientY / innerHeight - .5;
    fcs.forEach(function (el) { var d = +el.dataset.px; el.style.translate = (-x * d) + 'px ' + (-y * d) + 'px'; });
    if (b1) b1.style.translate = (-x * 14) + 'px ' + (-y * 10) + 'px';
  }, { passive: true });
})();
