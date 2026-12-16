
-- ============================================================
-- UPDATE KRITERIA SELERA RISIKO DAN MATRIKS RISIKO
-- Tanggal: 2026-12-16
-- Keterangan:
-- Penyesuaian rentang nilai risiko dan warna matriks risiko.
--
-- Rentang baru:
-- Level 1 :  1 -  5 (Biru)
-- Level 2 :  6 - 11 (Hijau)
-- Level 3 : 12 - 15 (Kuning)
-- Level 4 : 16 - 19 (Oranye)
-- Level 5 : 20 - 25 (Merah)
-- ============================================================

BEGIN;

-- 1. UPDATE RENTANG NILAI SELERA RISIKO

UPDATE selera_risiko
SET nilai_min = 1,
    nilai_max = 5,
    warna = 'biru'
WHERE level = 1;

UPDATE selera_risiko
SET nilai_min = 6,
    nilai_max = 11,
    warna = 'hijau'
WHERE level = 2;

UPDATE selera_risiko
SET nilai_min = 12,
    nilai_max = 15,
    warna = 'kuning'
WHERE level = 3;

UPDATE selera_risiko
SET nilai_min = 16,
    nilai_max = 19,
    warna = 'oranye'
WHERE level = 4;

UPDATE selera_risiko
SET nilai_min = 20,
    nilai_max = 25,
    warna = 'merah'
WHERE level = 5;


-- 2. UPDATE WARNA MATRIKS RISIKO

UPDATE matriks_risiko
SET warna = CASE
    WHEN nilai_risiko BETWEEN 1 AND 5 THEN 'biru'
    WHEN nilai_risiko BETWEEN 6 AND 11 THEN 'hijau'
    WHEN nilai_risiko BETWEEN 12 AND 15 THEN 'kuning'
    WHEN nilai_risiko BETWEEN 16 AND 19 THEN 'oranye'
    WHEN nilai_risiko BETWEEN 20 AND 25 THEN 'merah'
END;


COMMIT;
