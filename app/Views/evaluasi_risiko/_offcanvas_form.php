<div class="modal fade" id="erOffcanvas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"
        id="erModalDialog">
        <div class="modal-content border-0 shadow">

            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title mb-1 fw-semibold" id="erOffcanvasTitle">
                        Evaluasi Risiko
                    </h5>
                    <small class="text-muted">Manajemen Risiko</small>
                </div>

                <button type="button" class="btn-close"
                    data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body px-4 py-3">

                <form id="erForm" novalidate>

                    <input type="hidden" id="erMode" value="create">
                    <input type="hidden" id="erId" value="">
                    <input type="hidden" id="erIdIdentifikasi" name="id_identifikasi" value="">
                    <input type="hidden" id="erIdPenilaian" name="id_penilaian" value="">

                    <!-- ===== PANEL: INFORMASI KONTEKS ===== -->
                    <div class="mb-3">
                        <h6 class="ar-table-heading">Informasi Konteks</h6>

                        <table class="table table-sm ar-detail-table mb-3">
                            <tbody>
                                <tr>
                                    <th>Tahun</th>
                                    <td id="erInfoTahun">-</td>
                                </tr>
                                <tr>
                                    <th>Tim Kerja</th>
                                    <td id="erInfoTimKerja">-</td>
                                </tr>
                                <tr>
                                    <th>Kegiatan</th>
                                    <td id="erInfoKegiatan">-</td>
                                </tr>
                                <tr>
                                    <th>Pengelola Risiko</th>
                                    <td id="erInfoPengelola">-</td>
                                </tr>
                                <tr>
                                    <th>Sasaran Strategis</th>
                                    <td id="erInfoSasaran">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>


                    <!-- ===== PANEL: INFORMASI RISIKO ===== -->
                    <div class="mb-3">
                        <h6 class="ar-table-heading">Informasi Risiko</h6>

                        <table class="table table-sm ar-detail-table mb-0">
                            <tbody>
                                <tr>
                                    <th>Proses Bisnis</th>
                                    <td id="erInfoProses">-</td>
                                </tr>
                                <tr>
                                    <th>Sasaran Kinerja</th>
                                    <td id="erInfoSasaranKinerja">-</td>
                                </tr>
                                <tr>
                                    <th>Pernyataan Risiko</th>
                                    <td id="erInfoPernyataan">-</td>
                                </tr>
                                <tr>
                                    <th>Penyebab</th>
                                    <td id="erInfoPenyebab">-</td>
                                </tr>
                                <tr>
                                    <th>Dampak</th>
                                    <td id="erInfoDampakRisiko">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>


                    <hr class="ar-divider">


                    <!-- ===== SECTION: RISIKO AKTUAL (READ ONLY) ===== -->
                    <div class="mb-3">

                        <div class="ar-section-title">
                            <i class="ti ti-chart-bar me-1"></i>Risiko Aktual
                        </div>

                        <div class="ar-grid-2">

                            <div class="ar-info-row">
                                <span class="ar-info-label">Probability</span>
                                <span class="ar-info-value" id="erInfoProb">-</span>
                            </div>

                            <div class="ar-info-row">
                                <span class="ar-info-label">Dampak</span>
                                <span class="ar-info-value" id="erInfoImpact">-</span>
                            </div>
                        </div>

                        <!-- Skor Risiko -->
                        <div class="ar-preview-card">

                            <div>
                                <div class="ar-preview-label">Skor Risiko</div>
                                <div class="ar-preview-nilai" id="erPreviewNilai">0</div>
                            </div>

                            <div class="text-end">
                                <div id="erPreviewBadge" class="ar-preview-badge"></div>
                                <div id="erPreviewTindakan" class="ar-preview-tindakan"></div>
                            </div>
                        </div>
                    </div>

                    <hr class="ar-divider">

                    <!-- ===== SECTION: PENGENDALIAN (READ ONLY) ===== -->
                    <div class="mb-3">

                        <div class="ar-section-title">
                            <i class="ti ti-shield-check me-1"></i>
                            Pengendalian yang Telah Dilaksanakan
                        </div>

                        <div class="ar-info-row">
                            <span class="ar-info-label">Uraian Pengendalian</span>
                            <span class="ar-info-value" id="erInfoPengendalian">-</span>
                        </div>

                        <div class="ar-info-row">
                            <span class="ar-info-label">Efektivitas</span>
                            <span class="ar-info-value" id="erInfoEfektivitas">-</span>
                        </div>
                    </div>

                    <hr class="ar-divider">

                    <!-- ===== SECTION: RESPON RISIKO ===== -->
                    <div class="er-input-zone">
                        <div class="mb-3">

                            <div class="ar-section-title">
                                <i class="ti ti-shield-exclamation me-1"></i>
                                Respon Risiko
                            </div>

                            <div class="mb-3">

                                <label class="ar-form-label">
                                    Opsi Tindakan <span class="text-danger">*</span>
                                </label>

                                <div id="erWarningBatas"
                                    class="alert alert-warning py-2 px-3 mb-2 d-none"
                                    role="alert">
                                    <i class="ti ti-alert-triangle me-1"></i>
                                    <strong>Peringatan Risiko!</strong>
                                    <div class="small mt-1">
                                        Skor risiko melebihi batas penerimaan (11).
                                        Respons risiko tidak boleh menggunakan pilihan Menerima.
                                    </div>
                                </div>

                                <select name="opsi_tindakan"
                                    id="erOpsiTindakan"
                                    class="form-select"
                                    required>

                                    <option value="">— Pilih —</option>
                                    <option value="Menghindari">Menghindari</option>
                                    <option value="Membagi">Membagi</option>
                                    <option value="Mengurangi">Mengurangi</option>
                                    <option value="Menerima">Menerima</option>
                                </select>
                            </div>

                            <div class="mb-3">

                                <label class="ar-form-label">
                                    Keterangan
                                </label>

                                <textarea name="keterangan"
                                    id="erKeterangan"
                                    class="form-control"
                                    rows="3"
                                    placeholder="Tambahkan keterangan jika diperlukan..."></textarea>
                            </div>
                        </div>
                    </div><!-- end er-input-zone -->

                    <hr class="ar-divider">

                    <!-- ===== BUTTONS ===== -->
                    <div class="d-flex align-items-center pt-3 border-top">
                        <div>
                            <button type="button" id="erBtnDelete"
                                class="btn btn-sm btn-danger d-none"
                                onclick="erHapus()">
                                <i class="ti ti-trash"></i>
                            </button>
                        </div>
                        <div class="ms-auto d-flex gap-2">
                            <button type="button" id="erBtnEdit"
                                class="btn btn-sm btn-warning text-white d-none"
                                onclick="erSetMode('edit')">Edit</button>
                            <button type="button" id="erBtnBatal"
                                class="btn btn-sm btn-light d-none"
                                onclick="erBatal()">Batal</button>
                            <button type="submit" id="erBtnSimpan"
                                class="btn btn-sm btn-primary px-4 d-none">
                                <i class="ti ti-device-floppy me-1"></i>Simpan</button>
                            <button type="button" id="erBtnTutup"
                                class="btn btn-sm btn-light"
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