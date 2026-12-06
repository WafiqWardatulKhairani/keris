
-- 1. Menambahkan kolom untuk nama instansi custom
ALTER TABLE public.konteks_pemangku
ADD COLUMN IF NOT EXISTS nama_lainnya VARCHAR(255);


-- 2. Menambahkan pilihan Nama/Instansi baru
INSERT INTO public.pemangku_kepentingan (nama_instansi, hubungan)
SELECT data.nama_instansi, 'Stakeholder Internal'
FROM (
    VALUES
        ('Kepala dan Wakil Kepala BPS'),
        ('Sekretaris Utama BPS'),
        ('Deputi, Inspektur Utama'),
        ('Direktur, Kepala Biro, Inspektur, Kepala Pusat'),
        ('BPS Provinsi/Kabupaten/Kota'),
        ('Pegawai BPS'),
        ('Mitra Statistik'),
        ('Badan Pemeriksa Keuangan (BPK)'),
        ('Badan Pengawasan Keuangan dan Pembangunan (BPKP)'),
        ('Kementerian PAN-RB'),
        ('Badan Perencanaan Pembangunan Nasional (BAPPENAS)'),
        ('Masyarakat (Responden)'),
        ('Masyarakat (Pengguna Data)'),
        ('Lainnya, sebutkan ...')
) AS data(nama_instansi)
WHERE NOT EXISTS (
    SELECT 1
    FROM public.pemangku_kepentingan pk
    WHERE LOWER(TRIM(pk.nama_instansi)) =
          LOWER(TRIM(data.nama_instansi))
);
