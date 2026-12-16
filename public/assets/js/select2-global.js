$(document).ready(function () {
    $.fn.select2.defaults.set("sorter", function (data) {
        return data.sort((a, b) =>
            a.text.localeCompare(b.text, "id", {
                sensitivity: "base"
            })
        );
    });
});