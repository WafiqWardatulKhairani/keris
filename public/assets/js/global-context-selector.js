/* GLOBAL CONTEXT CONFIG */
const GC_URL = window.GC_CONFIG?.url || {};

let gcCsrfToken = window.GC_CONFIG?.csrf?.token || "";
const gcCsrfName = window.GC_CONFIG?.csrf?.name || "";

const GC_DEFAULT = window.GC_CONFIG?.default || {};
const GC_USER = window.GC_CONFIG?.user || {};

let gcInitialized = false;

function initGlobalContextSelect2() {
  $("#ctx_tim").select2({
    width: "210px",
    minimumResultsForSearch: 0,
    dropdownParent: $(document.body),
    sorter: function (data) {
      return data.sort((a, b) =>
        a.text.localeCompare(b.text, "id", {
          sensitivity: "base",
        }),
      );
    },
  });
}

let gcPrevious = {
  tahun: "",
  idTim: "",
  idKegiatan: "",
};

document.addEventListener("DOMContentLoaded", () => {
  initGlobalContext();
});

/* CEK APAKAH SEDANG BERADA DI ALUR MANAJEMEN RISIKO */
function isWorkflowPage() {
  const path = window.location.pathname;

  const workflowPages = [
    "penetapan-konteks",
    "identifikasi-risiko",
    "analisis-risiko",
    "evaluasi-risiko",
    "rencana-penanganan",
    "pemantauan-risiko",
    "pelaporan-risiko",
  ];

  return workflowPages.some((page) => path.includes("/" + page));
}

/* KONFIRMASI PERUBAHAN FILTER */

function confirmContextChange() {
  if (!isWorkflowPage()) {
    return Promise.resolve(true);
  }

  return new Promise((resolve) => {
    // Hindari modal muncul dua kali
    if (document.getElementById("gc-confirm-modal")) {
      resolve(false);
      return;
    }

    const modal = document.createElement("div");
    modal.id = "gc-confirm-modal";

    modal.innerHTML = `
      <div class="gc-confirm-backdrop">
        <div class="gc-confirm-dialog" role="dialog"
             aria-modal="true"
             aria-labelledby="gc-confirm-title">

          <div class="gc-confirm-header">
            <div class="gc-confirm-icon">
              <i class="ti ti-alert-triangle"></i>
            </div>

            <button type="button"
                    class="gc-confirm-close"
                    aria-label="Tutup">
              <i class="ti ti-x"></i>
            </button>
          </div>

          <div class="gc-confirm-body">
            <h5 id="gc-confirm-title">
              Konfirmasi Perubahan Filter
            </h5>

            <p>
              Kamu sedang berada dalam alur
              <strong>Manajemen Risiko</strong>.
            </p>

            <p>
              Jika filter Tahun, Tim Kerja, atau Kegiatan diubah,
              kamu akan diarahkan kembali ke halaman
              <strong>Penetapan Konteks</strong>.
            </p>

            <div class="gc-confirm-info">
              <i class="ti ti-info-circle"></i>
              <span>
                Data yang sudah tersimpan tidak akan dihapus.
              </span>
            </div>
          </div>

          <div class="gc-confirm-footer">
            <button type="button" class="gc-btn-cancel">
              Batal
            </button>

            <button type="button" class="gc-btn-confirm">
              Ya, Ganti Filter
              <i class="ti ti-arrow-right"></i>
            </button>
          </div>

        </div>
      </div>
    `;

    const style = document.createElement("style");
    style.id = "gc-confirm-style";

    style.textContent = `
      #gc-confirm-modal {
        position: fixed;
        inset: 0;
        z-index: 99999;
      }

      .gc-confirm-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, .55);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        animation: gcFadeIn .2s ease;
      }

      .gc-confirm-dialog {
        width: 100%;
        max-width: 460px;
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .2);
        overflow: hidden;
        animation: gcSlideIn .25s ease;
      }

      .gc-confirm-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 24px 26px 10px;
      }

      .gc-confirm-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: #fff4df;
        color: #d18a19;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 25px;
      }

      .gc-confirm-close {
        border: 0;
        background: transparent;
        color: #94a3b8;
        font-size: 20px;
        cursor: pointer;
      }

      .gc-confirm-close:hover {
        color: #334155;
      }

      .gc-confirm-body {
        padding: 12px 26px 22px;
      }

      .gc-confirm-body h5 {
        color: #1e293b;
        font-size: 19px;
        font-weight: 700;
        margin: 0 0 16px;
      }

      .gc-confirm-body p {
        color: #64748b;
        font-size: 14px;
        line-height: 1.7;
        margin-bottom: 10px;
      }

      .gc-confirm-body strong {
        color: #334155;
        font-weight: 600;
      }

      .gc-confirm-info {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #f1f7fd;
        color: #476783;
        border-radius: 10px;
        padding: 12px 14px;
        font-size: 13px;
        line-height: 1.5;
        margin-top: 18px;
      }

      .gc-confirm-info i {
        font-size: 17px;
        flex-shrink: 0;
      }

      .gc-confirm-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 16px 26px 22px;
        border-top: 1px solid #f1f5f9;
      }

      .gc-confirm-footer button {
        border-radius: 9px;
        padding: 10px 16px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
      }

      .gc-btn-cancel {
        background: #fff;
        color: #64748b;
        border: 1px solid #dbe2ea;
      }

      .gc-btn-cancel:hover {
        background: #f8fafc;
      }

      .gc-btn-confirm {
        background: #2563a6;
        color: #fff;
        border: 1px solid #2563a6;
      }

      .gc-btn-confirm:hover {
        background: #1d4f86;
      }

      @keyframes gcFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
      }

      @keyframes gcSlideIn {
        from {
          opacity: 0;
          transform: translateY(12px) scale(.98);
        }
        to {
          opacity: 1;
          transform: translateY(0) scale(1);
        }
      }

      @media (max-width: 480px) {
        .gc-confirm-dialog {
          max-width: 100%;
        }

        .gc-confirm-footer {
          flex-direction: column-reverse;
        }

        .gc-confirm-footer button {
          width: 100%;
        }
      }
    `;

    document.head.appendChild(style);
    document.body.appendChild(modal);

    const closeModal = (result) => {
      modal.remove();
      resolve(result);
    };

    modal
      .querySelector(".gc-btn-cancel")
      .addEventListener("click", () => closeModal(false));

    modal
      .querySelector(".gc-confirm-close")
      .addEventListener("click", () => closeModal(false));

    modal
      .querySelector(".gc-btn-confirm")
      .addEventListener("click", () => closeModal(true));

    modal
      .querySelector(".gc-confirm-backdrop")
      .addEventListener("click", (event) => {
        if (event.target === event.currentTarget) {
          closeModal(false);
        }
      });

    document.addEventListener("keydown", function escHandler(event) {
      if (event.key === "Escape") {
        document.removeEventListener("keydown", escHandler);
        closeModal(false);
      }
    });
  });
}

