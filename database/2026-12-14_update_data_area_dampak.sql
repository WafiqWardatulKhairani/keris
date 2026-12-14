
BEGIN;

-- 1. Tambahkan kolom cakupan
ALTER TABLE public.area_dampak
ADD COLUMN IF NOT EXISTS cakupan_area_dampak TEXT;

-- 2. Area Dampak nomor 1
UPDATE public.area_dampak
SET
    nama_area_dampak = 'Beban Keuangan Negara (Fraud & Non-Fraud)',
    cakupan_area_dampak = 'Kerugian keuangan negara akibat fraud (manipulasi anggaran survei/sensus) atau non-fraud (inefisiensi anggaran)',
    updated_at = CURRENT_TIMESTAMP
WHERE id_area_dampak = 1;

-- 3. Area Dampak nomor 2
UPDATE public.area_dampak
SET
    nama_area_dampak = 'Penurunan Reputasi',
    cakupan_area_dampak = 'Rusaknya kepercayaan publik dan lembaga internasional terhadap integritas, independensi, dan validitas data BPS',
    updated_at = CURRENT_TIMESTAMP
WHERE id_area_dampak = 2;

-- 4. Area Dampak nomor 3
UPDATE public.area_dampak
SET
    nama_area_dampak = 'Sanksi Pidana, Perdata, dan/atau Administratif',
    cakupan_area_dampak = 'Hukuman hukum atas pelanggaran UU Statistik, kebocoran data responden, atau maladministrasi dalam kegiatan statistik',
    updated_at = CURRENT_TIMESTAMP
WHERE id_area_dampak = 3;

-- 5. Area Dampak nomor 4
UPDATE public.area_dampak
SET
    nama_area_dampak = 'Kecelakaan dan Penyakit Akibat Kerja',
    cakupan_area_dampak = 'Gangguan fisik/mental petugas lapangan saat pelaksanaan sensus/survei di lapangan, termasuk daerah terpencil dan konflik',
    updated_at = CURRENT_TIMESTAMP
WHERE id_area_dampak = 4;

-- 6. Area Dampak nomor 5
UPDATE public.area_dampak
SET
    nama_area_dampak = 'Gangguan terhadap Layanan Organisasi',
    cakupan_area_dampak = 'Gangguan pada layanan statistik BPS pengumpulan, pengolahan, analisis, dan diseminasi data- diukur dalam persentase jam operasional harian',
    updated_at = CURRENT_TIMESTAMP
WHERE id_area_dampak = 5;

-- 7. Area Dampak nomor 6
INSERT INTO public.area_dampak
    (nama_area_dampak, cakupan_area_dampak, created_at, updated_at)
SELECT
    'Penurunan Kinerja',
    'Tidak tercapainya target kinerja utama BPS coverage survei, response rate, ketepatan waktu rilis, tingkat kepuasan pengguna data',
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
WHERE NOT EXISTS (
    SELECT 1
    FROM public.area_dampak
    WHERE nama_area_dampak = 'Penurunan Kinerja'
);

COMMIT;
