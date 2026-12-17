/* Pemilik: melihat rekap penjualan (harian/bulanan) dan produk terjual. Hanya baca; data dari api/pemilik/rekap.php (transaksi berstatus Selesai). */
WT.siap(function () {
  if (!WT.pemilik('rekap', 'Rekap Penjualan')) return;
  var $ = function (i) { return document.getElementById(i); }, ch = null, now = new Date(), nomor = 0;
  var BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  $('dari').value = WT.ymd(new Date(now.getFullYear(), now.getMonth(), 1)); $('sampai').value = WT.ymd(now); $('tahun').value = now.getFullYear();

  function ambil(q) {
    return fetch(WT.base + 'api/pemilik/rekap.php?' + new URLSearchParams(q).toString(), { credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (t) { var d; try { d = JSON.parse(t); } catch (e) { throw new Error('Server tidak merespons dengan benar.'); } if (!d.ok) throw new Error(d.pesan || 'Terjadi kesalahan.'); return d; });
  }
  function render() {
    var bulanan = $('jenis').value === 'bulanan', y = +$('tahun').value || now.getFullYear(), saya = ++nomor;
    ['gDari', 'gSampai'].forEach(function (g) { $(g).classList.toggle('d-none', bulanan); }); $('gTahun').classList.toggle('d-none', !bulanan);
    ambil({ jenis: bulanan ? 'bulanan' : 'harian', dari: $('dari').value, sampai: $('sampai').value, tahun: y }).then(function (d) {
      if (saya !== nomor) return;                       // abaikan respons lama kalau filter sudah berubah
      var rows = {}, R;
      if (bulanan) for (var m = 0; m < 12; m++) rows[y + '-' + WT.pad(m + 1)] = { l: BLN[m] + ' ' + y, trx: 0, item: 0, omzet: 0 };
      d.rows.forEach(function (r) { var p = r.k.split('-'); rows[r.k] = { l: bulanan ? BLN[+p[1] - 1] + ' ' + p[0] : p[2] + '/' + p[1] + '/' + p[0], trx: r.trx, item: r.item, omzet: r.omzet }; });
      R = Object.keys(rows).sort().map(function (k) { return rows[k]; });
      var tot = R.reduce(function (a, r) { return { trx: a.trx + r.trx, item: a.item + r.item, omzet: a.omzet + r.omzet }; }, { trx: 0, item: 0, omzet: 0 });
      $('ring').innerHTML = [['Jumlah transaksi', tot.trx], ['Item terjual', tot.item], ['Total omzet', WT.rupiah(tot.omzet)]].map(function (x) { return '<div class="col-sm-4"><div class="wt-card stat"><div class="muted small">' + x[0] + '</div><div class="n">' + x[1] + '</div></div></div>'; }).join('');
      $('jr').textContent = bulanan ? 'Rekap bulanan' : 'Rekap harian';
      $('th').innerHTML = '<tr><th>' + (bulanan ? 'Bulan' : 'Tanggal') + '</th><th class="text-end">Transaksi</th><th class="text-end">Item terjual</th><th class="text-end">Omzet</th></tr>';
      $('tb').innerHTML = R.length ? R.map(function (r) { return '<tr><td>' + r.l + '</td><td class="text-end">' + r.trx + '</td><td class="text-end">' + r.item + '</td><td class="text-end">' + WT.rupiah(r.omzet) + '</td></tr>'; }).join('') : '<tr><td colspan="4" class="text-center muted py-4">Belum ada data penjualan pada periode ini.</td></tr>';
      $('tp').innerHTML = d.produk.length ? d.produk.map(function (p) { return '<tr><td>' + WT.esc(p.kode) + '</td><td>' + WT.esc(p.nama) + '</td><td class="text-end">' + p.qty + '</td><td class="text-end">' + WT.rupiah(p.omzet) + '</td></tr>'; }).join('') : '<tr><td colspan="4" class="text-center muted py-4">Belum ada produk terjual.</td></tr>';
      if (typeof Chart === 'undefined') return;
      if (ch) ch.destroy();
      ch = new Chart($('ch'), { type: 'bar', data: { labels: R.map(function (r) { return r.l; }), datasets: [{ label: 'Omzet (Rp)', data: R.map(function (r) { return r.omzet; }), backgroundColor: '#3B82F6', borderRadius: 8 }] }, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
    }).catch(function (er) { WT.toast(er.message, 'err'); });
  }
  ['jenis', 'dari', 'sampai', 'tahun'].forEach(function (i) { $(i).addEventListener('change', render); });
  $('cetak').onclick = function () { window.print(); };
  render();
  setInterval(function () { if (!document.hidden) render(); }, 15000);   // rekap ikut diperbarui saat ada transaksi baru
});
