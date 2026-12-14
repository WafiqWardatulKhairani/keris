<div class="card">
    <div class="card-head">
        <div>
            <span>Keterjadian Risiko</span>
            <br>
            <small>Distribusi status keterjadian risiko</small>
        </div>
        <a href="#" class="btn-link" style="font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 600;">Lihat Detail <i class="ti ti-arrow-right"></i></a>
    </div>

    <div class="card-body">
        <div class="keterjadian-grid">
            <button class="keterjadian-card bg-danger-soft" data-status="T">
                <span>Terjadi (T)</span>
                <strong id="kTerjadi">0</strong>
            </button>

            <button class="keterjadian-card bg-success-soft" data-status="TT">
                <span>Tidak Terjadi (TT)</span>
                <strong id="kTidakTerjadi">0</strong>
            </button>

            <button class="keterjadian-card" data-status="BT">
                <span>Belum Terjadi (BT)</span>
                <strong id="kBelumTerjadi">0</strong>
            </button>

            <button class="keterjadian-card bg-warning-soft" data-status="RB">
                <span>Risiko Baru</span>
                <strong id="kRisikoBaru">0</strong>
            </button>
        </div>

        <button class="keterjadian-belum" data-status="BELUM">
            <div class="kb-left">
                <i class="ti ti-alert-circle"></i>
                <div>
                    <span class="kb-title">Belum Diisi</span>
                    <div class="kb-desc">Risiko yang belum memiliki status keterjadian</div>
                </div>
            </div>
            <strong id="kBelumDiisi">0</strong>
        </button>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="modalKeterjadian" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold" id="keterjadianTitle">
                            Daftar Risiko
                        </h5>
                        <small class="text-muted">
                            Rincian keterjadian risiko berdasarkan filter dashboard.
                        </small>
                    </div>
                    <button type="button" class="btn-close"
                        data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Pernyataan Risiko</th>
                                    <th>Tim Kerja</th>
                                    <th>Kegiatan</th>
                                    <th>Jumlah</th>
                                </tr>
                            </thead>
                            <tbody id="keterjadianBody">
                                <tr>
                                    <td colspan="5" class="text-center">
                                        Memuat data...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>