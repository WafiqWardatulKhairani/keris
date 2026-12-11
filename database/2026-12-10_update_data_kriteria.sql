UPDATE public.kriteria_kemungkinan
SET deskripsi_frekuensi = CASE level
    WHEN 2 THEN 'Jarang: 2-5 kali dalam 1 tahun'
    WHEN 3 THEN 'Cukup sering: 6-9 kali dalam 1 tahun'
    WHEN 4 THEN 'Sering: 10-12 kali dalam 1 tahun'
    ELSE deskripsi_frekuensi
END
WHERE level IN (2, 3, 4);