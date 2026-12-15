# WarTech: frontend tersambung ke backend PHP + MySQL

Paket ini MENGGANTIKAN backend versi sebelumnya (`wartech-backend.zip`). Struktur dan alur mengikuti frontend kamu (kategori, produk, transaksi, status menunggu/diproses/siap/selesai/batal), jadi **semua file .html tidak perlu diubah**.

## Cara pasang (Laragon)
1. Salin isi folder `wartech-login/` di zip ini ke `C:\laragon\www\wartech-login\` (timpa file `.js` dengan nama sama; folder `api/` baru).
   - File `.js` yang diganti: `data.js`, `layout.js`, `login.js`, `home.js`, `menu.js`, `keranjang.js`, `checkout.js`, `pesanan.js`, `riwayat.js`, `admin-dash.js`, `admin-kasir.js`, `admin-kategori.js`, `admin-laporan.js`, `admin-produk.js`, `admin-transaksi.js`. Letakkan di folder tempat file-file itu berada sekarang (kemungkinan `js/`).
2. phpMyAdmin -> Import `database.sql`. Kalau sebelumnya sudah import versi lama, hapus database `wartech` dulu, lalu import ulang.
3. Cek `api/config.php` (default Laragon: user `root`, password kosong). Perlu PHP 8.0 atau lebih baru.
4. Untuk export PDF: salin folder `fpdf` dari praktikum P14 ke `api/fpdf/` (harus ada `api/fpdf/fpdf.php`).
5. Buka lewat **http://localhost/wartech-login/** (bukan file://), karena session butuh server.
6. Login admin bawaan: `admin` / `admin123`. Segera ganti sebelum dipakai sungguhan, dan hapus tulisan "Demo admin" di `login.html`.

Tes cepat: buka `http://localhost/wartech-login/api/data.php`, harus muncul JSON berisi kategori dan produk.

## Apa yang berubah
| Sebelumnya (localStorage) | Sekarang (database) |
|---|---|
| Akun disimpan di browser, password polos | Tabel `users`, `password_hash`, role `admin`/`pelanggan` di session (P11, P12) |
| Produk & kategori di browser | Tabel `produk`, `kategori`; gambar produk diunggah ke `api/uploads/produk/` (P13) |
| Transaksi di browser | Tabel `transaksi` + `transaksi_item`; stok dikurangi/dikembalikan di server dalam transaksi database |
| Laporan hanya cetak | Tombol **Excel** dan **PDF** di halaman Laporan (P14) |
| Tab lain mendeteksi pesanan lewat `storage` | Admin dan halaman pesanan memeriksa server tiap 4-5 detik |

Halaman membaca data lewat `WT.siap(...)` (memuat dari `api/data.php`), sedangkan perubahan data memanggil endpoint dan mengembalikan Promise.

## Perilaku yang perlu kamu tahu
- **Nomor transaksi** kini berbentuk `TRX-20261211-K7Q2M` (5 karakter acak), bukan urutan 001, 002. Alasannya halaman pesanan bisa dibuka siapa saja yang tahu nomornya, jadi nomor tidak boleh bisa ditebak.
- **Pembeli tanpa login** tetap bisa memesan; nomor pesanannya diingat di browser mereka (seperti sebelumnya). Pelanggan yang login melihat pesanannya di semua perangkat.
- **Harga dan stok** dihitung ulang di server. Browser hanya mengirim id produk dan jumlah.
- **Produk yang sudah pernah dipesan** tidak dihapus, hanya dinonaktifkan (sama seperti perilaku lamamu), supaya riwayat tetap utuh.
- **Data lama di browser** (produk, transaksi, akun, keranjang demo) dibersihkan sekali saat halaman pertama dibuka.
- **Bug di kode lama yang ikut terperbaiki:** di `buatTransaksi` lama tertulis `metode: 'qris' ? 'qris' : 'tunai'`, yang selalu bernilai `'qris'`, sehingga pesanan tunai pun tercatat QRIS (dan halaman pesanan menampilkan QR untuk pesanan tunai). Sekarang metode yang dipilih di checkout yang dipakai.

## QRIS
- Standar: tetap memakai gambar `img/qris.png` seperti sebelumnya; admin menandai "Lunas" setelah melihat bukti bayar.
- Opsional (nominal otomatis): scan gambar QRIS tokomu dengan pembaca QR biasa, tempel teks panjangnya (diawali `000201`) ke `QRIS_STATIC` di `api/config.php`. Halaman pesanan lalu menampilkan QR baru berisi total pesanan, dan pilihan QRIS di checkout aktif walau `qris.png` belum ada. Tes dulu dengan pembayaran kecil.

## Daftar endpoint (`api/`)
`data.php` (muat data) - `auth/login.php`, `register.php`, `logout.php` - `kategori/simpan.php`, `hapus.php` - `produk/simpan.php`, `hapus.php` - `pesanan/checkout.php` (publik), `kasir.php`, `ubah_status.php`, `lunas.php` (admin) - `export/export_excel.php`, `export_pdf.php` (admin).

## Login dengan Google
1. Buat Client ID di Google Cloud Console (project baru -> OAuth consent screen -> Credentials -> OAuth client ID bertipe Web application). Di "Authorized JavaScript origins" isi `http://localhost` (dan `http://localhost:PORT` jika Laragon-mu memakai port selain 80). Redirect URI tidak perlu diisi.
2. Tempel Client ID (berakhiran `.apps.googleusercontent.com`) ke `GOOGLE_CLIENT_ID` di `api/config.php`. Client Secret tidak dipakai.
3. Muat ulang `login.html`: tombol "Login dengan Google" milikmu langsung berfungsi (tampilan tombol tidak berubah). Jika `GOOGLE_CLIENT_ID` kosong, tombol hanya menampilkan pesan bahwa login Google belum diaktifkan.

Cara kerja: klik tombol membuka jendela pilih akun Google, browser mendapat token, lalu `api/auth/google.php` memverifikasinya ke Google (`aud` = Client ID-mu, belum kedaluwarsa, email terverifikasi). Email yang belum terdaftar dibuatkan akun pelanggan otomatis (password acak); email yang sudah terdaftar langsung masuk ke akun itu. **Akun admin sengaja tidak bisa login lewat Google.**

Jika muncul "Tidak bisa menghubungi Google: SSL certificate problem", PHP di Laragon belum punya sertifikat CA: unduh `cacert.pem` dari curl.se, lalu isi `curl.cainfo` dan `openssl.cafile` di php.ini dengan path file itu, dan restart Apache.
