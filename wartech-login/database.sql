CREATE DATABASE IF NOT EXISTS wartech CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE wartech;

CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL UNIQUE,
  username   VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,               -- hasil password_hash()
  role       ENUM('admin','pemilik') NOT NULL,                  -- admin = Kasir/Admin, pemilik = Pemilik
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategori (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS produk (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  kode        VARCHAR(30)  NOT NULL UNIQUE,
  nama        VARCHAR(100) NOT NULL,
  kategori_id INT NOT NULL,
  harga       INT NOT NULL,
  stok        INT NOT NULL DEFAULT 0,
  gambar      VARCHAR(255) NOT NULL DEFAULT '',   -- 'img/xxx.svg', URL, atau 'api/uploads/produk/xxx.jpg'
  deskripsi   VARCHAR(255) NOT NULL DEFAULT '',
  aktif       TINYINT(1) NOT NULL DEFAULT 1,
  unggulan    TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaksi (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nomor        VARCHAR(30) NOT NULL UNIQUE,        -- contoh TRX-20261211-K7Q2M
  user_id      INT NULL,                           -- NULL = pembeli tanpa login / kasir
  nama         VARCHAR(100) NOT NULL,
  telp         VARCHAR(20)  NOT NULL DEFAULT '',
  meja         VARCHAR(40)  NOT NULL DEFAULT '',
  catatan      VARCHAR(200) NOT NULL DEFAULT '',
  sumber       ENUM('kasir','online') NOT NULL,
  metode       ENUM('tunai','qris') NOT NULL,
  status       ENUM('menunggu','diproses','siap','selesai','batal') NOT NULL,
  lunas        TINYINT(1) NOT NULL DEFAULT 0,
  total        INT NOT NULL,
  bayar        INT NOT NULL DEFAULT 0,
  alasan       VARCHAR(120) NOT NULL DEFAULT '',
  stok_kembali TINYINT(1) NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaksi_item (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id INT NOT NULL,
  produk_id    INT NULL,
  kode         VARCHAR(30)  NOT NULL,              -- salinan kode, nama & harga saat dibeli
  nama         VARCHAR(100) NOT NULL,
  harga        INT NOT NULL,
  qty          INT NOT NULL,
  catatan      VARCHAR(120) NOT NULL DEFAULT '',
  FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
  FOREIGN KEY (produk_id)    REFERENCES produk(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Data awal (sama dengan data demo di frontend) ----------
INSERT IGNORE INTO users (id, nama, email, username, password, role) VALUES
  (1, 'Admin WarTech', 'admin@wartech.com', 'admin', '$2y$12$TJdnImDZZn3SHSL0HQqWnenvuP03JzP3Z9T5yqiL2baj1k0hxubbq', 'admin'),   -- login: admin / WAdmin-02
  (2, 'Pemilik WarTech', 'pemilik@wartech.com', 'pemilik', '$2y$12$S4MQFC9CslG36RxZYgBaTe2vbTG/gdlOpYFx/buZQcZw6MhsvFOyu', 'pemilik');   -- login: pemilik / WPemilik-01

INSERT IGNORE INTO kategori (id, nama) VALUES (1,'Makanan Berat'), (2,'Mi'), (3,'Camilan'), (4,'Minuman');

INSERT IGNORE INTO produk (id, kode, nama, kategori_id, harga, stok, gambar, deskripsi, aktif, unggulan) VALUES
  (1,  'MB-001', 'Nasi Goreng',   1, 15000, 20, 'img/nasi-goreng.svg',  'Nasi goreng dengan telur dan acar.', 1, 1),
  (2,  'MB-002', 'Ayam Geprek',   1, 17000, 15, 'img/ayam-geprek.svg',  'Ayam krispi dengan sambal geprek.', 1, 0),
  (3,  'MB-003', 'Soto Ayam',     1, 16000, 12, 'img/soto-ayam.svg',    'Soto ayam kuah kuning hangat.', 1, 0),
  (4,  'MB-004', 'Bakso',         1, 15000, 15, 'img/bakso.svg',        'Bakso sapi dengan kuah gurih.', 1, 1),
  (5,  'MI-001', 'Mie Goreng',    2, 14000, 20, 'img/mie-goreng.svg',   'Mie goreng bumbu spesial.', 1, 0),
  (6,  'MI-002', 'Mie Ayam',      2, 13000, 15, 'img/mie-ayam.svg',     'Mie ayam dengan topping ayam kecap.', 1, 0),
  (7,  'CM-001', 'Pisang Goreng', 3,  8000, 25, 'img/pisang-goreng.svg','Pisang goreng renyah.', 1, 0),
  (8,  'CM-002', 'Roti Bakar',    3, 10000, 15, 'img/roti-bakar.svg',   'Roti bakar cokelat keju.', 1, 0),
  (9,  'MN-001', 'Es Teh',        4,  5000, 40, 'img/es-teh.svg',       'Teh manis dingin.', 1, 1),
  (10, 'MN-002', 'Kopi Susu',     4, 10000, 30, 'img/kopi-susu.svg',    'Kopi susu dingin.', 1, 1),
  (11, 'MN-003', 'Jus Jeruk',     4,  8000, 20, 'img/jus-jeruk.svg',    'Jus jeruk segar.', 1, 0),
  (12, 'MN-004', 'Air Mineral',   4,  4000, 50, 'img/air-mineral.svg',  'Air mineral botol.', 1, 0);
