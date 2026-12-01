
-- =====================================================
-- Menambahkan UNIQUE constraint pada tabel
-- pemantauan_keterjadian_risiko
-- =====================================================

ALTER TABLE pemantauan_keterjadian_risiko
ADD CONSTRAINT uq_pemantauan_keterjadian
UNIQUE (id_identifikasi, tahun, triwulan);
