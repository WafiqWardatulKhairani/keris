const USER = window.APP_USER || {};
let IR_URL = {};
let irBankCache = [];
let irSuggestIndex = -1;

function irGetUserTeamIds(user) {
  const teams = Array.isArray(user.tim) ? user.tim : [];

  const ids = teams.map((team) => {
    return typeof team === "object" ? (team.id_tim ?? team.id) : team;
  });

  // Fallback untuk tim utama
  if (user.id_tim != null) {
    ids.push(user.id_tim);
  }

  return [
    ...new Set(
      ids
        .filter((id) => id !== null && id !== undefined && id !== "")
        .map(String),
    ),
  ];
}

/* OTOMATISASI KATEGORI RISIKO */
function irUpdateKategoriInfo() {
  const select = document.getElementById("irKategori");
  const hiddenSumber = document.getElementById("irSumberRisikoValue");
  const penjelasanBox = document.getElementById("irPenjelasanKategori");
  const penjelasanList = document.getElementById("irPenjelasanList");

  if (!select || !hiddenSumber) return;

  const option = select.options[select.selectedIndex];

  const sumber = option?.dataset.sumber || "";
  const penjelasan = option?.dataset.penjelasan || "";

  // Isi sumber risiko otomatis
  hiddenSumber.value = sumber;

  // Tampilkan radio sesuai sumber risiko
  document.querySelectorAll(".ir-sumber-radio").forEach((radio) => {
    radio.checked = radio.value === sumber;
  });

  // Tampilkan penjelasan sebagai poin
  if (penjelasanList) {
    penjelasanList.innerHTML = "";

    const poin = penjelasan
      .split(/\r?\n/)
      .map((item) => item.trim())
      .filter((item) => item !== "")
      .map((item) => item.replace(/^-\s*/, ""));

    poin.forEach((item) => {
      const li = document.createElement("li");
      li.textContent = item;
      li.className = "mb-1";
      penjelasanList.appendChild(li);
    });
  }

  if (penjelasanBox) {
    penjelasanBox.style.display = penjelasan ? "block" : "none";
  }
}

/* OTOMATISASI KETERANGAN AREA DAMPAK */
function irUpdateAreaDampakInfo() {
  const select = document.getElementById("irAreaDampak");
  const box = document.getElementById("irCakupanAreaBox");
  const text = document.getElementById("irCakupanAreaText");

  if (!select || !box || !text) return;

  const option = select.options[select.selectedIndex];
  const cakupan = option?.dataset.cakupan || "";

  text.innerHTML = "";

  if (cakupan.trim() !== "") {
    const li = document.createElement("li");
    li.textContent = cakupan;
    li.className = "mb-1";

    text.appendChild(li);
    box.style.display = "block";
  } else {
    box.style.display = "none";
  }
}

