console.log("Rencana.js loaded");
/* URL & CSRF */
let RTP_CAN_EDIT = false;
const USER = window.APP_USER || {};
const RTP_URL = window.RTP_CONFIG?.url || {};
let rtpCsrfToken = window.RTP_CONFIG?.csrf?.token || "";
const rtpCsrfName = window.RTP_CONFIG?.csrf?.name || "csrf_token";

/* ================= RBAC ================= */
function rtpCanEdit(data) {
  if (!USER) return false;

  if (USER.role === "admin") return true;
  if (USER.role === "ketua") return false;

  if (USER.role === "operator") {
    const userTeams = (USER.tim || []).map(String);

    return userTeams.includes(String(data.id_tim));
  }

  return false;
}

/* ================= JENIS PENANGANAN ================= */

document.addEventListener("change", function (e) {
  const select = e.target.closest(".js-jenis-penanganan");

  if (!select) return;

  const idRtp = select.dataset.idRtp;
  const jenis = select.value;
  const status = select.parentElement.querySelector(".jenis-penanganan-status");

  const previousValue = select.dataset.previousValue ?? "";

  if (!idRtp) return;

  if (!jenis) {
    select.value = previousValue;
    return;
  }

  select.disabled = true;

  const body = new URLSearchParams();
  body.append("jenis_penanganan", jenis);
  body.append(rtpCsrfName, rtpCsrfToken);

  fetch(RTP_URL.updateJenisPenanganan(idRtp), {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
      "X-Requested-With": "XMLHttpRequest",
    },
    body: body.toString(),
  })
    .then(async (response) => {
      const result = await response.json();

      if (!response.ok || result.status !== "success") {
        throw new Error(result.message || "Gagal menyimpan perubahan.");
      }

      if (result.csrf_token) {
        rtpCsrfToken = result.csrf_token;
      }

      select.dataset.previousValue = jenis;
    })
    .catch((error) => {
      console.error("Update jenis penanganan:", error);

      select.value = previousValue;

      Swal.fire({
        icon: "error",
        title: "Gagal",
        text: error.message,
      });
    })
    .finally(() => {
      select.disabled = !rtpCanEdit({
        id_tim: select.dataset.idTim,
      });
    });
});

function rtpInitJenisPenanganan() {
  document.querySelectorAll(".js-jenis-penanganan").forEach((select) => {
    select.disabled = !rtpCanEdit({
      id_tim: select.dataset.idTim,
    });

    select.dataset.previousValue = select.value;
  });
}

/* ================= MODE ================= */
function rtpSetMode(mode) {
  const isView = mode === "view";
  const isEdit = mode === "edit";
  const isCreate = mode === "create";

  document.getElementById("rtpMode").value = mode;

  const createBox = document.getElementById("rtpCreateContainer");
  const timelineBox = document.getElementById("rtpTimelineContainer");

  createBox.classList.toggle("d-none", isView);
  timelineBox.classList.toggle("d-none", !isView);

  const disableAll = isView && !RTP_CAN_EDIT;

  document
    .querySelectorAll(
      "#rtpOffcanvas input, #rtpOffcanvas textarea, #rtpOffcanvas select",
    )
    .forEach((el) => {
      if (el.id === "rtpMode") return;
      el.disabled = disableAll;
    });

  document
    .querySelectorAll(
      "#rtpCreateContainer textarea, #rtpCreateContainer input, #rtpCreateContainer select",
    )
    .forEach((el) => {
      el.disabled = isView && !RTP_CAN_EDIT;
    });

  document
    .getElementById("rtpBtnEdit")
    .classList.toggle("d-none", !isView || !RTP_CAN_EDIT);

  document
    .getElementById("rtpBtnHapus")
    .classList.toggle("d-none", !isView || !RTP_CAN_EDIT);

  document
    .getElementById("rtpBtnBatal")
    .classList.toggle("d-none", !isEdit || !RTP_CAN_EDIT);

  document
    .getElementById("rtpBtnSimpan")
    .classList.toggle("d-none", isView || !RTP_CAN_EDIT);

  // Dropdown jenis penanganan pada tampilan detail
  document
    .querySelectorAll("#rtpTimelineContainer .rtp-view-jenis")
    .forEach((select) => {
      select.disabled = true;
    });

  document.getElementById("rtpBtnTutup").classList.toggle("d-none", isEdit);

  document.getElementById("rtpAddWrapper")?.classList.toggle("d-none", isView);

  document.getElementById("rtpOffcanvasTitle").textContent = isCreate
    ? "Tambah RTP"
    : isEdit
      ? "Edit RTP"
      : "Detail RTP";

  if (isCreate) {
    document
      .querySelectorAll(
        "#rtpOffcanvas input, #rtpOffcanvas textarea, #rtpOffcanvas select",
      )
      .forEach((el) => (el.disabled = false));
  }

  // pastikan hidden field tidak pernah disabled
  document.getElementById("rtpIdEvaluasi").disabled = false;
}

