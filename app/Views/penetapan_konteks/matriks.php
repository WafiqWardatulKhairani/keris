
<?php
// Susun data menjadi grid [kemungkinan][dampak]
$matrix = [];

foreach ($data as $row) {
    $matrix[$row['level_kemungkinan']][$row['level_dampak']] = $row;
}

$labelDampak = [
    1 => 'Tidak Signifikan',
    2 => 'Minor',
    3 => 'Moderat',
    4 => 'Signifikan',
    5 => 'Sangat Signifikan',
];

$labelKemungkinan = [
    5 => 'Hampir Pasti Terjadi',
    4 => 'Sering Terjadi',
    3 => 'Kadang Terjadi',
    2 => 'Jarang Terjadi',
    1 => 'Hampir Tidak Terjadi',
];

$legendaWarna = [
    ['label' => 'Biru', 'deskripsi' => 'Sangat Rendah', 'class' => 'risk-legend-blue'],
    ['label' => 'Hijau', 'deskripsi' => 'Rendah', 'class' => 'risk-legend-green'],
    ['label' => 'Kuning', 'deskripsi' => 'Sedang', 'class' => 'risk-legend-yellow'],
    ['label' => 'Oranye', 'deskripsi' => 'Tinggi', 'class' => 'risk-legend-orange'],
    ['label' => 'Merah', 'deskripsi' => 'Sangat Tinggi', 'class' => 'risk-legend-red'],
];
?>

<div class="pk-matriks-wrapper">

    <div class="pk-matriks-heading">
        <h5>Matriks Analisis Risiko</h5>
        <p>
            Digunakan untuk menentukan <strong>nilai dan tingkat risiko</strong>
            berdasarkan kombinasi <strong>kemungkinan</strong> dan <strong>dampak</strong>.
        </p>
    </div>

    <div class="risk-matrix-card">
        <div class="table-responsive">
            <table class="risk-matrix">
                <thead>
                    <tr>
                        <th rowspan="2" class="risk-axis-header">
                            Kemungkinan
                        </th>
                        <th colspan="5" class="risk-group-header">
                            Dampak
                        </th>
                    </tr>
                    <tr>
                        <?php foreach ($labelDampak as $label): ?>
                            <th class="risk-column-header">
                                <?= esc($label) ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($labelKemungkinan as $levelK => $namaK): ?>
                        <tr>
                            <th class="risk-row-header">
                                <span><?= esc($namaK) ?></span>
                                <small>Level <?= $levelK ?></small>
                            </th>

                            <?php for ($d = 1; $d <= 5; $d++):
                                $cell = $matrix[$levelK][$d] ?? null;
                            ?>
                                <td class="risk-matrix-data">
                                    <div class="risk-cell fw-bold <?= warna_risiko_class($cell['warna'] ?? null) ?>">
                                        <?= esc($cell['nilai_risiko'] ?? '-') ?>
                                    </div>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="risk-legend-card">
        <div class="risk-legend-title">
            <i class="ti ti-palette"></i>
            <span>Keterangan Warna Risiko</span>
        </div>

        <div class="risk-legend-list">
            <?php foreach ($legendaWarna as $item): ?>
                <div class="risk-legend-item">
                    <span class="risk-legend-badge <?= $item['class'] ?>">
                        <?= esc($item['label']) ?>
                    </span>
                    <span><?= esc($item['deskripsi']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>
