
<?php
/**
 * $data berisi isi tabel selera_risiko
 * Kolom:
 * level, nilai_min, nilai_max, nama_level,
 * deskripsi, tindakan, warna
 */
?>

<div class="pk-selera-wrapper">

    <div class="pk-selera-heading">
        <h5>Selera Risiko</h5>
        <p>
            Menunjukkan batas tingkat risiko yang <strong>dapat diterima</strong>
            dan <strong>tindakan manajemen risiko</strong> yang harus dilakukan.
        </p>
    </div>

    <div class="pk-selera-table-card">
        <div class="table-responsive">
            <table class="pk-selera-table">
                <thead>
                    <tr>
                        <th width="8%">Level</th>
                        <th width="17%">Nilai Risiko</th>
                        <th width="23%">Selera Risiko</th>
                        <th width="52%">Tindakan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($data)): ?>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td class="text-center">
                                    <span class="pk-selera-level">
                                        <?= esc($row['level']) ?>
                                    </span>
                                </td>

                                <td class="text-center">
                                    <strong>
                                        <?= esc($row['nilai_min']) ?>
                                        -
                                        <?= esc($row['nilai_max']) ?>
                                    </strong>
                                </td>

                                <td class="text-center">
                                    <span class="badge px-3 py-2 <?= warna_selera_risiko_class($row['warna']) ?>">
                                        <?= esc($row['nama_level']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="pk-selera-action">
                                        <?= esc($row['tindakan']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Belum ada data selera risiko.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="pk-selera-note">
        <div class="pk-selera-note-title">
            <i class="ti ti-info-circle"></i>
            <span>Catatan Penilaian</span>
        </div>

        <ul>
            <li>
                Persentase digunakan apabila terdapat populasi yang jelas atas kegiatan tersebut.
            </li>
            <li>
                Jumlah digunakan apabila populasi tidak dapat ditemukan.
            </li>
        </ul>
    </div>

</div>
