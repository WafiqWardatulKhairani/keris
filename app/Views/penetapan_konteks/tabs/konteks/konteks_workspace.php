<?php if (empty($hasKegiatan)): ?>
    <div class="alert alert-warning">
        <strong>Pilih Kegiatan Terlebih Dahulu</strong><br>
        Silakan pilih salah satu kegiatan pada Global Context Selector.
    </div>
    <?php return; ?>
<?php endif; ?>

<?php if (!$hasScope): ?>
    <div class="alert alert-warning">
        <strong>Belum Ada Ruang Lingkup</strong><br>
        Ruang Lingkup untuk Tahun, Tim Kerja, dan Kegiatan yang dipilih belum dibuat.
    </div>
    <?php return; ?>
<?php endif; ?>

<?php
$isViewMode = ($mode ?? '') === 'view';
$db = \Config\Database::connect();

$globalTim = null;
$globalKegiatan = null;

if (session('global_id_tim')) {
    $globalTim = $db->table('tim_kerja')
        ->where('id_tim', session('global_id_tim'))
        ->get()
        ->getRowArray();
}

if (session('global_id_kegiatan')) {
    $globalKegiatan = $db->table('kegiatan')
        ->where('id_kegiatan', session('global_id_kegiatan'))
        ->get()
        ->getRowArray();
}
?>

