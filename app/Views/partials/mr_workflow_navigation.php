<?php
/**
 * Navigasi alur Manajemen Risiko
 *
 * Data yang perlu dikirim dari masing-masing view:
 * $mrNavCurrent  : nomor tahap aktif (1-7)
 * $mrNavIdKonteks: ID konteks yang sedang dibuka
 * $mrNavParams  : parameter filter tambahan (opsional)
 */

$mrNavSteps = [
    1 => [
        'label' => 'Penetapan Konteks',
        'url'   => 'penetapan-konteks/konteks',
    ],
    2 => [
        'label' => 'Identifikasi Risiko',
        'url'   => 'identifikasi-risiko',
    ],
    3 => [
        'label' => 'Analisis Risiko',
        'url'   => 'analisis-risiko',
    ],
    4 => [
        'label' => 'Evaluasi Risiko',
        'url'   => 'evaluasi-risiko',
    ],
    5 => [
        'label' => 'Rencana Penanganan Risiko',
        'url'   => 'rencana-penanganan',
    ],
    6 => [
        'label' => 'Pemantauan Risiko',
        'url'   => 'pemantauan-risiko',
    ],
    7 => [
        'label' => 'Pelaporan Risiko',
        'url'   => 'pelaporan-risiko',
    ],
];

$currentStep = (int) ($mrNavCurrent ?? 1);
$idKonteks   = (int) ($mrNavIdKonteks ?? 0);
$navParams   = $mrNavParams ?? [];

$buildNavUrl = static function (int $step) use (
    $mrNavSteps,
    $idKonteks,
    $navParams
) {
    $path = $mrNavSteps[$step]['url'];

    // Penetapan Konteks menggunakan ID konteks pada URL.
    if ($step === 1 && $idKonteks > 0) {
        $path .= '/' . $idKonteks;
    }

    $params = $navParams;

    // Modul selain Penetapan Konteks menerima ID konteks melalui GET.
    if ($step !== 1 && $idKonteks > 0) {
        $params['id_konteks'] = $idKonteks;
    }

    $query = http_build_query($params);

    return site_url($path) . ($query !== '' ? '?' . $query : '');
};
?>

<div class="mr-workflow-navigation d-flex justify-content-between align-items-center
            gap-3 mt-4 pt-3 border-top">

    <div>
        <?php if ($currentStep > 1): ?>
            <a href="<?= esc($buildNavUrl($currentStep - 1)) ?>"
               class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>
                Kembali
            </a>
        <?php endif; ?>
    </div>

    <div class="text-muted small text-center">
        Tahap <?= $currentStep ?> dari <?= count($mrNavSteps) ?>
        <span class="d-block fw-semibold">
            <?= esc($mrNavSteps[$currentStep]['label'] ?? '') ?>
        </span>
    </div>

    <div>
        <?php if ($currentStep < count($mrNavSteps)): ?>
            <a href="<?= esc($buildNavUrl($currentStep + 1)) ?>"
               class="btn btn-primary">
                Selanjutnya
                <i class="fas fa-arrow-right ms-1"></i>
            </a>
        <?php endif; ?>
    </div>

</div>
