
DROP DATABASE IF EXISTS unistaj;
CREATE DATABASE unistaj CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE unistaj;


CREATE TABLE programlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kod VARCHAR(20) NOT NULL UNIQUE,
    bolum_adi VARCHAR(150) NOT NULL,
    program_adi VARCHAR(150) NOT NULL
) ENGINE=InnoDB;


CREATE TABLE donemler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donem_kodu VARCHAR(30) NOT NULL UNIQUE,
    ad VARCHAR(120) NOT NULL,
    baslangic_tarihi DATE NOT NULL,
    bitis_tarihi DATE NOT NULL,
    tercih_son_tarih DATETIME NOT NULL,
    toplam_hafta INT NOT NULL DEFAULT 15,
    toplam_saat INT NOT NULL DEFAULT 600,
    aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;


CREATE TABLE isletmeler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    basvuru_sahibi_id INT DEFAULT NULL,
    unvan VARCHAR(200) NOT NULL,
    vergi_no VARCHAR(30) DEFAULT NULL,
    mersis_no VARCHAR(40) DEFAULT NULL,
    sgk_sicil_no VARCHAR(50) DEFAULT NULL,
    sektor VARCHAR(150) NOT NULL,
    ilce VARCHAR(80) NOT NULL DEFAULT 'Elazığ Merkez',
    adres TEXT,
    telefon VARCHAR(40) DEFAULT NULL,
    email VARCHAR(120) DEFAULT NULL,
    yetkili_adi VARCHAR(120) NOT NULL,
    servis_var ENUM('Evet','Hayir','Bilinmiyor') NOT NULL DEFAULT 'Bilinmiyor',
    yemek_var ENUM('Evet','Hayir','Bilinmiyor') NOT NULL DEFAULT 'Bilinmiyor',
    egitici_adi VARCHAR(120) DEFAULT NULL,
    egitici_belge VARCHAR(150) DEFAULT NULL,
    egitici_sayisi INT NOT NULL DEFAULT 1,
    program_id INT NOT NULL,
    kontenjan INT NOT NULL DEFAULT 0,
    ulasim_dakika INT NOT NULL DEFAULT 30,
    protokol_no VARCHAR(60) DEFAULT NULL,
    protokol_baslangic DATE DEFAULT NULL,
    protokol_bitis DATE DEFAULT NULL,
    ek5_alan_uygun TINYINT(1) NOT NULL DEFAULT 0,
    ek5_altyapi_uygun TINYINT(1) NOT NULL DEFAULT 0,
    ek5_egitici_uygun TINYINT(1) NOT NULL DEFAULT 0,
    ek5_isg_uygun TINYINT(1) NOT NULL DEFAULT 0,
    ek5_fiziksel_uygun TINYINT(1) NOT NULL DEFAULT 0,
    ek5_yerinde_inceleme TINYINT(1) NOT NULL DEFAULT 0,
    ek5_durum ENUM('Bekliyor','Uygun','Sartli','Uygun Degil') NOT NULL DEFAULT 'Bekliyor',
    ek5_aciklama TEXT,
    gorusme_gerekli TINYINT(1) NOT NULL DEFAULT 0,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    ret_gerekcesi TEXT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programlar(id)
) ENGINE=InnoDB;


CREATE TABLE kullanicilar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_adi VARCHAR(60) NOT NULL UNIQUE,
    sifre_hash VARCHAR(255) NOT NULL,
    ad_soyad VARCHAR(120) NOT NULL,
    email VARCHAR(120) DEFAULT NULL,
    personel_no VARCHAR(40) DEFAULT NULL,
    rol ENUM('admin','komisyon','isletme','ogrenci','danisman') NOT NULL,
    program_id INT DEFAULT NULL,
    isletme_id INT DEFAULT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    ret_gerekcesi TEXT DEFAULT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programlar(id) ON DELETE SET NULL,
    FOREIGN KEY (isletme_id) REFERENCES isletmeler(id) ON DELETE SET NULL
) ENGINE=InnoDB;


