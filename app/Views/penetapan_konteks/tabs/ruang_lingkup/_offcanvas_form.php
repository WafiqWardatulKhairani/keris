<div class="offcanvas pk-offcanvas-rl" tabindex="-1" id="offcanvasRuangLingkup">

    <div class="offcanvas-header border-bottom">
        <div>
            <h5 class="offcanvas-title mb-0 fw-semibold" id="rlOffcanvasTitle">
                Tambah Ruang Lingkup
            </h5>
            <small class="text-muted">Penetapan Konteks</small>
        </div>

        <button type="button"
            class="btn-close"
            data-bs-dismiss="offcanvas"
            aria-label="Close">
        </button>
    </div>

    <div class="offcanvas-body">
        <form id="formRuangLingkup" novalidate>
            <input type="hidden" id="rlMode" value="create">
            <input type="hidden" id="rlId" value="">

            <!-- INPUT ZONE -->
            <div id="rlInputZone">
                <div class="mb-2">
                    <label class="ar-form-label">
                        Tahun <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                        name="tahun"
                        id="rlTahun"
                        class="form-control"
                        value="<?= date('Y') ?>"
                        autocomplete="off"
                        required>
                    <div id="debugTahun"></div>
                </div>

                <div class="mb-2">
                    <label class="ar-form-label">
                        Tim Kerja <span class="text-danger">*</span>
                    </label>

                    <?php
                    $user = session('user');

                    $userTim = session('user_tim') ?? [];

                    // Fallback untuk akun lama
                    if (empty($userTim) && !empty($user['id_tim'])) {
                        $userTim = [$user['id_tim']];
                    }

                    $userTim = array_map('intval', $userTim);
                    $isAdmin = ($user['role'] ?? '') === 'admin';
                    ?>
                    <select name="id_tim" id="rl_tim" class="form-select" required>
                        <option value="">Pilih Tim Kerja</option>

                        <?php foreach ($listTimKerja as $tim): ?>
                            <?php
                            $idTim = (int) $tim['id_tim'];

                            $bolehAkses = $isAdmin || in_array($idTim, $userTim, true);
                            ?>

                            <?php if ($bolehAkses): ?>
                                <option value="<?= $idTim ?>">
                                    <?= esc($tim['nama_tim']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <div id="rlTimInfo" class="small mt-2 d-none"></div>
                </div>

                <div class="mb-2">
                    <label class="ar-form-label">
                        Kegiatan <span class="text-danger">*</span>
                    </label>
                    <select name="id_kegiatan" id="rl_kegiatan" class="form-select" required>
                        <option value="">Pilih Kegiatan</option>
                    </select>
                </div>
            </div>

            <hr class="ar-divider">

            <!-- BUTTONS -->
            <div class="d-flex justify-content-end align-items-center pt-2 border-top mt-1 gap-2">

                <button type="button"
                    id="rlBtnBatal"
                    class="btn btn-sm btn-light d-none">
                    Batal
                </button>

                <button type="submit"
                    id="rlBtnSimpan"
                    class="btn btn-sm btn-primary px-4 d-none">
                    <i class="ti ti-device-floppy me-1"></i>
                    Simpan
                </button>

            </div>

        </form>
    </div>
</div>