
(function () {
  "use strict";
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* desktop dropdown (click/keyboard) */
  $$(".nav__dd").forEach(function (dd) {
    var btn = dd.querySelector(".nav__ddbtn");
    function set(o) { dd.classList.toggle("is-open", o); btn.setAttribute("aria-expanded", String(o)); }
    btn.addEventListener("click", function (e) { e.stopPropagation(); set(!dd.classList.contains("is-open")); });
    document.addEventListener("click", function (e) { if (!dd.contains(e.target)) set(false); });
    dd.addEventListener("keydown", function (e) { if (e.key === "Escape") { set(false); btn.focus(); } });
  });

  /* mobile nav drawer */
  (function mobileNav() {
    var openBtn = $("[data-mobile-open]"), drawer = $("[data-mobile-nav]");
    if (!openBtn || !drawer) return;
    var close = drawer.querySelector("[data-mobile-close]");
    function setOpen(o) {
      drawer.setAttribute("aria-hidden", String(!o));
      openBtn.setAttribute("aria-expanded", String(o));
      document.body.style.overflow = o ? "hidden" : "";
      if (o) { var f = drawer.querySelector("a,button"); if (f) f.focus(); }
    }
    openBtn.addEventListener("click", function () { setOpen(true); });
    if (close) close.addEventListener("click", function () { setOpen(false); openBtn.focus(); });
    drawer.addEventListener("click", function (e) { if (e.target === drawer || e.target.classList.contains("drawer__scrim")) setOpen(false); });
    $$("a", drawer).forEach(function (a) { a.addEventListener("click", function () { setOpen(false); }); });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape" && drawer.getAttribute("aria-hidden") === "false") { setOpen(false); openBtn.focus(); } });
  })();

  /* contact form: no backend on this static site, so it opens a
     pre-filled email to the office. Values only go into the mailto body. */
  (function contactForm() {
    var form = $("[data-contact-form]");
    if (!form) return;
    var m = /[?&]service=([a-z-]+)/.exec(location.search);
    if (m && form.service) { form.service.value = m[1]; }
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var ok = true;
      ["first", "last", "email"].forEach(function (n) {
        var el = form[n], bad = !el.value.trim() || (n === "email" && !/^\S+@\S+\.\S+$/.test(el.value.trim()));
        el.setAttribute("aria-invalid", String(bad));
        if (bad && ok) { el.focus(); ok = false; }
      });
      if (!ok) return;
      var svc = form.service.options[form.service.selectedIndex];
      var lines = [
        "Name: " + form.first.value.trim() + " " + form.last.value.trim(),
        "Email: " + form.email.value.trim(),
        "Phone: " + (form.phone.value.trim() || "-"),
        "ZIP: " + (form.zip.value.trim() || "-"),
        "Service: " + (form.service.value ? svc.text : "-"),
        "",
        form.message.value.trim()
      ];
      var subject = "Estimate request" + (form.service.value ? " — " + svc.text : "");
      location.href = "mailto:abetterroofingllc@gmail.com?subject=" + encodeURIComponent(subject) + "&body=" + encodeURIComponent(lines.join("\n"));
    });
  })();
})();

