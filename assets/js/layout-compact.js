"use strict";
(function () {
  document
    .getElementsByTagName("body")[0]
    .setAttribute("data-pc-layout", "compact");

  if (!!document.querySelector(".navbar-content")) {
    new SimpleBar(document.querySelector(".navbar-content"));
  }

  // Sembunyikan semua submenu terlebih dahulu
  var elem = document.querySelectorAll(".pc-navbar li .pc-submenu");

  for (var j = 0; j < elem.length; j++) {
    elem[j].style.display = "none";
  }

  // Buka kembali submenu yang memiliki halaman aktif
  var activeMenus = document.querySelectorAll(
    ".pc-navbar li.pc-hasmenu.pc-trigger",
  );

  for (var j = 0; j < activeMenus.length; j++) {
    var submenu = activeMenus[j].querySelector(":scope > .pc-submenu");

    if (submenu) {
      submenu.style.display = "block";
    }
  }

  var sidebar_hide = document.querySelector("#sidebar-hide");
  if (sidebar_hide) {
    sidebar_hide.addEventListener("click", function () {
      if (
        document.querySelector("body").classList.contains("pc-sidebar-hide")
      ) {
        document.querySelector("body").classList.remove("pc-sidebar-hide");
      } else {
        document.querySelector("body").classList.add("pc-sidebar-hide");
      }
    });
  }

  // =========================================
  // SIDEBAR MENU TOGGLE KERIS
  // =========================================

  // Tooltip menu utama
  var topMenus = document.querySelectorAll(".pc-navbar > li:not(.pc-caption)");

  topMenus.forEach(function (item) {
    var text = item.querySelector(":scope > .pc-link .pc-mtext");

    if (text) {
      new bootstrap.Tooltip(item, {
        trigger: "hover",
        placement: "right",
        title: text.textContent.trim(),
      });
    }
  });

  // Ambil semua link parent, baik Manajemen Risiko
  // maupun MR Kegiatan
  var parentLinks = document.querySelectorAll(".pc-navbar a.pc-link.pc-parent");

  parentLinks.forEach(function (link) {
    link.addEventListener("click", function (event) {
      event.preventDefault();
      event.stopPropagation();

      var menu = link.closest("li.pc-hasmenu");

      if (!menu) return;

      var submenu = menu.querySelector(":scope > .pc-submenu");

      if (!submenu) return;

      // MENU SEDANG TERBUKA → TUTUP
      if (menu.classList.contains("pc-trigger")) {
        menu.classList.remove("pc-trigger");
        slideUp(submenu, 200);

        // Jika Manajemen Risiko ditutup,
        // tutup juga MR Kegiatan dan submenu di dalamnya
        var childMenus = menu.querySelectorAll(".pc-submenu li.pc-hasmenu");

        childMenus.forEach(function (child) {
          child.classList.remove("pc-trigger");

          var childSubmenu = child.querySelector(":scope > .pc-submenu");

          if (childSubmenu) {
            slideUp(childSubmenu, 200);
          }
        });
      } else {
        // MENU TERTUTUP → BUKA
        menu.classList.add("pc-trigger");
        slideDown(submenu, 200);
      }
    });
  });
})();