/* ================= FORMAT TEXT ================= */
function rtpFormatText(text) {
  if (!text) return "-";
  return text
    .split(/\n|\r/)
    .filter((l) => l.trim())
    .map((l) => `<div>${l}</div>`)
    .join("");
}

/* ================= RESET ================= */
function rtpResetForm() {
  document.getElementById("rtpForm").reset();
  document.getElementById("rtpCreateContainer")?.replaceChildren();
  document.getElementById("rtpTimelineContainer")?.replaceChildren();

  [
    "rtpInfoTahun",
    "rtpInfoTimKerja",
    "rtpInfoKegiatan",
    "rtpInfoPengelola",
    "rtpInfoSasaran",
    "rtpInfoProses",
    "rtpInfoPernyataan",
    "rtpInfoPenyebab",
    "rtpInfoDampakRisiko",
    "rtpInfoProb",
    "rtpInfoImpact",
    "rtpInfoPenanggungjawab",
  ].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.textContent = "-";
  });

  rtpResetResidu();
}

/* ================= POPULATE ================= */
function rtpPopulateInfo(d) {
  const set = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.textContent = val || "-";
  };

  set("rtpInfoTahun", d.tahun);
  set("rtpInfoTimKerja", d.nama_tim);
  set("rtpInfoKegiatan", d.nama_kegiatan);
  set("rtpInfoPengelola", d.nama_pengelola);
  set("rtpInfoSasaran", d.sasaran_strategis);

  set(
    "rtpInfoProses",
    (d.kode_proses ? d.kode_proses + " — " : "") + (d.uraian_proses ?? ""),
  );

  set("rtpInfoPernyataan", d.pernyataan_risiko);

  document.getElementById("rtpInfoPenyebab").innerHTML = rtpFormatText(
    d.penyebab_risiko,
  );

  document.getElementById("rtpInfoDampakRisiko").innerHTML = rtpFormatText(
    d.dampak_risiko,
  );

  set("rtpInfoProb", d.level_kemungkinan);
  set("rtpInfoImpact", d.level_dampak);

  set("rtpInfoPenanggungjawab", d.nama_tim ? "Ketua " + d.nama_tim : "-");

  // preview skor (SAMAKAN evaluasi)
  const nilaiEl = document.getElementById("rtpPreviewNilai");
  const badgeEl = document.getElementById("rtpPreviewBadge");

  if (nilaiEl) {
    nilaiEl.textContent = d.nilai_risiko || "0";
    nilaiEl.style.color = d.warna_risiko || "";
  }

  if (badgeEl) {
    const warnaMap = {
      biru: "#0d6efd",
      hijau: "#198754",
      kuning: "#ffc107",
      oranye: "#fd7e14",
      merah: "#dc3545",
    };

    badgeEl.textContent = d.nama_selera || "";

    const warna =
      warnaMap[(d.warna_selera || "").toLowerCase()] ||
      d.warna_selera ||
      "#6c757d";

    badgeEl.style.backgroundColor = warna;
    badgeEl.style.color = "#fff";

    console.log("WARNA BADGE =", warna);
  }

  const tindakanEl = document.getElementById("rtpPreviewTindakan");

  if (tindakanEl) {
    tindakanEl.textContent = d.tindakan_selera || "";
  }

  RTP_CAN_EDIT = rtpCanEdit(d);
}