CREATE TABLE ogrenciler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT DEFAULT NULL,
    ogrenci_no VARCHAR(30) NOT NULL UNIQUE,
    ad_soyad VARCHAR(120) NOT NULL,
    tc_no VARCHAR(11) DEFAULT NULL,
    program_id INT NOT NULL,
    donem_id INT NOT NULL,
    gno DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    telefon VARCHAR(40) DEFAULT NULL,
    email VARCHAR(120) DEFAULT NULL,
    ikamet_ilce VARCHAR(100) DEFAULT 'Elazığ Merkez',
    ulasim_durumu VARCHAR(120) DEFAULT 'Toplu taşıma / Servis',
    on_kosul_durum ENUM('Inceleniyor','Uygun','Eksik','Uygun Degil') NOT NULL DEFAULT 'Inceleniyor',
    on_kosul_notu VARCHAR(255) DEFAULT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE SET NULL,
    FOREIGN KEY (program_id) REFERENCES programlar(id),
    FOREIGN KEY (donem_id) REFERENCES donemler(id)
) ENGINE=InnoDB;


CREATE TABLE tercihler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ogrenci_id INT NOT NULL,
    donem_id INT NOT NULL,
    isletme_id INT NOT NULL,
    sira TINYINT NOT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ogrenci_sira (ogrenci_id, donem_id, sira),
    UNIQUE KEY uq_ogrenci_isletme (ogrenci_id, donem_id, isletme_id),
    FOREIGN KEY (ogrenci_id) REFERENCES ogrenciler(id) ON DELETE CASCADE,
    FOREIGN KEY (donem_id) REFERENCES donemler(id),
    FOREIGN KEY (isletme_id) REFERENCES isletmeler(id)
) ENGINE=InnoDB;


CREATE TABLE gorusmeler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ogrenci_id INT NOT NULL,
    isletme_id INT NOT NULL,
    donem_id INT NOT NULL,
    gorusme_tarihi DATE DEFAULT NULL,
    sonuc ENUM('Bekliyor','Kabul','Ret') NOT NULL DEFAULT 'Bekliyor',
    gerekce TEXT,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gorusme (ogrenci_id, isletme_id, donem_id),
    FOREIGN KEY (ogrenci_id) REFERENCES ogrenciler(id) ON DELETE CASCADE,
    FOREIGN KEY (isletme_id) REFERENCES isletmeler(id),
    FOREIGN KEY (donem_id) REFERENCES donemler(id)
) ENGINE=InnoDB;


CREATE TABLE yerlestirmeler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ogrenci_id INT NOT NULL,
    isletme_id INT DEFAULT NULL,
    donem_id INT NOT NULL,
    tercih_sirasi TINYINT DEFAULT NULL,
    tercih_puani DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    ulasim_puani DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    toplam_puan DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    durum ENUM('Oneri','Komisyon Onayladi','Ilan Edildi','Iptal') NOT NULL DEFAULT 'Oneri',
    kaynak ENUM('Python','PHP Yedek','Manuel') NOT NULL DEFAULT 'Python',
    karar_no VARCHAR(60) DEFAULT NULL,
    karar_tarihi DATE DEFAULT NULL,
    degisiklik_gerekcesi TEXT,
    guncelleme_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_yerlesme_donem (ogrenci_id, donem_id),
    FOREIGN KEY (ogrenci_id) REFERENCES ogrenciler(id) ON DELETE CASCADE,
    FOREIGN KEY (isletme_id) REFERENCES isletmeler(id) ON DELETE SET NULL,
    FOREIGN KEY (donem_id) REFERENCES donemler(id)
) ENGINE=InnoDB;


