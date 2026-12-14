<!-- ========================================== -->
<!-- POPUP DETAIL RISIKO (Hanya Popup, Tanpa Grid) -->
<!-- ========================================== -->
<div class="risk-popup-overlay" id="riskPopupOverlay">
    <div class="risk-popup">
        <div class="risk-popup-header">
            <div>
                <h3>Detail Risiko</h3>
                <p id="riskPopupInfo">Kemungkinan - × Dampak -</p>
            </div>
            <button type="button" class="risk-popup-close" id="riskPopupClose" aria-label="Tutup">&times;</button>
        </div>
        <div class="risk-popup-summary">
            <span>Nilai Risiko: <strong id="riskPopupScore">-</strong></span>
            <span class="risk-popup-dot">•</span>
            <span><strong id="riskPopupTotal">0</strong> Risiko</span>
        </div>
        <div class="risk-popup-table-wrap">
            <table class="risk-popup-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Pernyataan Risiko</th>
                        <th>Tim Kerja</th>
                        <th>Proses Bisnis</th>
                        <th>Kegiatan</th>
                    </tr>
                </thead>
                <tbody id="riskPopupTableBody">
                    <tr>
                        <td colspan="5" class="risk-popup-empty">Data risiko akan ditampilkan di sini.</td>
                    </tr>
                </tbody>
            </table>
            <div id="paginationControls" class="pagination-wrapper"></div>
        </div>
    </div>
</div>

<!-- SCRIPT JAVASCRIPT TETAP SAMA -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const overlay = document.getElementById('riskPopupOverlay');
        const closeButton = document.getElementById('riskPopupClose');
        const tableBody = document.getElementById('riskPopupTableBody');
        const cells = document.querySelectorAll('.risk-cell-clickable');

        let allRiskData = [];
        let currentPage = 1;
        const rowsPerPage = 10;

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = String(value ?? '');
            return div.innerHTML;
        }

        function truncateText(value, maxLength = 25) {
            const text = String(value ?? '').trim();
            if (text.length <= maxLength) return text;
            let truncated = text.substring(0, maxLength);
            const lastSpace = truncated.lastIndexOf(' ');
            if (lastSpace > 0) truncated = truncated.substring(0, lastSpace);
            return truncated.trim() + '...';
        }

        function renderTable() {
            if (allRiskData.length === 0) {
                tableBody.innerHTML = `<tr><td colspan="5" class="risk-popup-empty">Tidak ada risiko pada posisi ini.</td></tr>`;
                document.getElementById('paginationControls').innerHTML = '';
                return;
            }

            const startIndex = (currentPage - 1) * rowsPerPage;
            const endIndex = startIndex + rowsPerPage;
            const paginatedData = allRiskData.slice(startIndex, endIndex);

            tableBody.innerHTML = paginatedData.map((risk, index) => {
                const actualIndex = startIndex + index + 1;
                return `
                <tr>
                    <td style="text-align:center;">${actualIndex}</td>
                    <td class="risk-statement">
                        <span class="risk-statement-text" title="${escapeHtml(risk.pernyataan_risiko ?? '-')}">
                            ${escapeHtml(truncateText(risk.pernyataan_risiko ?? '-', 70))}
                        </span>
                    </td>
                    <td>${escapeHtml(risk.nama_tim ?? '-')}</td>
                    <td>${escapeHtml(risk.uraian_proses ?? '-')}</td>
                    <td>${escapeHtml(risk.nama_kegiatan ?? '-')}</td>
                </tr>
            `;
            }).join('');

            renderPaginationControls();
        }

        function renderPaginationControls() {
            const totalPages = Math.ceil(allRiskData.length / rowsPerPage);
            const paginationContainer = document.getElementById('paginationControls');
            let html = '';
            html += `<button class="page-btn" ${currentPage === 1 ? 'disabled' : ''} onclick="changePage(${currentPage - 1})">&laquo; Prev</button>`;
            html += `<span class="page-info">Halaman ${currentPage} dari ${totalPages}</span>`;
            html += `<button class="page-btn" ${currentPage === totalPages ? 'disabled' : ''} onclick="changePage(${currentPage + 1})">Next &raquo;</button>`;
            paginationContainer.innerHTML = html;
        }

        window.changePage = function(page) {
            const totalPages = Math.ceil(allRiskData.length / rowsPerPage);
            if (page < 1 || page > totalPages) return;
            currentPage = page;
            renderTable();
        };

        async function loadRiskDetail(kemungkinan, dampak) {
            tableBody.innerHTML = `<tr><td colspan="5" class="risk-popup-empty">Memuat data risiko...</td></tr>`;
            document.getElementById('paginationControls').innerHTML = '';

            try {
                const tahun = document.getElementById('fTahun')?.value || '';
                const triwulan = document.getElementById('fTriwulan')?.value || '';
                const tim = document.getElementById('fTim')?.value || '';
                const kategori = document.getElementById('fKategori')?.value || '';

                const params = new URLSearchParams();
                params.set('kemungkinan', kemungkinan);
                params.set('dampak', dampak);
                if (tahun) params.set('tahun', tahun);
                if (triwulan) params.set('triwulan', triwulan);
                if (tim) params.set('tim', tim);
                if (kategori) params.set('kategori', kategori);

                const url = `<?= base_url('dashboard/risk-detail') ?>?${params.toString()}`;
                const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });

                if (!response.ok) throw new Error(`HTTP Error ${response.status}`);
                const result = await response.json();

                if (!result.status || !Array.isArray(result.data)) throw new Error('Format response tidak sesuai.');

                document.getElementById('riskPopupTotal').textContent = result.total;
                allRiskData = result.data;
                currentPage = 1;
                renderTable();

            } catch (error) {
                console.error('Gagal mengambil detail risiko:', error);
                tableBody.innerHTML = `<tr><td colspan="5" class="risk-popup-empty">Gagal memuat data risiko.</td></tr>`;
            }
        }

        cells.forEach(function(cell) {
            cell.addEventListener('click', function() {
                const kemungkinan = this.dataset.kemungkinan;
                const kemungkinanLabel = this.dataset.kemungkinanLabel;
                const dampak = this.dataset.dampak;
                const dampakLabel = this.dataset.dampakLabel;
                const nilai = this.dataset.nilai;
                const countElement = this.querySelector('.risk-count');
                const total = parseInt(countElement?.textContent.replace(/[()]/g, '').trim()) || 0;

                document.getElementById('riskPopupInfo').textContent = `${kemungkinanLabel} (${kemungkinan}) × ${dampakLabel} (${dampak})`;
                document.getElementById('riskPopupScore').textContent = nilai;
                document.getElementById('riskPopupTotal').textContent = total;

                overlay.classList.add('show');
                document.body.classList.add('risk-popup-open');
                loadRiskDetail(kemungkinan, dampak);
            });
        });

        function closeRiskPopup() {
            overlay.classList.remove('show');
            document.body.classList.remove('risk-popup-open');
        }

        closeButton.addEventListener('click', closeRiskPopup);
        overlay.addEventListener('click', function(event) { if (event.target === overlay) closeRiskPopup(); });
        document.addEventListener('keydown', function(event) { if (event.key === 'Escape') closeRiskPopup(); });
    });
</script>