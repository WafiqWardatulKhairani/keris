<div class="report-section form3-section">

    <?php if (empty($form3Data)): ?>

        <div class="empty-message">
            Data Rencana Penanganan Risiko tidak ditemukan.
        </div>

    <?php else: ?>

        <?php
        // GROUP BERDASARKAN RISIKO / EVALUASI
        $groupedRisiko = [];

        foreach ($form3Data as $row) {
            $groupedRisiko[$row['id_evaluasi']][] = $row;
        }

        $bulanIndonesia = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        ?>

        <table class="report-table form3-table">

            <colgroup>
                <col style="width: 7%">
                <col style="width: 16%">
                <col style="width: 22%">
                <col style="width: 18%">
                <col style="width: 10%">
                <col style="width: 10%">
                <col style="width: 6%">
                <col style="width: 6%">
                <col style="width: 5%">
            </colgroup>

            <thead>
                <tr>
                    <th rowspan="3">Prioritas Risiko</th>
                    <th rowspan="3">Pernyataan Risiko</th>
                    <th colspan="4">Rencana Penanganan Risiko</th>
                    <th colspan="3">Risiko Residu</th>
                </tr>

                <tr>
                    <th rowspan="2">Rencana Tindak Penanganan (RTP)</th>
                    <th colspan="2">Target</th>
                    <th rowspan="2">Penanggung Jawab</th>
                    <th rowspan="2">Kemungkinan</th>
                    <th rowspan="2">Dampak</th>
                    <th rowspan="2">Skor Risiko</th>
                </tr>

                <tr>
                    <th>Output</th>
                    <th>Waktu</th>
                </tr>

                <tr class="number-row">
                    <?php for ($i = 1; $i <= 9; $i++): ?>
                        <th>(<?= $i ?>)</th>
                    <?php endfor; ?>
                </tr>
            </thead>

            <?php foreach ($groupedRisiko as $items): ?>

                <?php
                $first = $items[0];
                $jumlahItem = count($items);
                ?>
                <tbody>

                    <tr class="form3-group-row">

                        <!-- 1. PRIORITAS RISIKO -->
                        <td class="form3-priority">
                            (<?= esc($first['prioritas_risiko'] ?? '-') ?>)
                        </td>

                        <!-- 2. PERNYATAAN RISIKO -->
                        <td class="form3-risk-statement">
                            <?= nl2br(esc($first['pernyataan_risiko'] ?? '-')) ?>
                        </td>

                        <!-- 3, 4, 5. RTP, OUTPUT, WAKTU -->
                        <td colspan="3" class="form3-plan-wrapper">

                            <table class="form3-inner-table">
                                <colgroup>
                                    <col style="width:44%">
                                    <col style="width:36%">
                                    <col style="width:20%">
                                </colgroup>

                                <tbody>
                                    <?php foreach ($items as $index => $item): ?>

                                        <tr>
                                            <!-- RTP -->
                                            <td>
                                                <?= $index + 1 ?>.
                                                <?= nl2br(esc($item['uraian_rtp'] ?? '-')) ?>
                                            </td>

                                            <!-- OUTPUT -->
                                            <td>
                                                <?= $index + 1 ?>.
                                                <?= nl2br(esc($item['target_output'] ?? '-')) ?>
                                            </td>

                                            <!-- WAKTU -->
                                            <td class="form3-waktu">
                                                <?php if (!empty($item['target_waktu'])): ?>

                                                    <?php
                                                    $timestamp = strtotime($item['target_waktu']);

                                                    if ($timestamp !== false):
                                                        $tanggal = date('d', $timestamp);
                                                        $bulan = $bulanIndonesia[(int) date('n', $timestamp)];
                                                        $tahunTarget = date('Y', $timestamp);
                                                    ?>

                                                        <?= $tanggal ?> <?= $bulan ?> <?= $tahunTarget ?>

                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>

                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                        </td>

                        <!-- 6. PENANGGUNG JAWAB -->
                        <td class="form3-pj">
                            Ketua Tim<br>
                            <?= esc($timkerja ?? '-') ?>
                        </td>

                        <!-- 7. KEMUNGKINAN RESIDU -->
                        <td class="form3-residu">
                            <?= esc($first['kemungkinan_residu'] ?? '-') ?>
                        </td>

                        <!-- 8. DAMPAK RESIDU -->
                        <td class="form3-residu">
                            <?= esc($first['dampak_residu'] ?? '-') ?>
                        </td>

                        <!-- 9. SKOR RISIKO -->
                        <td class="form3-residu">
                            <?= esc($first['skor_residu'] ?? '-') ?>
                        </td>

                    </tr>

                </tbody>

            <?php endforeach; ?>
        </table>

    <?php endif; ?>

</div>