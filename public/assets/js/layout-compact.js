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
    elem[j].style.setProperty("display", "none", "important");
  }

  // Buka kembali submenu yang memiliki halaman aktif
  var activeMenus = document.querySelectorAll(
    ".pc-navbar li.pc-hasmenu.pc-trigger",
  );

  for (var j = 0; j < activeMenus.length; j++) {
    var submenu = activeMenus[j].querySelector(":scope > .pc-submenu");

    if (submenu) {
      submenu.style.setProperty("display", "block", "important");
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
  
// =========================================
// KERIS SIDEBAR - DIRECT TOGGLE
// =========================================

var navbar = document.querySelector(".pc-navbar");

if (navbar) {

  navbar.addEventListener("click", function (event) {

    var link = event.target.closest("a.pc-link.pc-parent");

    if (!link || !navbar.contains(link)) return;

    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();

    var menu = link.closest("li.pc-hasmenu");

    if (!menu) return;

    var submenu = menu.querySelector(":scope > .pc-submenu");

    if (!submenu) return;

    var isOpen = menu.classList.contains("pc-trigger");

    if (isOpen) {

      // Tutup menu yang diklik
      menu.classList.remove("pc-trigger");
      submenu.style.setProperty("display", "none", "important");

      // Jika menu utama ditutup, tutup semua turunannya
      var children = menu.querySelectorAll("li.pc-hasmenu");

      children.forEach(function (child) {

        child.classList.remove("pc-trigger");

        var childSubmenu = child.querySelector(
          ":scope > .pc-submenu"
        );

        if (childSubmenu) {
          childSubmenu.style.setProperty(
            "display",
            "none",
            "important"
          );
        }

      });

    } else {

      // Buka menu yang diklik
      menu.classList.add("pc-trigger");

      submenu.style.setProperty(
        "display",
        "block",
        "important"
      );

    }

  }, true);

}

})();
