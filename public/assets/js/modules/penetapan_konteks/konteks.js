const KONTEKS_URL = window.KONTEKS_CONFIG?.url || {};
const KONTEKS_CSRF = window.KONTEKS_CONFIG?.csrf || {};
const roleOrder = {
  Pembina: 1,
  "Pimpinan Lembaga": 2,
  "Mitra Kerja Internal": 3,
  "Mitra Kerja Eksternal": 4,
};

function insertPemangkuGroup(container, group, role) {
  const groups = container.querySelectorAll(".pk-pemangku-group");

  let inserted = false;

  groups.forEach((existingGroup) => {
    if (inserted) return;

    const existingRole = existingGroup.dataset.role;

    const currentOrder = roleOrder[role] ?? 999;
    const existingOrder = roleOrder[existingRole] ?? 999;

    if (currentOrder < existingOrder) {
      container.insertBefore(group, existingGroup);
      inserted = true;
    }
  });

  if (!inserted) {
    container.appendChild(group);
  }
}
const KonteksModule = {
  init() {
    console.log("Konteks module loaded");

    this.initSelect2();
    this.initCascadingSasaran();
    this.initPeraturanCombobox();
    this.initPemangkuCombobox();
    this.initQuickCreatePemangku();
    this.initExistingPemangkuDelete();
    this.initExistingPeraturanDelete();
    this.initFormSubmit();
    this.initPreventEnterSubmit();
    this.initPemangkuSection();
    this.initPeraturanSection();
  },

  // SELECT2
  initSelect2() {
    const offcanvas = document.getElementById("offcanvasKonteks");
    if (!offcanvas) return;

    offcanvas.addEventListener("shown.bs.offcanvas", function () {
      KonteksModule.initStrukturOrganisasi();
    });

    offcanvas.addEventListener("shown.bs.offcanvas", function () {
      $(".pk-select-search").each(function () {
        if (!$(this).hasClass("select2-hidden-accessible")) {
          $(this).select2({
            width: "100%",
            dropdownParent: $("#offcanvasKonteks"),
            placeholder: "Pilih...",
            minimumResultsForSearch: 0,
          });
        }
      });
    });
  },

  // PEMILIK RISIKO
  loadProvinsiPemilik() {
    $.get(KONTEKS_URL.getPemilik, (res) => {
      if (!res) return;

      this.setPemilikRisiko(res);
    });
  },

  setPemilikRisiko(data) {
    document.getElementById("pkPemilikId").value = data.id || "";

    document.getElementById("pkPemilikNama").innerText = data.nama || "-";
    document.getElementById("pkPemilikNip").innerText = data.nip || "-";
    document.getElementById("pkPemilikJabatan").innerText = data.jabatan || "-";
  },

  clearPemilik() {
    document.getElementById("pkPemilikId").value = "";

    document.getElementById("pkPemilikNama").innerText = "-";
    document.getElementById("pkPemilikNip").innerText = "-";
    document.getElementById("pkPemilikJabatan").innerText = "-";
  },

  // SASARAN STRATEGIS - CASCADING DROPDOWN
  async initCascadingSasaran() {
    const tujuanSelect = document.getElementById("pkTujuanSelect");
    const sasaranSelect = document.getElementById("pkSasaranSelect");
    const indikatorSelect = document.getElementById("pkIndikatorSelect");
    const indikatorValue = document.getElementById("pkSasaranValue");

    if (
      !tujuanSelect ||
      !sasaranSelect ||
      !indikatorSelect ||
      !indikatorValue
    ) {
      return;
    }

    const mode = document.getElementById("pkMode")?.value || "create";
    const isViewMode = mode === "view";
    let isEditing = false;

    const selectedTujuan = tujuanSelect.dataset.selectedId || "";
    const selectedSasaran = sasaranSelect.dataset.selectedId || "";
    const selectedIndikator =
      indikatorValue.value || indikatorSelect.dataset.selectedId || "";

    const fillSelect = (select, data, placeholder, idField, textField) => {
      select.innerHTML = "";

      const optionDefault = document.createElement("option");
      optionDefault.value = "";
      optionDefault.textContent = placeholder;
      select.appendChild(optionDefault);

      data.forEach((item) => {
        const option = document.createElement("option");
        option.value = item[idField];
        option.textContent = item[textField];
        select.appendChild(option);
      });
    };

    // Tooltip berisi teks lengkap pilihan dropdown
    const updateSasaranTooltip = () => {
      [tujuanSelect, sasaranSelect, indikatorSelect].forEach((select) => {
        const selectedOption = select.options[select.selectedIndex];
        select.title = selectedOption?.value
          ? selectedOption.textContent.trim()
          : "";
      });
    };

    // Muat indikator berdasarkan sasaran
    const loadIndikator = async (idSasaran, selectedId = "") => {
      indikatorSelect.disabled = true;
      fillSelect(indikatorSelect, [], "Pilih Indikator");

      if (!idSasaran) {
        indikatorValue.value = "";
        return;
      }

      try {
        const response = await fetch(KONTEKS_URL.getIndikator(idSasaran));

        if (!response.ok) {
          throw new Error("Gagal mengambil data indikator");
        }

        const data = await response.json();

        fillSelect(
          indikatorSelect,
          data,
          "Pilih Indikator",
          "id_sasaran_strategis",
          "uraian_sasaran",
        );

        if (selectedId) {
          indikatorSelect.value = String(selectedId);
        }

        indikatorValue.value = indikatorSelect.value;
        indikatorSelect.disabled = isViewMode && !isEditing;
      } catch (error) {
        console.error("Gagal memuat indikator:", error);
        indikatorValue.value = "";
      }
    };

    // Muat sasaran berdasarkan tujuan
    const loadSasaran = async (
      idTujuan,
      selectedSasaranId = "",
      selectedIndikatorId = "",
    ) => {
      sasaranSelect.disabled = true;
      indikatorSelect.disabled = true;

      fillSelect(sasaranSelect, [], "Pilih Sasaran");
      fillSelect(indikatorSelect, [], "Pilih Indikator");
      indikatorValue.value = "";

      if (!idTujuan) {
        return;
      }

      try {
        const response = await fetch(KONTEKS_URL.getSasaran(idTujuan));

        if (!response.ok) {
          throw new Error("Gagal mengambil data sasaran");
        }

        const data = await response.json();

        fillSelect(
          sasaranSelect,
          data,
          "Pilih Sasaran",
          "id_sasaran",
          "uraian_sasaran",
        );

        if (selectedSasaranId) {
          sasaranSelect.value = String(selectedSasaranId);
        }

        sasaranSelect.disabled = isViewMode && !isEditing;

        if (sasaranSelect.value) {
          await loadIndikator(sasaranSelect.value, selectedIndikatorId);
        }
      } catch (error) {
        console.error("Gagal memuat sasaran:", error);
      }
    };

    // Ambil seluruh tujuan
    try {
      const response = await fetch(KONTEKS_URL.getTujuan);

      if (!response.ok) {
        throw new Error("Gagal mengambil data tujuan");
      }

      const data = await response.json();

      fillSelect(
        tujuanSelect,
        data,
        "Pilih Tujuan",
        "id_tujuan",
        "uraian_tujuan",
      );

      if (selectedTujuan) {
        tujuanSelect.value = String(selectedTujuan);

        await loadSasaran(selectedTujuan, selectedSasaran, selectedIndikator);
      }

      tujuanSelect.disabled = isViewMode && !isEditing;
    } catch (error) {
      console.error("Gagal memuat tujuan:", error);
    }

    // Ketika tujuan diganti
    tujuanSelect.addEventListener("change", async function () {
      await loadSasaran(this.value);
      updateSasaranTooltip();
    });

    // Ketika sasaran diganti
    sasaranSelect.addEventListener("change", async function () {
      await loadIndikator(this.value);
      updateSasaranTooltip();
    });

    // Ketika indikator dipilih
    indikatorSelect.addEventListener("change", function () {
      indikatorValue.value = this.value;
      updateSasaranTooltip();
    });

    // Tooltip saat pertama kali data selesai dimuat
    updateSasaranTooltip();

    // TOMBOL EDIT SASARAN STRATEGIS
    const btnEdit = document.getElementById("btnEditSasaranStrategis");
    const btnBatal = document.getElementById("btnBatalSasaranStrategis");
    const btnSimpan = document.getElementById("btnSimpanSasaranStrategis");

    const section = document.getElementById("sectionSasaranStrategis");

    const nilaiAwal = {
      tujuan: selectedTujuan,
      sasaran: selectedSasaran,
      indikator: selectedIndikator,
    };

    // Klik Edit
    btnEdit?.addEventListener("click", function () {
      isEditing = true;

      tujuanSelect.disabled = false;
      sasaranSelect.disabled = !tujuanSelect.value;
      indikatorSelect.disabled = !sasaranSelect.value;

      btnEdit.classList.add("d-none");
      btnBatal?.classList.remove("d-none");
      btnSimpan?.classList.remove("d-none");
    });

    // Klik Batal
    btnBatal?.addEventListener("click", async function () {
      isEditing = false;

      tujuanSelect.value = nilaiAwal.tujuan;

      await loadSasaran(
        nilaiAwal.tujuan,
        nilaiAwal.sasaran,
        nilaiAwal.indikator,
      );

      tujuanSelect.disabled = true;
      sasaranSelect.disabled = true;
      indikatorSelect.disabled = true;

      indikatorValue.value = nilaiAwal.indikator;

      btnEdit.classList.remove("d-none");
      btnBatal.classList.add("d-none");
      btnSimpan.classList.add("d-none");
    });

    // Klik Simpan
    btnSimpan?.addEventListener("click", function () {
      const idKonteks = document.getElementById("pkId")?.value || "";
      const idIndikator = indikatorValue.value;

      PkAlert.confirm({
        text: "Simpan perubahan Sasaran Strategis?",
        confirmText: "Simpan",
      }).then((result) => {
        if (!result.isConfirmed) return;

        PkAjax.post({
          url: section.dataset.saveUrl,
          data: {
            id_konteks: idKonteks,
            id_sasaran_strategis: idIndikator,
          },
          onSuccess(res) {
            if (res.status !== "success") {
              PkAlert.warning({
                text: res.message || "Gagal menyimpan Sasaran Strategis.",
              });
              return;
            }

            PkAlert.success({
              text: res.message || "Sasaran Strategis berhasil diperbarui.",
            }).then(() => window.location.reload());
          },
        });
      });
    });
  },

  // PERATURAN MULTI SELECT
  initPeraturanCombobox() {
    const tags = document.getElementById("pkPeraturanTags");

    Combobox.init({
      boxId: "pkPeraturanBox",
      inputId: "pkPeraturanInput",
      hiddenId: null,
      optionsSelector: ".pk-option",
      allowCreate: true,

      onCreate: async (keyword) => {
        try {
          const formData = new FormData();

          formData.append("nama_peraturan", keyword);

          const response = await fetch(window.PERATURAN_CONFIG.storeQuick, {
            method: "POST",
            headers: {
              "X-Requested-With": "XMLHttpRequest",
            },
            body: formData,
          });

          const result = await response.json();

          if (result.status !== "success") return;

          const data = result.data;

          const option = document.createElement("div");

          option.className = "pk-option";

          option.dataset.value = data.id_peraturan;

          option.innerText = data.nama_peraturan;

          document
            .querySelector("#pkPeraturanBox .pk-combobox-options")
            .prepend(option);

          KonteksModule.addPeraturanTag(data.id_peraturan, data.nama_peraturan);
          document.getElementById("pkPeraturanInput").value = "";

          const createOption = document.querySelector(
            "#pkPeraturanBox .pk-option-create",
          );

          if (createOption) {
            createOption.style.display = "none";
          }
        } catch (err) {
          console.error(err);
        }
      },

      onSelect: (value, text) => {
        KonteksModule.addPeraturanTag(value, text);
      },
    });
  },

  reindexPeraturan() {
    const items = document.querySelectorAll("#pkPeraturanTags .pk-law-item");

    items.forEach((el, i) => {
      const num = el.querySelector(".pk-law-number");
      if (num) num.innerText = i + 1 + ".";
    });
  },

  addPemangkuTag(value, text, role) {
    const container = document.getElementById("pkPemangkuTags");

    if (container.querySelector(`[data-id="${value}"]`)) return;

    let group = container.querySelector(
      `.pk-pemangku-group[data-role="${role.replace(/"/g, '\\"')}"]`,
    );

    if (!group) {
      group = document.createElement("div");
      group.className = "pk-pemangku-group";
      group.dataset.role = role;

      group.innerHTML = `
      <div class="pk-pemangku-title">${role}</div>
      <div class="pk-pemangku-items"></div>
    `;

      insertPemangkuGroup(container, group, role);
    }

    const list = group.querySelector(".pk-pemangku-items");

    const item = document.createElement("div");
    item.className = "pk-pemangku-item pk-editable";
    item.dataset.id = value;

    item.innerHTML = `
    <span>${text}</span>
    <span class="pk-tag-remove">×</span>
  `;

    const hidden = document.createElement("input");
    hidden.type = "hidden";
    hidden.name = "pemangku[]";
    hidden.value = value;

    item.appendChild(hidden);

    list.appendChild(item);

    const option = document.querySelector(
      `#pkPemangkuBox .pk-option[data-value="${value}"]`,
    );

    item.querySelector(".pk-tag-remove").onclick = function () {
      if (option) option.style.display = "";

      item.remove();

      if (list.children.length === 0) {
        group.remove();
      }
    };

    if (option) option.style.display = "none";

    document.getElementById("pkPemangkuInput").value = "";
  },

  addPeraturanTag(id, nama) {
    const tags = document.getElementById("pkPeraturanTags");

    if (tags.querySelector(`[data-id="${id}"]`)) return;

    const index = tags.querySelectorAll(".pk-law-item").length + 1;

    const tag = document.createElement("div");

    tag.className = "pk-law-item";
    tag.dataset.id = id;

    tag.innerHTML = `
      <div class="pk-law-number">${index}.</div>
      <div class="pk-law-title">${nama}</div>
      <span class="pk-tag-remove">×</span>
  `;

    const hidden = document.createElement("input");
    hidden.type = "hidden";
    hidden.name = "peraturan[]";
    hidden.value = id;

    tag.appendChild(hidden);

    tags.appendChild(tag);

    const option = document.querySelector(
      `#pkPeraturanBox .pk-option[data-value="${id}"]`,
    );

    if (option) {
      option.style.display = "none";
    }

    tag.querySelector(".pk-tag-remove").onclick = () => {
      tag.remove();

      if (option) {
        option.style.display = "";
      }

      KonteksModule.reindexPeraturan();
    };

    KonteksModule.reindexPeraturan();
  },

  initExistingPeraturanDelete() {
    document
      .querySelectorAll("#pkPeraturanTags .pk-tag-remove")
      .forEach((btn) => {
        btn.onclick = function () {
          const tag = this.closest(".pk-law-item");

          tag.remove();

          KonteksModule.reindexPeraturan();
        };
      });
  },

  // PEMANGKU TAG INPUT
  initPemangkuCombobox() {
    const container = document.getElementById("pkPemangkuTags");
    const roleOrder = {
      Pembina: 1,
      "Pimpinan Lembaga": 2,
      "Mitra Kerja Internal": 3,
      "Mitra Kerja Eksternal": 4,
    };

    Combobox.init({
      boxId: "pkPemangkuBox",
      inputId: "pkPemangkuInput",
      hiddenId: null,
      optionsSelector: ".pk-option",

      allowCreate: true,

      onCreate: (keyword) => {
        console.log("KEYWORD =", keyword);
        const namaInput = document.getElementById("pmQuickNama");
        console.log("INPUT =", namaInput);
        if (namaInput) {
          namaInput.value = keyword;
        }

        //document.getElementById("pmQuickNama").value = keyword;

        //document.getElementById("pmQuickHubungan").value = "";

        bootstrap.Offcanvas.getOrCreateInstance(
          document.getElementById("offcanvasCreatePemangku"),
        ).show();

        setTimeout(() => {
          console.log(
            "AFTER SHOW =",
            document.getElementById("pmQuickNama")?.value,
          );
        }, 100);
      },

      onSelect: (value, text) => {
        if (container.querySelector(`[data-id="${value}"]`)) return;

        const option = document.querySelector(
          `#pkPemangkuBox .pk-option[data-value="${value}"]`,
        );
        const role = option?.dataset.role || "";

        let group = container.querySelector(
          `.pk-pemangku-group[data-role="${role.replace(/"/g, '\\"')}"]`,
        );

        if (!group) {
          group = document.createElement("div");
          group.className = "pk-pemangku-group";
          group.dataset.role = role;
          group.innerHTML = `
            <div class="pk-pemangku-title">${role}</div>
            <div class="pk-pemangku-items"></div>
          `;
          //container.appendChild(group);
          insertPemangkuGroup(container, group, role);
        }

        const list = group.querySelector(".pk-pemangku-items");

        const item = document.createElement("div");
        item.className = "pk-pemangku-item pk-editable";
        item.dataset.id = value;
        item.innerHTML = `
          <span>${text}</span>
          <span class="pk-tag-remove">×</span>
        `;

        const hidden = document.createElement("input");
        hidden.type = "hidden";
        hidden.name = "pemangku[]";
        hidden.value = value;
        item.appendChild(hidden);

        list.appendChild(item);

        item.querySelector(".pk-tag-remove").onclick = function () {
          if (option) option.style.display = "";
          item.remove();
          if (list.children.length === 0) {
            group.remove();
          }
        };

        if (option) option.style.display = "none";

        document.getElementById("pkPemangkuInput").value = "";
      },
    });
  },

  initQuickCreatePemangku() {
    const form = document.getElementById("pmQuickCreateForm");

    if (!form) return;

    form.addEventListener("submit", async (e) => {
      e.preventDefault();

      const formData = new FormData(form);

      try {
        const response = await fetch(window.PEMANGKU_QUICK_CONFIG.store, {
          method: "POST",
          headers: {
            "X-Requested-With": "XMLHttpRequest",
          },
          body: formData,
        });

        const result = await response.json();

        console.log(result);

        if (result.status === "success") {
          const data = result.data;

          const optionsContainer = document.querySelector(
            "#pkPemangkuBox .pk-combobox-options",
          );

          const option = document.createElement("div");

          option.className = "pk-option";
          option.dataset.value = data.id_pemangku;
          option.dataset.role = data.hubungan;
          option.innerText = data.nama_instansi;

          optionsContainer.prepend(option);

          KonteksModule.addPemangkuTag(
            data.id_pemangku,
            data.nama_instansi,
            data.hubungan,
          );

          const offcanvas = bootstrap.Offcanvas.getInstance(
            document.getElementById("offcanvasCreatePemangku"),
          );

          offcanvas?.hide();

          document.getElementById("pkPemangkuInput").value = "";

          form.reset();
        }
      } catch (err) {
        console.error(err);
      }
    });
  },

  initExistingPemangkuDelete() {
    document
      .querySelectorAll("#pkPemangkuTags .pk-tag-remove")
      .forEach((btn) => {
        btn.onclick = function () {
          const item = this.closest(".pk-pemangku-item");
          const group = this.closest(".pk-pemangku-group");

          item.remove();

          const list = group.querySelector(".pk-pemangku-items");

          if (list.children.length === 0) {
            group.remove();
          }
        };
      });
  },

  initPemangkuSection() {
    const section = document.getElementById("sectionPemangku");
    if (!section) return;

    const tbody = section.querySelector("#bodyPemangku");
    const template = document.getElementById("templateBarisPemangku");
    const btnTambah = document.getElementById("btnTambahPemangku");
    const btnSimpanSemua = document.getElementById("btnSimpanSemuaPemangku");

    if (!tbody || !template || !btnTambah) return;

    const idKonteks = document.getElementById("pkId")?.value || "";

    const updateNomor = () => {
      tbody.querySelectorAll("tr:not(.baris-kosong)").forEach((row, index) => {
        const nomor = row.querySelector(".nomor-pemangku");
        if (nomor) nomor.textContent = index + 1;
      });
    };

    const updateTombolSimpanSemua = () => {
      if (!btnSimpanSemua) return;

      const jumlahBaru = tbody.querySelectorAll('tr[data-is-new="1"]').length;

      btnSimpanSemua.classList.toggle("d-none", jumlahBaru === 0);
    };

    const barisBaru = () => [...tbody.querySelectorAll("tr[data-is-new='1']")];

    const tampilkanKosong = () => {
      if (tbody.querySelector("tr:not(.baris-kosong)")) return;

      tbody.innerHTML = `
            <tr class="baris-kosong">
             <td colspan="4" class="text-center text-muted">
                    Belum ada pemangku kepentingan.
                </td>
            </tr>
        `;
    };

    const setModeBaris = (row, edit) => {
      row.querySelectorAll(".pemangku-display").forEach((el) => {
        el.classList.toggle("d-none", edit);
      });

      row.querySelectorAll(".pemangku-editor").forEach((el) => {
        el.classList.toggle("d-none", !edit);
      });

      row.querySelectorAll(".pemangku-editor [data-field]").forEach((el) => {
        el.disabled = !edit;
      });
    };

    const toggleNamaLainnya = (row) => {
      const select = row.querySelector(".pk-nama-select");
      const input = row.querySelector(".pk-nama-lainnya");

      if (!select || !input) return;

      const nama = select.options[select.selectedIndex]?.text.trim();
      const isOther = nama === "Lainnya, sebutkan ...";

      input.style.display = isOther ? "" : "none";
      input.disabled = !isOther;

      if (!isOther) input.value = "";
    };

    const setHubunganOtomatis = (row) => {
      const namaSelect = row.querySelector(".pk-nama-select");
      const hubunganSelect = row.querySelector('[data-field="hubungan"]');

      if (!namaSelect || !hubunganSelect) return;

      const nama = namaSelect.options[namaSelect.selectedIndex]?.text.trim();

      const mappingHubungan = {
        "Kepala dan Wakil Kepala BPS": "Pimpinan Tinggi",
        "Sekretaris Utama BPS": "Pemilik Risiko Entitas BPS",
        "BPS Provinsi/Kabupaten/Kota": "Stakeholder Internal",
        "Pegawai BPS": "Stakeholder Internal",
        "Mitra Statistik": "Stakeholder Eksternal",
        "Masyarakat (Responden)": "Stakeholder Eksternal",
        "Masyarakat (Pengguna Data)": "Stakeholder Eksternal",
      };

      const hubungan = mappingHubungan[nama];

      if (hubungan) {
        $(hubunganSelect).val(hubungan);
        $(hubunganSelect).prop("disabled", true);
      } else {
        $(hubunganSelect).val("");
        $(hubunganSelect).prop("disabled", false);
      }

      $(hubunganSelect).trigger("change");
    };

    const aturTombol = (row, mode) => {
      const aksi = row.querySelector("td:last-child");
      if (!aksi) return;

      const isNew = row.dataset.isNew === "1";

      if (mode === "edit" && isNew) {
        aksi.innerHTML = `
      <div class="d-flex justify-content-center gap-1">
        <button type="button"
          class="btn btn-sm btn-outline-secondary btn-batal-pemangku"
          title="Batal">
          <i class="ti ti-x"></i>
        </button>
      </div>
    `;
        return;
      }

      if (mode === "edit") {
        aksi.innerHTML = `
      <div class="d-flex justify-content-center gap-1">
        <button type="button"
          class="btn btn-sm btn-primary btn-simpan-pemangku"
          title="Simpan">
          <i class="ti ti-check"></i>
        </button>
        <button type="button"
          class="btn btn-sm btn-outline-secondary btn-batal-pemangku"
          title="Batal">
          <i class="ti ti-x"></i>
        </button>
      </div>
    `;
      } else {
        aksi.innerHTML = `
      <div class="d-flex justify-content-center gap-1">
        <button type="button"
          class="btn btn-sm btn-outline-secondary btn-edit-pemangku"
          title="Edit">
          <i class="ti ti-pencil"></i>
        </button>
        <button type="button"
          class="btn btn-sm btn-outline-danger btn-delete-pemangku"
          title="Hapus">
          <i class="ti ti-trash"></i>
        </button>
      </div>
    `;
      }
    };

    const mulaiEdit = (row) => {
      row.dataset.original = row.innerHTML;
      row.dataset.isNew = row.dataset.id ? "0" : "1";

      setModeBaris(row, true);
      toggleNamaLainnya(row);
      aturTombol(row, "edit");

      setTimeout(() => {
        row.querySelectorAll(".pemangku-editor select").forEach((select) => {
          if ($(select).hasClass("select2-hidden-accessible")) {
            $(select).select2("destroy");
          }

          $(select).select2({
            width: "100%",
            placeholder: "Cari atau pilih...",
            minimumResultsForSearch: 0,
            dropdownParent: $(document.body),
          });
        });

        // Jalankan pemetaan setelah Select2 selesai dibuat
        setHubunganOtomatis(row);
      }, 100);
    };

    const batalEdit = (row) => {
      if (row.dataset.isNew === "1") {
        row.querySelectorAll("select").forEach((select) => {
          if ($(select).hasClass("select2-hidden-accessible")) {
            $(select).select2("destroy");
          }
        });

        row.remove();
      } else {
        row.innerHTML = row.dataset.original;
      }

      tampilkanKosong();
      updateNomor();
      updateTombolSimpanSemua();
    };

    const ambilDataBaris = (row) => {
      const idPemangku =
        row.querySelector('[data-field="id_pemangku"]')?.value || "";

      const hubungan =
        row.querySelector('[data-field="hubungan"]')?.value || "";

      const namaLainnya =
        row.querySelector('[data-field="nama_lainnya"]')?.value.trim() || "";

      const select = row.querySelector(".pk-nama-select");
      const namaTerpilih = select?.options[select.selectedIndex]?.text.trim();

      if (!idPemangku || !hubungan) {
        PkAlert.warning({
          text: "Nama/Instansi dan Hubungan wajib diisi.",
        });
        return null;
      }

      if (namaTerpilih === "Lainnya, sebutkan ..." && !namaLainnya) {
        PkAlert.warning({
          text: "Nama instansi lainnya wajib diisi.",
        });
        return null;
      }

      return {
        id_konteks: idKonteks,
        id_pemangku: idPemangku,
        hubungan,
        nama_lainnya: namaLainnya,
      };
    };

    const simpanBaris = (row) => {
      const data = ambilDataBaris(row);
      if (!data) return;

      const id = row.dataset.id;

      PkAjax.post({
        url: KONTEKS_URL.updatePemangkuRow(id),
        data,
        onSuccess(res) {
          if (res.status !== "success") {
            PkAlert.warning({
              text: res.message || "Gagal menyimpan perubahan.",
            });
            return;
          }

          PkAlert.success({
            text: res.message || "Data berhasil diperbarui.",
          }).then(() => window.location.reload());
        },
      });
    };

    // Tambah baris baru
    btnTambah.addEventListener("click", () => {
      tbody.querySelector(".baris-kosong")?.remove();

      const row = template.content.firstElementChild.cloneNode(true);

      row.dataset.id = "";
      row.dataset.isNew = "1";

      tbody.appendChild(row);

      mulaiEdit(row);
      updateNomor();
      updateTombolSimpanSemua();
    });

    // Perubahan Nama/Instansi melalui Select2
    $(tbody).on("change", ".pk-nama-select", function () {
      const row = this.closest("tr");

      toggleNamaLainnya(row);
      setHubunganOtomatis(row);
    });

    // Tombol aksi per baris
    tbody.addEventListener("click", (event) => {
      const row = event.target.closest("tr");
      if (!row) return;

      if (event.target.closest(".btn-edit-pemangku")) {
        mulaiEdit(row);
        return;
      }

      if (event.target.closest(".btn-batal-pemangku")) {
        batalEdit(row);
        return;
      }

      if (event.target.closest(".btn-simpan-pemangku")) {
        simpanBaris(row);
        return;
      }

      // Hapus pemangku per baris
      if (event.target.closest(".btn-delete-pemangku")) {
        const id = row.dataset.id;
        if (!id) return;

        PkAlert.warning({
          title: "Hapus pemangku dari konteks?",
          text: "Data master pemangku tidak akan dihapus.",
          confirmText: "Hapus",
        }).then((result) => {
          if (!result.isConfirmed) return;

          PkAjax.post({
            url: KONTEKS_URL.deletePemangkuRow(id),
            data: { id_konteks: idKonteks },
            onSuccess(res) {
              if (res.status !== "success") {
                PkAlert.warning({
                  text: res.message || "Gagal menghapus pemangku.",
                });
                return;
              }

              row.remove();
              tampilkanKosong();
              updateNomor();
              updateTombolSimpanSemua();

              PkAlert.success({
                text: res.message || "Pemangku berhasil dihapus.",
              });
            },
          });
        });
      }
    });

    // Simpan semua baris baru sekaligus
    btnSimpanSemua?.addEventListener("click", () => {
      const rows = barisBaru();

      if (rows.length === 0) return;

      const dataRows = [];

      for (const row of rows) {
        const data = ambilDataBaris(row);
        if (!data) return;

        dataRows.push({
          id_pemangku: data.id_pemangku,
          hubungan: data.hubungan,
          nama_lainnya: data.nama_lainnya,
        });
      }

      PkAlert.confirm({
        title: "Simpan semua pemangku?",
        text: `${dataRows.length} baris baru akan disimpan.`,
        confirmText: "Simpan Semua",
      }).then((result) => {
        if (!result.isConfirmed) return;

        PkAjax.post({
          url: KONTEKS_URL.storePemangkuBatch,
          data: {
            id_konteks: idKonteks,
            rows: JSON.stringify(dataRows),
          },
          onSuccess(res) {
            if (res.status !== "success") {
              PkAlert.warning({
                text: res.message || "Gagal menyimpan data.",
              });
              return;
            }

            PkAlert.success({
              text: res.message || "Semua pemangku berhasil disimpan.",
            }).then(() => window.location.reload());
          },
        });
      });
    });

    updateNomor();
    updateTombolSimpanSemua();
  },

  initPeraturanSection() {
    const section = document.getElementById("sectionPeraturan");
    if (!section) return;

    const tbody = section.querySelector("#bodyPeraturan");
    const btnTambah = document.getElementById("btnTambahPeraturan");
    const btnSimpanSemua = document.getElementById("btnSimpanSemuaPeraturan");
    const template = document.getElementById("templateBarisPeraturan");

    if (!tbody || !template) return;

    const idKonteks = document.getElementById("pkId")?.value || "";

    const barisBaru = () => [...tbody.querySelectorAll('tr[data-is-new="1"]')];

    const updateNomor = () => {
      tbody.querySelectorAll("tr:not(.baris-kosong)").forEach((row, index) => {
        const nomor = row.querySelector(".nomor-peraturan");
        if (nomor) nomor.textContent = index + 1;
      });
    };

    const updateTombolSimpanSemua = () => {
      if (!btnSimpanSemua) return;
      btnSimpanSemua.classList.toggle("d-none", barisBaru().length === 0);
    };

    const tampilkanKosong = () => {
      if (tbody.querySelector("tr:not(.baris-kosong)")) return;

      tbody.innerHTML = `
      <tr class="baris-kosong">
        <td colspan="${btnTambah ? 3 : 2}" class="text-center text-muted">
          Belum ada peraturan terkait.
        </td>
      </tr>
    `;
    };

    const toggleLainnya = (row) => {
      const select = row.querySelector('[data-field="id_peraturan"]');
      const input = row.querySelector('[data-field="nama_peraturan_custom"]');

      if (!select || !input) return;

      const isOther = select.value === "__other__";

      input.style.display = isOther ? "" : "none";
      input.disabled = !isOther;

      if (!isOther) input.value = "";
    };

    const setModeBaris = (row, edit) => {
      row.querySelectorAll(".peraturan-display").forEach((el) => {
        el.classList.toggle("d-none", edit);
      });

      row.querySelectorAll(".peraturan-editor").forEach((el) => {
        el.classList.toggle("d-none", !edit);
      });

      row.querySelectorAll(".peraturan-editor [data-field]").forEach((el) => {
        el.disabled = !edit;
      });

      toggleLainnya(row);
    };

    const hancurkanSelect2 = (row) => {
      row.querySelectorAll("select").forEach((select) => {
        if ($(select).hasClass("select2-hidden-accessible")) {
          $(select).select2("destroy");
        }
      });
    };

    const aturTombol = (row, mode) => {
      const aksi = row.querySelector("td:last-child");
      if (!aksi) return;

      const isNew = row.dataset.isNew === "1";

      if (mode === "edit" && isNew) {
        aksi.innerHTML = `
        <div class="d-flex justify-content-center gap-1">
          <button type="button"
            class="btn btn-sm btn-outline-secondary btn-batal-peraturan"
            title="Batal">
            <i class="ti ti-x"></i>
          </button>
        </div>
      `;
        return;
      }

      aksi.innerHTML =
        mode === "edit"
          ? `
        <div class="d-flex justify-content-center gap-1">
          <button type="button"
            class="btn btn-sm btn-primary btn-simpan-peraturan"
            title="Simpan">
            <i class="ti ti-check"></i>
          </button>
          <button type="button"
            class="btn btn-sm btn-outline-secondary btn-batal-peraturan"
            title="Batal">
            <i class="ti ti-x"></i>
          </button>
        </div>
      `
          : `
        <div class="d-flex justify-content-center gap-1">
          <button type="button"
            class="btn btn-sm btn-outline-primary btn-edit-peraturan"
            title="Edit">
            <i class="ti ti-pencil"></i>
          </button>
          <button type="button"
            class="btn btn-sm btn-outline-danger btn-delete-peraturan"
            title="Hapus">
            <i class="ti ti-trash"></i>
          </button>
        </div>
      `;
    };

    const mulaiEdit = (row) => {
      row.dataset.original = row.innerHTML;
      row.dataset.isNew = row.dataset.id ? "0" : "1";

      setModeBaris(row, true);
      aturTombol(row, "edit");

      const select = row.querySelector('[data-field="id_peraturan"]');

      if (select && !$(select).hasClass("select2-hidden-accessible")) {
        $(select).select2({
          width: "100%",
          placeholder: "Cari atau pilih peraturan...",
          minimumResultsForSearch: 0,
          dropdownParent: $(document.body),
        });
      }
    };

    const batalEdit = (row) => {
      hancurkanSelect2(row);

      if (row.dataset.isNew === "1") {
        row.remove();
      } else {
        row.innerHTML = row.dataset.original;
      }

      tampilkanKosong();
      updateNomor();
      updateTombolSimpanSemua();
    };

    // Ambil data satu baris baru
    const ambilDataBaris = (row) => {
      const idPeraturan =
        row.querySelector('[data-field="id_peraturan"]')?.value || "";

      const namaCustom =
        row
          .querySelector('[data-field="nama_peraturan_custom"]')
          ?.value.trim() || "";

      if (!idPeraturan) {
        PkAlert.warning({
          text: "Silakan pilih peraturan terlebih dahulu.",
        });
        return null;
      }

      if (idPeraturan === "__other__" && !namaCustom) {
        PkAlert.warning({
          text: "Nama peraturan lainnya wajib diisi.",
        });
        return null;
      }

      return {
        id_peraturan: idPeraturan === "__other__" ? null : idPeraturan,
        nama_peraturan_lainnya: idPeraturan === "__other__" ? namaCustom : null,
      };
    };

    // Simpan perubahan untuk baris lama saja
    const simpanBaris = (row) => {
      const data = ambilDataBaris(row);
      if (!data) return;

      const id = row.dataset.id;
      if (!id) return;

      PkAjax.post({
        url: KONTEKS_URL.updatePeraturan(id),
        data: {
          id_konteks: idKonteks,
          ...data,
        },
        onSuccess(res) {
          if (res.status !== "success") {
            PkAlert.warning({
              text: res.message || "Gagal menyimpan perubahan peraturan.",
            });
            return;
          }

          PkAlert.success({
            text: res.message || "Peraturan berhasil diperbarui.",
          }).then(() => window.location.reload());
        },
      });
    };

    // Tambah banyak baris baru
    btnTambah?.addEventListener("click", () => {
      tbody.querySelector(".baris-kosong")?.remove();

      const row = template.content.firstElementChild.cloneNode(true);

      row.dataset.id = "";
      row.dataset.isNew = "1";

      tbody.appendChild(row);

      mulaiEdit(row);
      updateNomor();
      updateTombolSimpanSemua();
    });

    // Perubahan dropdown
    $(tbody).on("change", '[data-field="id_peraturan"]', function () {
      toggleLainnya(this.closest("tr"));
    });

    // Aksi per baris
    tbody.addEventListener("click", (event) => {
      const row = event.target.closest("tr");
      if (!row) return;

      if (event.target.closest(".btn-edit-peraturan")) {
        mulaiEdit(row);
        return;
      }

      if (event.target.closest(".btn-batal-peraturan")) {
        batalEdit(row);
        return;
      }

      if (event.target.closest(".btn-simpan-peraturan")) {
        simpanBaris(row);
        return;
      }

      if (event.target.closest(".btn-delete-peraturan")) {
        const id = row.dataset.id;
        if (!id) return;

        PkAlert.warning({
          title: "Hapus peraturan dari konteks?",
          text: "Data master peraturan tidak akan dihapus.",
          confirmText: "Hapus",
        }).then((result) => {
          if (!result.isConfirmed) return;

          PkAjax.post({
            url: KONTEKS_URL.deletePeraturan(id),
            data: { id_konteks: idKonteks },
            onSuccess(res) {
              if (res.status !== "success") {
                PkAlert.warning({
                  text: res.message || "Gagal menghapus peraturan.",
                });
                return;
              }

              row.remove();
              tampilkanKosong();
              updateNomor();

              PkAlert.success({
                text: res.message || "Peraturan berhasil dihapus.",
              });
            },
          });
        });
      }
    });

    // Simpan seluruh baris baru sekaligus
    btnSimpanSemua?.addEventListener("click", () => {
      const rows = barisBaru();

      if (rows.length === 0) return;

      const dataRows = [];

      for (const row of rows) {
        const data = ambilDataBaris(row);
        if (!data) return;

        dataRows.push(data);
      }

      PkAlert.confirm({
        title: "Simpan semua peraturan?",
        text: `${dataRows.length} peraturan baru akan disimpan.`,
        confirmText: "Simpan Semua",
      }).then((result) => {
        if (!result.isConfirmed) return;

        PkAjax.post({
          url: KONTEKS_URL.storePeraturanBatch,
          data: {
            id_konteks: idKonteks,
            rows: JSON.stringify(dataRows),
          },
          onSuccess(res) {
            if (res.status !== "success") {
              PkAlert.warning({
                text: res.message || "Gagal menyimpan peraturan.",
              });
              return;
            }

            PkAlert.success({
              text: res.message || "Semua peraturan berhasil disimpan.",
            }).then(() => window.location.reload());
          },
        });
      });
    });

    updateNomor();
    updateTombolSimpanSemua();
  },

  // FORM SUBMIT (CREATE / UPDATE)
  initFormSubmit() {
    const form = document.getElementById("pkFormKonteks");
    if (!form) return;

    form.addEventListener("submit", function (e) {
      e.preventDefault();

      PkAlert.confirm({
        text: "Simpan data konteks ini?",
        confirmText: "Simpan",
      }).then((result) => {
        if (!result.isConfirmed) return;

        const mode = document.getElementById("pkMode")?.value || "create";

        const url = mode === "edit" ? KONTEKS_URL.update : KONTEKS_URL.store;

        console.log("MODE =", mode);
        console.log("URL =", url);
        console.log($(form).serialize());

        PkAjax.post({
          url,
          data: $(form).serialize(),

          onSuccess(res) {
            if (res.status !== "success") return;

            PkAlert.success({
              text: res.message,
            }).then(() => {
              if (res.redirect) {
                window.location.href = res.redirect;
              }
            });
          },
        });
      });
    });
  },

  // DELETE
  deleteKonteks(id) {
    PkAlert.warning({
      title: "Hapus data ini?",
      text: "Data yang dihapus tidak bisa dikembalikan.",
      confirmText: "Hapus",
    }).then((result) => {
      if (!result.isConfirmed) return;

      PkAjax.post({
        url: KONTEKS_URL.delete,
        data: { id_konteks: id },
        onSuccess(res) {
          if (res.status !== "success") return;
          bootstrap.Offcanvas.getInstance(
            document.getElementById("offcanvasKonteks"),
          )?.hide();
          KonteksModule.refreshTable();
          PkAlert.success({ title: "Terhapus", text: res.message });
        },
      });
    });
  },

  // REFRESH TABLE (AJAX)
  refreshTable() {
    $.get(KONTEKS_URL.table, function (html) {
      $("#pkKonteksTableWrapper").html(html);
    });
  },

  initPreventEnterSubmit() {
    const form = document.getElementById("pkFormKonteks");
    if (!form) return;

    form.addEventListener("keydown", function (e) {
      if (e.key !== "Enter") return;

      const openDropdown = form.querySelector(".pk-combobox-dropdown.open");
      if (!openDropdown) {
        e.preventDefault();
        e.stopPropagation();
      }
    });
  },
};

// INIT
$(document).ready(function () {
  KonteksModule.init();
});
