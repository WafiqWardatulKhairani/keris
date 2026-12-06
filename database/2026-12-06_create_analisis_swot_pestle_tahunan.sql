-- =====================================================
-- KERIS
-- Membuat tabel Analisis SWOT dan PESTLE Tahunan
-- Tanggal: 2026-12-06
-- =====================================================

CREATE TABLE IF NOT EXISTS analisis_swot_pestle_tahunan (
    id_analisis SERIAL PRIMARY KEY,

    id_konteks INTEGER NOT NULL,
    id_tim INTEGER NOT NULL,

    jenis_analisis VARCHAR(10) NOT NULL,
    kategori VARCHAR(10) NOT NULL,
    uraian TEXT NOT NULL,

    tahun INTEGER NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_jenis_analisis_tahunan
        CHECK (jenis_analisis IN ('SWOT', 'PESTLE')),

    CONSTRAINT chk_kategori_analisis_tahunan
        CHECK (
            (jenis_analisis = 'SWOT'
                AND kategori IN ('S', 'W', 'O', 'T'))
            OR
            (jenis_analisis = 'PESTLE'
                AND kategori IN ('P', 'E', 'S', 'T', 'L', 'ENV'))
        )
);

-- Index untuk mempercepat pencarian berdasarkan tim dan tahun
CREATE INDEX IF NOT EXISTS idx_analisis_swot_pestle_tahunan
ON analisis_swot_pestle_tahunan
(id_tim, tahun, jenis_analisis, kategori);