async function initGlobalContext() {
  initGlobalContextSelect2();
  bindEvents();

  const selectedTim = document.getElementById("ctx_tim").value;

  if (selectedTim) {
    await loadKegiatan(selectedTim, GC_DEFAULT.id_kegiatan);
  }

  // Simpan pilihan awal ke session jika konteks global belum lengkap
  const tahun = document.getElementById("ctx_tahun").value;
  const idTim = document.getElementById("ctx_tim").value;
  const idKegiatan = document.getElementById("ctx_kegiatan").value;

  const contextChanged =
    String(tahun) !== String(GC_DEFAULT.tahun) ||
    String(idTim) !== String(GC_DEFAULT.id_tim) ||
    String(idKegiatan) !== String(GC_DEFAULT.id_kegiatan);

  gcInitialized = true;

  if (!GC_DEFAULT.has_context || contextChanged) {
    await saveGlobalContext();
    return;
  }

  savePreviousContext();
}

/* SIMPAN PILIHAN FILTER SEBELUMNYA */
function savePreviousContext() {
  gcPrevious = {
    tahun: document.getElementById("ctx_tahun").value,
    idTim: document.getElementById("ctx_tim").value,
    idKegiatan: document.getElementById("ctx_kegiatan").value,
  };
}

/* KEMBALIKAN PILIHAN FILTER SEBELUMNYA */
async function restorePreviousContext() {
  document.getElementById("ctx_tahun").value = gcPrevious.tahun;
  document.getElementById("ctx_tim").value = gcPrevious.idTim;

  await loadKegiatan(gcPrevious.idTim, gcPrevious.idKegiatan);

  document.getElementById("ctx_kegiatan").value = gcPrevious.idKegiatan;

  applySelectedAlias();
}

