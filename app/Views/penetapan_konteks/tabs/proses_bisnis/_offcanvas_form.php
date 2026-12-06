<?php
$idKonteks = $activeKonteks['id_konteks'] ?? null;
?>

<div class="offcanvas offcanvas-end pk-offcanvas-rl"
    tabindex="-1"
    id="offcanvasProsesBisnis"
    data-bs-backdrop="true"
    data-bs-keyboard="true">

    <div class="offcanvas-header border-bottom">
        <div>
            <h5 class="offcanvas-title mb-0 fw-semibold" id="pbTitle">
                Tambah Proses Bisnis
            </h5>
            <small class="text-muted">Penetapan Konteks</small>
        </div>
    </div>

    <div class="offcanvas-body">

        <?php if (!$idKonteks): ?>
            <div class="alert alert-warning">
                Pilih konteks aktif terlebih dahulu.
            </div>
        <?php else: ?>

            <form id="pbForm" novalidate>

                <input type="hidden"
                    name="id_konteks"
                    value="<?= esc($idKonteks) ?>">

                <input type="hidden"
                    name="id_konteks_proses"
                    id="pbId">
                <input type="hidden"
                    name="id_sasaran"
                    id="pbIdSasaran">

                <input type="hidden"
                    id="pbMode"
                    value="create">

                <div id="pbInputZone">
                    <!-- JENIS -->
                    <div class="mb-3">
                        <label class="ar-form-label">Jenis</label>
                        <input type="text"
                            id="pbJenis"
                            class="form-control"
                            readonly>
                    </div>

                    <!-- PROSES BISNIS -->
                    <div class="mb-3">
                        <label class="ar-form-label">
                            Proses Bisnis
                            <span class="text-danger">*</span>
                        </label>

                        <select class="form-select"
                            name="id_proses"
                            id="pbProses"
                            required>

                            <option value="">Pilih Proses Bisnis</option>

                            <?php foreach (($allProses ?? []) as $p): ?>
                                <option
                                    value="<?= esc($p['id_proses']) ?>"
                                    data-jenis="<?= esc($p['jenis_proses']) ?>">
                                    [<?= esc($p['kode_proses']) ?>]
                                    <?= esc($p['uraian_proses']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <!-- DESKRIPSI PROSES -->
                    <div class="mb-3">
                        <label class="ar-form-label">
                            Deskripsi Proses
                        </label>

                        <textarea class="form-control"
                            rows="4"
                            name="deskripsi_proses"
                            id="pbDeskripsi"
                            placeholder="Jelaskan proses bisnis pada konteks ini..."></textarea>
                    </div>

                    <!-- SASARAN KINERJA -->
                    <div class="mb-3">
                        <label class="ar-form-label">
                            Sasaran Kinerja
                        </label>

                        <textarea class="form-control"
                            rows="6"
                            name="uraian_sasaran"
                            id="pbSasaran"
                            placeholder="Belum ada Sasaran Kinerja"></textarea>
                    </div>

                </div>

                <hr class="ar-divider">

                <div class="d-flex justify-content-end gap-2 pt-2">

                    <button type="button"
                        id="pbBtnBatal"
                        class="btn btn-sm btn-light"
                        data-bs-dismiss="offcanvas">
                        Batal
                    </button>

                    <button type="submit"
                        id="pbBtnSave"
                        class="btn btn-sm btn-primary px-4">
                        <i class="ti ti-device-floppy me-1"></i>
                        Simpan
                    </button>

                </div>

            </form>

        <?php endif; ?>

    </div>
</div>