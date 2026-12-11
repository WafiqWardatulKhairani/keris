/**
 * KERIS - Analisis SWOT dan PESTLE Tahunan
 *
 * Fitur:
 * - Memuat jumlah poin per kategori.
 * - Menampilkan detail kategori dalam modal.
 * - CRUD poin analisis tahunan.
 *
 * Endpoint mengikuti grup penetapan-konteks.
 */
(() => {
  "use strict";

  const root = document.getElementById("swotPestleSection");

  if (!root) return;

  const idTim = Number(root.dataset.idTim);
  let tahun = Number(root.dataset.tahun);
  const canManage = root.dataset.canManage === "1";

  const BASE = `${window.BASE_URL ?? window.location.origin}/penetapan-konteks/analisis-swot-pestle`;

  const categories = {
    SWOT: {
      S: "Strengths — Kekuatan",
      W: "Weaknesses — Kelemahan",
      O: "Opportunities — Peluang",
      T: "Threats — Ancaman",
    },
    PESTLE: {
      P: "Political — Politik",
      E: "Economic — Ekonomi",
      S: "Social — Sosial",
      T: "Technological — Teknologi",
      L: "Legal — Hukum",
      ENV: "Environmental — Lingkungan",
    },
  };

  let activeCategory = null;
  let modal = null;
  let currentEditable = false;

  function setLoading(isLoading, message = "Memuat data analisis...") {
    const loading = document.getElementById("swotPestleLoading");
    const loadingText = document.getElementById("swotPestleLoadingText");

    if (!loading) return;

    loading.hidden = !isLoading;

    if (loadingText) {
      loadingText.textContent = message;
    }
  }

  function requestHeaders() {
    const headers = {
      "X-Requested-With": "XMLHttpRequest",
    };

    // Mendukung CSRF CodeIgniter apabila diaktifkan.
    const csrfName = document.querySelector('meta[name="csrf-name"]')?.content;
    const csrfToken = document.querySelector(
      'meta[name="csrf-token"]',
    )?.content;

    if (csrfName && csrfToken) {
      headers[csrfName] = csrfToken;
    }

    return headers;
  }

  async function request(url, options = {}) {
    let response;

    try {
      response = await fetch(url, {
        ...options,
        headers: {
          ...requestHeaders(),
          ...(options.headers || {}),
        },
      });
    } catch (error) {
      throw new Error(
        "Tidak dapat terhubung ke server. Periksa koneksi atau coba kembali.",
      );
    }

    let result;

    try {
      result = await response.json();
    } catch {
      result = {};
    }

    if (!response.ok || result.status === "error") {
      // Pesan ramah untuk pengguna.
      const messages = {
        400: "Permintaan tidak valid. Periksa kembali data yang dipilih.",
        401: "Sesi login kamu sudah berakhir. Silakan login kembali.",
        403: "Kamu tidak memiliki akses untuk melihat data ini.",
        404: "Data atau alamat fitur tidak ditemukan.",
        422: "Data belum valid. Periksa kembali isian kamu.",
        423: "Data tidak dapat diproses saat ini.",
        429: "Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.",
        500: "Terjadi kendala pada server saat memuat analisis. Silakan coba lagi. Jika masih terjadi, hubungi administrator.",
        503: "Layanan sedang tidak tersedia. Silakan coba beberapa saat lagi.",
      };

      throw new Error(
        result.message ||
          messages[response.status] ||
          "Terjadi kendala saat memproses permintaan. Silakan coba kembali.",
      );
    }

    return result;
  }

  async function loadAvailableYears() {
    const select = document.getElementById("swotPestleTahun");

    if (!select) return;

    const query = new URLSearchParams({
      id_tim: idTim,
    });

    const result = await request(`${BASE}/riwayat?${query}`);

    const years = (result.tahun || [])
      .map(Number)
      .filter((year) => Number.isInteger(year) && year > 0)
      .sort((a, b) => b - a);

    select.innerHTML = "";

    if (!years.length) {
      select.innerHTML = '<option value="">Belum ada data tahun</option>';
      select.disabled = true;

      return;
    }

    years.forEach((year) => {
      const option = document.createElement("option");

      option.value = year;
      option.textContent = year;

      select.appendChild(option);
    });

    const selectedYear = Number(select.dataset.selectedYear);

    tahun = years.includes(selectedYear) ? selectedYear : years[0];

    select.value = String(tahun);
    select.disabled = false;

    // Aktifkan Select2 jika tersedia.
    if (window.jQuery?.fn?.select2) {
      const $select = $(select);

      if ($select.hasClass("select2-hidden-accessible")) {
        $select.select2("destroy");
      }

      $select.select2({
        width: "100%",
        placeholder: "Pilih tahun",
        minimumResultsForSearch: 0,
        dropdownParent: $(document.body),
      });
    }
  }

  function post(url, values) {
    const body = new URLSearchParams();

    Object.entries(values).forEach(([key, value]) => {
      body.append(key, value ?? "");
    });

    return request(url, {
      method: "POST",
      body,
      headers: {
        "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
      },
    });
  }

  function showMessage(message) {
    if (window.Swal) {
      return Swal.fire({
        text: message,
        icon: "info",
        confirmButtonText: "OK",
      });
    }

    alert(message);
    return Promise.resolve();
  }

  function showError(error) {
    console.error("[SWOT/PESTLE]", error);

    if (window.Swal) {
      Swal.fire({
        icon: "error",
        title: "Oops, ada kendala!",
        text:
          error.message || "Data belum berhasil dimuat. Silakan coba kembali.",
        confirmButtonText: "Mengerti",
      });
      return;
    }

    showMessage(
      error.message || "Data belum berhasil dimuat. Silakan coba kembali.",
    );
  }

  function ensureModal() {
    if (modal) return modal;

    const element = document.createElement("div");
    element.className = "modal fade";
    element.id = "swotPestleModal";
    element.tabIndex = -1;
    element.setAttribute("aria-hidden", "true");

    element.innerHTML = `
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="swotPestleModalTitle">
                                Analisis
                            </h5>
                            <small class="text-muted" id="swotPestleModalPeriod"></small>
                        </div>
                        <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <div id="swotPestleModalMessage"
                            class="alert alert-info">
                            Memuat data...
                        </div>

                        <div id="swotPestleItems"></div>

                        <div id="swotPestleEditor"
                            class="border rounded p-3 mt-3"
                            hidden>
                            <label for="swotPestleUraian"
                                class="form-label fw-semibold">
                                Uraian analisis
                            </label>

                            <textarea
                                id="swotPestleUraian"
                                class="form-control"
                                rows="3"
                                maxlength="10000"
                                placeholder="Tuliskan poin analisis..."></textarea>

                            <div class="d-flex justify-content-end gap-2 mt-3">
                                <button type="button"
                                    class="btn btn-light"
                                    id="swotPestleCancelEdit">
                                    Batal
                                </button>

                                <button type="button"
                                    class="btn btn-primary"
                                    id="swotPestleSave">
                                    Simpan
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                            Tutup
                        </button>

                        <button type="button"
                            class="btn btn-primary"
                            id="swotPestleAdd">
                            <i class="ti ti-plus"></i> Tambah Poin
                        </button>
                    </div>
                </div>
            </div>`;

    document.body.appendChild(element);

    if (!window.bootstrap?.Modal) {
      throw new Error("Bootstrap Modal belum tersedia pada halaman ini.");
    }

    modal = {
      element,
      instance: bootstrap.Modal.getOrCreateInstance(element),
      title: element.querySelector("#swotPestleModalTitle"),
      period: element.querySelector("#swotPestleModalPeriod"),
      message: element.querySelector("#swotPestleModalMessage"),
      items: element.querySelector("#swotPestleItems"),
      editor: element.querySelector("#swotPestleEditor"),
      textarea: element.querySelector("#swotPestleUraian"),
      add: element.querySelector("#swotPestleAdd"),
      save: element.querySelector("#swotPestleSave"),
      cancel: element.querySelector("#swotPestleCancelEdit"),
    };

    modal.add.addEventListener("click", () => openEditor(null));

    modal.cancel.addEventListener("click", () => closeEditor());

    modal.save.addEventListener("click", saveItem);

    return modal;
  }

  function closeEditor() {
    if (!modal) return;

    modal.editor.hidden = true;
    modal.textarea.value = "";
    modal.save.dataset.id = "";
  }

  function openEditor(item) {
    if (!canManage || !currentEditable) return;

    modal.editor.hidden = false;
    modal.textarea.value = item?.uraian ?? "";
    modal.save.dataset.id = item?.id_analisis ?? "";
    modal.textarea.focus();
  }

  function setMessage(message, type = "info") {
    modal.message.className = `alert alert-${type}`;
    modal.message.textContent = message;
    modal.message.hidden = !message;
  }

  async function loadCategoryCounts() {
    setLoading(true, `Menghitung poin analisis tahun ${tahun}...`);
    const tasks = [];

    Object.entries(categories).forEach(([jenis, items]) => {
      Object.keys(items).forEach((kategori) => {
        const countElement = document.getElementById(
          `count-${jenis}-${kategori}`,
        );

        if (!countElement) return;

        countElement.textContent = "Memuat...";

        const query = new URLSearchParams({
          id_tim: idTim,
          jenis,
          kategori,
          tahun,
        });

        tasks.push(
          request(`${BASE}/list?${query}`)
            .then((result) => {
              countElement.textContent = `${(result.data || []).length} poin analisis`;
            })
            .catch((error) => {
              console.error(
                `[SWOT/PESTLE] Gagal memuat ${jenis}-${kategori}:`,
                error,
              );

              countElement.textContent = "Gagal memuat";
            }),
        );
      });
    });
    try {
      await Promise.all(tasks);
    } finally {
      setLoading(false);
    }
  }

  async function openCategory(jenis, kategori) {
    activeCategory = { jenis, kategori };

    const ui = ensureModal();

    ui.title.textContent = `${kategori} — ${categories[jenis][kategori]}`;
    ui.period.textContent = `Tahun ${tahun}`;

    ui.items.innerHTML = "";
    ui.editor.hidden = true;
    ui.add.hidden = !canManage;
    ui.add.disabled = true;
    ui.save.disabled = true;

    setMessage("Memuat data...");
    ui.instance.show();

    try {
      const query = new URLSearchParams({
        id_tim: idTim,
        jenis,
        kategori,
        tahun,
      });

      const result = await request(`${BASE}/list?${query}`);

      currentEditable = Boolean(result.editable);

      ui.add.hidden = !canManage || !currentEditable;
      ui.add.disabled = !canManage || !currentEditable;
      ui.save.disabled = !canManage || !currentEditable;

      if (!currentEditable) {
        setMessage(
          "Kamu tidak memiliki akses untuk mengubah analisis ini.",
          "warning",
        );
      } else if (!result.data?.length) {
        setMessage("Belum ada poin analisis pada kategori ini.");
      } else {
        setMessage("");
      }

      renderItems(result.data || []);
    } catch (error) {
      currentEditable = false;
      setMessage(error.message, "danger");
    }
  }

  function renderItems(items) {
    modal.items.innerHTML = "";

    if (!items.length) return;

    items.forEach((item, index) => {
      const card = document.createElement("div");
      card.className = "border rounded p-3 mb-2";

      const row = document.createElement("div");
      row.className = "d-flex justify-content-between align-items-start gap-3";

      const content = document.createElement("div");
      content.className = "flex-grow-1";

      const number = document.createElement("div");
      number.className = "text-muted small mb-1";
      number.textContent = `Poin ${index + 1}`;

      const description = document.createElement("div");
      description.style.whiteSpace = "pre-wrap";
      description.textContent = item.uraian;

      content.append(number, description);
      row.appendChild(content);

      if (canManage && currentEditable) {
        const actions = document.createElement("div");
        actions.className = "d-flex gap-1 flex-shrink-0";

        const edit = document.createElement("button");
        edit.type = "button";
        edit.className = "btn btn-sm btn-outline-primary";
        edit.textContent = "Edit";
        edit.addEventListener("click", () => openEditor(item));

        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "btn btn-sm btn-outline-danger";
        remove.textContent = "Hapus";
        remove.addEventListener("click", () => deleteItem(item));

        actions.append(edit, remove);
        row.appendChild(actions);
      }

      card.appendChild(row);
      modal.items.appendChild(card);
    });
  }

  async function saveItem() {
    if (!activeCategory || !canManage || !currentEditable) return;

    const uraian = modal.textarea.value.trim();

    if (!uraian) {
      await showMessage("Uraian analisis wajib diisi.");
      return;
    }

    const id = modal.save.dataset.id;
    const values = {
      id_tim: idTim,
      jenis_analisis: activeCategory.jenis,
      kategori: activeCategory.kategori,
      tahun,
      uraian,
    };

    modal.save.disabled = true;

    try {
      if (id) {
        await post(`${BASE}/update/${encodeURIComponent(id)}`, values);
      } else {
        await post(`${BASE}/store`, values);
      }

      closeEditor();

      await openCategory(activeCategory.jenis, activeCategory.kategori);

      await loadCategoryCounts();
    } catch (error) {
      showError(error);
    } finally {
      modal.save.disabled = false;
    }
  }

  async function deleteItem(item) {
    if (!canManage || !currentEditable) return;

    let confirmed = false;

    if (window.Swal) {
      const result = await Swal.fire({
        title: "Hapus poin analisis?",
        text: "Data yang dihapus tidak dapat dikembalikan.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Ya, hapus",
        cancelButtonText: "Batal",
      });

      confirmed = result.isConfirmed;
    } else {
      confirmed = confirm("Yakin ingin menghapus poin analisis ini?");
    }

    if (!confirmed) return;

    try {
      await post(`${BASE}/delete/${encodeURIComponent(item.id_analisis)}`, {
        id_tim: idTim,
        tahun,
      });

      await openCategory(activeCategory.jenis, activeCategory.kategori);

      await loadCategoryCounts();
    } catch (error) {
      showError(error);
    }
  }

  document.querySelectorAll(".swot-pestle-category").forEach((button) => {
    button.addEventListener("click", () => {
      openCategory(button.dataset.jenis, button.dataset.kategori).catch(
        showError,
      );
    });
  });

  const selectTahun = document.getElementById("swotPestleTahun");

  async function handleYearChange() {
    const tahunDipilih = Number(selectTahun.value);

    if (!tahunDipilih || tahunDipilih === tahun) return;

    tahun = tahunDipilih;
    root.dataset.tahun = String(tahun);

    selectTahun.disabled = true;

    try {
      await loadCategoryCounts();
    } finally {
      selectTahun.disabled = false;
    }
  }

  selectTahun?.addEventListener("change", handleYearChange);

  if (window.jQuery && selectTahun) {
    $(selectTahun).on("select2:select", handleYearChange);
  }

  // Muat daftar tahun dan jumlah poin saat halaman pertama kali dibuka.
  loadAvailableYears()
    .then(() => loadCategoryCounts())
    .catch(showError);
})();