function bindEvents() {
  const tahun = document.getElementById("ctx_tahun");
  const tim = document.getElementById("ctx_tim");
  const kegiatan = document.getElementById("ctx_kegiatan");

  tahun.addEventListener("change", async function () {
    if (!(await confirmContextChange())) {
      this.value = gcPrevious.tahun;
      return;
    }

    await saveGlobalContext(true);
  });

  $("#ctx_tim").on("change", async function () {
    const selectedTim = this.value;

    if (!(await confirmContextChange())) {
      $("#ctx_tim").val(gcPrevious.idTim).trigger("change.select2");
      return;
    }

    await loadKegiatan(selectedTim);

    document.getElementById("ctx_kegiatan").value = "";

    await saveGlobalContext(true);
  });

  kegiatan.addEventListener("change", async function () {
    if (!(await confirmContextChange())) {
      this.value = gcPrevious.idKegiatan;
      applySelectedAlias();
      return;
    }

    applySelectedAlias();

    await saveGlobalContext(true);
  });
}

/* SIMPAN GLOBAL CONTEXT */
async function saveGlobalContext(restartWorkflow = false) {
  if (!gcInitialized) return;

  const tahun = document.getElementById("ctx_tahun").value;
  const idTim = document.getElementById("ctx_tim").value;
  const idKegiatan = document.getElementById("ctx_kegiatan").value;

  const formData = new FormData();

  formData.append("tahun", tahun);
  formData.append("id_tim", idTim);
  formData.append("id_kegiatan", idKegiatan);
  formData.append(gcCsrfName, gcCsrfToken);

  try {
    const response = await fetch(GC_URL.set, {
      method: "POST",
      body: formData,
    });

    if (!response.ok) {
      throw new Error("Gagal menyimpan global context.");
    }

    if (restartWorkflow && isWorkflowPage()) {
      window.location.href = GC_URL.konteks;
      return;
    }

    window.location.reload();
  } catch (err) {
    console.error("Gagal menyimpan global context:", err);
    alert("Gagal menyimpan filter. Silakan coba kembali.");
    await restorePreviousContext();
  }
}

/* LOAD KEGIATAN BERDASARKAN TIM */
async function loadKegiatan(idTim, selectedKegiatan = "") {
  const kegiatanSelect = document.getElementById("ctx_kegiatan");

  kegiatanSelect.innerHTML = '<option value="">Semua Kegiatan</option>';

  if (!idTim) return;

  try {
    const response = await fetch(`${GC_URL.kegiatan}?id_tim=${idTim}`);

    if (!response.ok) {
      throw new Error("Gagal mengambil daftar kegiatan.");
    }

    const data = await response.json();

    data.forEach((item) => {
      const option = document.createElement("option");

      option.value = item.id_kegiatan;

      const nama = item.nama_kegiatan || "";
      const match = nama.match(/\(([^)]+)\)/);

      option.textContent = nama;
      option.dataset.alias = match ? match[1] : nama;

      if (String(selectedKegiatan) === String(item.id_kegiatan)) {
        option.selected = true;
      }

      kegiatanSelect.appendChild(option);
    });

    applySelectedAlias();
  } catch (err) {
    console.error("Gagal load kegiatan:", err);
  }
}

/* TAMPILKAN ALIAS KEGIATAN */
function applySelectedAlias() {
  const select = document.getElementById("ctx_kegiatan");

  if (!select) return;

  const selectedOption = select.options[select.selectedIndex];

  if (!selectedOption) return;

  Array.from(select.options).forEach((opt) => {
    if (opt.dataset.fulltext) {
      opt.textContent = opt.dataset.fulltext;
    }
  });

  if (!selectedOption.dataset.fulltext) {
    selectedOption.dataset.fulltext = selectedOption.textContent;
  }

  if (selectedOption.dataset.alias) {
    selectedOption.textContent = selectedOption.dataset.alias;
  }
}

/* RESET GLOBAL CONTEXT */
async function resetGlobalContext() {
  if (!(await confirmContextChange())) return;

  const formData = new FormData();

  formData.append(gcCsrfName, gcCsrfToken);

  try {
    const response = await fetch(GC_URL.reset, {
      method: "POST",
      body: formData,
    });

    if (!response.ok) {
      throw new Error("Gagal reset global context.");
    }

    if (isWorkflowPage()) {
      window.location.href = GC_URL.konteks;
      return;
    }

    window.location.reload();
  } catch (err) {
    console.error("Gagal reset global context:", err);
    alert("Gagal mereset filter. Silakan coba kembali.");
  }
}
