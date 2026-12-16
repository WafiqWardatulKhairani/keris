$(document).ready(function () {
    $.fn.select2.defaults.set("sorter", function (data) {
        return data.sort((a, b) => {
            const namaA = a.text.trim();
            const namaB = b.text.trim();

            // Semua pilihan Lainnya ditempatkan paling bawah
            const lainnyaA = namaA.toLowerCase().startsWith("lainnya");
            const lainnyaB = namaB.toLowerCase().startsWith("lainnya");

            if (lainnyaA && !lainnyaB) return 1;
            if (!lainnyaA && lainnyaB) return -1;

            return namaA.localeCompare(namaB, "id", {
                sensitivity: "base"
            });
        });
    });
});