CREATE TABLE devam_kayitlari (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ogrenci_id INT NOT NULL,
    isletme_id INT DEFAULT NULL,
    donem_id INT NOT NULL,
    tarih DATE NOT NULL,
    hafta_no TINYINT NOT NULL,
    durum ENUM('Var','Yok','Izinli','Raporlu') NOT NULL DEFAULT 'Var',
    saat INT NOT NULL DEFAULT 8,
    aciklama VARCHAR(255) DEFAULT NULL,
    kaydeden_id INT DEFAULT NULL,
    FOREIGN KEY (ogrenci_id) REFERENCES ogrenciler(id) ON DELETE CASCADE,
    FOREIGN KEY (isletme_id) REFERENCES isletmeler(id) ON DELETE SET NULL,
    FOREIGN KEY (donem_id) REFERENCES donemler(id),
    FOREIGN KEY (kaydeden_id) REFERENCES kullanicilar(id) ON DELETE SET NULL
) ENGINE=InnoDB;


CREATE TABLE haftalik_raporlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ogrenci_id INT NOT NULL,
    donem_id INT NOT NULL,
    hafta_no TINYINT NOT NULL,
    tarih_araligi VARCHAR(60) NOT NULL,
    yapilan_isler TEXT NOT NULL,
    kazanilan_beceriler TEXT,
    sorunlar TEXT,
    durum ENUM('Gonderildi','Onaylandi','Duzeltme Istendi') NOT NULL DEFAULT 'Gonderildi',
    danisman_yorumu TEXT,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ogrenci_id) REFERENCES ogrenciler(id) ON DELETE CASCADE,
    FOREIGN KEY (donem_id) REFERENCES donemler(id)
) ENGINE=InnoDB;


CREATE TABLE notlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ogrenci_id INT NOT NULL,
    donem_id INT NOT NULL,
    isyeri_notu DECIMAL(5,2) DEFAULT NULL,
    danisman_notu DECIMAL(5,2) DEFAULT NULL,
    dosya_notu DECIMAL(5,2) DEFAULT NULL,
    sunum_notu DECIMAL(5,2) DEFAULT NULL,
    isg_notu DECIMAL(5,2) DEFAULT NULL,
    toplam_not DECIMAL(5,2) DEFAULT NULL,
    basari_durumu VARCHAR(60) DEFAULT 'Bekliyor',
    aciklama VARCHAR(255) DEFAULT NULL,
    guncelleme_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_not_donem (ogrenci_id, donem_id),
    FOREIGN KEY (ogrenci_id) REFERENCES ogrenciler(id) ON DELETE CASCADE,
    FOREIGN KEY (donem_id) REFERENCES donemler(id)
) ENGINE=InnoDB;


