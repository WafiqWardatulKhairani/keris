<?php
$idTim = (int) (
    session('global_id_tim')
    ?: ($activeKonteks['id_tim'] ?? 0)
);

$userRole = session('user_role');

$canManage = !empty($canEdit)
    && in_array($userRole, ['admin', 'operator'], true);

$swot = [
    'S' => ['nama' => 'Strengths', 'arti' => 'Kekuatan'],
    'W' => ['nama' => 'Weaknesses', 'arti' => 'Kelemahan'],
    'O' => ['nama' => 'Opportunities', 'arti' => 'Peluang'],
    'T' => ['nama' => 'Threats', 'arti' => 'Ancaman'],
];

$pestle = [
    'P'   => ['nama' => 'Political', 'arti' => 'Politik'],
    'E'   => ['nama' => 'Economic', 'arti' => 'Ekonomi'],
    'S'   => ['nama' => 'Social', 'arti' => 'Sosial'],
    'T'   => ['nama' => 'Technological', 'arti' => 'Teknologi'],
    'L'   => ['nama' => 'Legal', 'arti' => 'Hukum'],
    'ENV' => ['nama' => 'Environmental', 'arti' => 'Lingkungan'],
];
?>

<section
    class="pk-section sp-analysis"
    id="swotPestleSection"
    data-id-tim="<?= $idTim ?>"
    data-can-manage="<?= $canManage ? '1' : '0' ?>">

    <div class="pk-context-panel pk-data-card">

        <!-- HEADER -->
        <div class="pk-data-header">
            <div class="pk-data-heading">
                <div class="pk-data-icon">
                    <i class="ti ti-chart-arcs-3"></i>
                </div>

                <div>
                    <div class="pk-data-title">
                        Analisis SWOT dan PESTLE
                    </div>
                    <div class="pk-data-subtitle">
                        Identifikasi faktor internal dan eksternal organisasi
                    </div>
                </div>
            </div>
        </div>

        <div class="pk-data-divider"></div>

        <div id="swotPestleLoading" class="sp-loading" hidden>
            <span class="spinner-border spinner-border-sm" role="status"></span>
            <span id="swotPestleLoadingText">
                Memuat data analisis...
            </span>
        </div>

        <!-- ANALISIS SWOT -->
        <div class="sp-category-group">
            <button
                type="button"
                class="sp-group-toggle"
                aria-expanded="false"
                aria-controls="spSwotContent"
                data-target="spSwotContent">

                <span class="sp-group-label">
                    <i class="fas fa-chevron-right sp-toggle-icon"></i>
                    <span>Analisis SWOT</span>
                </span>

                <span class="sp-group-action">
                    <i class="ti ti-chevron-right"></i>
                </span>
            </button>

            <div class="sp-group-content" id="spSwotContent" hidden>
                <div class="sp-category-list">
                    <?php foreach ($swot as $kode => $item): ?>
                        <button
                            type="button"
                            class="sp-category-row swot-pestle-category"
                            data-jenis="SWOT"
                            data-kategori="<?= esc($kode) ?>"
                            aria-label="Buka <?= esc($item['nama']) ?>">

                            <span class="sp-category-letter">
                                <?= esc($kode) ?>
                            </span>

                            <span class="sp-category-content">
                                <span class="sp-category-name">
                                    <?= esc($item['nama']) ?>
                                    (<?= esc($item['arti']) ?>)
                                </span>
                            </span>

                            <span class="sp-category-meta">
                                <i class="fas fa-chevron-right sp-category-action"></i>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ANALISIS PESTLE -->
        <div class="sp-category-group">
            <button
                type="button"
                class="sp-group-toggle"
                aria-expanded="false"
                aria-controls="spPestleContent"
                data-target="spPestleContent">

                <span class="sp-group-label">
                    <i class="fas fa-chevron-right sp-toggle-icon"></i>
                    <span>Analisis PESTLE</span>
                </span>

                <span class="sp-group-action">
                    <i class="ti ti-chevron-right"></i>
                </span>
            </button>

            <div class="sp-group-content" id="spPestleContent" hidden>
                <div class="sp-category-list">
                    <?php foreach ($pestle as $kode => $item): ?>
                        <button
                            type="button"
                            class="sp-category-row swot-pestle-category"
                            data-jenis="PESTLE"
                            data-kategori="<?= esc($kode) ?>"
                            aria-label="Buka <?= esc($item['nama']) ?>">

                            <span class="sp-category-letter">
                                <?= $kode === 'ENV' ? 'E' : esc($kode) ?>
                            </span>

                            <span class="sp-category-content">
                                <span class="sp-category-name">
                                    <?= esc($item['nama']) ?>
                                    (<?= esc($item['arti']) ?>)
                                </span>
                            </span>

                            <span class="sp-category-meta">
                                <i class="fas fa-chevron-right sp-category-action"></i>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    document.querySelectorAll(
        '#swotPestleSection .sp-group-toggle'
    ).forEach(function(button) {
        button.addEventListener('click', function() {
            const target = document.getElementById(
                button.dataset.target
            );

            if (!target) return;

            const isExpanded =
                button.getAttribute('aria-expanded') === 'true';

            button.setAttribute(
                'aria-expanded',
                String(!isExpanded)
            );

            target.hidden = isExpanded;

            const icon = button.querySelector('.sp-toggle-icon');

            if (icon) {
                icon.classList.toggle('fa-chevron-right', isExpanded);
                icon.classList.toggle('fa-chevron-down', !isExpanded);
            }
        });
    });

</script>