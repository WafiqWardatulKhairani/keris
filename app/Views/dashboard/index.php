<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">

<div class="dash-wrap">
    <div class="dash-header">
        <div>
            <h4>Dashboard Manajemen Risiko</h4>
            <p>Ringkasan dan analisis data risiko organisasi</p>
        </div>
        <div class="dash-date" id="dashDate"></div>
    </div>

    <!-- 1. Filter -->
    <?= view('dashboard/filters') ?>

    <!-- 2. KPI Cards (4 Kotak di atas) -->
    <?= view('dashboard/_kpi_cards') ?>

    <!-- 3. Baris Kedua: Keterjadian (Kiri) & Status RTP (Kanan) -->
    <div class="grid-2">
        <?= view('dashboard/_keterjadian') ?>
        <?= view('dashboard/_status_rtp') ?>
    </div>

    <!-- 4. Baris Ketiga: 3 Kolom (Heatmap, Pie, Kategori) -->
    <div class="grid-heatmap">

        <!-- KIRI: Peta Risiko -->
        <div class="card">
            <div class="card-head">
                <span>Peta Risiko</span>
                <small>Kemungkinan × Dampak</small>
            </div>
            <div class="card-body">
                <?= view('dashboard/_risk_matriks', [
                    'matriks' => $matriks,
                    'heatmap' => $heatmap
                ]) ?>
            </div>
        </div>

        <!-- TENGAH: Level Risiko (Pie) -->
        <div class="card">
            <div class="card-head">
                <span>Level Risiko</span>
                <small>Distribusi tingkat risiko</small>
            </div>
            <div class="card-body pie-wrap">
                <div class="chart-container">
                    <canvas id="chartPie" role="img" aria-label="Distribusi level risiko"></canvas>
                </div>
                <div class="pie-legend" id="pieLegend"></div>
            </div>
        </div>

        <!-- KANAN: Risiko per Kategori (Bar Chart) -->
        <div class="card">
            <div class="card-head">
                <span>Risiko per Kategori</span>
                <small>Jumlah risiko pada setiap kategori</small>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="chartKategori" role="img" aria-label="Risiko per kategori"></canvas>
                </div>
            </div>
        </div>

    </div>

    <!-- 5. Progress Tim -->
    <?= view('dashboard/_progress') ?>
</div>

<!-- Popup Detail Risiko (Dipanggil di sini biar rapi) -->
<?= view('dashboard/_heatmap', ['matriks' => $matriks, 'heatmap' => $heatmap]) ?>

<div class="loading-overlay" id="loadingOverlay">
    <div class="spinner"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const DATA_URL = '<?= base_url('dashboard/data') ?>';
    const KETERJADIAN_URL = '<?= base_url('dashboard/keterjadian') ?>';
</script>

<script src="<?= base_url('assets/js/modules/dashboard/dashboard.js') ?>"></script>
<?= $this->endSection() ?>