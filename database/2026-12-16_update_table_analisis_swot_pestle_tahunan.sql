-- 1. UBAH id_konteks AGAR BOLEH NULL
ALTER TABLE public.analisis_swot_pestle_tahunan
ALTER COLUMN id_konteks DROP NOT NULL;

-- 2. HAPUS INDEX LAMA
DROP INDEX IF EXISTS public.idx_analisis_swot_pestle_tahunan;

-- 3. INDEX BARU TANPA TAHUN
CREATE INDEX idx_analisis_swot_pestle_tim_kategori
ON public.analisis_swot_pestle_tahunan
(id_tim, jenis_analisis, kategori);

-- 4. HAPUS KOLOM TAHUN
ALTER TABLE public.analisis_swot_pestle_tahunan
DROP COLUMN tahun;