function rtpAddCard(data = {}) {
  const tpl = document.getElementById("rtpCardTemplate");
  const container = document.getElementById("rtpCreateContainer");

  if (!tpl || !container) return;

  const node = tpl.content.cloneNode(true);

  const jenis = node.querySelector('select[name="jenis_penanganan[]"]');

  if (jenis) {
    jenis.value = data.jenis_penanganan || "";
  }

  const idRtp = node.querySelector('input[name="id_rtp[]"]');
  if (idRtp) idRtp.value = data.id_rtp || "";

  const textarea = node.querySelector("textarea[name='uraian_rtp[]']");
  const output = node.querySelector('textarea[name="target_output[]"]');
  const waktu = node.querySelector('input[name="target_waktu[]"]');

  if (textarea) textarea.value = data.uraian_rtp || "";
  if (output) output.value = data.target_output || "";
  if (waktu) {
    waktu.value = data.target_waktu ? data.target_waktu.substring(0, 7) : "";
  }

  node
    .querySelector(".rtp-card-remove")
    ?.addEventListener("click", function () {
      this.closest(".rtp-card").remove();
    });

  container.appendChild(node);
}

function rtpLoadDetail(idRtp) {
  return fetch(RTP_URL.detail(idRtp))
    .then((r) => r.json())
    .then((d) => {
      console.log("USER", USER);
      console.log("DATA", d);
      console.table(d.rtp_list);
      console.log("CAN EDIT?", rtpCanEdit(d));
      document.getElementById("rtpId").value = d.id_rtp;
      document.getElementById("rtpIdEvaluasi").value = d.id_evaluasi;

      // ✅ SET RESIDU DARI RTP LIST
      const selK = document.getElementById("rtpKemungkinanResidu");
      const selD = document.getElementById("rtpDampakResidu");

      rtpPopulateInfo(d);

      // ✅ SET RESIDU HARUS SETELAH populate
      if (d.rtp_list && d.rtp_list.length > 0) {
        const first = d.rtp_list[0];

        if (selK) selK.value = first.id_kemungkinan_residu ?? "";
        if (selD) selD.value = first.id_dampak_residu ?? "";
      }

      rtpHitungResidu();

      document.getElementById("rtpTimelineContainer")?.replaceChildren();

      // timeline (view)
      if (d.rtp_list && d.rtp_list.length > 0) {
        rtpRenderTimeline(d.rtp_list);
      }

      // cards (edit)
      const container = document.getElementById("rtpCreateContainer");
      container.innerHTML = "";

      if (d.rtp_list && d.rtp_list.length > 0) {
        d.rtp_list.forEach((rtp) => rtpAddCard(rtp));
      } else {
        rtpAddCard();
      }

      return d;
    });
}

/* ================= RESIDU ================= */
function rtpHitungResidu() {
  const k = document.getElementById("rtpKemungkinanResidu")?.value;
  const d = document.getElementById("rtpDampakResidu")?.value;

  if (!k || !d) return rtpResetResidu();

  fetch(RTP_URL.preview, {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
      "X-Requested-With": "XMLHttpRequest",
    },
    body: `id_kemungkinan=${k}&id_dampak=${d}&${rtpCsrfName}=${rtpCsrfToken}`,
  })
    .then((r) => r.json())
    .then((res) => {
      if (res.csrf_token) rtpCsrfToken = res.csrf_token;

      if (res.status !== "success") return rtpResetResidu();

      document.getElementById("rtpResiduNilai").textContent = res.nilai_risiko;
      document.getElementById("rtpResiduNilai").style.color = res.warna;

      const badge = document.getElementById("rtpResiduBadge");

      const warnaMap = {
        biru: "#0d6efd",
        hijau: "#198754",
        kuning: "#ffc107",
        oranye: "#fd7e14",
        merah: "#dc3545",
      };

      const warna =
        warnaMap[(res.warna_selera || "").toLowerCase()] ||
        res.warna_selera ||
        "#6c757d";

      badge.textContent = res.nama_selera || "";
      badge.style.backgroundColor = warna;
      badge.style.color = "#fff";

      const tindakan = document.getElementById("rtpResiduTindakan");

      if (tindakan) {
        tindakan.textContent = res.tindakan || "";
      }
    });
}