document.addEventListener("DOMContentLoaded", function () {
  IR_URL = {
    store: baseUrl + "identifikasi-risiko/store",
    update: (id) => baseUrl + `identifikasi-risiko/update/${id}`,
    delete: (id) => baseUrl + `identifikasi-risiko/delete/${id}`,
    detail: (id) => baseUrl + `identifikasi-risiko/detail/${id}`,
    detailArea: (id) => baseUrl + `identifikasi-risiko/detail-area/${id}`,
    bankRisiko: baseUrl + "identifikasi-risiko/bank-risiko",
    ajaxTable: baseUrl + "identifikasi-risiko/table",
  };

  irLoadBankRisiko();
  irBindRowClick();
  irInitAutocomplete();

  // Otomatisasi kategori dan sumber risiko
  document
    .getElementById("irKategori")
    ?.addEventListener("change", irUpdateKategoriInfo);

  irUpdateKategoriInfo();

  // Otomatisasi keterangan area dampak
  document
    .getElementById("irAreaDampak")
    ?.addEventListener("change", irUpdateAreaDampakInfo);

  irUpdateAreaDampakInfo();

  document.addEventListener("click", function (e) {
    if (!e.target.closest("#irBtnAdd")) return;

    const user = window.APP_USER || {};
    const konteks = window.APP_KONTEKS || null;

    // 🔍 DEBUG TARUH DI SINI
    console.log("USER:", user);
    console.log("KONTEKS:", konteks);

    const isOperator = user.role === "operator";

    if (!konteks || !konteks.id_konteks) {
      PkAlert.notAllowed({
        text: "Untuk menambah risiko, silakan pilih konteks terlebih dahulu melalui filter (Tim, Pengelola, Kegiatan, dan Tahun).",
      });
      return;
    }

    const userTeamIds = irGetUserTeamIds(user);

    const bolehAksesTim = userTeamIds.includes(String(konteks.id_tim));

    if (isOperator && !bolehAksesTim) {
      PkAlert.notAllowed({
        text: "Tidak dapat menambahkan risiko milik tim lain.",
      });
      return;
    }

    irResetForm();
    bootstrap.Modal.getOrCreateInstance(
      document.getElementById("irModalForm"),
    ).show();
  });

  document
    .getElementById("irModalForm")
    ?.addEventListener("hidden.bs.modal", irResetForm);

  document
    .getElementById("irModalDetail")
    ?.addEventListener("shown.bs.modal", function () {
      const body = this.querySelector(".modal-body");
      if (body) body.scrollTop = 0;
    });
  enableAutoNumbering("irPenyebab");
  enableAutoNumbering("irDampak");
});

/* LOAD BANK RISIKO */
function irLoadBankRisiko() {
  PkAjax.get({
    url: IR_URL.bankRisiko,
    onSuccess(data) {
      irBankCache = data;
    },
  });
}

/* AUTOCOMPLETE */
function irInitAutocomplete() {
  const textarea = document.getElementById("irPernyataan");
  const dropdown = document.getElementById("irBankSuggest");
  if (!textarea || !dropdown) return;

  textarea.addEventListener("input", function () {
    const q = this.value.trim();
    irSuggestIndex = -1;
    q.length >= 2 ? irShowSuggest(q) : irHideSuggest();
  });

  textarea.addEventListener("keydown", function (e) {
    const items = dropdown.querySelectorAll(".ir-suggest-item");
    if (!items.length || dropdown.style.display === "none") return;

    if (e.key === "ArrowDown") {
      e.preventDefault();
      irSuggestIndex = Math.min(irSuggestIndex + 1, items.length - 1);
      irHighlight(items);
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      irSuggestIndex = Math.max(irSuggestIndex - 1, 0);
      irHighlight(items);
    } else if (e.key === "Enter" && irSuggestIndex >= 0) {
      e.preventDefault();
      irPickSuggest(items[irSuggestIndex].dataset.value, textarea);
    } else if (e.key === "Escape") {
      irHideSuggest();
    }
  });

  document.addEventListener("click", function (e) {
    if (!textarea.contains(e.target) && !dropdown.contains(e.target)) {
      irHideSuggest();
    }
  });
}

