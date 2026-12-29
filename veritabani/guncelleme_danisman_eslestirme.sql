
ALTER TABLE ogrenciler ADD COLUMN danisman_id INT NULL AFTER program_id, ADD INDEX idx_ogrenci_danisman (danisman_id);
