<div class="report-section form2-section form2-print">

    <?php if (empty($form2Data)): ?>
        <div class="empty-message">
            Data Identifikasi Risiko tidak ditemukan.
        </div>
    <?php else: ?>
        <?php
            function form2NumberedLines($text)
            {
                $text = trim((string) $text);
                if ($text === '') return '-';
                $lines = preg_split('/\r\n|\r|\n/', $text);
                $lines = array_values(array_filter(array_map('trim', $lines), fn($line) => $line !== ''));
                if (empty($lines)) return '-';
                $html = '';
                foreach ($lines as $i => $line) {
                    $line = preg_replace('/^[-•]\s*/', '', $line);
                    $line = preg_replace('/^\d+[.)]\s*/', '', $line);
                    $html .= ($i + 1) . '. ' . esc($line);
                    if ($i < count($lines) - 1) $html .= '<br>';
                }
                return $html;
            }

            usort($form2Data, function ($a, $b) {
                return (float) ($b['nilai_risiko'] ?? 0) <=> (float) ($a['nilai_risiko'] ?? 0);
            });

            $prioritasMap = [];
            $nomor = 1;
            foreach ($form2Data as $row) {
                $id = $row['id_identifikasi'];
                if (!isset($prioritasMap[$id])) {
                    $prioritasMap[$id] = $nomor++;
                }
            }

            // GROUPING BERLAPIS: Proses -> ID Risiko -> Penyebab
            $groupedData = [];
            foreach ($form2Data as $row) {
                $prosesKey = ($row['kode_proses'] ?? '-') . '|' . ($row['uraian_proses'] ?? '-');
                $riskId = $row['id_identifikasi'] ?? 0;
                $groupedData[$prosesKey][$riskId][] = $row;
            }

            if (!function_exists('form2RiskColor')) {
                function form2RiskColor($kemungkinan, $dampak)
                {
                    $k = (int) $kemungkinan;
                    $d = (int) $dampak;
                    $matrix = [
                        5 => [1 => '#bbf7d0', 2 => '#fde68a', 3 => '#fed7aa', 4 => '#fca5a5', 5 => '#fca5a5'],
                        4 => [1 => '#bfdbfe', 2 => '#fde68a', 3 => '#fed7aa', 4 => '#fed7aa', 5 => '#fca5a5'],
                        3 => [1 => '#bfdbfe', 2 => '#bbf7d0', 3 => '#fde68a', 4 => '#fed7aa', 5 => '#fca5a5'],
                        2 => [1 => '#bfdbfe', 2 => '#bbf7d0', 3 => '#fde68a', 4 => '#fde68a', 5 => '#fca5a5'],
                        1 => [1 => '#bfdbfe', 2 => '#bfdbfe', 3 => '#bfdbfe', 4 => '#bbf7d0', 5 => '#fca5a5'],
                    ];
                    return $matrix[$k][$d] ?? '#ffffff';
                }
            }
        ?>

        <table class="form2-table">
            <colgroup>
                <col style="width: 8%"> <!-- Proses Bisnis -->
                <col style="width: 12%"> <!-- Pernyataan Risiko -->
                <col style="width: 18%"> <!-- Penyebab / Dampak -->
                <col style="width: 5%"> <!-- Kategori -->
                <col style="width: 5%"> <!-- Area Dampak -->
                <col style="width: 5%"> <!-- Sumber Risiko -->
                <col style="width: 5%"> <!-- Kemungkinan -->
                <col style="width: 5%"> <!-- Dampak -->
                <col style="width: 4%"> <!-- Skor Risiko -->
                <col style="width: 4%"> <!-- Selera Risiko -->
                <col style="width: 14%"> <!-- Uraian Pengendalian -->
                <col style="width: 5%"> <!-- Efek Pengendalian -->
                <col style="width: 5%"> <!-- Respon Risiko -->
                <col style="width: 5%"> <!-- Prioritas -->
            </colgroup>

            <thead>
                <tr>
                    <th colspan="6" rowspan="2">Identifikasi Risiko</th>
                    <th colspan="6">Analisis Risiko</th>
                    <th colspan="2" rowspan="2" style="border-left: 1px solid #000 !important;">Evaluasi Risiko</th>
                </tr>
                <tr>
                    <th colspan="3">Risiko Aktual</th>
                    <th colspan="3">Pengendalian yang Telah Dilaksanakan</th>
                </tr>
                <tr>
                    <th>Proses Bisnis</th>
                    <th>Pernyataan Risiko</th>
                    <th>Penyebab Risiko / Dampak Risiko</th>
                    <th>Kategori Risiko</th>
                    <th>Area Dampak</th>
                    <th>Sumber Risiko</th>
                    <th>Kemungkinan</th>
                    <th>Dampak</th>
                    <th>Skor Risiko</th>
                    <th>Selera Risiko</th>
                    <th>Uraian</th>
                    <th>Efek Pengendalian</th>
                    <th>Respon Risiko</th>
                    <th>Prioritas</th>
                </tr>
                <tr class="number-row">
                    <?php for ($i = 1; $i <= 14; $i++): ?>
                        <th>(<?= $i ?>)</th>
                    <?php endfor; ?>
                </tr>
            </thead>


            <tbody>
                <?php foreach ($groupedData as $prosesKey => $risks): ?>
                    <?php foreach ($risks as $riskId => $items): ?>
                        <?php foreach ($items as $index => $row): ?>

                            <?php
                            $skor = $row['nilai_risiko'] ?? null;
                            $selera = $row['nilai_selera'] ?? '-';
                            $warnaRisiko = form2RiskColor(
                                $row['kemungkinan'] ?? 0,
                                $row['dampak'] ?? 0
                            );

                            $namaProses = ($row['kode_proses'] ?? '-') .
                                ' — ' . ($row['uraian_proses'] ?? '-');
                            ?>

                            <tr>
                                <!-- 1. Proses Bisnis -->
                                <td style="text-align:center; vertical-align:middle; font-weight:bold;">
                                    <?= esc($namaProses) ?>
                                </td>

                                <!-- 2. Pernyataan Risiko -->
                                <td style="vertical-align:top;">
                                    <?= nl2br(esc($row['pernyataan_risiko'] ?? '-')) ?>
                                </td>

                                <!-- 3. Penyebab dan Dampak -->
                                <td style="vertical-align:top;">
                                    <strong>Penyebab:</strong><br>
                                    <?= form2NumberedLines($row['penyebab_risiko'] ?? '-') ?>

                                    <br><br>

                                    <strong>Dampak:</strong><br>
                                    <?= form2NumberedLines($row['dampak_risiko'] ?? '-') ?>
                                </td>

                                <!-- 4. Kategori Risiko -->
                                <td style="text-align:center; vertical-align:middle;">
                                    <?= esc($row['nama_kategori'] ?? '-') ?>
                                </td>

                                <!-- 5. Area Dampak -->
                                <td style="text-align:center; vertical-align:middle;">
                                    <?= esc($row['area_dampak_list'] ?? '-') ?>
                                </td>

                                <!-- 6. Sumber Risiko -->
                                <td style="text-align:center; vertical-align:middle;">
                                    <?= esc($row['sumber_risiko'] ?? '-') ?>
                                </td>

                                <!-- 7. Kemungkinan -->
                                <td style="text-align:center; vertical-align:middle;">
                                    <?= esc($row['kemungkinan'] ?? '-') ?>
                                </td>

                                <!-- 8. Dampak -->
                                <td style="text-align:center; vertical-align:middle;">
                                    <?= esc($row['dampak'] ?? '-') ?>
                                </td>

                                <!-- 9. Skor Risiko -->
                                <td style="text-align:center; vertical-align:middle; background-color:<?= $warnaRisiko ?>; font-weight:bold;">
                                    <?= esc($skor ?? '-') ?>
                                </td>

                                <!-- 10. Selera Risiko -->
                                <td style="text-align:center; vertical-align:middle; background-color:<?= $warnaRisiko ?>; font-weight:bold;">
                                    <?= esc($selera) ?>
                                </td>

                                <!-- 11. Uraian Pengendalian -->
                                <td style="vertical-align:top;">
                                    <?= form2NumberedLines($row['uraian_pengendalian'] ?? '-') ?>
                                </td>

                                <!-- 12. Efek Pengendalian -->
                                <td style="text-align:center; vertical-align:top;">
                                    <?= esc($row['efektivitas'] ?? '-') ?>
                                </td>

                                <!-- 13. Respon Risiko -->
                                <td style="text-align:center; vertical-align:top;">
                                    <?= esc($row['opsi_tindakan'] ?? '-') ?>
                                </td>

                                <!-- 14. Prioritas -->
                                <td style="text-align:center; vertical-align:top; font-weight:bold;">
                                    <?= esc($prioritasMap[$riskId] ?? '-') ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>

        </table>

    <?php endif; ?>
</div>