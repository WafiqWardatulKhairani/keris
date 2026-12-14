<?php if (empty($data)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="ti ti-database fs-1 mb-2 d-block opacity-25"></i>
            <p class="mb-0">
                <?= $activeKonteks
                    ? 'Belum ada identifikasi risiko untuk konteks ini.'
                    : 'Belum ada data identifikasi risiko.' ?>
            </p>
        </div>
    </div>
<?php else: ?>
    <div class="pk-table-wrapper">
        <div class="table-responsive">
            <table class="table align-middle mb-0 pk-konteks-table">
                <thead class="table-light">
                    <tr>
                        <th width="50" class="text-center py-2" style="font-size: 12px;">#</th>
                        <th width="90" class="py-2" style="font-size: 12px;">Kode</th>
                        <th width="200" class="py-2" style="font-size: 12px;">Proses Bisnis</th>
                        <th class="py-2" style="font-size: 12px;">Pernyataan Risiko</th>
                        <th width="150" class="py-2" style="font-size: 12px;">Kategori</th>
                        <th width="220" class="py-2" style="font-size: 12px;">Area Dampak</th>
                        <th width="110" class="py-2" style="font-size: 12px;">Sumber</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = $from ?? 1; ?>
                    <?php foreach ($data as $row): ?>
                        <tr class="ir-row table-row-click"
                            data-id="<?= $row['id_identifikasi'] ?>"
                            data-row='<?= json_encode($row) ?>'
                            style="cursor:pointer;">
                            <td class="text-center text-muted py-1.5"><?= $no++ ?></td>
                            <td class="py-1.5">
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary">
                                    <?= esc($row['kode_proses']) ?>
                                </span>
                            </td>
                            <td class="py-1.5">
                                <div class="text-truncate" style="max-width: 190px;" title="<?= esc($row['uraian_proses']) ?>">
                                    <?= esc($row['uraian_proses']) ?>
                                </div>
                            </td>
                            <td class="py-1.5">
                                <div class="text-truncate" style="max-width: 280px;" title="<?= esc($row['pernyataan_risiko']) ?>">
                                    <?= esc($row['pernyataan_risiko']) ?>
                                </div>
                                <?php if (!empty($row['penyebab_risiko'])): ?>
                                    <div class="text-muted small text-truncate" style="max-width: 280px;" title="Penyebab: <?= esc($row['penyebab_risiko']) ?>">
                                        <i class="ti ti-arrow-right me-1"></i><?= esc($row['penyebab_risiko']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <!-- KATEGORI -->
                            <td class="text-center py-1.5">
                                <?= !empty($row['nama_kategori'])
                                    ? esc($row['nama_kategori'])
                                    : '—' ?>
                            </td>
                            <!-- AREA DAMPAK -->
                            <td class="text-center  py-1.5">
                                <?= !empty($row['area_dampak_list'])
                                    ? esc(str_replace(', ', ', ', $row['area_dampak_list']))
                                    : '—' ?>
                            </td>
                            <td class="text-center  py-1.5">
                                <?= !empty($row['sumber_risiko'])
                                    ? esc($row['sumber_risiko'])
                                    : '—' ?>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary ir-btn-edit"
                                        title="Edit">
                                        <i class="ti ti-pencil"></i>
                                    </button>

                                    <button type="button"
                                        class="btn btn-sm btn-outline-danger ir-btn-delete"
                                        title="Hapus">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </div>
                            </td>

                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- ======== BOTTOM BAR (selalu muncul jika data ada) ======== -->
        <div class="pk-table-bottom">
            <div class="pk-table-info">
                <form method="get" class="d-flex align-items-center" id="irPerPageForm">
                    <!-- Bawa semua filter yang ada di URL -->
                    <?php
                    $getParams = $_GET;
                    unset($getParams['perPage'], $getParams['page']);
                    foreach ($getParams as $key => $value):
                        if (is_array($value)) {
                            foreach ($value as $v) {
                                echo '<input type="hidden" name="' . esc($key) . '[]" value="' . esc($v) . '">';
                            }
                        } else {
                            echo '<input type="hidden" name="' . esc($key) . '" value="' . esc($value) . '">';
                        }
                    endforeach;
                    ?>
                    <select name="perPage"
                        class="pk-perpage-select"
                        onchange="document.getElementById('irPerPageForm').submit();">
                        <?php foreach ([5, 10, 25, 50] as $size): ?>
                            <option value="<?= $size ?>" <?= ($perPage ?? 10) == $size ? 'selected' : '' ?>>
                                <?= $size ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <div class="pk-info-text">
                    Menampilkan <?= $from ?? 0 ?> – <?= $to ?? 0 ?> dari <?= $total ?? 0 ?> data
                </div>
            </div>

            <div class="pk-pagination-wrapper">
                <ul class="pagination mb-0">
                    <?php
                    $currentPage = $pager['currentPage'] ?? 1;
                    $totalPages  = $pager['totalPages'] ?? 1;
                    $queryString = $_GET;
                    unset($queryString['page']);
                    ?>
                    <!-- Prev -->
                    <?php if ($currentPage <= 1): ?>
                        <li class="page-item disabled"><span class="page-link">&laquo;</span></li>
                    <?php else:
                        $queryString['page'] = $currentPage - 1;
                    ?>
                        <li class="page-item"><a class="page-link" href="?<?= http_build_query($queryString) ?>">&laquo;</a></li>
                    <?php endif; ?>

                    <!-- Nomor halaman dengan elipsis -->
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || abs($i - $currentPage) <= 1): ?>
                            <?php if ($i == $currentPage): ?>
                                <li class="page-item active"><span class="page-link"><?= $i ?></span></li>
                            <?php else:
                                $queryString['page'] = $i;
                            ?>
                                <li class="page-item"><a class="page-link" href="?<?= http_build_query($queryString) ?>"><?= $i ?></a></li>
                            <?php endif; ?>
                        <?php elseif ($i == 2 || $i == $totalPages - 1): ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <!-- Next -->
                    <?php if ($currentPage >= $totalPages): ?>
                        <li class="page-item disabled"><span class="page-link">&raquo;</span></li>
                    <?php else:
                        $queryString['page'] = $currentPage + 1;
                    ?>
                        <li class="page-item"><a class="page-link" href="?<?= http_build_query($queryString) ?>">&raquo;</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // Fungsi AJAX untuk mengganti halaman tanpa reload (opsional, tetap pakai)
    function irGoToPage(page) {
        const url = new URL(window.location.href);
        url.searchParams.set('page', page);
        url.searchParams.set('perPage', <?= $perPage ?? 10 ?>);

        const wrapper = document.getElementById('irTableWrapper');
        const scrollY = window.scrollY;

        fetch(url.toString())
            .then(r => r.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newCard = doc.querySelector('.card');
                if (newCard && wrapper) {
                    wrapper.innerHTML = newCard.outerHTML;
                    window.history.pushState({}, '', url.toString());
                    window.scrollTo({
                        top: scrollY
                    });
                }
            });
    }
</script>