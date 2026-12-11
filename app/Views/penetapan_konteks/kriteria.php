<div class="pk-kriteria-container">
    <!-- KRITERIA KEMUNGKINAN -->
    <section class="pk-kriteria-card">
        <div class="pk-kriteria-header">
            <div class="pk-kriteria-heading">
                <div class="pk-kriteria-icon">
                   <i class="ti ti-chart-bar"></i>
                </div>
                <div>
                    <h5>Kriteria Kemungkinan</h5>
                    <p>Pedoman penilaian peluang terjadinya risiko</p>
                </div>
            </div>
        </div>

        <div class="pk-kriteria-description">
            Digunakan untuk menilai peluang terjadinya risiko berdasarkan
            <strong>persentase</strong> atau <strong>frekuensi kejadian</strong>.
        </div>

        <div class="table-responsive pk-kriteria-table-wrapper">
            <table class="table pk-kriteria-table">
                <thead>
                    <tr>
                        <th rowspan="2" width="9%">Level</th>
                        <th rowspan="2" width="23%">Nama Level</th>
                        <th colspan="2" class="text-center">Kriteria Kemungkinan</th>
                    </tr>
                    <tr>
                        <th width="20%">Persentase</th>
                        <th width="48%">Jumlah Frekuensi Kemungkinan Terjadi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kemungkinan as $row): ?>
                        <tr>
                            <td class="text-center">
                                <span class="pk-level-number">
                                    <?= esc($row['level']) ?>
                                </span>
                            </td>
                            <td class="fw-semibold">
                                <?= esc($row['nama_level']) ?>
                            </td>
                            <td>
                                <?= formatPersentaseKemungkinan($row) ?>
                            </td>
                            <td>
                                <?= esc($row['deskripsi_frekuensi']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pk-kriteria-note">
            <div class="pk-kriteria-note-icon">
                <i class="ti ti-info-circle"></i>
            </div>
            <div>
                <strong>Catatan Penilaian</strong>
                <ul>
                    <li>Persentase digunakan apabila terdapat populasi yang jelas atas kegiatan tersebut.</li>
                    <li>Jumlah digunakan apabila populasi tidak dapat ditemukan.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- KRITERIA DAMPAK -->
    <section class="pk-kriteria-card">
        <div class="pk-kriteria-header">
            <div class="pk-kriteria-heading">
                <div class="pk-kriteria-icon">
                   <i class="ti ti-alert-triangle"></i>
                </div>
                <div>
                    <h5>Kriteria Dampak</h5>
                    <p>Pedoman penilaian besarnya dampak risiko</p>
                </div>
            </div>
        </div>

        <div class="pk-kriteria-description">
            Digunakan untuk menilai besarnya dampak risiko terhadap
            pencapaian tujuan organisasi.
        </div>

        <div class="table-responsive pk-kriteria-table-wrapper">
            <table class="table pk-kriteria-table">
                <thead>
                    <tr>
                        <th width="12%">Level</th>
                        <th width="25%">Nama Level</th>
                        <th width="63%">Deskripsi Dampak</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dampak as $row): ?>
                        <tr>
                            <td class="text-center">
                                <span class="pk-level-number">
                                    <?= esc($row['level']) ?>
                                </span>
                            </td>
                            <td class="fw-semibold">
                                <?= esc($row['nama_level']) ?>
                            </td>
                            <td>
                                <?= esc($row['deskripsi']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>