function irShowSuggest(q) {
  const dropdown = document.getElementById("irBankSuggest");
  if (!dropdown) return;

  const safeQ = q.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
  const matched = irBankCache
    .filter((item) =>
      item.pernyataan_risiko.toLowerCase().includes(q.toLowerCase()),
    )
    .slice(0, 8);

  if (!matched.length) {
    dropdown.innerHTML = `<div class="ir-suggest-empty">Tidak ada rekomendasi yang cocok</div>`;
    dropdown.style.display = "block";
    return;
  }

  dropdown.innerHTML = matched
    .map((item) => {
      const highlighted = item.pernyataan_risiko.replace(
        new RegExp(`(${safeQ})`, "gi"),
        "<mark>$1</mark>",
      );
      const safeVal = item.pernyataan_risiko.replace(/"/g, "&quot;");
      return `<div class="ir-suggest-item" data-value="${safeVal}">${highlighted}</div>`;
    })
    .join("");

  dropdown.querySelectorAll(".ir-suggest-item").forEach((el) => {
    el.addEventListener("mousedown", function (e) {
      e.preventDefault();
      irPickSuggest(
        this.dataset.value,
        document.getElementById("irPernyataan"),
      );
    });
  });

  dropdown.style.display = "block";
}

function irPickSuggest(value, textarea) {
  textarea.value = value;
  textarea.setSelectionRange(value.length, value.length);
  textarea.focus();
  irHideSuggest();
  irSuggestIndex = -1;
}

function irHighlight(items) {
  items.forEach((el, i) => {
    el.classList.toggle("ir-suggest-active", i === irSuggestIndex);
    if (i === irSuggestIndex) el.scrollIntoView({ block: "nearest" });
  });
}

function irHideSuggest() {
  const el = document.getElementById("irBankSuggest");
  if (el) el.style.display = "none";
}

/* SET MODE: create | edit */
function irSetMode(mode) {
  const modeCreate = document.getElementById("irBtnCreate");
  const modeEdit = document.getElementById("irBtnEdit");

  [modeCreate, modeEdit].forEach((el) => el?.classList.add("d-none"));

  if (mode === "create") {
    modeCreate?.classList.remove("d-none");
  } else if (mode === "edit") {
    modeEdit?.classList.remove("d-none");
  }

  [
    "irKonteksProses",
    "irPernyataan",
    "irDampak",
    "irPenyebab",
    "irKategori",
    "irAreaDampak",
  ].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.disabled = false;
  });

  document
    .querySelectorAll(".ir-sumber-radio")
    .forEach((r) => (r.disabled = true));
}

/* RESET FORM */
function irResetForm() {
  const form = document.getElementById("irForm");
  if (!form) return;
  form.reset();
  irUpdateKategoriInfo();
  form.classList.remove("was-validated");
  document.getElementById("irMode").value = "create";
  document.getElementById("irId").value = "";
  document.getElementById("irOffcanvasTitle").textContent = "Tambah Risiko";
  document.getElementById("irPenyebab").value = "";
  document.getElementById("irDampak").value = "";
  const area = document.getElementById("irAreaDampak");
  if (area) area.value = "";

  irUpdateAreaDampakInfo();
  irHideSuggest();
  irSetMode("create");
}

/* BIND ROW CLICK */
function irBindRowClick() {
  document.querySelectorAll(".ir-row").forEach((row) => {
    row.onclick = function (e) {
      if (e.target.closest(".ir-btn-edit, .ir-btn-delete")) return;

      const data = JSON.parse(this.dataset.row);
      irLoadDetail(this.dataset.id, data, false);
    };
  });
}

/* HELPER: ISI TEKS MODAL */
function irSetDetailText(id, value) {
  const el = document.getElementById(id);
  if (el) el.textContent = value || "-";
}