<form id="pkFormKonteks">
    <input type="hidden"
        id="pkMode"
        name="mode"
        value="<?= esc($mode ?? 'create') ?>">

    <input type="hidden"
        id="pkId"
        name="id_konteks"
        value="<?= esc($activeKonteks['id_konteks'] ?? '') ?>">

    <div class="pk-section">
        <div class="pk-context-panel pk-section-card">

            <div class="pk-section-card-header">
                <div class="pk-section-heading-icon">
                    <i class="ti ti-briefcase"></i>
                </div>
                <div>
                    <div class="pk-section-heading-title">
                        Ruang Lingkup Aktif
                    </div>
                    <div class="pk-section-heading-subtitle">
                        Informasi tahun, tim kerja, dan kegiatan yang dipilih
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="pk-info-card h-100">
                        <div class="pk-info-card-label">
                            Tahun
                        </div>

                        <div class="pk-info-card-value">
                            <?= esc(session('global_tahun') ?? '-') ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="pk-info-card h-100">
                        <div class="pk-info-card-label">
                            Tim Kerja
                        </div>

                        <div class="pk-info-card-value">
                            <?= esc($globalTim['nama_tim'] ?? '-') ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="pk-info-card h-100">
                        <div class="pk-info-card-label">
                            Kegiatan
                        </div>

                        <div class="pk-info-card-value">
                            <?= esc($globalKegiatan['nama_kegiatan'] ?? '-') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="pk-section">
        <div class="pk-context-panel pk-section-card">

            <div class="pk-section-card-header">
                <div class="pk-section-heading-icon">
                    <i class="ti ti-users"></i>
                </div>
                <div>
                    <div class="pk-section-heading-title">
                        Pengelola Risiko
                    </div>
                    <div class="pk-section-heading-subtitle">
                        Informasi pemilik dan pengelola risiko
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="pk-structure-panel h-100">
                        <div class="pk-structure-title">
                            Pemilik Risiko
                        </div>

                        <input type="hidden"
                            name="pemilik_risiko_id"
                            id="pkPemilikId">

                        <div class="pk-info-row">
                            <span class="pk-info-label">Nama</span>
                            <span id="pkPemilikNama" class="pk-info-value">
                                <?= esc($pemilikRisiko['nama'] ?? '-') ?>
                            </span>
                        </div>

                        <div class="pk-info-row">
                            <span class="pk-info-label">NIP</span>
                            <span id="pkPemilikNip" class="pk-info-value">
                                <?= esc($pemilikRisiko['nip'] ?? '-') ?>
                            </span>
                        </div>

                        <div class="pk-info-row">
                            <span class="pk-info-label">Jabatan</span>
                            <span id="pkPemilikJabatan" class="pk-info-value">
                                <?= esc($pemilikRisiko['jabatan'] ?? '-') ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="pk-structure-panel h-100">
                        <div class="pk-structure-title">
                            Pengelola Risiko
                        </div>

                        <input type="hidden"
                            name="pengelola_risiko_id"
                            id="pkPengelolaValue">

                        <div class="pk-info-row">
                            <span class="pk-info-label">Nama</span>
                            <span id="pkPengelolaNama" class="pk-info-value">
                                <?= esc($pengelolaRisiko['nama'] ?? '-') ?>
                            </span>
                        </div>

                        <div class="pk-info-row">
                            <span class="pk-info-label">NIP</span>
                            <span id="pkPengelolaNip" class="pk-info-value">
                                <?= esc($pengelolaRisiko['nip'] ?? '-') ?>
                            </span>
                        </div>

                        <div class="pk-info-row">
                            <span class="pk-info-label">Jabatan</span>
                            <span id="pkPengelolaJabatan" class="pk-info-value">
                                <?= esc($pengelolaRisiko['jabatan'] ?? '-') ?>
                            </span>
                        </div>

                        <small id="pkPengelolaWarning"
                            class="text-warning mt-1"
                            style="display:none;">
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <?php
        $selectedIndikatorId = $selectedHierarki['id_sasaran_strategis'] ?? '';
        $selectedTujuanId    = $selectedHierarki['id_tujuan'] ?? '';
        $selectedSasaranId   = $selectedHierarki['id_sasaran'] ?? '';

        // Hak akses edit
        $user = session('user');

        $canEdit = false;

        if (($user['role'] ?? null) === 'admin') {
            $canEdit = true;
        } elseif (
            ($user['role'] ?? null) === 'operator'
            && !empty($activeKonteks)
        ) {
            $userTim = $user['tim'] ?? [];

            if (empty($userTim) && !empty($user['id_tim'])) {
                $userTim = [$user['id_tim']];
            }

            $userTim = array_map('intval', $userTim);

            $canEdit = in_array(
                (int) $activeKonteks['id_tim'],
                $userTim,
                true
            );
        }
        ?>

        <div class="pk-section"
            id="sectionSasaranStrategis"
            data-save-url="<?= site_url('penetapan-konteks/konteks/update-sasaran-strategis') ?>">

            <div class="pk-context-panel pk-sasaran-card">

                <!-- HEADER CARD -->
                <div class="pk-sasaran-header">
                    <div class="pk-sasaran-heading">
                        <div class="pk-sasaran-icon">
                            <i class="ti ti-target"></i>
                        </div>
                        <div>
                            <div class="pk-sasaran-title">Sasaran Strategis</div>
                            <div class="pk-sasaran-subtitle">
                                Tujuan, sasaran, dan indikator strategis organisasi
                            </div>
                        </div>
                    </div>

                    <?php if ($canEdit ?? false): ?>
                        <div class="d-flex gap-2">
                            <button type="button"
                                class="btn pk-btn-data"
                                id="btnEditSasaranStrategis">
                                <i class="ti ti-pencil me-1"></i> Edit
                            </button>

                            <button type="button"
                                class="btn pk-btn-cancel d-none"
                                id="btnBatalSasaranStrategis">
                                Batal
                            </button>

                            <button type="button"
                                class="btn pk-btn-save d-none"
                                id="btnSimpanSasaranStrategis">
                                <i class="ti ti-device-floppy"></i>
                                Simpan
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="pk-sasaran-divider"></div>

                <!-- TUJUAN -->
                <div class="pk-sasaran-item">
                    <div class="pk-sasaran-number">01</div>
                    <div class="pk-sasaran-content">
                        <div class="pk-field-label">Tujuan</div>
                        <select
                            class="form-select pk-sasaran-select"
                            id="pkTujuanSelect"
                            data-selected-id="<?= esc($selectedTujuanId) ?>"
                            <?= $isViewMode ? 'disabled' : '' ?>>
                            <option value="">Pilih Tujuan</option>
                        </select>
                    </div>
                </div>

                <!-- SASARAN -->
                <div class="pk-sasaran-item">
                    <div class="pk-sasaran-number">02</div>
                    <div class="pk-sasaran-content">
                        <div class="pk-field-label">Sasaran</div>
                        <select
                            class="form-select pk-sasaran-select"
                            id="pkSasaranSelect"
                            data-selected-id="<?= esc($selectedSasaranId) ?>"
                            disabled>
                            <option value="">Pilih Sasaran</option>
                        </select>
                    </div>
                </div>

                <!-- INDIKATOR -->
                <div class="pk-sasaran-item">
                    <div class="pk-sasaran-number">03</div>
                    <div class="pk-sasaran-content">
                        <div class="pk-field-label">Indikator</div>
                        <select
                            class="form-select pk-sasaran-select"
                            id="pkIndikatorSelect"
                            data-selected-id="<?= esc($selectedIndikatorId) ?>"
                            disabled>
                            <option value="">Pilih Indikator</option>
                        </select>
                    </div>
                </div>

                <input type="hidden"
                    name="id_sasaran_strategis"
                    id="pkSasaranValue"
                    value="<?= esc($selectedIndikatorId) ?>">

            </div>
        </div>


        <?php
        // Hak akses edit Sasaran Strategis
        $user = session('user');

        $canEdit = false;

        if (($user['role'] ?? null) === 'admin') {
            $canEdit = true;
        }

        if (
            ($user['role'] ?? null) === 'operator'
            && !empty($activeKonteks)
        ) {
            $userTim = $user['tim'] ?? [];

            if (empty($userTim) && !empty($user['id_tim'])) {
                $userTim = [$user['id_tim']];
            }

            $userTim = array_map('intval', $userTim);

            $canEdit = in_array(
                (int) $activeKonteks['id_tim'],
                $userTim,
                true
            );
        }
        ?>

        <div class="pk-section pk-proses-bisnis-section">
            <div class="pk-context-panel pk-proses-bisnis-card">

                <!-- HEADER -->
                <div class="pk-proses-bisnis-header">
                    <div class="pk-proses-bisnis-heading">
                        <div class="pk-proses-bisnis-icon">
                            <i class="ti ti-list-check"></i>
                        </div>

                        <div>
                            <div class="pk-proses-bisnis-title">
                                Proses Bisnis & Sasaran Kinerja
                            </div>
                            <div class="pk-proses-bisnis-subtitle">
                                Daftar proses bisnis dan sasaran kinerja organisasi
                            </div>
                        </div>
                    </div>

                    <?php if ($canEdit): ?>
                        <button type="button"
                            class="btn pk-btn-tambah-proses"
                            id="pbBtnCreate">
                            <i class="ti ti-plus"></i>
                            <span>Tambah Proses</span>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="pk-proses-bisnis-divider"></div>

                <!-- TABLE -->
                <div id="pkProsesBisnisTableWrapper">
                    <?= view('penetapan_konteks/tabs/proses_bisnis/_table_section', [
                        'data' => $sasaranOrganisasi,
                        'canEdit' => $canEdit
                    ]) ?>
                </div>

            </div>
        </div>

        <?php
        $pilihanHubungan = [
            'Pimpinan Tinggi',
            'Pemilik Risiko Entitas BPS',
            'Stakeholder Internal',
            'Stakeholder Eksternal',
        ];

        $pilihanNama = [
            'Kepala dan Wakil Kepala BPS',
            'Sekretaris Utama BPS',
            'BPS Provinsi/Kabupaten/Kota',
            'Pegawai BPS',
            'Mitra Statistik',
            'Masyarakat (Responden)',
            'Masyarakat (Pengguna Data)',
            'Lainnya, sebutkan ...',
        ];

        // Hanya tampilkan pilihan baru pada dropdown
        $listNamaBaru = array_values(array_filter(
            $listPemangku,
            fn($item) => in_array($item['nama_instansi'], $pilihanNama, true)
        ));

        // Urutkan sesuai daftar pilihan, dengan Lainnya tetap paling bawah
        $urutanNama = array_flip($pilihanNama);

        usort($listNamaBaru, function ($a, $b) use ($urutanNama) {
            return ($urutanNama[$a['nama_instansi']] ?? PHP_INT_MAX)
                <=> ($urutanNama[$b['nama_instansi']] ?? PHP_INT_MAX);
        });

        $barisPemangku = $selectedPemangku ?? [];

        if (empty($barisPemangku) && !$isViewMode) {
            $barisPemangku = [[]];
        }
        ?>


        <div class="pk-section pk-data-section" id="sectionPemangku">
            <div class="pk-context-panel pk-data-card">

                <!-- HEADER -->
                <div class="pk-data-header">
                    <div class="pk-data-heading">
                        <div class="pk-data-icon">
                            <i class="ti ti-users"></i>
                        </div>

                        <div>
                            <div class="pk-data-title">Pemangku Kepentingan</div>
                            <div class="pk-data-subtitle">
                                Daftar pemangku kepentingan dalam konteks aktif
                            </div>
                        </div>
                    </div>

                    <?php if ($canEdit): ?>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="button"
                                class="btn pk-btn-data"
                                id="btnTambahPemangku">
                                <i class="ti ti-plus"></i>
                                <span>Tambah Pemangku</span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="pk-data-divider"></div>

                <div class="pk-table-wrapper">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 pk-konteks-table"
                            id="tabelPemangku"
                            style="width: 100%; table-layout: fixed;">

                            <colgroup>
                                <col style="width: 7%;">
                                <col style="width: 38%;">
                                <col style="width: 25%;">

                                <?php if ($canEdit): ?>
                                    <col style="width: 120px;">
                                <?php endif; ?>
                            </colgroup>
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center col-no">No.</th>
                                    <th class="col-nama">Nama/Instansi</th>
                                    <th class="col-hubungan">Hubungan</th>

                                    <?php if ($canEdit): ?>
                                        <th class="text-center col-aksi">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>

                            <tbody id="bodyPemangku">
                                <?php if (empty($barisPemangku)): ?>
                                    <tr class="baris-kosong">
                                        <td colspan="<?= $canEdit ? 4 : 3 ?>" class="text-center text-muted">
                                            Belum ada pemangku kepentingan.
                                        </td>
                                    </tr>
                                <?php endif; ?>


                                <?php foreach ($barisPemangku as $i => $p): ?>
                                    <?php
                                    $namaMaster = $p['nama_instansi'] ?? '';
                                    $namaCustom = $p['nama_lainnya'] ?? '';
                                    $isOther = trim($namaMaster) === 'Lainnya, sebutkan ...';

                                    $opsiBaris = $listNamaBaru;
                                    $idTerpilih = $p['id_pemangku'] ?? null;

                                    if (
                                        $idTerpilih &&
                                        !in_array(
                                            (int) $idTerpilih,
                                            array_map('intval', array_column($opsiBaris, 'id_pemangku')),
                                            true
                                        )
                                    ) {
                                        foreach ($listPemangku as $item) {
                                            if ((int) $item['id_pemangku'] === (int) $idTerpilih) {
                                                $opsiBaris[] = $item;
                                                break;
                                            }
                                        }
                                    }
                                    ?>

                                    <tr data-id="<?= esc($p['id_konteks_pemangku'] ?? '') ?>">
                                        <td class="text-center nomor-pemangku"><?= $i + 1 ?></td>

                                        <td>
                                            <span class="pemangku-display">
                                                <?= esc(
                                                    $isOther
                                                        ? ($namaCustom ?: 'Lainnya, sebutkan ...')
                                                        : ($namaMaster ?: '-')
                                                ) ?>
                                            </span>

                                            <div class="pemangku-editor d-none">
                                                <select class="form-select pk-nama-select"
                                                    data-field="id_pemangku" disabled>
                                                    <option value="">Pilih Nama/Instansi</option>

                                                    <?php foreach ($opsiBaris as $item): ?>
                                                        <option
                                                            value="<?= $item['id_pemangku'] ?>"
                                                            <?= (int) $idTerpilih === (int) $item['id_pemangku'] ? 'selected' : '' ?>>
                                                            <?= esc($item['nama_instansi']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>

                                                <input type="text"
                                                    class="form-control mt-2 pk-nama-lainnya"
                                                    data-field="nama_lainnya"
                                                    placeholder="Sebutkan nama instansi..."
                                                    value="<?= esc($namaCustom) ?>"
                                                    style="<?= $isOther ? '' : 'display:none;' ?>"
                                                    disabled>
                                            </div>
                                        </td>

                                        <td>
                                            <span class="pemangku-display">
                                                <?= esc($p['hubungan_konteks'] ?? '-') ?>
                                            </span>

                                            <div class="pemangku-editor d-none">
                                                <select class="form-select" data-field="hubungan" disabled>
                                                    <option value="">Pilih Hubungan</option>

                                                    <?php foreach ($pilihanHubungan as $hubungan): ?>
                                                        <option
                                                            value="<?= esc($hubungan) ?>"
                                                            <?= ($p['hubungan_konteks'] ?? '') === $hubungan ? 'selected' : '' ?>>
                                                            <?= esc($hubungan) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </td>

                                        <?php if ($canEdit): ?>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-primary btn-edit-pemangku"
                                                        title="Edit">
                                                        <i class="ti ti-pencil"></i>
                                                    </button>

                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-danger btn-delete-pemangku"
                                                        title="Hapus">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php if ($canEdit): ?>
                <div class="d-flex justify-content-end mt-3">
                    <button type="button"
                        class="btn btn-primary d-none"
                        id="btnSimpanSemuaPemangku">
                        <i class="ti ti-device-floppy me-1"></i>
                        Simpan Semua
                    </button>
                </div>
            <?php endif; ?>
            <?php if ($canEdit): ?>
                <template id="templateBarisPemangku">
                    <tr>
                        <td class="text-center nomor-pemangku"></td>

                        <td>
                            <div class="pemangku-editor">
                                <select class="form-select pk-nama-select" data-field="id_pemangku">
                                    <option value="">Pilih Nama/Instansi</option>
                                    <?php foreach ($listNamaBaru as $item): ?>
                                        <option value="<?= $item['id_pemangku'] ?>">
                                            <?= esc($item['nama_instansi']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <input type="text"
                                    class="form-control mt-2 pk-nama-lainnya"
                                    data-field="nama_lainnya"
                                    placeholder="Sebutkan nama instansi..."
                                    style="display:none;"
                                    disabled>
                            </div>
                        </td>

                        <td>
                            <div class="pemangku-editor">
                                <select class="form-select" data-field="hubungan">
                                    <option value="">Pilih Hubungan</option>
                                    <?php foreach ($pilihanHubungan as $hubungan): ?>
                                        <option value="<?= esc($hubungan) ?>">
                                            <?= esc($hubungan) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </td>

                        <?php if ($canEdit): ?>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">

                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-edit-pemangku"
                                        title="Edit">
                                        <i class="ti ti-pencil"></i>
                                    </button>

                                    <button type="button"
                                        class="btn btn-sm btn-outline-danger btn-delete-pemangku"
                                        title="Hapus">
                                        <i class="ti ti-trash"></i>
                                    </button>

                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                </template>
            <?php endif; ?>

            <?php
            $barisPeraturan = $selectedPeraturan ?? [];
            ?>

            <div class="pk-section pk-data-section" id="sectionPeraturan">
                <div class="pk-context-panel pk-data-card">

                    <!-- HEADER -->
                    <div class="pk-data-header">
                        <div class="pk-data-heading">
                            <div class="pk-data-icon">
                                <i class="ti ti-book"></i>
                            </div>

                            <div>
                                <div class="pk-data-title">
                                    Peraturan Terkait
                                </div>
                                <div class="pk-data-subtitle">
                                    Daftar peraturan yang menjadi landasan konteks
                                </div>
                            </div>
                        </div>

                        <?php if ($canEdit): ?>
                            <div class="d-flex gap-2 flex-wrap">
                                <button type="button"
                                    class="btn pk-btn-data"
                                    id="btnTambahPeraturan">
                                    <i class="ti ti-plus"></i>
                                    <span>Tambah Peraturan</span>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="pk-data-divider"></div>

                    <!-- TABEL -->
                    <div class="pk-table-wrapper">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 pk-konteks-table" id="tabelPeraturan">
                                <colgroup>
                                    <col class="col-no">
                                    <col class="col-nama">
                                    <?php if ($canEdit): ?>
                                        <col class="col-aksi">
                                    <?php endif; ?>
                                </colgroup>

                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center">No.</th>
                                        <th>Nama Peraturan</th>
                                        <?php if ($canEdit): ?>
                                            <th class="text-center">Aksi</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>

                                <tbody id="bodyPeraturan">
                                    <!-- Isi tbody dan foreach yang sekarang tetap dipertahankan -->
                                    <?php if (empty($barisPeraturan)): ?>
                                        <tr class="baris-kosong">
                                            <td colspan="<?= $canEdit ? 3 : 2 ?>"
                                                class="text-center text-muted">
                                                Belum ada peraturan terkait.
                                            </td>
                                        </tr>
                                    <?php endif; ?>

                                    <?php foreach ($barisPeraturan as $i => $p): ?>
                                        <tr data-id="<?= esc($p['id_konteks_peraturan']) ?>">
                                            <td class="text-center nomor-peraturan">
                                                <?= $i + 1 ?>
                                            </td>

                                            <td>
                                                <span class="peraturan-display">
                                                    <?= esc(
                                                        $p['nama_peraturan_lainnya']
                                                            ?: ($p['nama_peraturan'] ?? '-')
                                                    ) ?>
                                                </span>

                                                <div class="peraturan-editor d-none">
                                                    <select class="form-select"
                                                        data-field="id_peraturan"
                                                        disabled>
                                                        <option value="">Pilih Peraturan</option>

                                                        <?php foreach ($listPeraturan as $item): ?>
                                                            <option
                                                                value="<?= ($item['nama_peraturan'] === 'Lainnya, tuliskan ...')
                                                                            ? '__other__'
                                                                            : esc($item['id_peraturan']) ?>"
                                                                <?= (
                                                                    !empty($p['nama_peraturan_lainnya']) &&
                                                                    $item['nama_peraturan'] === 'Lainnya, tuliskan ...'
                                                                ) || (
                                                                    !empty($p['id_peraturan']) &&
                                                                    (int) $p['id_peraturan'] === (int) $item['id_peraturan']
                                                                ) ? 'selected' : '' ?>>
                                                                <?= esc($item['nama_peraturan']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>

                                                    <input type="text"
                                                        class="form-control mt-2 peraturan-lainnya"
                                                        data-field="nama_peraturan_custom"
                                                        placeholder="Ketik nama peraturan di sini..."
                                                        maxlength="255"
                                                        value="<?= esc($p['nama_peraturan_lainnya'] ?? '') ?>"
                                                        style="<?= !empty($p['nama_peraturan_lainnya']) ? '' : 'display:none;' ?>"
                                                        disabled>
                                                </div>
                                            </td>

                                            <?php if ($canEdit): ?>
                                                <td class="text-center">
                                                    <div class="d-flex justify-content-center gap-1">
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-primary btn-edit-peraturan"
                                                            title="Edit">
                                                            <i class="ti ti-pencil"></i>
                                                        </button>

                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-danger btn-delete-peraturan"
                                                            title="Hapus">
                                                            <i class="ti ti-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <?php if ($canEdit): ?>
                        <template id="templateBarisPeraturan">
                            <tr>
                                <td class="text-center nomor-peraturan"></td>
                                <td>
                                    <span class="peraturan-display d-none"></span>

                                    <div class="peraturan-editor">
                                        <select class="form-select" data-field="id_peraturan">
                                            <option value="">Pilih Peraturan</option>

                                            <?php foreach ($listPeraturan as $item): ?>
                                                <option value="<?= ($item['nama_peraturan'] === 'Lainnya, tuliskan ...') ? '__other__' : esc($item['id_peraturan']) ?>">
                                                    <?= esc($item['nama_peraturan']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <input type="text"
                                            class="form-control mt-2 peraturan-lainnya"
                                            data-field="nama_peraturan_custom"
                                            placeholder="Ketik nama peraturan di sini..."
                                            maxlength="255"
                                            style="display:none;"
                                            disabled>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-secondary btn-batal-peraturan"
                                            title="Batal">
                                            <i class="ti ti-x"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    <?php endif; ?>

                    <?php if ($canEdit): ?>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="button"
                                class="btn btn-primary d-none"
                                id="btnSimpanSemuaPeraturan">
                                <i class="ti ti-device-floppy me-1"></i>
                                Simpan Semua
                            </button>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
            <?php if (!empty($activeKonteks['id_konteks'])): ?>
                <?= view('penetapan_konteks/tabs/konteks/_analisis_swot_pestle', [
                    'activeKonteks' => $activeKonteks,
                    'isViewMode'    => $isViewMode,
                    'canEdit'       => $canEdit,
                ]) ?>
            <?php endif; ?>
        </div>
    </div>
</form>



<?= view('penetapan_konteks/tabs/proses_bisnis/_offcanvas_form') ?>

<?php
$mrNavCurrent = 1;
$mrNavIdKonteks = (int) ($activeKonteks['id_konteks'] ?? 0);
$mrNavParams = [];
?>

<?= view('partials/mr_workflow_navigation', [
    'mrNavCurrent'   => $mrNavCurrent,
    'mrNavIdKonteks' => $mrNavIdKonteks,
    'mrNavParams'    => $mrNavParams,
]) ?>