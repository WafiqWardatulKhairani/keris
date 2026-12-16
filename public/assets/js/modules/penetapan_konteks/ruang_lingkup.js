const RL_URL = window.KONTEKS_CONFIG?.url || {};

async function cekRuangLingkup(idTim, tahun) {
  const info = document.getElementById("rlTimInfo");
  const kegiatanSelect = document.getElementById("rl_kegiatan");
  const simpanBtn = document.getElementById("rlBtnSimpan");

  info.classList.add("d-none");
  info.textContent = "";

  kegiatanSelect.disabled = true;
  kegiatanSelect.innerHTML = '<option value="">Pilih Kegiatan</option>';
  simpanBtn.disabled = true;

  if (!idTim || !tahun) {
    kegiatanSelect.disabled = false;
    simpanBtn.disabled = false;
    return;
  }

  try {
    const response = await fetch(
      `${RL_URL.cekRuangLingkup}?id_tim=${idTim}&tahun=${tahun}`,
      {
        headers: {
          "X-Requested-With": "XMLHttpRequest",
        },
      },
    );

    const result = await response.json();

    if (result.exists) {
      info.textContent =
        "ⓘ Ruang lingkup untuk Tim Kerja ini pada tahun tersebut sudah tersedia.";
      info.className = "small mt-2 text-danger";
      info.classList.remove("d-none");

      kegiatanSelect.disabled = true;
      simpanBtn.disabled = true;
      return;
    }

    info.classList.add("d-none");
    kegiatanSelect.disabled = false;
    simpanBtn.disabled = false;

    await loadKegiatan(idTim, tahun);
  } catch (error) {
    console.error("Gagal mengecek ruang lingkup:", error);
    info.textContent = "Gagal memeriksa ruang lingkup. Silakan coba lagi.";
    info.className = "small mt-2 text-danger";
    info.classList.remove("d-none");
    simpanBtn.disabled = true;
  }
}

async function loadKegiatan(idTim, tahun = null) {
  console.log("loadKegiatan", idTim, tahun);

  try {
    const kegiatanSelect = document.getElementById("rl_kegiatan");

    const url = tahun
      ? `${RL_URL.getKegiatan(idTim)}?tahun=${tahun}`
      : RL_URL.getKegiatan(idTim);

    const response = await fetch(url, {
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
    });

    const result = await response.json();

    console.log("URL =", url);
    console.log("RESPONSE =", result);

    kegiatanSelect.innerHTML = '<option value="">Pilih Kegiatan</option>';

    result.forEach((item) => {
      const option = document.createElement("option");

      option.value = item.id_kegiatan;
      option.textContent = item.nama_kegiatan;

      kegiatanSelect.appendChild(option);
    });

    console.log("OPTION COUNT =", kegiatanSelect.options.length);
  } catch (err) {
    console.error("Gagal load kegiatan", err);
  }
}

function initSelect2TimKerja() {
  const $tim = $("#rl_tim");

  if (!$tim.length) return;

  // Hindari inisialisasi berulang
  if ($tim.hasClass("select2-hidden-accessible")) {
    $tim.select2("destroy");
  }

  $tim.select2({
    width: "100%",
    placeholder: "Pilih Tim Kerja",
    allowClear: true,
    dropdownParent: $("#offcanvasRuangLingkup"),
  });
}

$("#offcanvasRuangLingkup").on("shown.bs.offcanvas", function () {
  initSelect2TimKerja();
});

document.getElementById("rlBtnBatal")?.addEventListener("click", () => {
  const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(
    document.getElementById("offcanvasRuangLingkup"),
  );

  offcanvas.hide();
});

