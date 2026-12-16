<?php
$canEdit = $canEdit ?? false;
$allProses = $allProses ?? [];
$idKonteks = $idKonteks ?? null;
?>

<div class="pk-table-wrapper">
    <div class="table-responsive">
        <table class="table align-middle mb-0 pk-konteks-table" id="tabelProsesBisnis">
            <colgroup>
                <col class="col-no">
                <col class="col-kode">
                <col class="col-jenis">
                <col class="col-proses">
                <col class="col-deskripsi">
                <col class="col-sasaran">
                <?php if ($canEdit): ?>
                    <col class="col-aksi">
                <?php endif; ?>
            </colgroup>

            <thead class="table-light">
                <tr>
                    <th class="text-center">No.</th>
                    <th>Kode</th>
                    <th>Jenis</th>
                    <th>Proses Bisnis</th>
                    <th>Deskripsi Proses</th>
                    <th>Sasaran Kinerja</th>
                    <?php if ($canEdit): ?>
                        <th class="text-center">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>

            <tbody id="bodyProsesBisnis">
                <?php if (empty($data)): ?>
                    <tr class="baris-kosong">
                        <td colspan="<?= $canEdit ? 7 : 6 ?>"
                            class="text-center text-muted py-5">
                            Belum ada proses bisnis dipilih.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($data as $no => $row): ?>
                        <tr class="pb-row"
                            data-id="<?= esc($row['id_konteks_proses']) ?>">

                            <td class="nomor-pb"><?= $no + 1 ?></td>

                            <td>
                                <span class="pb-display badge bg-primary">
                                    <?= esc($row['kode_proses']) ?>
                                </span>
                                <span class="pb-editor d-none">
                                    <span class="badge bg-primary kode-pb-editor">
                                        <?= esc($row['kode_proses']) ?>
                                    </span>
                                </span>
                            </td>

                            <td>
                                <span class="pb-display jenis-pb">
                                    <?= esc($row['jenis_proses']) ?>
                                </span>
                                <span class="pb-editor d-none jenis-pb-editor">
                                    <?= esc($row['jenis_proses']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="pb-display uraian-pb">
                                    <?= esc($row['uraian_proses']) ?>
                                </span>

                                <div class="pb-editor d-none">
                                    <select class="form-select form-select-sm"
                                        data-field="id_proses">
                                        <option value="">Pilih Proses Bisnis</option>
                                        <?php foreach ($allProses as $p): ?>
                                            <option
                                                value="<?= esc($p['id_proses']) ?>"
                                                data-kode="<?= esc($p['kode_proses']) ?>"
                                                data-jenis="<?= esc($p['jenis_proses']) ?>"
                                                <?= (string) $p['id_proses'] === (string) ($row['id_proses'] ?? '') ? 'selected' : '' ?>>
                                                [<?= esc($p['kode_proses']) ?>]
                                                <?= esc($p['uraian_proses']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </td>

                            <td>
                                <span class="pb-display deskripsi-pb">
                                    <?= esc($row['deskripsi_proses'] ?? '-') ?>
                                </span>
                                <div class="pb-editor d-none">
                                    <textarea
                                        class="form-control form-control-sm"
                                        rows="2"
                                        data-field="deskripsi_proses"><?= esc($row['deskripsi_proses'] ?? '') ?></textarea>
                                </div>
                            </td>

                            <td>
                                <?= esc($row['uraian_sasaran'] ?? '-') ?>
                            </td>

                            <?php if ($canEdit): ?>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary btn-edit-pb"
                                            data-pb-edit="<?= esc($row['id_konteks_proses'] ?? '') ?>"
                                            data-pb-jenis="<?= esc($row['jenis_proses'] ?? '') ?>"
                                            title="Edit">
                                            <i class="ti ti-pencil"></i>
                                        </button>

                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger btn-delete-pb"
                                            data-pb-delete="<?= esc($row['id_konteks_proses'] ?? '') ?>"
                                            title="Hapus">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            <?php endif; ?>

                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($canEdit): ?>
    <template id="templateBarisProsesBisnis">
        <tr class="pb-row" data-id="">
            <td class="nomor-pb"></td>

            <td>
                <span class="pb-editor">
                    <span class="badge bg-primary kode-pb-editor">-</span>
                </span>
            </td>

            <td>
                <span class="pb-editor jenis-pb-editor">-</span>
            </td>

            <td>
                <select class="form-select form-select-sm pb-editor"
                    data-field="id_proses">
                    <option value="">Pilih Proses Bisnis</option>
                    <?php foreach ($allProses as $p): ?>
                        <option
                            value="<?= esc($p['id_proses']) ?>"
                            data-kode="<?= esc($p['kode_proses']) ?>"
                            data-jenis="<?= esc($p['jenis_proses']) ?>">
                            [<?= esc($p['kode_proses']) ?>]
                            <?= esc($p['uraian_proses']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>

            <td>
                <textarea class="form-control form-control-sm pb-editor"
                    rows="2"
                    data-field="deskripsi_proses"></textarea>
            </td>

            <td>-</td>

            <td class="text-center">
                <div class="d-flex justify-content-center gap-1">
                    <button type="button"
                        class="btn btn-sm btn-primary btn-simpan-pb">
                        <i class="ti ti-check"></i>
                    </button>
                    <button type="button"
                        class="btn btn-sm btn-outline-primary btn-batal-pb">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
            </td>
        </tr>
    </template>
<?php endif; ?>