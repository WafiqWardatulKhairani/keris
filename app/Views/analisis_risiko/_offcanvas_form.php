<div class="modal fade" id="arModalForm" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" id="arModalDialog">
        <div class="modal-content border-0 shadow">

         <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title mb-1 fw-semibold" id="arOffcanvasTitle">
                        Analisis Risiko
                    </h5>
                    <small class="text-muted">Manajemen Risiko</small>
                </div>
                <button type="button" class="btn-close"
                    data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body px-4 py-3">

                <form id="arForm" novalidate>
                    <input type="hidden" id="arMode" value="create">
                    <input type="hidden" id="arId" value="">
                    <input type="hidden" id="arIdIdentifikasi" name="id_identifikasi" value="">

                    <!-- ===== PANEL: INFORMASI KONTEKS ===== -->

                    <!-- INFORMASI KONTEKS -->
                    <div class="mb-3">
                        <h6 class="ar-table-heading">Informasi Konteks</h6>

                        <table class="table table-sm ar-detail-table mb-3">
                            <tbody>
                                <tr>
                                    <th>Tahun</th>
                                    <td id="arInfoTahun">-</td>
                                </tr>
                                <tr>
                                    <th>Tim Kerja</th>
                                    <td id="arInfoTimKerja">-</td>
                                </tr>
                                <tr>
                                    <th>Kegiatan</th>
                                    <td id="arInfoKegiatan">-</td>
                                </tr>
                                <tr>
                                    <th>Pengelola Risiko</th>
                                    <td id="arInfoPengelola">-</td>
                                </tr>
                                <tr>
                                    <th>Sasaran Strategis</th>
                                    <td id="arInfoSasaran">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- INFORMASI RISIKO -->
                    <div class="mb-3">
                        <h6 class="ar-table-heading">Informasi Risiko</h6>

                        <table class="table table-sm ar-detail-table mb-0">
                            <tbody>
                                <tr>
                                    <th>Proses Bisnis</th>
                                    <td id="arInfoProses">-</td>
                                </tr>
                                <tr>
                                    <th>Sasaran Kinerja</th>
                                    <td id="arInfoSasaranKinerja">-</td>
                                </tr>
                                <tr>
                                    <th>Pernyataan Risiko</th>
                                    <td id="arInfoPernyataan">-</td>
                                </tr>
                                <tr>
                                    <th>Penyebab</th>
                                    <td id="arInfoPenyebab">-</td>
                                </tr>
                                <tr>
                                    <th>Dampak</th>
                                    <td id="arInfoDampak">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <hr class="ar-divider">

                    <!-- ===== SECTION: INPUT USER (Risiko Aktual + Pengendalian) ===== -->
                    <div class="ar-input-zone">
                        <!-- ===== SECTION: RISIKO AKTUAL ===== -->
                        <div class="mb-3">
                            <div class="ar-section-title">
                                <i class="ti ti-chart-bar me-1"></i>Risiko Aktual
                            </div>

                            <div class="ar-grid-2">
                                <!-- Probability -->
                                <div>
                                    <label class="ar-form-label">
                                        Probability (Kemungkinan) <span class="text-danger">*</span>
                                    </label>
                                    <select name="id_kemungkinan" id="arKemungkinan"
                                        class="form-select" required>
                                        <option value="">— Pilih Level —</option>
                                        <?php foreach ($kemungkinanList as $k): ?>
                                            <option value="<?= esc($k['id_kriteria']) ?>"
                                                data-level="<?= esc($k['level']) ?>"
                                                data-desc="<?= esc($k['deskripsi_frekuensi'] ?? '') ?>">
                                                Level <?= esc($k['level']) ?> — <?= esc($k['nama_level']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="ar-desc-hint" id="arDescKemungkinan"></div>
                                </div>

                                <!-- Dampak -->
                                <div>
                                    <label class="ar-form-label">
                                        Dampak <span class="text-danger">*</span>
                                    </label>
                                    <select name="id_dampak" id="arDampak"
                                        class="form-select" required>
                                        <option value="">— Pilih Level —</option>
                                        <?php foreach ($dampakList as $d): ?>
                                            <option value="<?= esc($d['id_kriteria']) ?>"
                                                data-level="<?= esc($d['level']) ?>"
                                                data-desc="<?= esc($d['deskripsi'] ?? '') ?>">
                                                Level <?= esc($d['level']) ?> — <?= esc($d['nama_level']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="ar-desc-hint" id="arDescDampak"></div>
                                </div>
                            </div>

                            <!-- Preview Skor -->
                            <div id="arPreview" class="ar-preview-card d-none">
                                <div>
                                    <div class="ar-preview-label">Skor Risiko</div>
                                    <div class="ar-preview-nilai" id="arPreviewNilai">0</div>
                                </div>
                                <div class="text-end">
                                    <div id="arPreviewBadge" class="ar-preview-badge"></div>
                                    <div class="ar-preview-tindakan" id="arPreviewTindakan"></div>
                                </div>
                            </div>
                        </div>

                        <hr class="ar-divider">

                        <!-- ===== SECTION: PENGENDALIAN ===== -->
                        <div class="mb-3">
                            <div class="ar-section-title">
                                <i class="ti ti-shield-check me-1"></i>Pengendalian yang Telah Dilaksanakan
                            </div>

                            <div class="mb-3">
                                <label class="ar-form-label">Uraian Pengendalian</label>
                                <!-- VIEW MODE -->
                                <div id="arInfoPengendalian" class="ar-info-value mb-2"></div>

                                <!-- EDIT MODE -->
                                <textarea name="uraian_pengendalian" id="arUraianPengendalian"
                                    class="form-control d-none" rows="3"
                                    placeholder="Masukkan pengendalian yang telah dilaksanakan"></textarea>
                            </div>

                            <div style="max-width: 320px;">
                                <label class="ar-form-label">
                                    Efektivitas <span class="text-danger">*</span>
                                </label>
                                <select name="efektivitas" id="arEfektivitas"
                                    class="form-select" required>
                                    <option value="">— Pilih —</option>
                                    <option value="Efektif">Efektif</option>
                                    <option value="Kurang Efektif">Kurang Efektif</option>
                                    <!--<option value="Tidak Efektif">Tidak Efektif</option>-->
                                </select>
                            </div>
                        </div>
                    </div>

                    <hr class="ar-divider">

                    <!-- ===== BUTTONS ===== -->
                    <div class="d-flex align-items-center pt-3 border-top">
                        <!-- RIGHT SIDE -->
                        <div class="ms-auto d-flex gap-2">
                            <!-- CANCEL -->
                            <button type="button" id="arBtnBatal"
                                class="btn btn-sm btn-light d-none">
                                Batal
                            </button>

                            <!-- SAVE -->
                            <button type="submit" id="arBtnSimpan"
                                class="btn btn-sm btn-primary px-4 d-none">
                                <i class="ti ti-device-floppy me-1"></i>Simpan
                            </button>

                            <button type="button" id="arBtnTutup"
                                class="btn btn-sm btn-light d-none"
                                data-bs-dismiss="modal">
                                Tutup
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>