/* LOAD DETAIL */
function irLoadDetail(id, row, openAsEdit = false) {
  Promise.all([
    fetch(IR_URL.detail(id), {
      headers: { "X-Requested-With": "XMLHttpRequest" },
    }).then((r) => r.json()),

    fetch(IR_URL.detailArea(id), {
      headers: { "X-Requested-With": "XMLHttpRequest" },
    }).then((r) => r.json()),
  ])
    .then(([data, areas]) => {
      const currentUser = window.APP_USER || {};
      const userTeamIds = irGetUserTeamIds(currentUser);

      const bolehAksesTim = userTeamIds.includes(String(row.id_tim));
      const isOperator = currentUser.role === "operator";
      const isKetua = currentUser.role === "ketua";

      const isReadonlyMode = isKetua || (isOperator && !bolehAksesTim);

      if (openAsEdit && isReadonlyMode) {
        PkAlert.notAllowed({
          text: "Anda tidak memiliki akses untuk mengubah risiko ini.",
        });
        return;
      }

      // MODE DETAIL: TAMPILKAN MODAL
      if (!openAsEdit) {
        const konteks = window.APP_KONTEKS || {};

        const rowElement = document.querySelector(`.ir-row[data-id="${id}"]`);

        const nomor = rowElement?.querySelector("td")?.textContent.trim();

        irSetDetailText("irDetailNo", nomor);
        irSetDetailText("irDetailKode", data.kode_proses || row.kode_proses);
        irSetDetailText(
          "irDetailTahun",
          data.tahun || row.tahun || konteks.tahun,
        );
        irSetDetailText(
          "irDetailTim",
          data.nama_tim || row.nama_tim || konteks.nama_tim,
        );
        irSetDetailText(
          "irDetailPengelola",
          data.nama_pengelola || row.nama_pengelola || konteks.nama_pengelola,
        );
        irSetDetailText(
          "irDetailSasaran",
          data.uraian_sasaran || row.uraian_sasaran || konteks.uraian_sasaran,
        );

        irSetDetailText(
          "irDetailProses",
          `${data.kode_proses || row.kode_proses || ""} — ${
            data.uraian_proses || row.uraian_proses || ""
          }`,
        );
        irSetDetailText("irDetailPernyataan", data.pernyataan_risiko);
        irSetDetailText("irDetailPenyebab", data.penyebab_risiko);
        irSetDetailText(
          "irDetailKategori",
          data.nama_kategori || row.nama_kategori,
        );
        irSetDetailText("irDetailArea", row.area_dampak_list || "-");
        irSetDetailText("irDetailSumber", data.sumber_risiko);
        irSetDetailText("irDetailDampak", data.dampak_risiko);

        bootstrap.Modal.getOrCreateInstance(
          document.getElementById("irModalDetail"),
        ).show();

        return;
      }

      // MODE EDIT: ISI FORM OFFCANVAS
      const select = document.getElementById("irKonteksProses");

      if (!select.querySelector(`option[value="${data.id_konteks_proses}"]`)) {
        const opt = document.createElement("option");
        opt.value = data.id_konteks_proses;
        opt.text = `${data.kode_proses} — ${data.uraian_proses}`;
        select.appendChild(opt);
      }

      document.getElementById("irId").value = data.id_identifikasi;
      document.getElementById("irMode").value = "edit";

      select.value = data.id_konteks_proses ?? "";
      document.getElementById("irPernyataan").value =
        data.pernyataan_risiko ?? "";
      document.getElementById("irDampak").value = data.dampak_risiko ?? "";
      document.getElementById("irPenyebab").value = data.penyebab_risiko ?? "";
      document.getElementById("irKategori").value =
        data.id_kategori_risiko ?? "";

      irUpdateKategoriInfo();

      const areaSelect = document.getElementById("irAreaDampak");
      if (areaSelect) {
        areaSelect.value = areas[0] || "";
        irUpdateAreaDampakInfo();
      }

      document.getElementById("irOffcanvasTitle").textContent = "Ubah Risiko";

      irHideSuggest();
      irSetMode("edit");

      bootstrap.Modal.getOrCreateInstance(
        document.getElementById("irModalForm"),
      ).show();
    })
    .catch(() => PkAlert.error({ text: "Gagal memuat data risiko." }));
}

/* REFRESH TABLE */
function irRefreshTable() {
  PkAjax.get({
    url: IR_URL.ajaxTable + window.location.search,
    onSuccess(html) {
      const wrapper = document.getElementById("irTableWrapper");
      if (wrapper) {
        wrapper.innerHTML = html;
        irBindRowClick();
      }
    },
  });
}

/* REFRESH CSRF TOKEN */
function irRefreshCsrf(res) {
  if (res && res.csrf_token) {
    window.csrfToken = res.csrf_token;
  }
}

