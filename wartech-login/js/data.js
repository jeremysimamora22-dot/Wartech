/* WarTech - data & aturan bisnis. Data disimpan di database MySQL lewat backend PHP (folder api/).
   Halaman membaca data dari cache di memori (sinkron) yang diisi dari server oleh WT.siap();
   perubahan data (login, pesan, produk, dst.) dikirim ke server dan mengembalikan Promise. */
var WT = (function () {
  var K = { kat: 'wt_kategori', prd: 'wt_produk', trx: 'wt_transaksi', usr: 'wt_users', ses: 'wt_session', cart: 'wt_cart', mine: 'wt_mine', tema: 'wt_tema', ver: 'wt_ver' };
  function get(k, d) { try { var v = JSON.parse(localStorage.getItem(k)); return v === null || v === undefined ? d : v; } catch (e) { return d; } }
  function set(k, v) { localStorage.setItem(k, JSON.stringify(v)); }
  function pad(n) { return String(n).padStart(2, '0'); }

  /* ---- data awal (hanya saat pertama kali dibuka) ---- */
  if (!localStorage.getItem(K.kat)) {
    set(K.kat, [{ id: 'k1', nama: 'Makanan Berat' }, { id: 'k2', nama: 'Mi' }, { id: 'k3', nama: 'Camilan' }, { id: 'k4', nama: 'Minuman' }]);
    var P = function (id, kode, nama, kat, harga, stok, gbr, desk, unggul) {
      return { id: id, kode: kode, nama: nama, kategoriId: kat, harga: harga, stok: stok, gambar: 'img/' + gbr + '.jfif', deskripsi: desk, aktif: true, unggulan: !!unggul };
    };
    set(K.prd, [
      P('p1', 'MB-001', 'Nasi Goreng', 'k1', 15000, 20, 'nasi-goreng', 'Nasi goreng dengan telur dan acar.', 1),
      P('p2', 'MB-002', 'Ayam Geprek', 'k1', 17000, 15, 'ayam-geprek', 'Ayam krispi dengan sambal geprek.', 0),
      P('p3', 'MB-003', 'Soto Ayam', 'k1', 16000, 12, 'soto-ayam', 'Soto ayam kuah kuning hangat.', 0),
      P('p4', 'MB-004', 'Bakso', 'k1', 15000, 15, 'bakso', 'Bakso sapi dengan kuah gurih.', 1),
      P('p5', 'MI-001', 'Mie Goreng', 'k2', 14000, 20, 'mie-goreng', 'Mie goreng bumbu spesial.', 0),
      P('p6', 'MI-002', 'Mie Ayam', 'k2', 13000, 15, 'mie-ayam', 'Mie ayam dengan topping ayam kecap.', 0),
      P('p7', 'CM-001', 'Pisang Goreng', 'k3', 8000, 25, 'pisang-goreng', 'Pisang goreng renyah.', 0),
      P('p8', 'CM-002', 'Roti Bakar', 'k3', 10000, 15, 'roti-bakar', 'Roti bakar cokelat keju.', 0),
      P('p9', 'MN-001', 'Es Teh', 'k4', 5000, 40, 'es-teh', 'Teh manis dingin.', 1),
      P('p10', 'MN-002', 'Kopi Susu', 'k4', 10000, 30, 'kopi-susu', 'Kopi susu dingin.', 1),
      P('p11', 'MN-003', 'Jus Jeruk', 'k4', 8000, 20, 'jus-jeruk', 'Jus jeruk segar.', 0),
      P('p12', 'MN-004', 'Air Mineral', 'k4', 4000, 50, 'air-mineral', 'Air mineral botol.', 0)
    ]);
  }

  /* Versi lama menyimpan semua data di browser. Bersihkan sekali supaya tidak bentrok dengan data server. */
  if (localStorage.getItem(K.ver) !== 'server1') {
    [K.kat, K.prd, K.trx, K.usr, K.ses, K.cart, K.mine].forEach(function (k) { localStorage.removeItem(k); });
    localStorage.setItem(K.ver, 'server1');
  }

  var base = document.body.getAttribute('data-base') || '';
  var API = base + 'api/';
  var cache = { user: null, kategori: [], produk: [], trx: [], qrisDinamis: false };

  /* ---- komunikasi dengan server ---- */
  function req(path, opt) {
    return fetch(API + path, Object.assign({ credentials: 'same-origin' }, opt)).then(function (res) {
      return res.text().then(function (txt) {
        var d; try { d = JSON.parse(txt); } catch (e) { d = { ok: false, pesan: 'Server tidak merespons dengan benar. Pastikan Laragon (Apache + MySQL) menyala dan buka lewat http://localhost/...' }; }
        if (!d.ok) { var er = new Error(d.pesan || 'Terjadi kesalahan.'); er.status = res.status; throw er; }
        return d;
      });
    });
  }
  function kirimJson(path, body) { return req(path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }); }

  function muat() {
    var q = new URLSearchParams(), no = new URLSearchParams(location.search).get('no');
    var mine = get(K.mine, []); if (mine.length) q.set('mine', mine.join(','));
    if (no) q.set('no', no);
    return req('data.php' + (q.toString() ? '?' + q.toString() : '')).then(function (d) {
      cache.user = d.user; cache.kategori = d.kategori; cache.produk = d.produk; cache.trx = d.trx; cache.qrisDinamis = !!d.qrisDinamis;
      return d;
    });
  }
  function gagalMuat(er) {
    var a = document.createElement('div');
    a.className = 'alert alert-danger m-3'; a.setAttribute('role', 'alert');
    a.textContent = 'Tidak bisa memuat data dari server: ' + er.message;
    document.body.prepend(a);
  }
  function ubahCacheTrx(t) {
    var i = cache.trx.findIndex(function (x) { return x.no === t.no; });
    if (i > -1) cache.trx[i] = t; else cache.trx.unshift(t);
  }

  var api = {
    K: K, get: get, set: set, pad: pad, base: base,
    STATUS: { menunggu: 'Menunggu', diproses: 'Diproses', siap: 'Siap Diambil', selesai: 'Selesai', batal: 'Dibatalkan' },
    rupiah: function (n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
    tgl: function (iso) { return new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }); },
    ymd: function (d) { d = new Date(d); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); },
    esc: function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); },
    uid: function (p) { return p + Date.now().toString(36) + Math.random().toString(36).slice(2, 5); },

    /* ---- memuat data: panggil lewat WT.siap(function () { ...kode halaman... }) ---- */
    siap: function (fn) { return muat().then(fn, gagalMuat); },
    segarkan: muat,

    /* ---- baca data (dari cache) ---- */
    kategori: function () { return cache.kategori; },
    produk: function () { return cache.produk; },
    trx: function () { return cache.trx; },
    qrisDinamis: function () { return cache.qrisDinamis; },
    namaKategori: function (id) { var k = api.kategori().find(function (x) { return x.id === id; }); return k ? k.nama : '-'; },
    gambar: function (p) { var g = p && p.gambar; if (!g) return api.base + 'img/placeholder.jfif'; return /^(data:|https?:)/.test(g) ? g : api.base + g; },

    /* ---- FR-05: pencarian produk berdasarkan kode / nama / kategori ---- */
    cariProduk: function (q, katId, hanyaAktif) {
      q = String(q || '').trim().toLowerCase();
      return api.produk().filter(function (p) {
        if (hanyaAktif && !p.aktif) return false;
        if (katId && p.kategoriId !== katId) return false;
        return !q || (p.kode + ' ' + p.nama + ' ' + api.namaKategori(p.kategoriId)).toLowerCase().indexOf(q) > -1;
      });
    },

    /* ---- keranjang pelanggan (tetap di browser) ---- */
    cart: function () { return get(K.cart, []); },
    saveCart: function (c) { set(K.cart, c); if (api.badge) api.badge(); },
    tambahKeranjang: function (id, qty, catatan) {
      var p = api.produk().find(function (x) { return x.id === id; });
      qty = Number(qty);
      if (!p || !p.aktif) throw new Error('Menu tidak tersedia.');
      if (!Number.isInteger(qty) || qty <= 0) throw new Error('Jumlah harus lebih dari 0.');      // FR-06
      var c = api.cart(), it = c.find(function (x) { return x.id === id; }), ada = it ? it.qty : 0;
      if (ada + qty > p.stok) throw new Error('Stok ' + p.nama + ' hanya tersisa ' + p.stok + '.');  // FR-06
      if (it) { it.qty += qty; if (catatan) it.catatan = catatan; } else c.push({ id: id, qty: qty, catatan: catatan || '' });
      api.saveCart(c);
    },

    /* ---- FR-03 / FR-04 / FR-06: buat transaksi (divalidasi & stok dikurangi di server). Mengembalikan Promise<transaksi> ---- */
    buatTransaksi: function (o) {
      var kasir = o.sumber === 'kasir';
      var body = kasir ? { nama: o.nama, bayar: o.bayar, items: o.items }
        : { nama: o.nama, telp: o.telp, meja: o.meja, catatan: o.catatan, metode: o.metode || 'tunai', items: o.items };
      return kirimJson(kasir ? 'pesanan/kasir.php' : 'pesanan/checkout.php', body).then(function (d) {
        ubahCacheTrx(d.trx);
        return muat().then(function () { return d.trx; });   // muat ulang agar stok di cache ikut berubah
      });
    },
    ALUR: { menunggu: ['diproses', 'batal'], diproses: ['siap', 'batal'], siap: ['selesai', 'batal'] },
    ubahStatus: function (no, status, alasan) {
      return kirimJson('pesanan/ubah_status.php', { no: no, status: status, alasan: alasan || '' }).then(function (d) { ubahCacheTrx(d.trx); return muat().then(function () { return d.trx; }); });
    },
    QRIS_IMG: 'img/qris.jpeg',
    tandaiLunas: function (no) {
      return kirimJson('pesanan/lunas.php', { no: no }).then(function (d) { ubahCacheTrx(d.trx); return d.trx; });
    },
    ingatPesanan: function (no) { var m = get(K.mine, []); m.unshift(no); set(K.mine, m.slice(0, 30)); },

    /* ---- admin: kategori & produk (async) ---- */
    simpanKategori: function (id, nama) { return kirimJson('kategori/simpan.php', { id: id || '', nama: nama }).then(muat); },
    hapusKategori: function (id) { return kirimJson('kategori/hapus.php', { id: id }).then(muat); },
    simpanProduk: function (formData) { return req('produk/simpan.php', { method: 'POST', body: formData }).then(function (d) { return muat().then(function () { return d; }); }); },
    hapusProduk: function (id) { return kirimJson('produk/hapus.php', { id: id }).then(function (d) { return muat().then(function () { return d; }); }); },

    /* ---- akun (tersimpan di database, session di server) ---- */
    user: function () { return cache.user; },
    login: function (idf, pw) {
      if (!String(idf).trim() || !pw) return Promise.reject(new Error('Isi email/username dan password.'));
      return kirimJson('auth/login.php', { idf: String(idf).trim(), password: pw }).then(function (d) { cache.user = d.user; return d.user; });
    },
    daftar: function (nama, email, pw) {
      if (String(nama).trim().length < 2) return Promise.reject(new Error('Nama minimal 2 karakter.'));
      if (String(email).indexOf('@') < 1) return Promise.reject(new Error('Email harus mengandung @.'));
      if (String(pw).length < 6) return Promise.reject(new Error('Password minimal 6 karakter.'));
      return kirimJson('auth/register.php', { nama: String(nama).trim(), email: String(email).trim(), password: pw }).then(function (d) { cache.user = d.user; return d.user; });
    },
    googleConfig: function () { return req('auth/google.php').then(function (d) { return d.clientId || ''; }); },
    googleLogin: function (token) { return kirimJson('auth/google.php', { access_token: token }).then(function (d) { cache.user = d.user; return d.user; }); },
    logout: function () { return req('auth/logout.php').catch(function () { }).then(function () { cache.user = null; }); },
    guard: function () {
      var u = api.user();
      if (!u || u.role !== 'admin') { location.replace(api.base + 'login.html?next=admin/' + location.pathname.split('/').pop()); return false; }
      return true;
    },

    /* ---- QR code (dipakai halaman pesanan untuk QRIS dinamis) ---- */
    gambarQR: function (el, teks) {
      function g() { el.innerHTML = ''; new QRCode(el, { text: teks, width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M }); }
      if (window.QRCode) return g();
      var s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js'; s.onload = g; document.head.appendChild(s);
    }
  };
  return api;
})();
