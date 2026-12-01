<div class="signature-wrapper" style="margin-top: 40px; page-break-inside: avoid;">
    <table class="signature-table" style="width: 100%; border-collapse: collapse; border: none;">
        <tr>
            <!-- Bagian Kiri: Pengelola Risiko -->
            <td style="width: 50%; padding-right: 10px; border: none; vertical-align: top; font-size: 11pt; line-height: 1.3; text-align: center;">
                <!-- Spasi kosong (invisible) untuk menyeimbangkan tinggi dengan tanggal di kanan -->
                <div style="visibility: hidden;">Pekanbaru, 00 Bulan 0000</div>
                
                Pengelola Risiko,<br>
                Ketua Tim <?= esc($timkerja ?? '-') ?>
                
                <div style="height: 60px;"></div> 

                <div style="text-decoration: underline; font-weight: normal;"><?= esc($nama_ketua ?? '-') ?></div>
                <div>NIP. <?= esc($nip_ketua ?? '-') ?></div>
            </td>

            <!-- Bagian Kanan: Pemilik Risiko -->
            <td style="width: 50%; padding-left: 10px; border: none; vertical-align: top; font-size: 11pt; line-height: 1.3; text-align: center;">
                <!-- Tanggal diletakkan di sini, di atas Pemilik Risiko -->
                <?php
                $bulanIndo = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ];
                $hariIni = date('d') . ' ' . $bulanIndo[(int)date('m')] . ' ' . date('Y');
                ?>
                Pekanbaru, <?= $hariIni ?><br>
                
                Pemilik Risiko,<br>
                Kepala BPS Provinsi Riau
                
                <div style="height: 60px;"></div>

                <div style="text-decoration: underline; font-weight: normal;"><?= esc($nama_pemilik ?? '-') ?></div>
                <div>NIP. <?= esc($nip_pemilik ?? '-') ?></div>
            </td>
        </tr>
    </table>
</div>