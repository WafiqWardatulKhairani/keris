const USER = window.APP_USER || {};
const AR_URL = window.AR_CONFIG?.url || {};
let arCsrfToken = window.AR_CONFIG?.csrf?.token || "";
const arCsrfName = window.AR_CONFIG?.csrf?.name || "";

function arGetUserTeamIds(user) {
  const teams = Array.isArray(user.tim) ? user.tim : [];

  const ids = teams.map((team) =>
    typeof team === "object" ? (team.id_tim ?? team.id) : team,
  );

  if (user.id_tim != null) {
    ids.push(user.id_tim);
  }

  return [...new Set(ids.filter((id) => id != null && id !== "").map(String))];
}

/* MODE MANAGEMENT */

function arSetMode(mode) {
  const isView = mode === "view";
  const isEdit = mode === "edit";
  const isCreate = mode === "create";

  document.getElementById("arMode").value = mode;

  const role = USER.role || "guest";
  const isReadonly =
    role === "ketua" || (role === "operator" && window.AR_IS_BEDA_TIM === true);

  const btnEdit = document.getElementById("arBtnEdit");
  const btnBatal = document.getElementById("arBtnBatal");
  const btnSimpan = document.getElementById("arBtnSimpan");
  const btnDelete = document.getElementById("arBtnDelete");
  const btnTutup = document.getElementById("arBtnTutup");

  // Reset seluruh tombol terlebih dahulu
  [btnEdit, btnBatal, btnSimpan, btnDelete, btnTutup].forEach((btn) => {
    btn?.classList.add("d-none");
  });

  // Atur ukuran modal sesuai mode
  const dialog = document.getElementById("arModalDialog");
  if (dialog) {
    dialog.classList.toggle("modal-lg", isView);
    dialog.classList.toggle("modal-xl", !isView);
  }

  // Atur kondisi field
  [
    "arKemungkinan",
    "arDampak",
    "arUraianPengendalian",
    "arEfektivitas",
  ].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.disabled = isView || isReadonly;
  });

  // Atur tombol berdasarkan mode
  if (isView) {
    // Mode detail hanya menampilkan tombol Tutup
    btnTutup?.classList.remove("d-none");
  } else if (isEdit) {
    if (!isReadonly) {
      btnBatal?.classList.remove("d-none");
      btnSimpan?.classList.remove("d-none");
    }
  } else if (isCreate) {
    if (!isReadonly) {
      btnBatal?.classList.remove("d-none");
      btnSimpan?.classList.remove("d-none");
    }
  }

  // Judul modal
  document.getElementById("arOffcanvasTitle").textContent = isCreate
    ? "Tambah Analisis Risiko"
    : isEdit
      ? "Edit Analisis Risiko"
      : "Detail Analisis Risiko";

  // Tampilan pengendalian
  const viewEl = document.getElementById("arInfoPengendalian");
  const editEl = document.getElementById("arUraianPengendalian");

  if (isView || isReadonly) {
    viewEl?.classList.remove("d-none");
    editEl?.classList.add("d-none");
  } else {
    viewEl?.classList.add("d-none");
    editEl?.classList.remove("d-none");
  }
}

/* RESET FORM */
function arResetForm() {
  document.getElementById("arForm").reset();
  document.getElementById("arForm").classList.remove("was-validated");
  document.getElementById("arId").value = "";
  document.getElementById("arIdIdentifikasi").value = "";
  document.getElementById("arPreview").classList.add("d-none");

  [
    "arInfoTahun",
    "arInfoTimKerja",
    "arInfoKegiatan",
    "arInfoPengelola",
    "arInfoSasaran",
    "arInfoProses",
    "arInfoSasaranKinerja",
    "arInfoPernyataan",
    "arInfoPenyebab",
    "arInfoDampak",
    "arDescKemungkinan",
    "arDescDampak",
  ].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.textContent = "-";
  });
}

/* POPULATE INFO KONTEKS & RISIKO */
function arPopulateInfo(d) {
  const set = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.textContent = val || "-";
  };
  set("arInfoTahun", d.tahun);
  set("arInfoTimKerja", d.nama_tim);
  set("arInfoKegiatan", d.nama_kegiatan);
  set("arInfoPengelola", d.nama_pengelola);
  set("arInfoSasaran", d.sasaran_strategis);
  set(
    "arInfoProses",
    (d.kode_proses ? d.kode_proses + " — " : "") + (d.uraian_proses ?? ""),
  );
  set("arInfoSasaranKinerja", d.sasaran_kinerja);
  set("arInfoPernyataan", d.pernyataan_risiko);

  const warnaMap = {
    biru: "#0d6efd",
    hijau: "#198754",
    kuning: "#ffc107",
    oranye: "#fd7e14",
    merah: "#dc3545",
  };

  const warna = warnaMap[d.warna_selera] || "#6c757d";

  document.getElementById("arPreview").classList.remove("d-none");

  const nilaiEl = document.getElementById("arPreviewNilai");
  const badgeEl = document.getElementById("arPreviewBadge");

  if (nilaiEl) {
    nilaiEl.textContent = d.nilai_risiko || "0";
    nilaiEl.style.color = warna;
  }

  if (badgeEl) {
    badgeEl.textContent = d.nama_selera || "-";
    badgeEl.style.backgroundColor = warna;
    badgeEl.style.color = "#fff";
  }

  document.getElementById("arPreviewTindakan").textContent = d.tindakan || "";

  function formatNumberedText(text) {
    if (!text) return "-";

    const lines = text.split(/\n|\r/).filter((l) => l.trim() !== "");

    return lines.map((line) => `<div>${line}</div>`).join("");
  }

  document.getElementById("arInfoPenyebab").innerHTML = formatNumberedText(
    d.penyebab_risiko,
  );

  document.getElementById("arInfoDampak").innerHTML = formatNumberedText(
    d.dampak_risiko,
  );
  document.getElementById("arInfoPengendalian").innerHTML = formatNumberedText(
    d.uraian_pengendalian,
  );
}

