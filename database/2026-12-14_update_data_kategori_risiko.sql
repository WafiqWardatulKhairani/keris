
BEGIN;

-- =====================================================
-- 1. TAMBAHKAN KOLOM MASTER KATEGORI RISIKO
-- =====================================================

ALTER TABLE public.kategori_risiko
    ADD COLUMN IF NOT EXISTS kode_kategori VARCHAR(10),
    ADD COLUMN IF NOT EXISTS sumber_risiko VARCHAR(50),
    ADD COLUMN IF NOT EXISTS penjelasan TEXT;

-- =====================================================
-- 2. S1 - KEBIJAKAN
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'S1',
    nama_kategori = 'Kebijakan',
    sumber_risiko = 'Eksternal',
    penjelasan = $$Risiko akibat perubahan regulasi atau kebijakan pemerintah yang memaksa BPS mengubah atau menghentikan kegiatan secara mendadak. Bersifat eksternal murni (dari luar).$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 1;

-- =====================================================
-- 3. K1 - KEPATUHAN
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'K1',
    nama_kategori = 'Kepatuhan',
    sumber_risiko = 'Internal',
    penjelasan = $$Risiko terjadinya pelanggaran terhadap aturan birokrasi pemerintah, standar audit (BPK/BPKP), atau standar operasional prosedur (SOP) yang berlaku - TANPA unsur kesengajaan untuk menipu.
- Bersumber dari dalam atau internal seperti kelemahan sistem kontrol internal, kelalaian prosedur, atau ketidaktahuan aturan.$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 2;

-- =====================================================
-- 4. K2 - HUKUM
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'K2',
    nama_kategori = 'Hukum',
    sumber_risiko = 'Eksternal',
    penjelasan = $$Risiko yang timbul dari hubungan hukum BPS dengan pihak eksternal: baik berupa tuntutan/gugatan dari luar, maupun ketiadaan payung hukum yang kuat saat BPS menjalankan mandat baru.
- Sumber Risiko dari Eksternal atau luar, Lahir dari interaksi hukum BPS dengan lingkungan eksternal (responden, lembaga lain, perubahan regulasi).$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 3;

-- =====================================================
-- 5. S3 - REPUTASI
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'S3',
    nama_kategori = 'Reputasi',
    sumber_risiko = 'Eksternal',
    penjelasan = $$Risiko menurunnya kepercayaan masyarakat, lembaga internasional, atau pemangku kepentingan terhadap integritas, independensi, dan validitas data BPS, dimana penurunan kepercayaan ini TIDAK secara langsung bersumber dari kegagalan operasional, teknis, hukum, atau keamanan yang spesifik. Risiko ini bersumber dari eksternal atau luar.$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 4;

-- =====================================================
-- 6. O1 - OPERASIONAL
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'O1',
    nama_kategori = 'Operasional',
    sumber_risiko = 'Internal',
    penjelasan = $$Risiko kegagalan proses internal atau kesalahan manusia pada kegiatan sehari-hari yang bersumber dari dalam BPS sendiri, tanpa unsur kesengajaan dan bukan akibat kegagalan mitra/vendor atau force majeure.
- Seluruh penyebabnya berasal dari dalam BPS (Internal): SDM, prosedur, sistem kerja.$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 5;

-- =====================================================
-- 7. K3 - FRAUD
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'K3',
    nama_kategori = 'Fraud',
    sumber_risiko = 'Internal dan Eksternal',
    penjelasan = $$Risiko tindakan kecurangan yang dilakukan dengan SENGAJA oleh pihak internal maupun eksternal untuk memperoleh keuntungan pribadi atau menghindari kewajiban, yang merugikan BPS secara finansial, operasional, atau reputasional.
- Tindakan dilakukan secara sadar dan terencana. Kunci pembeda: adanya NIAT (mens rea) yang disengaja.$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 6;

-- =====================================================
-- 8. O2 - KEMITRAAN
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'O2',
    nama_kategori = 'Kemitraan',
    sumber_risiko = 'Eksternal',
    penjelasan = $$Risiko kegagalan pelaksanaan program statistik atau Dukungan Manajemen BPS yang disebabkan oleh pihak ketiga, baik dalam hubungan kerja sama formal (kontraktual/MoU) maupun nonformal (koordinasi, undangan resmi, kesepakatan lisan/administratif) yang berada dalam lingkup hubungan kerja sama yang dikelola BPS.
- Penyebab utama ada di pihak ketiga (Eksternal), namun dalam lingkup hubungan kontraktual/kerja sama yang dikelola BPS.$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 7;

-- =====================================================
-- 9. O3 - KONTIJENSI
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'O3',
    nama_kategori = 'Kontijensi',
    sumber_risiko = 'Eksternal',
    penjelasan = $$Risiko gangguan total atau masif pada operasional kegiatan BPS akibat kejadian force majeure eksternal yang tiba-tiba, di luar kendali BPS, dan menyebabkan kegiatan tidak dapat dilaksanakan sama sekali.