function rtpResetResidu() {
  const nilai = document.getElementById("rtpResiduNilai");
  const badge = document.getElementById("rtpResiduBadge");

  if (nilai) {
    nilai.textContent = "0";
    nilai.style.color = "";
  }

  if (badge) {
    badge.textContent = "";
    badge.style.backgroundColor = "";
    badge.style.color = "";
  }
}

function rtpRenderTimeline(list) {
  const container = document.getElementById("rtpTimelineContainer");
  if (!container) return;

  const wrapper = document.createElement("div");
  wrapper.className = "rtp-timeline";

  const opsiJenis = ["Preventif", "Korektif", "Direktif", "Detektif"];

  list.forEach((r) => {
    const item = document.createElement("div");
    item.className = "rtp-timeline-item";

    const options = opsiJenis
      .map(
        (jenis) => `
      <option value="${jenis}"
        ${r.jenis_penanganan === jenis ? "selected" : ""}>
        ${jenis}
      </option>
    `,
      )
      .join("");

    item.innerHTML = `
      <div class="rtp-timeline-row">
        <div class="rtp-timeline-content">

          <div class="mb-2">
            <span class="rtp-timeline-label">
              Jenis Penanganan :
            </span>

            <select
              class="form-select form-select-sm rtp-view-jenis"
              disabled>
              <option value="">Pilih jenis penanganan</option>
              ${options}
            </select>
          </div>

          <div>
            <span class="rtp-timeline-label">Output :</span>
            ${r.target_output ?? "-"}
          </div>

          <div>
            <span class="rtp-timeline-label">Target :</span>
            ${r.target_waktu ?? "-"}
          </div>

        </div>
      </div>
    `;

    wrapper.appendChild(item);
  });

  container.appendChild(wrapper);
}

function rtpBatal() {
  const mode = document.getElementById("rtpMode").value;

  if (mode === "edit") {
    rtpLoadDetail(document.getElementById("rtpId").value).then(() => {
      rtpSetMode("view");
    });
  } else {
    rtpResetForm();
    rtpSetMode("view");
  }
}

/* ================= EDIT & DELETE DARI TABEL ================= */

function rtpEditFromTable(idRtp) {
  rtpResetForm();

  const offcanvasEl = document.getElementById("rtpOffcanvas");
  const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);

  offcanvas.show();

  rtpLoadDetail(idRtp).then(() => {
    rtpSetMode(RTP_CAN_EDIT ? "edit" : "view");
  });
}

function rtpHapus() {
  const idRtp = document.getElementById("rtpId").value;

  if (!idRtp) return;

  Swal.fire({
    title: "Hapus RTP?",
    text: "Data rencana tindak penanganan ini akan dihapus.",
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Ya, hapus",
    cancelButtonText: "Batal",
    confirmButtonColor: "#dc3545",
  }).then((result) => {
    if (!result.isConfirmed) return;

    const body = new URLSearchParams();
    body.append(rtpCsrfName, rtpCsrfToken);

    fetch(RTP_URL.delete(idRtp), {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: body.toString(),
    })
      .then(async (response) => {
        const res = await response.json();

        if (!response.ok || res.status !== "success") {
          throw new Error(res.message || "Gagal menghapus RTP.");
        }

        if (res.csrf_token) rtpCsrfToken = res.csrf_token;

        location.reload();
      })
      .catch((error) => {
        Swal.fire("Gagal", error.message, "error");
      });
  });
}

