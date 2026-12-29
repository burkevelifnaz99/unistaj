
ALTER TABLE ogrenciler
MODIFY COLUMN on_kosul_durum ENUM('Inceleniyor','Uygun','Eksik','Uygun Degil') NOT NULL DEFAULT 'Inceleniyor';
