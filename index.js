
(function () {
  "use strict";
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* -------- 1b · desktop dropdown (click/keyboard) -------- */
  (function () {
    $$(".nav__dd").forEach(function (dd) {
      var btn = dd.querySelector(".nav__ddbtn");
      function set(o) { dd.classList.toggle("is-open", o); btn.setAttribute("aria-expanded", String(o)); }
      btn.addEventListener("click", function (e) { e.stopPropagation(); set(!dd.classList.contains("is-open")); });
      document.addEventListener("click", function (e) { if (!dd.contains(e.target)) set(false); });
      dd.addEventListener("keydown", function (e) { if (e.key === "Escape") { set(false); btn.focus(); } });
    });
  })();

  /* -------- 1 · mobile nav drawer -------- */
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

  /* -------- 2 · toast (used by the quote CTA) -------- */
  function toast(msg, ms) {
    var host = $(".toast-host");
    if (!host) { host = document.createElement("div"); host.className = "toast-host"; document.body.appendChild(host); }
    var t = document.createElement("div");
    t.className = "toast"; t.setAttribute("role", "status");
    t.innerHTML = '<svg class="ico"><use href="#i-check"></use></svg><span></span>';
    t.querySelector("span").textContent = msg;
    host.appendChild(t);
    requestAnimationFrame(function () { t.classList.add("is-in"); });
    setTimeout(function () { t.classList.remove("is-in"); setTimeout(function () { t.remove(); }, 320); }, ms || 3200);
  }

  /* -------- 3 · hero video plate (bandwidth + motion aware, fades in on playing) --------
     Ships with NO src at all. We attach one only once we know the visitor can
     afford it; otherwise the still `data-img="hero.main"` plate underneath is
     the whole visual, and that is a perfectly good hero on its own. Same
     discipline as #07/#10/#15/#17: no src in markup, preload="none", HD on
     desktop / SD under 900px, nothing attaches under reduced-motion, saveData
     or a 2g effective connection, and any autoplay rejection is caught silently. */
  (function heroVideo() {
    var el = $("[data-video]");
    if (!el) return;
    function attach() {
      if (el.dataset.loaded) return;
      var conn = navigator.connection || {};
      if (reduced || conn.saveData) return;
      if ((conn.effectiveType || "").indexOf("2g") > -1) return;
      var small = window.matchMedia("(max-width: 900px)").matches;
      var src = small ? el.getAttribute("data-src-sd") : el.getAttribute("data-src-hd");
      if (!src) return;
      el.dataset.loaded = "1";
      el.addEventListener("playing", function () { el.classList.add("is-playing"); }, { once: true });
      el.src = src;
      var p = el.play();
      if (p && p.catch) p.catch(function () { /* autoplay refused — still plate stands in */ });
    }
    attach(); // no still plate for this hero (video-only, user decision 2026-08-01) — load immediately
  })();

  /* -------- 4 · ZIP coverage checker + estimate request (the signature) -------- */
  (function quoteCard() {
    var COVERED_PREFIX = ["339", "341"]; // Lee/Charlotte (339xx) + Collier (341xx) — Southwest Florida

    var checkBtn = $("[data-check]"), areaIn = $("[data-area]"), result = $("[data-area-result]");
    // Builds the result from an icon <svg> template plus a trailing text node —
    // the ZIP is user-typed input, so it must never be concatenated into innerHTML.
    function renderResult(cls, iconId, text) {
      result.className = cls;
      result.innerHTML = '<svg class="ico"><use href="#' + iconId + '"></use></svg>';
      result.appendChild(document.createTextNode(" " + text));
    }
    function checkArea() {
      var zip = (areaIn.value || "").trim();
      if (!zip) { renderResult("checker__result no", "i-close", "Enter your ZIP code to check."); return; }
      var covered = /^\d{5}$/.test(zip) && COVERED_PREFIX.some(function (p) { return zip.indexOf(p) === 0; });
      if (covered) {
        renderResult("checker__result ok", "i-check", "Yes — " + zip + " is in our Southwest Florida service area.");
      } else {
        renderResult("checker__result no", "i-phone", zip + " is just outside our service area — call (239) 645-9743 and we'll see how we can help.");
      }
    }
    if (checkBtn) checkBtn.addEventListener("click", checkArea);
    if (areaIn) areaIn.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); checkArea(); } });


    var go = $("[data-quote-go], #br-quote-go");
    if (go) go.addEventListener("click", function (e) {
      e.preventDefault();
      location.href=(window.brHome||"")+"/contact/?service="+encodeURIComponent(document.querySelector("[data-svc]").value);
    });
  })();

  /* -------- 5 · "See the difference" drag-to-compare slider --------
     Pointer Events drive the visual clip-path directly (mouse + touch in one
     code path); a native range input sits on top for keyboard access, and
     both stay in sync through one setPos() call. */
  (function compareSlider() {
    var frame = $(".cmp__frame"), range = $("[data-compare-range]");
    if (!frame || !range) return;
    function setPos(pct) {
      pct = Math.max(0, Math.min(100, pct));
      frame.style.setProperty("--pos", pct + "%");
      range.value = String(Math.round(pct));
    }
    function posFromClientX(clientX) {
      var r = frame.getBoundingClientRect();
      return ((clientX - r.left) / r.width) * 100;
    }
    var dragging = false;
    frame.addEventListener("pointerdown", function (e) {
      dragging = true;
      try { frame.setPointerCapture(e.pointerId); } catch (err) {}
      setPos(posFromClientX(e.clientX));
    });
    frame.addEventListener("pointermove", function (e) { if (dragging) setPos(posFromClientX(e.clientX)); });
    frame.addEventListener("pointerup", function () { dragging = false; });
    frame.addEventListener("pointercancel", function () { dragging = false; });
    range.addEventListener("input", function () { setPos(+range.value); });
  })();

  /* -------- 6 · reveal-on-scroll for the stat cards -------- */
  (function reveal() {
    var els = $$(".reveal");
    if (!els.length) return;
    document.documentElement.classList.add("js-reveal");
    if (reduced || !("IntersectionObserver" in window)) { els.forEach(function (e) { e.classList.add("is-in"); }); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          var d = en.target.getAttribute("data-delay");
          if (d) en.target.style.transitionDelay = d + "ms";
          en.target.classList.add("is-in"); io.unobserve(en.target);
        }
      });
    }, { rootMargin: "0px 0px -8% 0px", threshold: 0.12 });
    els.forEach(function (e) { io.observe(e); });
  })();
})();