/* ================= CLICK ROW & ACTION ================= */
document.addEventListener("click", function (e) {
  // TOMBOL EDIT
  const editBtn = e.target.closest(".rtp-btn-edit");

  if (editBtn) {
    e.preventDefault();
    e.stopPropagation();

    const row = editBtn.closest("tr[data-rtp]");
    const idRtp = row?.dataset.rtp;

    if (idRtp) {
      rtpEditFromTable(idRtp);
    }

    return;
  }

  // TOMBOL HAPUS
  const deleteBtn = e.target.closest(".rtp-btn-delete");

  if (deleteBtn) {
    e.preventDefault();
    e.stopPropagation();

    const row = deleteBtn.closest("tr[data-rtp]");
    const idRtp = row?.dataset.rtp;

    if (!idRtp) return;

    rtpResetForm();

    rtpLoadDetail(idRtp)
      .then(() => {
        if (!RTP_CAN_EDIT) {
          Swal.fire(
            "Akses ditolak",
            "Kamu tidak memiliki hak untuk menghapus RTP ini.",
            "warning",
          );
          return;
        }

        rtpHapus();
      })
      .catch((error) => {
        console.error("Gagal memuat RTP:", error);
        Swal.fire("Gagal", "Data RTP tidak dapat dimuat.", "error");
      });

    return;
  }

  // KLIK ELEMEN LAIN
  if (e.target.closest("a, button, select, input, textarea")) return;

  const row = e.target.closest("tr[data-rtp]");

  if (!row) return;

  const idRtp = row.dataset.rtp || "";
  const idEvaluasi = row.dataset.idEvaluasi || "";

  const offcanvasEl = document.getElementById("rtpOffcanvas");

  if (!offcanvasEl) {
    console.error("Offcanvas tidak ditemukan");
    return;
  }

  const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);

  rtpResetForm();
  offcanvas.show();

  if (!idRtp) {
    if (!idEvaluasi) return;

    fetch(RTP_URL.detailEvaluasi(idEvaluasi))
      .then((r) => r.json())
      .then((d) => {
        document.getElementById("rtpIdEvaluasi").value = d.id_evaluasi;

        rtpPopulateInfo(d);
        rtpSetMode("create");
        rtpAddCard();
        rtpResetResidu();
      });

    return;
  }

  rtpLoadDetail(idRtp).then(() => {
    rtpSetMode("view");
  });
});

document.addEventListener("DOMContentLoaded", function () {
  // Inisialisasi dropdown Jenis Penanganan
  rtpInitJenisPenanganan();

  document
    .getElementById("rtpKemungkinanResidu")
    ?.addEventListener("change", rtpHitungResidu);

  document
    .getElementById("rtpDampakResidu")
    ?.addEventListener("change", rtpHitungResidu);

  document.getElementById("rtpAddBtn")?.addEventListener("click", function () {
    rtpAddCard();
  });

  document.getElementById("rtpForm")?.addEventListener("submit", function (e) {
    e.preventDefault();

    console.log("SUBMIT KE-TRIGGER");

    const mode = document.getElementById("rtpMode").value;
    const id = document.getElementById("rtpId").value;

    let url = "";

    if (mode === "create") {
      url = RTP_URL.store;
    } else if (mode === "edit") {
      url = RTP_URL.update(id);
    }

    const formData = new FormData(this);
    formData.append(rtpCsrfName, rtpCsrfToken);

    fetch(url, {
      method: "POST",
      body: formData,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
    })
      .then((res) => res.json())
      .then((res) => {
        console.log("RESPONSE:", res);

        if (res.csrf_token) rtpCsrfToken = res.csrf_token;

        if (res.status !== "success") {
          alert("Gagal menyimpan data");
          return;
        }

        location.reload();
      })
      .catch((err) => {
        console.error("ERROR SIMPAN:", err);
      });
  });
});
