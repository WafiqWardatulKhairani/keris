/* KERIS - Dashboard Manajemen Risiko
 * Mengikuti struktur response DashboardController::data().
 */
(() => {
  "use strict";

  const $ = (id) => document.getElementById(id);
  const number = (value) => Number(value || 0);
  const safeText = (value) =>
    String(value ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#039;",
        })[c],
    );

  const FILTER_IDS = ["fTahun", "fTriwulan", "fTim", "fKategori"];

  const KETERJADIAN_ENDPOINT =
    typeof KETERJADIAN_URL !== "undefined"
      ? KETERJADIAN_URL
      : "/dashboard/keterjadian";

  const DATA_ENDPOINT =
    typeof DATA_URL !== "undefined" ? DATA_URL : "/dashboard/data";

  let chartPie = null;
  let chartKategori = null;
  let fetchTimer = null;
  let activeKeterjadianStatus = "T";
  let lastRequestId = 0;

  const keterjadianLabels = {
    T: "Risiko Terjadi",
    TT: "Risiko Tidak Terjadi",
    BT: "Risiko Belum Terjadi",
    RB: "Risiko Baru",
    BELUM: "Risiko Belum Diisi",
  };

  const heatmapColors = {
    biru: ["#bfdbfe", "#1e40af"],
    hijau: ["#bbf7d0", "#166534"],
    kuning: ["#fde68a", "#92400e"],
    oranye: ["#fed7aa", "#9a3412"],
    merah: ["#fca5a5", "#991b1b"],
  };

  function currentFilters() {
    const params = new URLSearchParams();

    FILTER_IDS.forEach((id, index) => {
      const el = $(id);

      if (el && el.value) {
        params.set(["tahun", "triwulan", "tim", "kategori"][index], el.value);
      }
    });

    return params;
  }

  function setText(id, value) {
    const el = $(id);
    if (el) el.textContent = value;
  }

  function setBar(id, percent) {
    const el = $(id);

    if (el) {
      el.style.setProperty(
        "--p",
        `${Math.max(0, Math.min(100, number(percent)))}%`,
      );
    }
  }

  function showLoading(show) {
    const overlay = $("loadingOverlay");

    if (overlay) {
      overlay.classList.toggle("active", Boolean(show));
    }
  }

  function updateDate() {
    const el = $("dashDate");

    if (el) {
      el.textContent = new Date().toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
      });
    }
  }

  function updateFilterBadge() {
    const labels = FILTER_IDS.map((id) => {
      const el = $(id);

      if (!el || !el.value) return "";

      if (el.selectedOptions && el.selectedOptions[0]) {
        return el.selectedOptions[0].text.trim();
      }

      return el.value;
    }).filter(Boolean);

    const indicator = $("filterIndicator");
    const badge = $("filterBadge");

    if (!indicator || !badge) return;

    badge.textContent = labels.join(" · ");
    indicator.style.display = labels.length ? "flex" : "none";
  }

  function initCharts() {
    if (typeof Chart === "undefined") {
      console.error("Chart.js belum dimuat.");
      return;
    }

    const pieCanvas = $("chartPie");

    if (pieCanvas) {
      chartPie = new Chart(pieCanvas, {
        type: "pie",
        data: {
          labels: [],
          datasets: [
            {
              data: [],
              backgroundColor: [],
              borderWidth: 2,
              borderColor: "#fff",
              hoverOffset: 8,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false,
            },
            tooltip: {
              callbacks: {
                label(ctx) {
                  const total = ctx.dataset.data.reduce(
                    (a, b) => a + number(b),
                    0,
                  );

                  const pct = total
                    ? Math.round((number(ctx.parsed) / total) * 100)
                    : 0;

                  return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                },
              },
            },
          },
        },
      });
    }

    const kategoriCanvas = $("chartKategori");

    if (kategoriCanvas) {
      chartKategori = new Chart(kategoriCanvas, {
        type: "bar",
        data: {
          labels: [],
          datasets: [
            {
              label: "Jumlah Risiko",
              data: [],
              backgroundColor: "#3b82f6",
              borderRadius: 5,
              borderSkipped: false,
            },
          ],
        },
        options: {
          indexAxis: "y",
          responsive: true,
          maintainAspectRatio: false,
          animation: false,
          plugins: {
            legend: {
              display: false,
            },
            tooltip: {
              callbacks: {
                label: (ctx) => ` ${ctx.parsed.x} risiko`,
              },
            },
          },
          scales: {
            x: {
              beginAtZero: true,
              ticks: {
                precision: 0,
              },
              grid: {
                color: "rgba(0,0,0,.04)",
              },
            },
            y: {
              grid: {
                display: false,
              },
              ticks: {
                font: {
                  size: 10,
                },
              },
            },
          },
        },
      });
    }
  }

  // ========================================
  // HEATMAP / PETA RISIKO
  // ========================================

  function updateRiskMatrix(grid) {
    for (let kemungkinan = 1; kemungkinan <= 5; kemungkinan++) {
      for (let dampak = 1; dampak <= 5; dampak++) {
        const el = $(`risk-count-${kemungkinan}-${dampak}`);

        if (!el) continue;

        const total = grid?.[dampak]?.[kemungkinan]?.total ?? 0;

        el.textContent = number(total) > 0 ? `(${total})` : "";
      }
    }
  }

  function renderHeatmap(grid) {
    const table = $("heatmapTable");
    if (!table) return;

    let html = "";

    for (let kemungkinan = 5; kemungkinan >= 1; kemungkinan--) {
      html += "<tr>";

      for (let dampak = 1; dampak <= 5; dampak++) {
        const cell = grid?.[kemungkinan]?.[dampak] || {};
        const warna = String(cell.warna || "").toLowerCase();
        const color = heatmapColors[warna] || ["#f1f5f9", "#334155"];

        html += `
          <td style="background:${color[0]};color:${color[1]}"
              title="Nilai risiko: ${safeText(cell.nilai_risiko || "-")}">
            <span class="hm-dot">${number(cell.total)}</span>
          </td>
        `;
      }

      html += "</tr>";
    }

    table.innerHTML = html;
  }

  // ========================================
  // PIE CHART LEGEND
  // ========================================

  function renderPieLegend(labels = [], values = [], colors = []) {
    const el = $("pieLegend");
    if (!el) return;

    if (!labels.length) {
      el.innerHTML = '<span class="empty-state">Tidak ada data</span>';
      return;
    }

    const total = values.reduce((sum, value) => sum + number(value), 0);

    el.innerHTML = labels
      .map((label, index) => {
        const value = number(values[index]);
        const percent = total ? Math.round((value / total) * 100) : 0;

        return `
        <div class="pie-legend-item">
          <i style="background:${safeText(colors[index] || "#cbd5e1")}"></i>
          <span>${safeText(label)}</span>
          <b>${value}</b>
          <em>${percent}%</em>
        </div>
      `;
      })
      .join("");
  }

  // ========================================
  // PROGRESS PENGISIAN PER TIM
  // ========================================

  function renderProgress(rows = []) {
    const tbody = $("progressBody");
    if (!tbody) return;

    if (!rows.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="empty-state">
            Tidak ada data progress.
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = rows
      .map((row) => {
        const f1 = number(row.f1);
        const f2 = number(row.f2);
        const f3 = number(row.f3);
        const f4 = number(row.f4);

        // Rata-rata capaian Form 2–4 dibanding Form 1.
        const kelengkapan =
          f1 > 0 ? Math.round(((f2 + f3 + f4) / (f1 * 3)) * 100) : 0;

        return `
        <tr>
          <td>
            <span class="sk-name">${safeText(row.nama_tim || "-")}</span>
          </td>

          <td>
            <span class="count-badge">${f1}</span>
          </td>

          <td>
            <span class="count-badge">${f2}</span>
          </td>

          <td>
            <span class="count-badge">${f3}</span>
          </td>

          <td>
            <span class="count-badge">${f4}</span>
          </td>

          <td>
            <div class="prog-bar-wrap">
              <div class="prog-bar">
                <div class="prog-fill" style="width:${kelengkapan}%"></div>
              </div>
              <span>${kelengkapan}%</span>
            </div>
          </td>
        </tr>
      `;
      })
      .join("");
  }

  // ========================================
  // KETERJADIAN RISIKO
  // ========================================

  async function fetchKeterjadian(params, openModal = false) {
    const tbody = $("keterjadianBody");

    if (!tbody) return null;

    const requestParams = new URLSearchParams(params);
    requestParams.set("status", activeKeterjadianStatus);

    try {
      const response = await fetch(
        `${KETERJADIAN_ENDPOINT}?${requestParams.toString()}`,
      );

      const result = await response.json();

      if (!response.ok || !result.status) {
        throw new Error(result.message || "Gagal mengambil data keterjadian.");
      }

      const counts = result.counts || {};

      setText("kTerjadi", number(counts.T));
      setText("kTidakTerjadi", number(counts.TT));
      setText("kBelumTerjadi", number(counts.BT));
      setText("kRisikoBaru", number(counts.RB));
      setText("kBelumDiisi", number(counts.BELUM));

      const title = $("keterjadianTitle");

      if (title) {
        title.textContent =
          keterjadianLabels[activeKeterjadianStatus] || "Detail Risiko";
      }

      const rows = result.data || [];

      if (!rows.length) {
        tbody.innerHTML = `
          <tr>
            <td colspan="5" class="text-center text-muted py-3">
              Tidak ada data risiko.
            </td>
          </tr>
        `;
      } else {
        tbody.innerHTML = rows
          .map(
            (row, index) => `
          <tr>
            <td>${index + 1}</td>
            <td>${safeText(row.pernyataan_risiko || "-")}</td>
            <td>${safeText(row.nama_tim || "-")}</td>
            <td>${safeText(row.nama_kegiatan || "-")}</td>
            <td>
              ${
                activeKeterjadianStatus === "T"
                  ? number(row.jumlah_keterjadian)
                  : "-"
              }
            </td>
          </tr>
        `,
          )
          .join("");
      }

      if (openModal) {
        const modalElement = $("modalKeterjadian");

        if (modalElement && typeof bootstrap !== "undefined") {
          bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }
      }

      return counts;
    } catch (error) {
      console.error("Keterjadian error:", error);

      tbody.innerHTML = `
        <tr>
          <td colspan="5" class="text-center text-danger py-3">
            Gagal memuat data keterjadian.
          </td>
        </tr>
      `;

      return null;
    }
  }

  // ========================================
  // KLIK KARTU KETERJADIAN
  // ========================================

  function initKeterjadianCards() {
    document.querySelectorAll(".keterjadian-card").forEach((card) => {
      card.addEventListener("click", () => {
        document.querySelectorAll(".keterjadian-card").forEach((item) => {
          item.classList.remove("active");
        });

        card.classList.add("active");

        activeKeterjadianStatus = card.dataset.status || "T";

        fetchKeterjadian(currentFilters(), true);
      });
    });

    const defaultCard = document.querySelector(
      `.keterjadian-card[data-status="${activeKeterjadianStatus}"]`,
    );

    if (defaultCard) {
      defaultCard.classList.add("active");
    }
  }

  // ========================================
  // FETCH DATA DASHBOARD
  // ========================================

  async function fetchData() {
    const requestId = ++lastRequestId;
    const params = currentFilters();

    updateFilterBadge();
    showLoading(true);

    try {
      const response = await fetch(`${DATA_ENDPOINT}?${params.toString()}`);

      if (!response.ok) {
        throw new Error("Gagal mengambil data dashboard.");
      }

      const data = await response.json();

      // Abaikan respons lama jika filter sudah berubah.
      if (requestId !== lastRequestId) return;

      if (data.error) {
        throw new Error(data.message || "Terjadi kesalahan pada server.");
      }

      // Ambil data keterjadian sesuai filter yang sama.
      const counts = await fetchKeterjadian(params);

      if (requestId !== lastRequestId) return;

      // ====================================
      // KPI
      // ====================================

      const kpi = data.kpi || {};

      setText("kTotalRisiko", number(kpi.totalRisiko));
      setText("kRisikoTerjadi", number(counts?.T));
      setText("kTotalRtp", number(kpi.totalRtp));

      setText(
        "kRealisasi",
        `${number(kpi.rtpSelesai)} (${number(kpi.realisasi)}%)`,
      );

      setBar("kBarRisiko", 100);

      setBar(
        "kBarRisikoTerjadi",
        number(kpi.totalRisiko) > 0
          ? (number(counts?.T) / number(kpi.totalRisiko)) * 100
          : 0,
      );

      setBar(
        "kBarRtp",
        number(kpi.totalRisiko) > 0
          ? (number(kpi.totalRtp) / number(kpi.totalRisiko)) * 100
          : 0,
      );

      setBar("kBarRealisasi", number(kpi.realisasi));

      // ====================================
      // HEATMAP
      // ====================================

      updateRiskMatrix(data.heatmap || {});

      // Jika heatmap dirender melalui JavaScript,
      // aktifkan pemanggilan berikut.
      // renderHeatmap(data.heatmap || {});

      // ====================================
      // PIE CHART LEVEL RISIKO
      // ====================================

      if (chartPie) {
        chartPie.data.labels = data.pieLabels || [];
        chartPie.data.datasets[0].data = data.pieValues || [];
        chartPie.data.datasets[0].backgroundColor = data.pieColors || [];

        chartPie.update();
      }

      renderPieLegend(
        data.pieLabels || [],
        data.pieValues || [],
        data.pieColors || [],
      );

      // ====================================
      // GRAFIK KATEGORI
      // ====================================

      if (chartKategori) {
        chartKategori.data.labels = data.kategoriLabels || [];
        chartKategori.data.datasets[0].data = data.kategoriValues || [];

        chartKategori.update();
      }

      // ====================================
      // STATUS RTP
      // ====================================

      const status = data.statusRtp || {};

      setText("sBelum", number(status.belum));
      setText("sProses", number(status.proses));
      setText("sSelesai", number(status.selesai));
      setText("sTerlambat", number(status.terlambat));

      // ====================================
      // PROGRESS PER TIM
      // ====================================

      renderProgress(data.progress || []);
    } catch (error) {
      console.error("Dashboard error:", error);

      const tbody = $("progressBody");

      if (tbody) {
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="text-center text-danger">
              Gagal memuat data dashboard.
            </td>
          </tr>
        `;
      }
    } finally {
      if (requestId === lastRequestId) {
        showLoading(false);
      }
    }
  }

  // ========================================
  // FILTER DASHBOARD
  // ========================================

  function initFilters() {
    FILTER_IDS.forEach((id) => {
      const el = $(id);

      if (el) {
        el.addEventListener("change", () => {
          fetchData();
        });
      }
    });

    const resetButton = $("btnReset");

    if (resetButton) {
      resetButton.addEventListener("click", () => {
        FILTER_IDS.forEach((id) => {
          const el = $(id);

          if (el) {
            el.value = "";
          }
        });

        fetchData();
      });
    }
  }

  // ========================================
  // INISIALISASI DASHBOARD
  // ========================================

  function initDashboard() {
    updateDate();
    initCharts();
    initKeterjadianCards();
    initFilters();

    fetchData();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDashboard);
  } else {
    initDashboard();
  }
})();