/* LOAD DETAIL PENILAIAN (view/edit mode) */
function arLoadDetail(idPenilaian) {
  return fetch(AR_URL.detail(idPenilaian))
    .then((r) => r.json())
    .then((d) => {
      console.log("USER:", window.APP_USER);
      console.log("DATA:", d);

      const currentUser = window.APP_USER || {};
      const isOperator = currentUser.role === "operator";

      const userTeamIds = arGetUserTeamIds(currentUser);
      const bolehAksesTim = userTeamIds.includes(String(d.id_tim));

      window.AR_IS_BEDA_TIM = isOperator && !bolehAksesTim;

      document.getElementById("arId").value = d.id_penilaian;
      document.getElementById("arIdIdentifikasi").value = d.id_identifikasi;
      document.getElementById("arKemungkinan").value = d.id_kemungkinan ?? "";
      document.getElementById("arDampak").value = d.id_dampak ?? "";
      document.getElementById("arUraianPengendalian").value =
        d.uraian_pengendalian ?? "";
      document.getElementById("arEfektivitas").value = d.efektivitas ?? "";

      arPopulateInfo(d);
      arLoadPreview();

      return d;
    });
}

/* BATAL — kembali ke view */
function arBatal() {
  const id = document.getElementById("arId").value;
  if (id) {
    arLoadDetail(id).then(() => arSetMode("view"));
  } else {
    bootstrap.Modal.getInstance(document.getElementById("arModalForm"))?.hide();
  }
}

/* OPEN ROW — Fungsi yang dipanggil dari PHP */
function openAnalisisRisiko(idIdentifikasi, idPenilaian = null) {
  window.AR_IS_BEDA_TIM = false;

  arResetForm();
  bootstrap.Modal.getOrCreateInstance(
    document.getElementById("arModalForm"),
  ).show();

  if (idPenilaian) {
    // Jika sudah ada penilaian, buka mode VIEW
    arLoadDetail(idPenilaian).then(() => {
      arSetMode("view");
    });
  } else {
    // Jika belum ada penilaian, buka mode CREATE
    document.getElementById("arIdIdentifikasi").value = idIdentifikasi;
    fetch(AR_URL.detailIdentifikasi(idIdentifikasi))
      .then((r) => r.json())
      .then((d) => {
        const currentUser = window.APP_USER || {};
        const isOperator = currentUser.role === "operator";
        const userTeamIds = arGetUserTeamIds(currentUser);
        const bolehAksesTim = userTeamIds.includes(String(d.id_tim));

        window.AR_IS_BEDA_TIM = isOperator && !bolehAksesTim;
        arPopulateInfo(d);
        arSetMode("create");
      });
  }
}

/* EDIT LANGSUNG DARI TABEL */
function arEditFromTable(idPenilaian) {
  if (!idPenilaian) return;

  window.AR_IS_BEDA_TIM = false;

  arResetForm();

  bootstrap.Modal.getOrCreateInstance(
    document.getElementById("arModalForm"),
  ).show();

  arLoadDetail(idPenilaian).then(() => {
    // Operator yang tidak memiliki akses tim tetap hanya bisa melihat
    const role = USER.role || "guest";

    arSetMode(role === "ketua" || window.AR_IS_BEDA_TIM ? "view" : "edit");
  });
}

/* PREVIEW SKOR RISIKO */
function arLoadPreview() {
  const idK = document.getElementById("arKemungkinan").value;
  const idD = document.getElementById("arDampak").value;
  const preview = document.getElementById("arPreview");

  if (!idK || !idD) {
    preview.classList.add("d-none");
    return;
  }

  const selK = document.getElementById("arKemungkinan");
  const selD = document.getElementById("arDampak");
  document.getElementById("arDescKemungkinan").textContent =
    selK.options[selK.selectedIndex]?.dataset.desc ?? "";
  document.getElementById("arDescDampak").textContent =
    selD.options[selD.selectedIndex]?.dataset.desc ?? "";

  fetch(AR_URL.preview, {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: `id_kemungkinan=${idK}&id_dampak=${idD}`,
  })
    .then((r) => r.json())
    .then((res) => {
      if (res.status !== "success") return;
      preview.classList.remove("d-none");

      const nilai = document.getElementById("arPreviewNilai");
      const badge = document.getElementById("arPreviewBadge");
      nilai.textContent = res.nilai_risiko;
      nilai.style.color = res.warna;
      badge.textContent = res.nama_selera;
      badge.style.backgroundColor = res.warna;
      badge.style.color = "#fff";
      document.getElementById("arPreviewTindakan").textContent = res.tindakan;
    });
}