CREATE TABLE islem_kayitlari (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT DEFAULT NULL,
    kullanici_adi VARCHAR(60) NOT NULL,
    rol VARCHAR(30) NOT NULL,
    islem VARCHAR(120) NOT NULL,
    detay TEXT,
    tarih TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;




INSERT INTO programlar (kod, bolum_adi, program_adi) VALUES
('KYN', 'Makine ve Metal Teknolojileri', 'Kaynak Teknolojisi'),
('KMY', 'Kimya ve Kimyasal İşleme Teknolojileri', 'Kimya Teknolojisi'),
('INS', 'İnşaat', 'İnşaat Teknolojisi'),
('YPD', 'İnşaat', 'Yapı Denetimi'),
('BLP', 'Bilgisayar Teknolojileri', 'Bilgisayar Programcılığı'),
('GYM', 'Tekstil, Giyim, Ayakkabı ve Deri Teknolojisi', 'Giyim Üretim Teknolojisi'),
('ELK', 'Elektronik ve Otomasyon', 'Elektronik Teknolojisi'),
('EUT', 'Tasarım', 'Endüstri Ürünleri Tasarımı'),
('DGT', 'Elektrik ve Enerji Bölümü', 'Doğalgaz ve Tesisatı Teknolojisi');

INSERT INTO donemler (donem_kodu, ad, baslangic_tarihi, bitis_tarihi, tercih_son_tarih, toplam_hafta, toplam_saat, aktif) VALUES
('2026-2027-BAHAR', '2026-2027 Bahar Yarıyılı (3+1 MUE)', '2027-02-15', '2027-05-28', '2027-02-05 23:59:59', 15, 600, 1);

-- Örnek İşletmeler (Bilgisayar Programcılığı id=5, Elektronik id=7, Kaynak id=1)
INSERT INTO isletmeler (
    unvan, vergi_no, mersis_no, sgk_sicil_no, sektor, ilce, adres, telefon, email,
    yetkili_adi, servis_var, yemek_var, egitici_adi, egitici_belge, egitici_sayisi,
    program_id, kontenjan, ulasim_dakika, protokol_no, protokol_baslangic, protokol_bitis,
    ek5_alan_uygun, ek5_altyapi_uygun, ek5_egitici_uygun, ek5_isg_uygun, ek5_fiziksel_uygun, ek5_yerinde_inceleme,
    ek5_durum, ek5_aciklama, gorusme_gerekli
) VALUES
(
    'Fırat Teknokent Yazılım A.Ş.', '1234567890', '0123456789000011', '2-2301-01-01-1001',
    'Yazılım ve Bilişim Teknolojileri', 'Elazığ Merkez', 'Üniversite Mah. Teknokent Binası No:4', '0424 237 11 11', 'ik@firatyazilim.example',
    'Ahmet Kaya', 'Evet', 'Evet', 'Merve Demir', 'Bilgisayar Mühendisliği Lisans', 2,
    5, 2, 20, 'PRT-2026-001', '2026-09-15', '2029-09-15',
    1, 1, 1, 1, 1, 1,
    'Uygun', 'işletme uygunluk tüm kriterler karşılandı.', 0
),
(
    'Elazığ OSB Dijital Sistemler Ltd. Şti.', '2345678901', '0234567890100012', '2-2301-01-01-1002',
    'Web Uygulamaları ve Veri Sistemleri', 'Elazığ OSB', 'Organize Sanayi Bölgesi 2. Cad. No:18', '0424 255 22 22', 'staj@osbdijital.example',
    'Selim Arslan', 'Evet', 'Evet', 'Burak Şahin', 'Yazılım Mühendisliği Lisans', 1,
    5, 2, 35, 'PRT-2026-002', '2026-10-01', '2029-10-01',
    1, 1, 1, 1, 1, 1,
    'Uygun', 'Yerinde inceleme yapıldı, uygun bulundu.', 1
),
(
    'Harput Bilişim ve Otomasyon A.Ş.', '3456789012', '0345678901200013', '2-2301-01-01-1003',
    'Bilişim Hizmetleri ve Teknik Destek', 'Elazığ Merkez', 'Yeni Mah. İstasyon Cad. No:42', '0424 212 33 33', 'info@harputbilisim.example',
    'Zeynep Yıldız', 'Hayir', 'Evet', 'Kemal Çelik', 'Bilgisayar Programcılığı Önlisans + Usta Öğretici', 1,
    5, 1, 15, 'PRT-2026-003', '2026-09-20', '2029-09-20',
    1, 1, 1, 1, 1, 1,
    'Uygun', 'Merkeze yakın, web ve SQL çalışmaları mevcut.', 0
),
(
    'Keban Kontrol Elektronik San. Tic.', '4567890123', '0456789012300014', '2-2301-01-01-1004',
    'Endüstriyel Otomasyon', 'Elazığ OSB', 'Organize Sanayi Bölgesi 5. Cad. No:9', '0424 255 44 44', 'ik@kebankontrol.example',
    'Hasan Polat', 'Evet', 'Evet', 'Cemil Özkan', 'Elektrik-Elektronik Mühendisliği Lisans', 1,
    7, 2, 45, 'PRT-2026-004', '2026-10-10', '2029-10-10',
    1, 1, 1, 1, 1, 1,
    'Uygun', 'PLC ve sensör uygulama altyapısı güçlü.', 0
),
(
    'Doğu Metal ve Kaynak Atölyesi', '5678901234', '0567890123400015', '2-2301-01-01-1005',
    'Metal İşleme', 'Elazığ OSB', 'Organize Sanayi Bölgesi 1. Cad. No:31', '0424 255 55 55', 'info@dogumetal.example',
    'Murat Aydın', 'Hayir', 'Hayir', 'Ali Kılıç', 'Ustalık Belgesi', 1,
    1, 2, 50, 'PRT-2026-005', '2026-09-01', '2027-01-10',
    1, 1, 1, 0, 1, 1,
    'Uygun Degil', 'İSG koşulları eksik ve protokol süresi dolmak üzere. Öğrenci yerleştirilemez!', 0
);


INSERT INTO kullanicilar (kullanici_adi, sifre_hash, ad_soyad, email, rol, program_id, isletme_id) VALUES
('elifnaz.burkev', '$2y$12$kGwwmJb1fRWf70DUi6ws2eg/9Xjicf55VVLcFJeLqpVdnAMs2pklK', 'Elif Naz Bürkev', NULL, 'admin', NULL, NULL),
('zeynep.koc', '$2y$12$kGwwmJb1fRWf70DUi6ws2eg/9Xjicf55VVLcFJeLqpVdnAMs2pklK', 'Zeynep Koç', NULL, 'admin', NULL, NULL),
('zeynep.kaya', '$2y$12$kGwwmJb1fRWf70DUi6ws2eg/9Xjicf55VVLcFJeLqpVdnAMs2pklK', 'Zeynep Kaya', NULL, 'admin', NULL, NULL);


INSERT INTO ogrenciler (kullanici_id, ogrenci_no, ad_soyad, tc_no, program_id, donem_id, gno, telefon, email, ikamet_ilce, ulasim_durumu, on_kosul_durum, on_kosul_notu) VALUES
(NULL, '250501001', 'Ayşe Karataş', '10000000001', 5, 1, 3.45, '0532 100 00 01', 'ayse@ogr.firat.edu.tr', 'Elazığ Merkez', 'Toplu taşıma / Servis', 'Uygun', 'Ön koşul derslerini tamamladı.'),
(NULL, '250501002', 'Emre Aksoy', '10000000002', 5, 1, 2.95, '0532 100 00 02', 'emre@ogr.firat.edu.tr', 'Elazığ Merkez', 'Toplu taşıma / Servis', 'Uygun', 'Ön koşul derslerini tamamladı.'),
(NULL, '250501003', 'Zehra Doğan', '10000000003', 5, 1, 3.60, '0532 100 00 03', 'zehra@ogr.firat.edu.tr', 'Elazığ Merkez', 'Yürüyerek / Otobüs', 'Uygun', 'Ön koşul derslerini tamamladı.'),
(NULL, '250501004', 'Yusuf Kurt', '10000000004', 5, 1, 3.10, '0532 100 00 04', 'yusuf@ogr.firat.edu.tr', 'Yazıkonak', 'Servis', 'Uygun', 'Ön koşul derslerini tamamladı.'),
(NULL, '250701001', 'Fatma Özdemir', '10000000005', 7, 1, 3.25, '0532 100 00 05', 'fatma@ogr.firat.edu.tr', 'Elazığ Merkez', 'Servis', 'Uygun', 'Ön koşul derslerini tamamladı.');

-
INSERT INTO tercihler (ogrenci_id, donem_id, isletme_id, sira) VALUES
(1, 1, 1, 1), (1, 1, 2, 2), (1, 1, 3, 3),
(2, 1, 1, 1), (2, 1, 3, 2), (2, 1, 2, 3),
(3, 1, 3, 1), (3, 1, 1, 2),
(4, 1, 2, 1), (4, 1, 1, 2),
(5, 1, 4, 1);


INSERT INTO gorusmeler (ogrenci_id, isletme_id, donem_id, gorusme_tarihi, sonuc, gerekce) VALUES
(4, 2, 1, '2027-01-20', 'Kabul', 'Ön görüşmede teknik yeterlilik uygun görüldü.'),
(1, 2, 1, '2027-01-21', 'Bekliyor', 'Görüşme planlandı.');


INSERT INTO islem_kayitlari (kullanici_id, kullanici_adi, rol, islem, detay) VALUES
(1, 'elifnaz.burkev', 'admin', 'Sistem Kurulumu', 'Demo verileri ve 2026-2027 Bahar dönemi oluşturuldu.');
