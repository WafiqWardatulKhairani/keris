<div class="modal fade" id="irModalForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">

            <!-- HEADER -->
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="mb-0 fw-semibold" id="irOffcanvasTitle">Tambah Risiko</h5>
                    <small class="text-muted">Identifikasi Risiko</small>
                </div>
            </div>

            <!-- BODY -->
            <div class="modal-body p-4">

                <!-- INFO KONTEKS -->
                <?php if ($activeKonteks): ?>
                    <div class="card bg-light border-0 mb-2">
                        <div class="card-body py-2">
                            <div style="font-size:12px; color:#6b7280; line-height:1.8;">
                                <div class="d-flex">
                                    <span style="width:130px; flex-shrink:0;">Tahun</span>
                                    <span style="margin-right:8px;">:</span>
                                    <span class="text-dark fw-500"><?= esc($activeKonteks['tahun'] ?? 'Berdasarkan filter') ?></span>
                                </div>
                                <div class="d-flex">
                                    <span style="width:130px; flex-shrink:0;">Tim Kerja</span>
                                    <span style="margin-right:8px;">:</span>
                                    <span class="text-dark fw-500"><?= esc($activeKonteks['nama_tim'] ?? '-') ?></span>
                                </div>
                                <div class="d-flex">
                                    <span style="width:130px; flex-shrink:0;">Pengelola Risiko</span>
                                    <span style="margin-right:8px;">:</span>
                                    <span class="text-dark fw-500"><?= esc($activeKonteks['nama_pengelola'] ?? '-') ?></span>
                                </div>
                                <div class="d-flex">
                                    <span style="width:130px; flex-shrink:0;">Sasaran Strategis</span>
                                    <span style="margin-right:8px;">:</span>
                                    <span class="text-dark fw-500"><?= esc($activeKonteks['uraian_sasaran'] ?? '-') ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- FORM -->
                <form id="irForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="mode" id="irMode" value="create">
                    <input type="hidden" name="id_identifikasi" id="irId">

                    <!-- PROSES BISNIS -->
                    <div class="mb-3">
                        <label class="form-label ir-form-label">
                            Proses Bisnis <span class="text-danger">*</span>
                        </label>
                        <select class="form-select form-select-sm" name="id_konteks_proses" id="irKonteksProses" required>
                            <option value="">-- Pilih Proses Bisnis --</option>
                            <?php foreach ($listKonteksProses as $kp): ?>
                                <?php
                                $deskripsi = trim($kp['deskripsi_proses'] ?? '');
                                $deskripsiSingkat = '';

                                if ($deskripsi !== '') {
                                    $kata = preg_split('/\s+/', $deskripsi);
                                    $potongan = array_slice($kata, 0, 5);

                                    $deskripsiSingkat = implode(' ', $potongan);

                                    if (count($kata) > 5) {
                                        $deskripsiSingkat .= '...';
                                    }
                                }

                                $labelLengkap =
                                    $kp['kode_proses'] .
                                    ' — ' .
                                    $kp['uraian_proses'];

                                if ($deskripsi !== '') {
                                    $labelLengkap .= ' — ' . $deskripsi;
                                }
                                ?>

                                <option
                                    value="<?= esc($kp['id_konteks_proses']) ?>"
                                    title="<?= esc($labelLengkap) ?>">
                                    <?= esc($kp['kode_proses']) ?>
                                    — <?= esc($kp['uraian_proses']) ?>

                                    <?php if ($deskripsiSingkat !== ''): ?>
                                        — <?= esc($deskripsiSingkat) ?>
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Proses bisnis wajib dipilih.</div>
                    </div>

                    <!-- PERNYATAAN RISIKO + AUTOCOMPLETE -->
                    <div class="mb-3">
                        <label class="form-label ir-form-label">
                            Pernyataan Risiko <span class="text-danger">*</span>
                        </label>
                        <div class="ir-autocomplete-wrapper">
                            <textarea class="form-control form-control-sm" name="pernyataan_risiko" id="irPernyataan"
                                rows="3" required
                                placeholder="Ketik untuk melihat rekomendasi dari bank risiko..."></textarea>
                            <div class="invalid-feedback">Pernyataan risiko wajib diisi.</div>
                            <div id="irBankSuggest" class="ir-suggest-dropdown" style="display:none;"></div>
                        </div>
                        <small class="text-muted mt-1 d-block">
                            <i class="ti ti-bulb text-warning me-1"></i>
                            Ketik minimal 2 karakter untuk melihat rekomendasi.
                            Gunakan <kbd>↑↓</kbd> dan <kbd>Enter</kbd> untuk memilih.
                        </small>
                    </div>

                    <!-- PENYEBAB -->
                    <div class="mb-3">
                        <label class="form-label ir-form-label">Penyebab Risiko</label>
                        <textarea class="form-control form-control-sm" name="penyebab_risiko" id="irPenyebab"
                            rows="2" required placeholder="Uraikan penyebab risiko..."></textarea>
                    </div>

                    <!-- DAMPAK -->
                    <div class="mb-3">
                        <label class="form-label ir-form-label">Dampak Risiko</label>
                        <textarea class="form-control form-control-sm" name="dampak_risiko" id="irDampak"
                            rows="2" required placeholder="Uraikan dampak jika risiko terjadi..."></textarea>
                    </div>

                    <!-- KATEGORI RISIKO -->
                    <div class="mb-3">
                        <label class="form-label ir-form-label">
                            Kategori Risiko <span class="text-danger">*</span>
                        </label>

                        <select class="form-select form-select-sm"
                            name="id_kategori_risiko"
                            id="irKategori"
                            required>

                            <option value="">-- Pilih Kategori --</option>

                            <?php foreach ($kategoriList as $k): ?>
                                <option
                                    value="<?= esc($k['id_kategori_risiko']) ?>"
                                    data-kode="<?= esc($k['kode_kategori'] ?? '', 'attr') ?>"
                                    data-sumber="<?= esc($k['sumber_risiko'] ?? '', 'attr') ?>"
                                    data-penjelasan="<?= esc($k['penjelasan'] ?? '', 'attr') ?>">

                                    <?= esc($k['kode_kategori'] ?? '') ?>
                                    — <?= esc($k['nama_kategori']) ?>

                                </option>
                            <?php endforeach; ?>

                        </select>

                        <div id="irPenjelasanKategori"
                            class="mt-2 small text-muted"
                            style="display:none;">

                            <div class="fw-semibold mb-1">
                                <i class="ti ti-info-circle me-1"></i>
                                Penjelasan dalam Konteks BPS
                            </div>

                            <ul id="irPenjelasanList" class="mb-0 ps-3"></ul>
                        </div>

                        <div class="invalid-feedback">
                            Kategori risiko wajib dipilih.
                        </div>
                    </div>

                    <!-- AREA DAMPAK -->
                    <div class="mb-3">
                        <label class="form-label ir-form-label">
                            Area Dampak <span class="text-danger">*</span>
                        </label>

                        <select class="form-select form-select-sm"
                            name="area_dampak"
                            id="irAreaDampak"
                            required>

                            <option value="">-- Pilih Area Dampak --</option>

                            <?php foreach ($areaDampakList as $ad): ?>
                                <option
                                    value="<?= esc($ad['id_area_dampak']) ?>"
                                    data-cakupan="<?= esc($ad['cakupan_area_dampak'] ?? '', 'attr') ?>">
                                    <?= esc($ad['nama_area_dampak']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <!-- KETERANGAN CAKUPAN AREA DAMPAK -->
                        <div id="irCakupanAreaBox"
                            class="mt-2 small text-muted"
                            style="display:none;">

                            <div class="fw-semibold mb-1">
                                <i class="ti ti-info-circle me-1"></i>
                                Cakupan Area Dampak
                            </div>

                            <ul id="irCakupanAreaText" class="mb-0 ps-3"></ul>
                        </div>

                        <div class="invalid-feedback">
                            Area dampak wajib dipilih.
                        </div>
                    </div>

                    <!-- SUMBER RISIKO -->
                    <div class="mb-4">
                        <label class="form-label ir-form-label">
                            Sumber Risiko <span class="text-danger">*</span>
                        </label>

                        <!-- Nilai yang dikirim ke controller -->
                        <input type="hidden"
                            name="sumber_risiko"
                            id="irSumberRisikoValue">

                        <div class="d-flex gap-4 flex-wrap">

                            <div class="form-check">
                                <input class="form-check-input ir-sumber-radio"
                                    type="radio"
                                    id="irSumberInternal"
                                    value="Internal"
                                    disabled>

                                <label class="form-check-label ir-check-label"
                                    for="irSumberInternal">
                                    Internal
                                </label>
                            </div>

                            <div class="form-check">
                                <input class="form-check-input ir-sumber-radio"
                                    type="radio"
                                    id="irSumberEksternal"
                                    value="Eksternal"
                                    disabled>

                                <label class="form-check-label ir-check-label"
                                    for="irSumberEksternal">
                                    Eksternal
                                </label>
                            </div>

                            <div class="form-check">
                                <input class="form-check-input ir-sumber-radio"
                                    type="radio"
                                    id="irSumberKeduanya"
                                    value="Internal dan Eksternal"
                                    disabled>

                                <label class="form-check-label ir-check-label"
                                    for="irSumberKeduanya">
                                    Internal dan Eksternal
                                </label>
                            </div>

                        </div>
                    </div>

                    <!-- ACTION BUTTONS -->
                    <div class="ir-action-wrapper">

                        <!-- CREATE -->
                        <div id="irBtnCreate" class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>

                        <!-- EDIT -->
                        <div id="irBtnEdit" class="d-flex justify-content-end gap-2 d-none">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>

                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL RISIKO -->
<div class="modal fade" id="irModalDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">

            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title fw-semibold mb-1">Detail Risiko</h5>
                    <small class="text-muted">Identifikasi Risiko</small>
                </div>
                <button type="button" class="btn-close"
                    data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body px-4 py-3">

                <!-- INFORMASI RISIKO -->
                <h6 class="ir-table-heading">Informasi Risiko</h6>

                <table class="table table-sm ir-detail-table mb-3">
                    <tbody>
                        <tr>
                            <th>Kode Risiko</th>
                            <td id="irDetailKode">-</td>
                        </tr>
                        <tr>
                            <th>Nomor Risiko</th>
                            <td id="irDetailNo">-</td>
                        </tr>
                        <tr>
                            <th>Tahun</th>
                            <td id="irDetailTahun">-</td>
                        </tr>
                        <tr>
                            <th>Tim Kerja</th>
                            <td id="irDetailTim">-</td>
                        </tr>
                        <tr>
                            <th>Pengelola Risiko</th>
                            <td id="irDetailPengelola">-</td>
                        </tr>
                        <tr>
                            <th>Sasaran Strategis</th>
                            <td id="irDetailSasaran">-</td>
                        </tr>
                    </tbody>
                </table>

                <!-- URAIAN RISIKO -->
                <h6 class="ir-table-heading">Uraian Risiko</h6>

                <table class="table table-sm ir-detail-table mb-3">
                    <tbody>
                        <tr>
                            <th>Proses Bisnis</th>
                            <td id="irDetailProses">-</td>
                        </tr>
                        <tr>
                            <th>Pernyataan Risiko</th>
                            <td id="irDetailPernyataan">-</td>
                        </tr>
                        <tr>
                            <th>Penyebab Risiko</th>
                            <td id="irDetailPenyebab">-</td>
                        </tr>
                        <tr>
                            <th>Dampak Risiko</th>
                            <td id="irDetailDampak">-</td>
                        </tr>
                    </tbody>
                </table>

                <!-- KLASIFIKASI RISIKO -->
                <h6 class="ir-table-heading">Klasifikasi Risiko</h6>

                <table class="table table-sm ir-detail-table mb-0">
                    <tbody>
                        <tr>
                            <th>Kategori Risiko</th>
                            <td id="irDetailKategori">-</td>
                        </tr>
                        <tr>
                            <th>Area Dampak</th>
                            <td id="irDetailArea">-</td>
                        </tr>
                        <tr>
                            <th>Sumber Risiko</th>
                            <td id="irDetailSumber">-</td>
                        </tr>
                    </tbody>
                </table>

            </div>

            <div class="modal-footer px-4 py-2">
                <button type="button" class="btn btn-light"
                    data-bs-dismiss="modal">Tutup</button>
            </div>

        </div>
    </div>
</div>