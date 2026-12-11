<div class="pk-table-container">
    <div class="pk-filter-section">
        <form method="get" class="pk-filter-bar">

            <div class="pk-filter-group filter-tahun">
                <label class="pk-filter-label">Tahun</label>
                <select name="tahun" class="pk-filter-select pk-filter-select2">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($listTahun as $tahun): ?>
                        <option value="<?= $tahun['tahun'] ?>"
                            <?= ($filters['tahun'] ?? '') == $tahun['tahun'] ? 'selected' : '' ?>>
                            <?= $tahun['tahun'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pk-filter-group filter-tim">
                <label class="pk-filter-label">Tim Kerja</label>
                <select name="id_tim" class="pk-filter-select pk-filter-select2">
                    <option value="">Semua Tim Kerja</option>
                    <?php foreach ($listTimKerja as $tim): ?>
                        <option value="<?= $tim['id_tim'] ?>"
                            <?= ($filters['id_tim'] ?? '') == $tim['id_tim'] ? 'selected' : '' ?>>
                            <?= esc($tim['nama_tim']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pk-filter-group filter-status">
                <label class="pk-filter-label">Status</label>
                <select name="status" class="pk-filter-select">
                    <option value="">Semua Status</option>
                    <option value="draft" <?= ($filters['status'] ?? '') === 'draft' ? 'selected' : '' ?>>
                        Draft
                    </option>
                    <option value="lengkap" <?= ($filters['status'] ?? '') === 'lengkap' ? 'selected' : '' ?>>
                        Ada Konteks
                    </option>
                </select>
            </div>

            <button type="button"
                class="pk-filter-reset"
                title="Reset filter"
                onclick="window.location='<?= current_url() ?>'">
                <i class="ti ti-refresh"></i>
            </button>

        </form>
    </div>

    <!-- TABEL RUANG LINGKUP -->
    <div class="pk-table-wrapper">
        <div class="table-responsive">
            <table class="table align-middle mb-0 pk-konteks-table">
                <thead class="table-light">
                    <tr>
                        <th width="50" class="text-center py-2" style="font-size: 12px;">#</th>
                        <th width="90" class="py-2" style="font-size: 12px;">Tahun</th>
                        <th width="240" class="py-2" style="font-size: 12px;">Tim Kerja</th>
                        <th class="py-2" style="font-size: 12px;">Kegiatan</th>
                        <th width="160" class="py-2" style="font-size: 12px;">Status</th>
                        <th width="40" class="py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data)): ?>
                        <?php $no = $from ?? 1; ?>
                        <?php foreach ($data as $row): ?>
                            <?php
                            $status = $row['status'] ?? 'draft_ruang_lingkup';
                            $statusLabel = match ($status) {
                                'lengkap' => 'Ada Konteks',
                                default   => 'Draft',
                            };
                            $statusClass = match ($status) {
                                'lengkap' => 'pk-badge-lengkap',
                                default   => 'pk-badge-draft',
                            };
                            ?>
                            <tr class="table-row-click rl-row" data-id="<?= $row['id_konteks'] ?>">
                                <td class="text-center text-muted py-1.5" style="font-size: 12.5px;"><?= $no++ ?></td>
                                <td class="py-1.5" style="font-size: 12.5px;">
                                    <strong><?= esc($row['tahun']) ?></strong>
                                </td>
                                <td class="py-1.5">
                                    <div class="text-truncate" style="max-width: 230px; font-size: 12.5px;"
                                        title="<?= esc($row['nama_tim'] ?? '-') ?>">
                                        <?= esc($row['nama_tim'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="py-1.5">
                                    <div class="text-truncate" style="max-width: 360px; font-size: 12.5px;"
                                        title="<?= esc($row['nama_kegiatan'] ?? '-') ?>">
                                        <?= esc($row['nama_kegiatan'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="py-1.5">
                                    <span class="pk-status-badge <?= $statusClass ?>">
                                        <span class="pk-badge-dot"></span>
                                        <?= esc($statusLabel) ?>
                                    </span>
                                </td>
                                <td class="text-end text-muted pe-3 py-1.5">
                                    <i class="ti ti-chevron-right fs-5"></i>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5" style="font-size: 13px;">
                                Belum ada data ruang lingkup.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- INFORMASI DATA & PAGINATION (DI LUAR TABEL) -->
    <?php if (!empty($total) && $total > 0): ?>
        <div class="pk-table-controls">
            <div class="pk-table-info">
                <?php if (isset($filters)): ?>
                    <form method="get" class="d-flex align-items-center" id="pkPerPageForm">
                        <?php foreach ($filters as $key => $value): ?>
                            <?php if ($key !== 'perPage' && $key !== 'page'): ?>
                                <input type="hidden" name="<?= $key ?>" value="<?= esc($value) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <select name="perPage"
                            class="pk-perpage-select"
                            onchange="sessionStorage.setItem('pkScrollY', window.scrollY); document.getElementById('pkPerPageForm').submit();">
                            <?php foreach ([5, 10, 25, 50] as $size): ?>
                                <option value="<?= $size ?>" <?= ($perPage ?? 5) == $size ? 'selected' : '' ?>>
                                    <?= $size ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>

                <div class="pk-info-text">
                    Menampilkan <?= $from ?? 0 ?>–<?= $to ?? 0 ?> dari <?= $total ?? 0 ?> data
                </div>
            </div>

            <div class="pk-pagination-wrapper">
                <ul class="pagination mb-0">
                    <?php
                    $queryString = $_GET;
                    $currentPage = isset($queryString['page']) ? (int)$queryString['page'] : 1;
                    $totalPages = ceil($total / ($perPage ?? 5));
                    if ($totalPages < 1) $totalPages = 1;

                    if ($currentPage <= 1): ?>
                        <li class="page-item disabled">
                            <span class="page-link">&laquo;</span>
                        </li>
                    <?php else:
                        $queryString['page'] = $currentPage - 1; ?>
                        <li class="page-item">
                            <a class="page-link"
                                onclick="sessionStorage.setItem('pkScrollY', window.scrollY)"
                                href="?<?= http_build_query($queryString) ?>">&laquo;</a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php
                        if ($i == 1 || $i == $totalPages || abs($i - $currentPage) <= 1):
                            $queryString['page'] = $i;
                            if ($i == $currentPage): ?>
                                <li class="page-item active">
                                    <span class="page-link"><?= $i ?></span>
                                </li>
                            <?php else: ?>
                                <li class="page-item">
                                    <a class="page-link"
                                        onclick="sessionStorage.setItem('pkScrollY', window.scrollY)"
                                        href="?<?= http_build_query($queryString) ?>"><?= $i ?></a>
                                </li>
                            <?php endif; ?>
                        <?php elseif ($i == 2 || $i == $totalPages - 1): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($currentPage >= $totalPages): ?>
                        <li class="page-item disabled">
                            <span class="page-link">&raquo;</span>
                        </li>
                    <?php else:
                        $queryString['page'] = $currentPage + 1; ?>
                        <li class="page-item">
                            <a class="page-link"
                                onclick="sessionStorage.setItem('pkScrollY', window.scrollY)"
                                href="?<?= http_build_query($queryString) ?>">&raquo;</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

</div>