/* SUBMIT FORM */
document.addEventListener("submit", function (e) {
  if (e.target?.id !== "irForm") return;
  e.preventDefault();

  const form = e.target;
  // Tambahkan CSRF token ke FormData
  const formData = new FormData(form);
  formData.append(csrfName, csrfToken);
  const mode = document.getElementById("irMode").value;
  const id = document.getElementById("irId").value;
  const isEdit = mode === "edit";

  // Validasi area dampak wajib dipilih 1
  const area = document.getElementById("irAreaDampak")?.value;

  if (!area) {
    PkAlert.toast({ text: "Area dampak wajib dipilih.", icon: "warning" });
    return;
  }

  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    return;
  }

  PkAlert.confirm({
    title: isEdit ? "Ubah Risiko?" : "Simpan Risiko?",
    text: isEdit
      ? "Data identifikasi risiko akan diperbarui."
      : "Data identifikasi risiko akan disimpan.",
    icon: isEdit ? "warning" : "question",
    confirmText: isEdit ? "Ubah" : "Simpan",
  }).then((result) => {
    if (!result.isConfirmed) return;

    $.ajax({
      url: isEdit ? IR_URL.update(id) : IR_URL.store,
      method: "POST",
      data: formData,
      processData: false,
      contentType: false,
      headers: { "X-Requested-With": "XMLHttpRequest" },
      success(res) {
        irRefreshCsrf(res);
        if (res.status === "success") {
          bootstrap.Modal.getInstance(
            document.getElementById("irModalForm"),
          )?.hide();
          PkAlert.toast({
            text: isEdit
              ? "Risiko berhasil diperbarui."
              : "Risiko berhasil disimpan.",
            icon: "success",
          });
          irRefreshTable();
        } else {
          PkAlert.error({ text: res.message ?? "Terjadi kesalahan." });
        }
      },
      error() {
        PkAlert.error();
      },
    });
  });
});

/* DELETE */
function irDeleteRisiko(id) {
  if (!id) return;

  PkAlert.warning({
    title: "Hapus Risiko?",
    text: "Data identifikasi risiko ini akan dihapus permanen.",
    confirmText: "Hapus",
  }).then((result) => {
    if (!result.isConfirmed) return;

    $.ajax({
      url: IR_URL.delete(id),
      method: "POST",
      data: { [csrfName]: csrfToken },
      processData: true,
      contentType: "application/x-www-form-urlencoded",
      headers: { "X-Requested-With": "XMLHttpRequest" },
      success(res) {
        irRefreshCsrf(res);

        if (res.status === "success") {
          PkAlert.toast({
            text: "Risiko berhasil dihapus.",
            icon: "success",
          });

          irRefreshTable();
        } else {
          PkAlert.error({
            text: res.message ?? "Gagal menghapus.",
          });
        }
      },
      error() {
        PkAlert.error();
      },
    });
  });
}

/* AKSI LANGSUNG DARI TABEL */
document.addEventListener("click", function (e) {
  const btnEdit = e.target.closest(".ir-btn-edit");
  const btnDelete = e.target.closest(".ir-btn-delete");

  if (!btnEdit && !btnDelete) return;

  e.preventDefault();
  e.stopPropagation();

  const row = e.target.closest(".ir-row");
  if (!row) return;

  const id = row.dataset.id;
  const data = JSON.parse(row.dataset.row);

  const user = window.APP_USER || {};
  const userTeamIds = irGetUserTeamIds(user);

  const isOperator = user.role === "operator";
  const isKetua = user.role === "ketua";
  const bolehAksesTim = userTeamIds.includes(String(data.id_tim));

  if (isKetua || (isOperator && !bolehAksesTim)) {
    PkAlert.notAllowed({
      text: "Anda tidak memiliki akses untuk mengubah atau menghapus risiko ini.",
    });
    return;
  }

  if (btnEdit) {
    irLoadDetail(id, data, true);
  }

  if (btnDelete) {
    irDeleteRisiko(id);
  }
});

function enableAutoNumbering(textareaId) {
  const el = document.getElementById(textareaId);
  if (!el) return;

  el.addEventListener("keydown", function (e) {
    if (e.key !== "Enter") return;

    e.preventDefault();

    let value = el.value.trim();
    let lines = value ? value.split("\n") : [];

    // 🔥 CASE 1: belum ada numbering sama sekali
    if (lines.length === 1 && !lines[0].match(/^\d+\./)) {
      el.value = `1. ${lines[0]}\n2. `;
    }
    // 🔥 CASE 2: sudah ada numbering
    else {
      const lastLine = lines[lines.length - 1];
      const match = lastLine.match(/^(\d+)\./);

      const nextNumber = match ? parseInt(match[1]) + 1 : lines.length + 1;

      el.value += `\n${nextNumber}. `;
    }

    setTimeout(() => {
      el.selectionStart = el.selectionEnd = el.value.length;
    }, 0);
  });
}