- Pemicu sepenuhnya dari luar BPS (Eksternal) dan bersifat tidak terduga.$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 8;

-- =====================================================
-- 10. T1 - APLIKASI TEKNOLOGI INFORMASI
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'T1',
    nama_kategori = 'Aplikasi Teknologi Informasi (TI)',
    sumber_risiko = 'Internal dan Eksternal',
    penjelasan = $$Risiko TI merupakan risiko yang berkaitan dengan program komputer yang diterapkan untuk melakukan tugas atau fungsi layanan TI.
- Risiko kegagalan fungsi, performa, atau ketersediaan perangkat lunak (software/aplikasi) yang digunakan dalam siklus statistik dan kegiatan operasional BPS, teknis maupun non teknis — mulai dari persiapan, pengumpulan data di lapangan hingga diseminasi kepada pengguna.
- Sumber: Internal sebagian (kualitas pengembangan internal) atau eksternal (vendor software).$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 9;

-- =====================================================
-- 11. T2 - KEAMANAN TEKNOLOGI INFORMASI
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'T2',
    nama_kategori = 'Keamanan Teknologi Informasi (TI)',
    sumber_risiko = 'Internal dan Eksternal',
    penjelasan = $$Risiko Keamanan TI, merupakan Risiko TI yang berkaitan dengan kerahasiaan, keutuhan, ketersediaan, keaslian, dan kenirsangkalan (nonrepudiation) sumber daya yang mendukung TI.
- Risiko terancamnya tiga pilar keamanan informasi BPS — Kerahasiaan (Confidentiality), Integritas (Integrity), dan Ketersediaan (Availability) aset informasi — akibat ancaman internal maupun eksternal yang bersifat disengaja atau tidak disengaja.
- Sumber: ancaman eksternal (serangan siber) dan internal (kesalahan konfigurasi, penyalahgunaan akses). Pembeda dari T3: T2 selalu berkaitan dengan keamanan INFORMASI, bukan hanya fisik perangkat.$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 10;

-- =====================================================
-- 12. T3 - INFRASTRUKTUR TEKNOLOGI INFORMASI
-- =====================================================

UPDATE public.kategori_risiko
SET kode_kategori = 'T3',
    nama_kategori = 'Infrastruktur Teknologi Informasi (TI)',
    sumber_risiko = 'Internal dan Eksternal',
    penjelasan = $$Risiko Infrastruktur TI, merupakan Risiko TI yang berkaitan dengan pusat data, jaringan intra pemerintah, dan sistem penghubung layanan pemerintah termasuk perangkat keras, perangkat lunak, dan fasilitas yang menjadi penunjang utama.
- Risiko kegagalan pada lapisan fisik dan virtual dari ekosistem teknologi BPS — mencakup perangkat keras, jaringan fisik, fasilitas penunjang, dan kapasitas komputasi — yang menjadi fondasi berjalannya seluruh aplikasi dan sistem BPS.
- Sumber: internal (pemeliharaan buruk, perencanaan kapasitas buruk) dan eksternal (kerusakan fisik, bencana lokal). Pembeda dari T2: T3 tidak berkaitan dengan ancaman keamanan informasi, melainkan kegagalan fisik/kapasitas.$$,
    updated_at = CURRENT_TIMESTAMP
WHERE id_kategori_risiko = 11;

-- =====================================================
-- 13. S2 - STRATEGIS (KATEGORI BARU)
-- =====================================================

INSERT INTO public.kategori_risiko
    (kode_kategori, nama_kategori, sumber_risiko, penjelasan, created_at, updated_at)
SELECT
    'S2',
    'Strategis',
    'Eksternal',
    $$Risiko ketidaktepatan atau kegagalan dalam pengambilan keputusan strategis BPS yang disebabkan dari faktor luar atau eksternal akibat perubahan lingkungan eksternal meliputi PESTEL: politik, ekonomi, sosial, teknologi, lingkungan, hukum.
- Penekanan risiko strategis di BPS adalah "jika risiko tersebut terjadi, maka tidak ada upaya korektif yang dapat dilakukan".
- Risiko strategis bersifat PARETO: artinya dengan mengidentifikasi dan memitigasi 20% risiko dapat mencegah dan mengatasi 80% risiko lainnya.
- Risiko strategis TIDAK SAMA dengan SASARAN STRATEGIS. Risiko strategis dapat terjadi pada sasaran strategis, program, dan kegiatan sesuai konsep yang ada.$$,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
WHERE NOT EXISTS (
    SELECT 1
    FROM public.kategori_risiko
    WHERE kode_kategori = 'S2'
);

COMMIT;
