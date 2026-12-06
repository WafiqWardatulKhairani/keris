<div class="report-section form4-section">

    <?php if (empty($form4Data)): ?>

        <div class="empty-message">
            Data Pemantauan Risiko yang telah disetujui tidak ditemukan.
        </div>

    <?php else: ?>

        <?php
        // GROUP BERDASARKAN IDENTITAS RISIKO
        $groupedRisiko = [];

        foreach ($form4Data as $row) {
            $groupedRisiko[$row['id_identifikasi']][] = $row;
        }

        // GROUP RTP DI DALAM SETIAP RISIKO
        foreach ($groupedRisiko as $idRisiko => $items) {
            $groupedRtp = [];

            foreach ($items as $item) {
                $idRtp = $item['id_rtp'] ?? null;

                $key = $idRtp !== null
                    ? 'rtp_' . $idRtp
                    : 'rtp_' . md5(
                        ($item['uraian_rtp'] ?? '') .
                            ($item['target_output'] ?? '') .
                            ($item['target_waktu'] ?? '')
                    );

                $groupedRtp[$key][] = $item;
            }

            $groupedRisiko[$idRisiko] = $groupedRtp;
        }

        // FORMAT NILAI TANGGAL
        function form4Date($date)
        {
            if (empty($date)) return '-';

            $timestamp = strtotime($date);

            return $timestamp !== false
                ? date('d/m/Y', $timestamp)
                : '-';
        }

        // GABUNG NILAI YANG SAMA TANPA DUPLIKASI
        function form4Values($items, $field, $date = false)
        {
            $values = [];

            foreach ($items as $item) {
                $value = trim((string) ($item[$field] ?? ''));

                if ($value === '') continue;

                $value = $date ? form4Date($value) : $value;

                if (!in_array($value, $values, true)) {
                    $values[] = $value;
                }
            }

            return !empty($values)
                ? implode('<br>', array_map('esc', $values))
                : '-';
        }
        ?>

        <table class="report-table form4-table" style="width: 100%; table-layout: fixed;">

            <colgroup>
                <col style="width: 3%">
                <col style="width: 11%">
                <col style="width: 5%">
                <col style="width: 5%">
                <col style="width: 4%">
                <col style="width: 9%">
                <col style="width: 6%">
                <col style="width: 5%">
                <col style="width: 8%">
                <col style="width: 7%">
                <col style="width: 5%">
                <col style="width: 5%">
                <col style="width: 6%">
                <col style="width: 5%">
                <col style="width: 7%">
                <col style="width: 3%">
                <col style="width: 3%">
                <col style="width: 3%">
            </colgroup>

            <thead>
                <!-- BARIS 1: HEADER UTAMA -->
                <tr>
                    <th colspan="2" rowspan="3">
                        Pernyataan Risiko<br>
                    </th>

                    <th rowspan="3">
                        Respon Risiko<br>
                    </th>

                    <th colspan="2">Keterjadian Risiko</th>

                    <th colspan="13">Rencana Penanganan Risiko</th>
                </tr>

                <!-- BARIS 2: HEADER KELOMPOK -->
                <tr>
                    <th rowspan="2">Status</th>
                    <th rowspan="2">
                        Jumlah<br>
                    </th>

                    <th rowspan="2">Rencana Tindak Penanganan (RTP)</th>

                    <th colspan="2">Target</th>
                    <th colspan="3">Realisasi</th>

                    <th rowspan="2">Status</th>
                    <th rowspan="2">Link Bukti Dukung</th>
                    <th rowspan="2">Efektivitas RTP</th>
                    <th rowspan="2">Penjelasan Efektivitas</th>

                    <th colspan="3">Risiko Residual</th>
                </tr>

                <!-- BARIS 3: SUB HEADER -->
                <tr>
                    <th>Output</th>
                    <th>Waktu</th>

                    <th>Tindak Penanganan</th>
                    <th>Output</th>
                    <th>Waktu</th>

                    <th>Kemungkinan</th>
                    <th>Dampak</th>
                    <th>
                        Skor Risiko<br>
                    </th>
                </tr>

                <!-- BARIS 4: NOMOR KOLOM -->
                <tr class="number-row">
                    <?php for ($i = 1; $i <= 18; $i++): ?>
                        <th>(<?= $i ?>)</th>
                    <?php endfor; ?>
                </tr>
            </thead>

            <?php $nomorRisiko = 1; ?>

            <?php foreach ($groupedRisiko as $itemsRtp): ?>

                <tbody class="form4-risk-group">

                    <?php
                    $firstRtpGroup = reset($itemsRtp);
                    $first = $firstRtpGroup[0];

                    $jumlahRtp = count($itemsRtp);
                    $nomorRtp = 1;

                    $statusKejadian = [
                        'T'  => 'Terjadi',
                        'TT' => 'Tidak Terjadi',
                        'BT' => 'Belum Terjadi',
                    ];
                    ?>

                    <?php foreach ($itemsRtp as $rtpItems): ?>

                        <?php
                        $item = $rtpItems[0];
                        ?>

                        <tr class="form4-data-row">

                            <!-- NOMOR URUT -->
                            <td class="form4-no text-center">
                                <?= $nomorRtp === 1 ? $nomorRisiko : '' ?>
                            </td>

                            <!-- PERNYATAAN RISIKO -->
                            <td>
                                <?= $nomorRtp === 1
                                    ? nl2br(esc($first['pernyataan_risiko'] ?? '-'))
                                    : '' ?>
                            </td>

                            <!-- RESPON RISIKO -->
                            <td class="text-center">
                                <?= $nomorRtp === 1
                                    ? esc($first['respon_risiko'] ?? '-') . ' Risiko'
                                    : '' ?>
                            </td>

                            <!-- STATUS KETERJADIAN -->
                            <td class="text-center">
                                <?= $nomorRtp === 1
                                    ? esc($statusKejadian[$first['keterjadian_risiko'] ?? ''] ?? '-')
                                    : '' ?>
                            </td>

                            <!-- JUMLAH KETERJADIAN -->
                            <td class="text-center">
                                <?php if ($nomorRtp === 1): ?>
                                    <?= ($first['keterjadian_risiko'] ?? '') === 'T'
                                        ? esc($first['jumlah_keterjadian'] ?? 0)
                                        : '-' ?>
                                <?php endif; ?>
                            </td>

                            <!-- RTP -->
                            <td>
                                <?= $nomorRtp ?>.
                                <?= nl2br(esc($item['uraian_rtp'] ?? '-')) ?>
                            </td>

                            <!-- TARGET OUTPUT -->
                            <td>
                                <?= nl2br(esc($item['target_output'] ?? '-')) ?>
                            </td>

                            <!-- TARGET WAKTU -->
                            <td class="text-center">
                                <?= form4Date($item['target_waktu'] ?? '') ?>
                            </td>

                            <!-- REALISASI TINDAK PENANGANAN -->
                            <td>
                                <?= form4Values($rtpItems, 'realisasi_tindak_penanganan') ?>
                            </td>

                            <!-- REALISASI OUTPUT -->
                            <td>
                                <?= form4Values($rtpItems, 'realisasi_output') ?>
                            </td>

                            <!-- REALISASI WAKTU -->
                            <td class="text-center">
                                <?= form4Values($rtpItems, 'realisasi_waktu', true) ?>
                            </td>

                            <!-- STATUS -->
                            <td class="text-center">
                                <?= form4Values($rtpItems, 'status') ?>
                            </td>

                            <!-- LINK BUKTI -->
                            <td>
                                <?= form4Values($rtpItems, 'link_bukti') ?>
                            </td>

                            <!-- EFEKTIVITAS -->
                            <td class="text-center">
                                <?= form4Values($rtpItems, 'efektivitas_pengendalian') ?>
                            </td>

                            <!-- PENJELASAN EFEKTIVITAS -->
                            <td>
                                <?= form4Values($rtpItems, 'catatan') ?>
                            </td>

                            <!-- KEMUNGKINAN RESIDUAL -->
                            <td class="text-center">
                                <?= esc($item['kemungkinan_residu'] ?? '-') ?>
                            </td>

                            <!-- DAMPAK RESIDUAL -->
                            <td class="text-center">
                                <?= esc($item['dampak_residu'] ?? '-') ?>
                            </td>

                            <!-- SKOR RISIKO RESIDUAL -->
                            <?php
                            $warnaMap = [
                                'biru'   => '#bfdbfe',
                                'hijau'  => '#bbf7d0',
                                'kuning' => '#fde68a',
                                'oranye' => '#fed7aa',
                                'merah'  => '#fca5a5',
                            ];

                            $namaWarna = strtolower(trim(
                                $item['warna_risiko_residu'] ?? ''
                            ));

                            $warnaSkor = $warnaMap[$namaWarna] ?? '';
                            ?>

                            <td class="form4-score-risk"
                                style="<?= $warnaSkor
                                            ? 'background-color: ' . $warnaSkor . ';'
                                            : '' ?>">
                                <?= esc($item['skor_risiko_residu'] ?? '-') ?>
                            </td>

                        </tr>

                        <?php $nomorRtp++; ?>

                    <?php endforeach; ?>

                    <?php $nomorRisiko++; ?>

                </tbody>

            <?php endforeach; ?>

        </table>

    <?php endif; ?>

</div>