document
  .getElementById("arKemungkinan")
  ?.addEventListener("change", arLoadPreview);
document.getElementById("arDampak")?.addEventListener("change", arLoadPreview);

/* HAPUS */
function arHapus() {
  const id = document.getElementById("arId").value;
  if (!id) return;

  arHapusById(id);
}

function arHapusById(id) {
  if (!id) return;

  Swal.fire({
    title: "Hapus analisis ini?",
    text: "Data penilaian akan dihapus permanen.",
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Ya, Hapus",
    cancelButtonText: "Batal",
    confirmButtonColor: "#dc3545",
    reverseButtons: true,
  }).then((result) => {
    if (!result.isConfirmed) return;

    $.ajax({
      url: AR_URL.delete(id),
      method: "POST",
      data: { [arCsrfName]: arCsrfToken },
      processData: true,
      contentType: "application/x-www-form-urlencoded",
      headers: { "X-Requested-With": "XMLHttpRequest" },
      success(res) {
        if (res.csrf_token) arCsrfToken = res.csrf_token;

        bootstrap.Modal.getInstance(
          document.getElementById("arModalForm"),
        )?.hide();

        Swal.fire({
          icon: "success",
          title: "Berhasil dihapus",
          timer: 1200,
          showConfirmButton: false,
        }).then(() => location.reload());
      },
      error() {
        Swal.fire({ icon: "error", title: "Gagal menghapus" });
      },
    });
  });
}

/* SUBMIT — STORE / UPDATE */
document.getElementById("arForm")?.addEventListener("submit", function (e) {
  e.preventDefault();
  const form = e.target;
  const mode = document.getElementById("arMode").value;
  const id = document.getElementById("arId").value;

  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    return;
  }

  Swal.fire({
    title: mode === "edit" ? "Simpan Perubahan?" : "Simpan Analisis?",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Simpan",
    cancelButtonText: "Batal",
    reverseButtons: true,
  }).then((result) => {
    if (!result.isConfirmed) return;

    const freshData = new FormData(form);
    freshData.append(arCsrfName, arCsrfToken);

    $.ajax({
      url: mode === "edit" ? AR_URL.update(id) : AR_URL.store,
      method: "POST",
      data: freshData,
      processData: false,
      contentType: false,
      headers: { "X-Requested-With": "XMLHttpRequest" },
      success(res) {
        if (res.csrf_token) arCsrfToken = res.csrf_token;
        bootstrap.Modal.getInstance(
          document.getElementById("arModalForm"),
        )?.hide();
        Swal.fire({
          icon: "success",
          title: "Berhasil disimpan",
          timer: 1200,
          showConfirmButton: false,
        }).then(() => location.reload());
      },
      error(xhr) {
        const msg = xhr.responseJSON?.message ?? "Terjadi kesalahan.";
        Swal.fire({ icon: "error", title: "Gagal", text: msg });
      },
    });
  });
});

function enableAutoNumbering(textareaId) {
  const el = document.getElementById(textareaId);
  if (!el) return;

  el.addEventListener("keydown", function (e) {
    if (e.key !== "Enter") return;

    e.preventDefault();

    let value = el.value.trim();
    let lines = value ? value.split("\n") : [];

    if (lines.length === 1 && !lines[0].match(/^\d+\./)) {
      el.value = `1. ${lines[0]}\n2. `;
    } else {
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

document.addEventListener("DOMContentLoaded", function () {
  enableAutoNumbering("arUraianPengendalian");
});

document.addEventListener("click", function (e) {
  if (e.target.closest("#arBtnEdit")) {
    arSetMode("edit");
  }

  if (e.target.closest("#arBtnBatal")) {
    arBatal();
  }

  if (e.target.closest("#arBtnDelete")) {
    arHapus();
  }
});

/* AKSI LANGSUNG DARI TABEL */
document.addEventListener("click", function (e) {
  const btnEdit = e.target.closest(".ar-btn-edit");
  const btnDelete = e.target.closest(".ar-btn-delete");

  if (btnEdit) {
    e.preventDefault();
    e.stopPropagation();

    const row = btnEdit.closest(".ar-row");
    if (!row) return;

    arEditFromTable(row.dataset.penilaian);
  }

  if (btnDelete) {
    e.preventDefault();
    e.stopPropagation();

    const row = btnDelete.closest(".ar-row");
    if (!row) return;

    arHapusById(row.dataset.penilaian);
  }
});
