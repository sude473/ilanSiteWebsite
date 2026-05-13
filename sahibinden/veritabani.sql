-- İlan Sitesi Veritabanı
CREATE DATABASE IF NOT EXISTS ilansite CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE ilansite;

-- Kullanıcılar
CREATE TABLE kullanicilar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    telefon VARCHAR(20),
    sifre VARCHAR(255) NOT NULL,
    profil_foto VARCHAR(255) DEFAULT 'default.png',
    rol ENUM('kullanici','admin') DEFAULT 'kullanici',
    durum ENUM('aktif','pasif','banli') DEFAULT 'aktif',
    kayit_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    son_giris DATETIME
);

-- Kategoriler
CREATE TABLE kategoriler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ust_id INT DEFAULT NULL,
    ad VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    ikon VARCHAR(50) DEFAULT 'fa-tag',
    sira INT DEFAULT 0,
    FOREIGN KEY (ust_id) REFERENCES kategoriler(id) ON DELETE SET NULL
);

-- İlanlar
CREATE TABLE ilanlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT NOT NULL,
    kategori_id INT NOT NULL,
    baslik VARCHAR(200) NOT NULL,
    aciklama TEXT NOT NULL,
    fiyat DECIMAL(12,2),
    fiyat_turu ENUM('TL','USD','EUR') DEFAULT 'TL',
    pazarlik TINYINT(1) DEFAULT 0,
    konum_il VARCHAR(80),
    konum_ilce VARCHAR(80),
    durum ENUM('aktif','pasif','onay_bekliyor','silindi') DEFAULT 'onay_bekliyor',
    ozellikler JSON,
    goruntuleme INT DEFAULT 0,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi DATETIME ON UPDATE CURRENT_TIMESTAMP,
    bitis_tarihi DATETIME,
    vitrin TINYINT(1) DEFAULT 0,
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (kategori_id) REFERENCES kategoriler(id)
);

-- İlan Fotoğrafları
CREATE TABLE ilan_fotolar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ilan_id INT NOT NULL,
    dosya VARCHAR(255) NOT NULL,
    kapak TINYINT(1) DEFAULT 0,
    sira INT DEFAULT 0,
    FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE CASCADE
);

-- Favoriler
CREATE TABLE favoriler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT NOT NULL,
    ilan_id INT NOT NULL,
    tarih DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_fav (kullanici_id, ilan_id),
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE CASCADE
);

-- Mesajlar
CREATE TABLE mesajlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ilan_id INT,
    gonderen_id INT NOT NULL,
    alici_id INT NOT NULL,
    mesaj TEXT NOT NULL,
    okundu TINYINT(1) DEFAULT 0,
    tarih DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gonderen_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (alici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
);

-- Şehirler
CREATE TABLE sehirler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(80) NOT NULL
);

-- Örnek veriler
INSERT INTO kullanicilar (ad_soyad, email, sifre, rol) VALUES
('Admin', 'admin@ilansite.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT INTO kategoriler (ust_id, ad, slug, ikon, sira) VALUES
(NULL, 'Vasıta', 'vasita', 'fa-car', 1),
(NULL, 'Emlak', 'emlak', 'fa-home', 2),
(NULL, 'Elektronik', 'elektronik', 'fa-mobile-alt', 3),
(NULL, 'Ev & Yaşam', 'ev-yasam', 'fa-couch', 4),
(NULL, 'Giyim & Aksesuar', 'giyim', 'fa-tshirt', 5),
(NULL, 'Spor & Hobi', 'spor-hobi', 'fa-futbol', 6),
(NULL, 'İş Makineleri', 'is-makineleri', 'fa-truck', 7),
(NULL, 'Diğer', 'diger', 'fa-ellipsis-h', 8);

INSERT INTO kategoriler (ust_id, ad, slug, ikon) VALUES
(1, 'Otomobil', 'otomobil', 'fa-car'),
(1, 'Motosiklet', 'motosiklet', 'fa-motorcycle'),
(1, 'Arazi Aracı', 'arazi-araci', 'fa-truck'),
(2, 'Kiralık Daire', 'kiralik-daire', 'fa-building'),
(2, 'Satılık Daire', 'satilik-daire', 'fa-building'),
(2, 'Satılık Arsa', 'satilik-arsa', 'fa-map'),
(3, 'Telefon', 'telefon', 'fa-mobile-alt'),
(3, 'Bilgisayar', 'bilgisayar', 'fa-laptop'),
(3, 'TV & Görüntü', 'tv', 'fa-tv');

INSERT INTO sehirler (ad) VALUES
('Adana'),('Ankara'),('Antalya'),('Bursa'),('Diyarbakır'),
('Eskişehir'),('Gaziantep'),('İstanbul'),('İzmir'),('Kayseri'),
('Kocaeli'),('Konya'),('Malatya'),('Mersin'),('Samsun'),
('Şanlıurfa'),('Trabzon');

-- Admin şifresi: password
