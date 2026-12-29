
ALTER TABLE kullanicilar ADD COLUMN personel_no VARCHAR(40) NULL AFTER email;
ALTER TABLE kullanicilar ADD COLUMN ret_gerekcesi TEXT NULL AFTER aktif;
ALTER TABLE isletmeler ADD COLUMN basvuru_sahibi_id INT NULL AFTER id;

