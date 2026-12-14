BEGIN;

DELETE FROM public.peraturan_terkait;

INSERT INTO public.peraturan_terkait
    (nama_peraturan, is_default)
VALUES
    ('PP No. 60 Tahun 2008 tentang SPIP', TRUE),
    ('Perpres No. 39 Tahun 2023 tentang MRPN', TRUE),
    ('Permen PPN/Bappenas No. 11 Tahun 2024 tentang Kerangka Kerja, Kelembagaan, dan Sistem Informasi MRPN', TRUE),
    ('UU No. 16 Tahun 1997 tentang Statistik', TRUE),
    ('Perpres No. 86 Tahun 2007 jo. Perpres No. 1 Tahun 2025 tentang BPS', TRUE),
    ('Peraturan BPS No. 2 Tahun 2025 tentang Organisasi dan Tata Kerja BPS', TRUE),
    ('Peraturan Kepala BPS No. 155 Tahun 2026 tentang Manajemen Risiko di BPS', TRUE),
    ('Lainnya, tuliskan ...', TRUE);

COMMIT;