document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("formRuangLingkup");

  const timSelect = document.getElementById("rl_tim");

  const kegiatanSelect = document.getElementById("rl_kegiatan");
  console.log("INIT TAHUN =", document.getElementById("rlTahun").value);

  if (!form) return;

  $('input[name="tahun"]').datepicker({
    format: "yyyy",
    minViewMode: 2,
    autoHide: true,
    zIndex: 9999,
  });
  console.log("DATEPICKER INSTANCE =", $("#rlTahun").data("datepicker"));
  console.log("JUMLAH INPUT TAHUN =", $('input[name="tahun"]').length);
  console.log("INIT TAHUN =", document.getElementById("rlTahun").value);

  timSelect.addEventListener("change", function () {
    cekRuangLingkup(this.value, document.getElementById("rlTahun").value);
  });

  $("#rlTahun").on("pick.datepicker", function () {
    setTimeout(() => {
      cekRuangLingkup(timSelect.value, this.value);
    }, 0);
  });

  form.addEventListener("submit", async function (e) {
    e.preventDefault();

    try {
      const formData = new FormData(form);

      if (timSelect.disabled) {
        formData.set("id_tim", timSelect.value);
      }

      formData.append(
        window.KONTEKS_CONFIG.csrf.name,
        window.KONTEKS_CONFIG.csrf.token,
      );

      const tahunInput = document.getElementById("rlTahun");

      $("#rlTahun").datepicker("hide");
      tahunInput.blur();

      document.activeElement?.blur();

      setTimeout(() => {
        console.log("ACTIVE =", document.activeElement);
      }, 100);

      const dp = $("#rlTahun").data("datepicker");

      if (dp) {
        dp.hide();
      }

      const confirm = await Swal.fire({
        title: "Simpan ruang lingkup?",
        text: "Draft konteks akan dibuat dan dilanjutkan ke halaman konteks.",
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Ya, simpan",
        cancelButtonText: "Batal",
        reverseButtons: true,
        customClass: {
          popup: "swal-mantis",
        },
      });

      if (!confirm.isConfirmed) return;

      const response = await fetch(RL_URL.createDraft, {
        method: "POST",
        headers: {
          "X-Requested-With": "XMLHttpRequest",
        },
        body: formData,
      });

      const result = await response.json();

      if (result.status === "success") {
        Swal.fire({
          icon: "success",
          title: "Berhasil",
          text: "Ruang lingkup berhasil disimpan.",
          confirmButtonText: "Lanjut",
          customClass: {
            popup: "swal-mantis",
          },
        }).then(() => {
          window.location.href = KONTEKS_CONFIG.url.show(result.id);
        });

        return;
      }

      Swal.fire({
        icon: "error",
        title: "Gagal",
        text: result.message || "Gagal menyimpan ruang lingkup.",
        customClass: {
          popup: "swal-mantis",
        },
      });
    } catch (err) {
      console.error(err);

      Swal.fire({
        icon: "error",
        title: "Terjadi Kesalahan",
        text: "Tidak dapat menyimpan ruang lingkup",
        customClass: {
          popup: "swal-mantis",
        },
      });
    }
  });

  document.getElementById("rlMode").value = "create";
  document.getElementById("rlBtnBatal")?.classList.remove("d-none");
  document.getElementById("rlBtnSimpan")?.classList.remove("d-none");
  document.getElementById("rlOffcanvasTitle").textContent =
    "Tambah Ruang Lingkup";
  // FILTER RUANG LINGKUP
  const filterForm = document.querySelector(".pk-filter-bar");

  if (filterForm) {
    // Select2 hanya untuk Tahun dan Tim Kerja
    $(filterForm)
      .find(".pk-filter-select2")
      .each(function () {
        if (!$(this).hasClass("select2-hidden-accessible")) {
          $(this).select2({
            width: "100%",
            minimumResultsForSearch: 0,
            placeholder: "Pilih...",
            allowClear: false,
            sorter: function (data) {
              return data.sort((a, b) =>
                a.text.localeCompare(b.text, "id", {
                  sensitivity: "base",
                }),
              );
            },
          });
        }
      });

    // Submit filter ketika pilihan berubah
    filterForm.querySelectorAll("select").forEach((select) => {
      $(select).on("change", function () {
        sessionStorage.setItem("pkScrollY", window.scrollY);
        filterForm.submit();
      });
    });
  }

  const resetBtn = document.querySelector(".pk-filter-reset");

  if (resetBtn) {
    resetBtn.addEventListener("click", () => {
      sessionStorage.setItem("pkScrollY", window.scrollY);

      window.location.href = window.location.pathname;
    });
  }
});

// PERTAHANKAN POSISI SCROLL
document.addEventListener("DOMContentLoaded", () => {
  console.log("SCROLL STORAGE =", sessionStorage.getItem("pkScrollY"));

  const scrollY = sessionStorage.getItem("pkScrollY");
  console.log("SCROLL STORAGE =", scrollY);

  if (scrollY) {
    console.log("RESTORE SCROLL =", scrollY);

    //window.scrollTo(0, parseInt(scrollY));
    setTimeout(() => {
      document.documentElement.scrollTop = parseInt(scrollY);
      document.body.scrollTop = parseInt(scrollY);
    }, 300);
    console.log("AFTER RESTORE =", window.scrollY);
    sessionStorage.removeItem("pkScrollY");
  }
});
