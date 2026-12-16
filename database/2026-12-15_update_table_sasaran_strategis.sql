
-- 1. Tambahkan kolom tahun.
-- Data lama otomatis ditetapkan sebagai tahun 2026.
ALTER TABLE public.tim_sasaran_strategis
ADD COLUMN tahun INTEGER NOT NULL DEFAULT 2026;

-- 2. Ganti primary key lama menjadi kombinasi tim dan tahun.
DO $$
DECLARE
    pk_name TEXT;
BEGIN
    SELECT conname
    INTO pk_name
    FROM pg_constraint
    WHERE conrelid = 'public.tim_sasaran_strategis'::regclass
      AND contype = 'p';

    IF pk_name IS NOT NULL THEN
        EXECUTE format(
            'ALTER TABLE public.tim_sasaran_strategis DROP CONSTRAINT %I',
            pk_name
        );
    END IF;
END $$;

ALTER TABLE public.tim_sasaran_strategis
ADD CONSTRAINT tim_sasaran_strategis_pkey
PRIMARY KEY (id_tim, tahun);

-- 3. Hapus default agar penyimpanan berikutnya
-- wajib menentukan tahun secara eksplisit.
ALTER TABLE public.tim_sasaran_strategis
ALTER COLUMN tahun DROP DEFAULT;
