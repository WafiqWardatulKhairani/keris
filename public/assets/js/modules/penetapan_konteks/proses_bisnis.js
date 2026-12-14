const PROSES_URL = window.PROSES_CONFIG || {};

document.addEventListener("DOMContentLoaded", () => {
    const offcanvasEl = document.getElementById("offcanvasProsesBisnis");
    const form = document.getElementById("pbForm");

    if (!offcanvasEl || !form) return;

    const bsOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);

    const currentUser = window.APP_USER || {};
    const activeKonteks = window.APP_KONTEKS || {};

    const role = currentUser.role || "";
    const isAdmin = role === "admin";
    const isOperator = role === "operator";

    let userTim = Array.isArray(currentUser.tim)
        ? currentUser.tim.map(tim =>
            typeof tim === "object" && tim !== null
                ? String(tim.id_tim)
                : String(tim)
        )
        : [];

    if (userTim.length === 0 && currentUser.id_tim) {
        userTim = [String(currentUser.id_tim)];
    }

    const canManage =
        isAdmin ||
        (isOperator && userTim.includes(String(activeKonteks.id_tim)));

    const getEl = id => document.getElementById(id);

    const pbId = getEl("pbId");
    const pbIdSasaran = getEl("pbIdSasaran");
    const pbMode = getEl("pbMode");
    const pbProses = getEl("pbProses");
    const pbDeskripsi = getEl("pbDeskripsi");
    const pbSasaran = getEl("pbSasaran");
    const pbJenis = getEl("pbJenis");

    let originalData = null;

    function setCreateMode() {
        pbMode.value = "create";
        getEl("pbTitle").textContent = "Tambah Proses Bisnis";

        pbProses.disabled = false;
        pbDeskripsi.readOnly = false;
        pbSasaran.readOnly = false;

        getEl("pbBtnSave")?.classList.toggle("d-none", !canManage);
        getEl("pbBtnBatal")?.classList.toggle("d-none", !canManage);
    }

    function setViewMode() {
        pbMode.value = "view";
        getEl("pbTitle").textContent = "Detail Proses Bisnis";

        pbProses.disabled = true;
        pbDeskripsi.readOnly = true;
        pbSasaran.readOnly = true;

        getEl("pbBtnSave")?.classList.add("d-none");
        getEl("pbBtnBatal")?.classList.add("d-none");
    }

    function setEditMode() {
        if (!canManage) return;

        pbMode.value = "edit";
        getEl("pbTitle").textContent = "Edit Proses Bisnis";

        pbProses.disabled = false;
        pbDeskripsi.readOnly = false;
        pbSasaran.readOnly = false;

        getEl("pbBtnSave")?.classList.remove("d-none");
        getEl("pbBtnBatal")?.classList.remove("d-none");
    }

    function resetForm() {
        form.reset();

        pbId.value = "";
        pbIdSasaran.value = "";
        pbJenis.value = "";
        pbSasaran.value = "";

        originalData = null;

        setCreateMode();
    }

    async function openDetail(id, jenisAwal = "") {
        if (!id) return;

        try {
            const response = await fetch(PROSES_URL.detail(id), {
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            const result = await response.json();

            if (!response.ok || result.status !== "success") {
                PkAlert.error({
                    text: result.message || "Gagal memuat data."
                });
                return;
            }

            const data = result.data;

            originalData = {
                id: data.id_konteks_proses,
                id_proses: data.id_proses,
                id_sasaran: data.id_sasaran || "",
                jenis_proses: data.jenis_proses || jenisAwal || "",
                deskripsi_proses: data.deskripsi_proses || "",
                uraian_sasaran: data.uraian_sasaran || ""
            };

            pbId.value = originalData.id;
            pbIdSasaran.value = originalData.id_sasaran;
            pbProses.value = originalData.id_proses;
            pbJenis.value = originalData.jenis_proses;
            pbDeskripsi.value = originalData.deskripsi_proses;
            pbSasaran.value = originalData.uraian_sasaran;

            setEditMode();
            bsOffcanvas.show();

        } catch (err) {
            console.error(err);

            PkAlert.error({
                text: "Gagal memuat detail proses bisnis."
            });
        }
    }

    function restoreOriginalData() {
        if (!originalData) return;

        pbId.value = originalData.id;
        pbIdSasaran.value = originalData.id_sasaran;
        pbProses.value = originalData.id_proses;
        pbJenis.value = originalData.jenis_proses;
        pbDeskripsi.value = originalData.deskripsi_proses;
        pbSasaran.value = originalData.uraian_sasaran;
    }

    async function deleteProses(id) {
        if (!canManage || !id) return;

        const confirmation = await Swal.fire({
            title: "Hapus proses bisnis?",
            text: "Data yang masih memiliki Sasaran Kinerja tidak dapat dihapus.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Hapus",
            cancelButtonText: "Batal",
            reverseButtons: true
        });

        if (!confirmation.isConfirmed) return;

        try {
            const response = await fetch(PROSES_URL.delete(id), {
                method: "POST",
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            const result = await response.json();

            if (!response.ok || result.status !== "success") {
                PkAlert.error({
                    text: result.message || "Gagal menghapus data."
                });
                return;
            }

            PkAlert.toast({
                text: result.message || "Proses Bisnis berhasil dihapus.",
                icon: "success"
            });

            await refreshTable();

        } catch (err) {
            console.error(err);

            PkAlert.error({
                text: "Terjadi kesalahan saat menghapus data."
            });
        }
    }

    // Tambah Proses Bisnis
    getEl("pbBtnCreate")?.addEventListener("click", () => {
        if (!canManage) return;

        resetForm();
        bsOffcanvas.show();
    });

// Perubahan pilihan Proses Bisnis
pbProses.addEventListener("change", () => {
    const selected = pbProses.selectedOptions[0];

    if (!selected || !selected.value) {
        pbJenis.value = "";
        return;
    }

    pbJenis.value = selected.getAttribute("data-jenis") || "";
});

    // Batal: kembalikan data awal
    getEl("pbBtnBatal")?.addEventListener("click", () => {
        if (pbMode.value === "edit") {
            restoreOriginalData();
            setViewMode();
        } else {
            bsOffcanvas.hide();
        }
    });

    // Tombol Edit dan Hapus pada tabel
    document.addEventListener("click", e => {
        const editButton = e.target.closest(".btn-edit-pb");
        const deleteButton = e.target.closest(".btn-delete-pb");

        if (editButton) {
            e.preventDefault();
            e.stopPropagation();

            if (!canManage) return;

            openDetail(
                editButton.dataset.pbEdit,
                editButton.dataset.pbJenis
            );

            return;
        }

        if (deleteButton) {
            e.preventDefault();
            e.stopPropagation();

            if (!canManage) return;

            deleteProses(deleteButton.dataset.pbDelete);
        }
    });

    // Simpan Proses Bisnis dan Sasaran Kinerja
    form.addEventListener("submit", async e => {
        e.preventDefault();

        if (!canManage) return;

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const id = pbId.value;
        const url = id
            ? PROSES_URL.update(id)
            : PROSES_URL.store;

        try {
            const response = await fetch(url, {
                method: "POST",
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: new FormData(form)
            });

            const result = await response.json();

            if (!response.ok || result.status !== "success") {
                PkAlert.error({
                    text: result.message || "Gagal menyimpan data."
                });
                return;
            }

            bsOffcanvas.hide();

            PkAlert.toast({
                text: result.message || "Data berhasil disimpan.",
                icon: "success"
            });

            await refreshTable();

        } catch (err) {
            console.error(err);

            PkAlert.error({
                text: "Terjadi kesalahan saat menyimpan data."
            });
        }
    });

    // Refresh tabel tanpa reload halaman
    async function refreshTable() {
        try {
            const response = await fetch(PROSES_URL.table, {
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            if (!response.ok) {
                throw new Error("Gagal memperbarui tabel.");
            }

            const html = await response.text();
            const wrapper = getEl("pkProsesBisnisTableWrapper");

            if (wrapper) {
                wrapper.innerHTML = html;
            }

        } catch (err) {
            console.error(err);
        }
    }
});
