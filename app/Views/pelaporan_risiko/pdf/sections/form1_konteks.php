<div class="report-section form1-print">

    <?php if (empty($form1)): ?>
        <div class="empty-message">Data Penetapan Konteks tidak ditemukan.</div>
    <?php else: ?>

        <!-- I. LINGKUP -->
        <table style="width: 100%; border: none; margin-bottom: 5px;">
            <tr>
                <td style="width: 35px; vertical-align: top; font-weight: bold; font-size: 12pt; padding: 0;">I</td>
                <td style="vertical-align: top; font-weight: bold; font-size: 12pt; padding: 0;">Lingkup</td>
            </tr>
        </table>

        <div style="padding-left: 35px;">
            <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 120px;">Tahun</span>: <?= esc($tahun ?? '-') ?></div>
            <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 120px;">Unit Organisasi</span>: BPS Provinsi Riau</div>
            <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 120px;">Tim Kerja</span>: <?= esc($timkerja ?? '-') ?></div>
            <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 120px;">Kegiatan</span>: <?= esc($kegiatan ?? '-') ?></div>
        </div>

        <!-- II. KONTEKS -->
        <table style="width: 100%; border: none; margin-bottom: 5px; margin-top: 15px;">
            <tr>
                <td style="width: 35px; vertical-align: top; font-weight: bold; font-size: 12pt; padding: 0;">II</td>
                <td style="vertical-align: top; font-weight: bold; font-size: 12pt; padding: 0;">Konteks</td>
            </tr>
        </table>

        <div style="padding-left: 35px;">
            <!-- Sub 1 -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">1.</td>
                    <td style="vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">Struktur Organisasi Penerapan Manajemen Risiko</td>
                </tr>
            </table>

            <!-- a. Pemilik -->
            <table style="width: calc(100% - 25px); border: none; margin-bottom: 2px; margin-left: 25px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; padding: 0;">a.</td>
                    <td style="vertical-align: top; padding: 0;">Pemilik Risiko</td>
                </tr>
            </table>
            <div style="padding-left: 50px; margin-bottom: 10px;">
                <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 80px;">Nama</span>: <?= esc($nama_pemilik ?? '-') ?></div>
                <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 80px;">NIP</span>: <?= esc($nip_pemilik ?? '-') ?></div>
                <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 80px;">Jabatan</span>: <?= esc($jabatan_pemilik ?? '-') ?></div>
            </div>

            <!-- b. Pengelola -->
            <table style="width: calc(100% - 25px); border: none; margin-bottom: 2px; margin-left: 25px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; padding: 0;">b.</td>
                    <td style="vertical-align: top; padding: 0;">Pengelola Risiko</td>
                </tr>
            </table>
            <div style="padding-left: 50px; margin-bottom: 15px;">
                <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 80px;">Nama</span>: <?= esc($nama_ketua ?? '-') ?></div>
                <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 80px;">NIP</span>: <?= esc($nip_ketua ?? '-') ?></div>
                <div style="margin-bottom: 4px;"><span style="display: inline-block; width: 80px;">Jabatan</span>: Ketua Tim <?= esc($timkerja ?? '-') ?></div>
            </div>

            <!-- Sub 2 -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">2.</td>
                    <td style="vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">Proses Bisnis dan Sasaran Kinerja</td>
                </tr>
            </table>
            <table class="table-bordered" style="margin-top: 5px; margin-bottom: 15px; width: 100%;">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 5%;">No.</th>
                        <th colspan="2">Proses Bisnis</th>
                        <th rowspan="2">Sasaran Kinerja</th>
                    </tr>
                    <tr>
                        <th style="width: 15%;">Jenis</th>
                        <th style="width: 25%;">Tahapan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($form1Proses)): $no = 1;
                        foreach ($form1Proses as $row): ?>
                            <tr>
                                <td style="text-align: center;"><?= $no++ ?></td>
                                <td style="text-align: center;"><?= esc($row['jenis_proses'] ?? '-') ?></td>
                                <td><?= esc($row['uraian_proses'] ?? '-') ?></td>
                                <td><?= esc($row['sasaran_kinerja'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach;
                    else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">Belum ada data proses bisnis.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Sub 3 -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">3.</td>
                    <td style="vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">Daftar Pemangku Kepentingan (Internal maupun Eksternal)</td>
                </tr>
            </table>
            <table class="table-bordered" style="margin-top: 5px; margin-bottom: 15px; width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 5%;">No.</th>
                        <th style="width: 60%;">Nama/Instansi</th>
                        <th>Hubungan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($form1Pemangku)): $no = 1;
                        foreach ($form1Pemangku as $row): ?>
                            <tr>
                                <td style="text-align: center;"><?= $no++ ?></td>
                                <td><?= esc($row['nama_instansi'] ?? $row['nama'] ?? '-') ?></td>
                                <td><?= esc($row['hubungan'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach;
                    else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center;">Belum ada data pemangku kepentingan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Sub 4 -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">4.</td>
                    <td style="vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">Daftar Peraturan Perundang-undangan yang Terkait</td>
                </tr>
            </table>
            <table class="table-bordered" style="margin-top: 5px; margin-bottom: 15px; width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 5%;">No.</th>
                        <th>Nama Peraturan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($form1Peraturan)): $no = 1;
                        foreach ($form1Peraturan as $row): ?>
                            <tr>
                                <td style="text-align: center;"><?= $no++ ?></td>
                                <td><?= esc($row['nama_peraturan'] ?? $row['nama'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach;
                    else: ?>
                        <tr>
                            <td colspan="2" style="text-align: center;">Belum ada data peraturan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Sub 5 -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">5.</td>
                    <td style="vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">Analisis SWOT dan PESTLE</td>
                </tr>
            </table>

            <!-- a. PESTLE -->
            <table style="width: calc(100% - 25px); border: none; margin-bottom: 2px; margin-left: 25px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; padding: 0;">a.</td>
                    <td style="vertical-align: top; padding: 0;">Analisis PESTLE</td>
                </tr>
            </table>
            <div style="padding-left: 50px; margin-bottom: 10px;">
                <p style="margin: 0 0 5px 0;">Memetakan faktor lingkungan, terutama faktor eksternal ke dalam enam dimensi berikut:</p>
                <p style="margin: 0 0 3px 0; font-style: italic; font-weight: bold;">Tahap pelaksanaan:</p>
                <ol style="margin: 0; padding-left: 20px; font-style: italic; line-height: 1.3;">
                    <li>Mengumpulkan bahan acuan berupa RENSTRA, kebijakan internal, dan laporan evaluasi.</li>
                    <li>Mengelompokkan setiap isu yang teridentifikasi ke dalam salah satu dari enam dimensi.</li>
                    <li>Menilai tingkat relevansi dan dampak setiap faktor terhadap sasaran Unit Organisasi.</li>
                    <li>Memetakan hasil analisis sebagai dasar penetapan konteks.</li>
                </ol>
            </div>

            <table class="table-bordered analysis-table" style="margin-bottom: 15px; margin-top: 5px; width: calc(100% - 25px); margin-left: 25px;">
                <tbody>
                    <?php
                    $pestleLabels = [
                        'political'     => 'Politic',
                        'economic'      => 'Economic',
                        'social'        => 'Social',
                        'technological' => 'Technology',
                        'legal'         => 'Legal',
                        'environmental' => 'Environment',
                    ];
                    foreach ($pestleLabels as $key => $label):
                        $items = $form1Pestle[$key] ?? [];
                    ?>
                        <tr>
                            <th style="width: 20%; text-align: left; padding-left: 10px;"><?= esc($label) ?></th>
                            <td style="text-align: left;">
                                <?php if (is_array($items) && !empty($items)): ?>
                                    <?php foreach ($items as $item): ?>
                                        <?= esc(is_array($item) ? ($item['uraian'] ?? $item['isi'] ?? '') : $item) ?><br>
                                    <?php endforeach; ?>
                                    <?php else: ?>-<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- b. SWOT -->
            <table style="width: calc(100% - 25px); border: none; margin-bottom: 2px; margin-left: 25px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; padding: 0;">b.</td>
                    <td style="vertical-align: top; padding: 0;">Analisis SWOT</td>
                </tr>
            </table>
            <div style="padding-left: 50px; margin-bottom: 10px;">
                <p style="margin: 0;">Memetakan kondisi internal organisasi.</p>
            </div>

            <table class="table-bordered analysis-table" style="margin-top: 5px; width: calc(100% - 25px); margin-left: 25px;">
                <tbody>
                    <?php
                    $swotLabels = [
                        'strength'    => 'Strength',
                        'weakness'    => 'Weakness',
                        'opportunity' => 'Opportunity',
                        'threat'      => 'Threat',
                    ];
                    foreach ($swotLabels as $key => $label):
                        $items = $form1Swot[$key] ?? [];
                    ?>
                        <tr>
                            <th style="width: 20%; text-align: left; padding-left: 10px;"><?= esc($label) ?></th>
                            <td style="text-align: left;">
                                <?php if (is_array($items) && !empty($items)): ?>
                                    <?php foreach ($items as $item): ?>
                                        <?= esc(is_array($item) ? ($item['uraian'] ?? $item['isi'] ?? '') : $item) ?><br>
                                    <?php endforeach; ?>
                                    <?php else: ?>-<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- III. KRITERIA -->
        <table style="width: 100%; border: none; margin-bottom: 5px; margin-top: 15px;">
            <tr>
                <td style="width: 35px; vertical-align: top; font-weight: bold; font-size: 12pt; padding: 0;">III</td>
                <td style="vertical-align: top; font-weight: bold; font-size: 12pt; padding: 0;">Kriteria</td>
            </tr>
        </table>

        <div style="padding-left: 35px;">
            <!-- a. Kemungkinan -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; padding: 0;">a.</td>
                    <td style="vertical-align: top; padding: 0;">Level Kriteria Kemungkinan</td>
                </tr>
            </table>

            <table class="table-bordered" style="margin-top: 5px; margin-bottom: 15px; width: 100%;">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 30%;">Level Kemungkinan</th>
                        <th colspan="2">Kriteria Kemungkinan</th>
                    </tr>
                    <tr>
                        <th style="width: 20%;">Persentase</th>
                        <th>Jumlah Frekuensi dalam 1 Periode</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Hampir Tidak Terjadi (1)</td>
                        <td style="text-align: center;">x ≤ 5%</td>
                        <td style="text-align: center;">Sangat jarang: &lt;2 kali/tahun</td>
                    </tr>
                    <tr>
                        <td>Jarang Terjadi (2)</td>
                        <td style="text-align: center;">5% &lt; x ≤ 10%</td>
                        <td style="text-align: center;">Jarang: 2–5 kali/tahun</td>
                    </tr>
                    <tr>
                        <td>Kadang Terjadi (3)</td>
                        <td style="text-align: center;">10% &lt; x ≤ 20%</td>
                        <td style="text-align: center;">Cukup sering: 6–9 kali/tahun</td>
                    </tr>
                    <tr>
                        <td>Sering Terjadi (4)</td>
                        <td style="text-align: center;">20% &lt; x ≤ 50%</td>
                        <td style="text-align: center;">Sering: 10–12 kali/tahun</td>
                    </tr>
                    <tr>
                        <td>Hampir Pasti Terjadi (5)</td>
                        <td style="text-align: center;">x &gt; 50%</td>
                        <td style="text-align: center;">Sangat sering: &gt;12 kali/tahun</td>
                    </tr>
                </tbody>
            </table>

            <div style="font-size: 10pt; margin-bottom: 15px; line-height: 1.3; padding-left: 25px;">
                Penggunaan Kriteria Kemungkinan ditentukan oleh pemilik risiko dengan pertimbangan:
                <br>(1) Persentase digunakan apabila terdapat populasi yang jelas atas kegiatan tersebut.
                <br>(2) Jumlah digunakan apabila populasi tidak dapat ditemukan.
            </div>

            <!-- b. Dampak -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; padding: 0;">b.</td>
                    <td style="vertical-align: top; padding: 0;">Level Kriteria Dampak</td>
                </tr>
            </table>

            <table class="table-bordered" style="margin-top: 5px; margin-bottom: 20px; width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 30%;">Level Dampak</th>
                        <th>Kriteria Dampak</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Tidak Signifikan (1)</td>
                        <td style="text-align: center;">Pengaruh terhadap capaian tujuan sangat rendah</td>
                    </tr>
                    <tr>
                        <td>Minor (2)</td>
                        <td style="text-align: center;">Pengaruh terhadap capaian tujuan rendah</td>
                    </tr>
                    <tr>
                        <td>Moderat (3)</td>
                        <td style="text-align: center;">Pengaruh terhadap capaian tujuan sedang</td>
                    </tr>
                    <tr>
                        <td>Signifikan (4)</td>
                        <td style="text-align: center;">Pengaruh terhadap capaian tujuan besar</td>
                    </tr>
                    <tr>
                        <td>Sangat Signifikan (5)</td>
                        <td style="text-align: center;">Pengaruh terhadap capaian tujuan sangat besar</td>
                    </tr>
                </tbody>
            </table>

            <!-- c. Matriks -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">c.</td>
                    <td style="vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">Matriks Analisis Risiko</td>
                </tr>
            </table>

            <table class="table-bordered risk-matrix" style="margin-bottom: 20px; margin-top: 5px; width: 100%;">
                <colgroup>
                    <col style="width: 8%;">
                    <col style="width: 6%;">
                    <col style="width: 20%;">
                    <col style="width: 13.2%;">
                    <col style="width: 13.2%;">
                    <col style="width: 13.2%;">
                    <col style="width: 13.2%;">
                    <col style="width: 13.2%;">
                </colgroup>
                <thead>
                    <tr>
                        <th rowspan="3" colspan="3" class="header-green">MATRIKS<br>ANALISIS<br>RISIKO</th>
                        <th colspan="5" class="header-green">DAMPAK</th>
                    </tr>
                    <tr>
                        <th class="header-green">1</th>
                        <th class="header-green">2</th>
                        <th class="header-green">3</th>
                        <th class="header-green">4</th>
                        <th class="header-green">5</th>
                    </tr>
                    <tr>
                        <th class="bg-white" style="font-size: 8pt;">Tidak<br>Signifikan</th>
                        <th class="bg-white" style="font-size: 8pt;">Minor</th>
                        <th class="bg-white" style="font-size: 8pt;">Moderat</th>
                        <th class="bg-white" style="font-size: 8pt;">Signifikan</th>
                        <th class="bg-white" style="font-size: 8pt;">Sangat<br>Signifikan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th rowspan="5" class="header-green" style="padding: 0;">
                            <!-- line-height diubah dari 1.1 jadi 1.6 -->
                            <div style="font-size: 7pt; font-weight: bold; line-height: 1.6; text-align: center; padding: 5px 0;">
                                K<br>E<br>M<br>U<br>N<br>G<br>K<br>I<br>N<br>A<br>N
                            </div>
                        </th>
                        <th class="header-green">5</th>
                        <th class="bg-white" style="font-size: 8pt;">Hampir Pasti Terjadi</th>
                        <td class="risk-green">9</td>
                        <td class="risk-yellow">15</td>
                        <td class="risk-orange">18</td>
                        <td class="risk-red">23</td>
                        <td class="risk-red">25</td>
                    </tr>
                    <tr>
                        <th class="header-green">4</th>
                        <th class="bg-white" style="font-size: 8pt;">Sering Terjadi</th>
                        <td class="risk-green">6</td>
                        <td class="risk-yellow">12</td>
                        <td class="risk-orange">16</td>
                        <td class="risk-orange">19</td>
                        <td class="risk-red">24</td>
                    </tr>
                    <tr>
                        <th class="header-green">3</th>
                        <th class="bg-white" style="font-size: 8pt;">Kadang Terjadi</th>
                        <td class="risk-blue">4</td>
                        <td class="risk-green">10</td>
                        <td class="risk-yellow">14</td>
                        <td class="risk-orange">17</td>
                        <td class="risk-red">22</td>
                    </tr>
                    <tr>
                        <th class="header-green">2</th>
                        <th class="bg-white" style="font-size: 8pt;">Jarang Terjadi</th>
                        <td class="risk-blue">2</td>
                        <td class="risk-green">7</td>
                        <td class="risk-yellow">11</td>
                        <td class="risk-yellow">13</td>
                        <td class="risk-red">21</td>
                    </tr>
                    <tr>
                        <th class="header-green">1</th>
                        <th class="bg-white" style="font-size: 8pt;">Hampir Tidak Terjadi</th>
                        <td class="risk-blue">1</td>
                        <td class="risk-blue">3</td>
                        <td class="risk-blue">5</td>
                        <td class="risk-green">8</td>
                        <td class="risk-red">20</td>
                    </tr>
                </tbody>
            </table>

            <!-- d. Selera Risiko -->
            <table style="width: 100%; border: none; margin-bottom: 2px; page-break-after: avoid;">
                <tr>
                    <td style="width: 25px; vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">d.</td>
                    <td style="vertical-align: top; font-weight: bold; font-size: 11pt; padding: 0;">Selera Risiko</td>
                </tr>
            </table>
            <div style="font-size: 10pt; line-height: 1.3; margin-bottom: 15px; padding-left: 25px;">
                1) Risiko pada level rendah dan sangat rendah dapat diterima dan tidak perlu dilakukan proses mitigasi risiko.<br>
                2) Risiko dengan level sedang hingga sangat tinggi harus ditangani untuk menurunkan level risikonya.
            </div>

            <!-- Tabel Level Risiko -->
            <div style="font-weight: bold; font-size: 11pt; margin-top: 15px; margin-bottom: 5px; padding-left: 25px; page-break-after: avoid;">Tabel Level Risiko</div>
            <table class="table-bordered" style="margin-top: 5px; width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 15%;">Warna</th>
                        <th style="width: 25%;">Level Risiko</th>
                        <th style="width: 15%;">Besaran Risiko</th>
                        <th>Tindakan Yang Diambil</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="risk-blue" style="text-align: center;">Biru</td>
                        <td>Sangat Rendah (1)</td>
                        <td style="text-align: center;">1 – 5</td>
                        <td>Tidak Diperlukan Tindakan</td>
                    </tr>
                    <tr>
                        <td class="risk-green" style="text-align: center;">Hijau</td>
                        <td>Rendah (2)</td>
                        <td style="text-align: center;">6 – 10</td>
                        <td>Diambil Tindakan Jika Diperlukan</td>
                    </tr>
                    <tr>
                        <td class="risk-yellow" style="text-align: center;">Kuning</td>
                        <td>Sedang (3)</td>
                        <td style="text-align: center;">11 – 14</td>
                        <td>Diambil Tindakan Jika Sumber Daya Tersedia</td>
                    </tr>
                    <tr>
                        <td class="risk-orange" style="text-align: center;">Oranye</td>
                        <td>Tinggi (4)</td>
                        <td style="text-align: center;">15 – 19</td>
                        <td>Diperlukan Tindakan Untuk Mengelola Risiko</td>
                    </tr>
                    <tr>
                        <td class="risk-red" style="text-align: center;">Merah</td>
                        <td>Sangat Tinggi (5)</td>
                        <td style="text-align: center;">20 – 25</td>
                        <td>Diperlukan Tindakan Segera Untuk Mengelola Risiko</td>
                    </tr>
                </tbody>
            </table>

        </div>

    <?php endif; ?>
</div>