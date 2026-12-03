/* cms_simple admin — constructor de páginas por secciones: tarjetas, reordenar, añadir, duplicar y vista previa en vivo */
(function () {
  "use strict";
  var form = document.querySelector("form[data-builder]");
  var boxes = document.querySelectorAll("[data-sections]");
  if (!boxes.length) return;

  function uid() { return Math.random().toString(36).slice(2, 8); }
  function ping() { if (form) form.dispatchEvent(new CustomEvent("cms:changed", { bubbles: true })); }

  boxes.forEach(function (box) {
    var name = box.getAttribute("data-sections");
    var list = box.querySelector("[data-sections-list]");
    var empty = box.querySelector(".ad-sections-empty");
    var picker = box.querySelector("[data-section-picker]");
    var counter = 1000;

    function renumber() {
      list.querySelectorAll("[data-sec]").forEach(function (card, i) {
        card.querySelectorAll("[name]").forEach(function (el) {
          el.name = el.name.replace(new RegExp("^" + name.replace(/[[\]]/g, "\\$&") + "\\[[^\\]]*\\]"), name + "[" + i + "]");
        });
      });
      if (empty) empty.hidden = list.querySelector("[data-sec]") !== null;
    }
    function updateTitle(card) {
      var t = card.querySelector("[data-sec-title]");
      var f = card.querySelector('[data-sec-pane="content"] input[type="text"], [data-sec-pane="content"] textarea:not([data-html])');
      var html = card.querySelector('[data-sec-pane="content"] textarea[data-html]');
      var v = f && f.value ? f.value : (html ? (function () { var d = document.createElement("div"); d.innerHTML = html.value; return d.textContent || ""; })() : "");
      if (t) t.textContent = v.replace(/<[^>]+>/g, "").replace(/\s+/g, " ").trim().slice(0, 70);
    }
    function bindCard(card) {
      card.querySelector("[data-sec-toggle]").addEventListener("click", function () { card.classList.toggle("ad-sec-collapsed"); });
      card.querySelector(".ad-sec-head").addEventListener("dblclick", function (e) { if (!e.target.closest("button,label,input")) card.classList.toggle("ad-sec-collapsed"); });
      card.querySelectorAll("[data-sec-tab]").forEach(function (b) {
        b.addEventListener("click", function () {
          card.querySelectorAll("[data-sec-tab]").forEach(function (x) { x.classList.toggle("on", x === b); });
          card.querySelectorAll("[data-sec-pane]").forEach(function (p) { p.hidden = p.getAttribute("data-sec-pane") !== b.getAttribute("data-sec-tab"); });
        });
      });
      function moved() { renumber(); ping(); card.scrollIntoView({ block: "nearest", behavior: "smooth" }); }
      card.querySelector("[data-sec-first]").addEventListener("click", function () { if (card !== list.firstElementChild) { list.insertBefore(card, list.firstElementChild); moved(); } });
      card.querySelector("[data-sec-last]").addEventListener("click", function () { if (card !== list.lastElementChild) { list.appendChild(card); moved(); } });
      card.querySelector("[data-sec-up]").addEventListener("click", function () { var prev = card.previousElementSibling; if (prev) { list.insertBefore(card, prev); renumber(); ping(); } });
      card.querySelector("[data-sec-down]").addEventListener("click", function () { var next = card.nextElementSibling; if (next) { list.insertBefore(next, card); renumber(); ping(); } });
      card.querySelector("[data-sec-del]").addEventListener("click", function () {
        if (!window.confirm("¿Quitar esta sección? Puedes volver a añadirla, pero se pierde su contenido.")) return;
        card.remove(); renumber(); ping();
      });
      card.querySelector("[data-sec-dup]").addEventListener("click", function () { duplicate(card); });
      var toHtml = card.querySelector("[data-sec-html]");
      if (toHtml) toHtml.addEventListener("click", function () {
        if (!window.confirm("¿Convertir esta sección a HTML libre? Se sustituye por su HTML tal como se ve ahora y se edita como código: ya no tendrá campos ni estilo propios. Puedes deshacer con Volver sin guardar.")) return;
        var fd = new FormData(), dl = (window.CMS_ADMIN && CMS_ADMIN.defaultLang) || "es";
        fd.append("_csrf", CMS_ADMIN.csrf); fd.append("lang", dl);
        card.querySelectorAll("[name]").forEach(function (el) {
          if (el.type === "checkbox" && !el.checked) return;
          fd.append(el.name.replace(/^[^\[]+\[[^\]]*\]/, "sec[0]"), el.value);
        });
        toHtml.disabled = true;
        fetch(CMS_ADMIN.base + "/admin/?p=render", { method: "POST", body: fd, credentials: "same-origin" }).then(function (r) { return r.text().then(function (t) { return { ok: r.ok, text: t }; }); }).then(function (res) {
          toHtml.disabled = false;
          if (!res.ok) { alert("No se pudo convertir: " + res.text); return; }
          var values = {}; values["data]|[code][" + dl + "]"] = res.text.trim();
          var anchor = card.querySelector('[name$="[style][anchor]"]'); if (anchor && anchor.value) values["style]|[anchor]"] = anchor.value;
          var nc = add("estructura/html", values, card);
          if (nc) { card.remove(); renumber(); ping(); }
        }).catch(function () { toHtml.disabled = false; alert("No se pudo convertir (sin conexión con el panel)."); });
      });
      card.querySelector('.ad-sec-hide input[type="checkbox"]').addEventListener("change", function (e) { card.classList.toggle("ad-sec-hidden", e.target.checked); ping(); });
      card.addEventListener("input", function () { updateTitle(card); });
      // vista previa del efecto elegido en Estilo
      var eff = card.querySelector('select[name$="[style][effect]"]'), effPv = card.querySelector("[data-effect-preview]");
      if (eff && effPv) {
        var map = {}; try { map = JSON.parse(effPv.getAttribute("data-effect-preview") || "{}"); } catch (e) {}
        var effBox = effPv.querySelector("[data-demo-box]"), effImg = effPv.querySelector("img");
        var fxBoxes = Array.prototype.slice.call(card.querySelectorAll("[data-fx-fields]"));
        var showEff = function () {
          fxBoxes.forEach(function (fb) { fb.hidden = fb.getAttribute("data-fx-fields") !== eff.value; });
          var u = map[eff.value]; effPv.hidden = !u; if (!u) return;
          var live = u.indexOf("p=demo") !== -1;
          effImg.hidden = live; if (effBox) effBox.hidden = !live;
          if (live) { if (window.CMS_ADMIN_DEMO) CMS_ADMIN_DEMO.show(effBox, u); } else effImg.src = u;
        };
        eff.addEventListener("change", showEff); showEff();
      }
      card.addEventListener("focusin", function () { select(card, true); });
      // arrastrar por el asa para cambiar de lugar: mientras se arrastra, todas las tarjetas se pliegan para que la lista quepa en pantalla
      var grip = card.querySelector(".ad-sec-grip"), wasOpen = false;
      grip.addEventListener("dragstart", function (e) {
        e.dataTransfer.effectAllowed = "move"; e.dataTransfer.setData("text/plain", "");
        try { e.dataTransfer.setDragImage(card.querySelector(".ad-sec-head"), 20, 16); } catch (x) {}
        wasOpen = !card.classList.contains("ad-sec-collapsed");
        setTimeout(function () { card.classList.add("ad-sec-dragging"); card.classList.add("ad-sec-collapsed"); list.classList.add("ad-list-dragging"); }, 0);
      });
      grip.addEventListener("dragend", function () {
        card.classList.remove("ad-sec-dragging"); list.classList.remove("ad-list-dragging"); stopAutoScroll();
        if (wasOpen) card.classList.remove("ad-sec-collapsed");
        renumber(); ping(); card.scrollIntoView({ block: "nearest" });
      });
      updateTitle(card);
    }
    // el cursor cerca del borde superior o inferior de la ventana desplaza la página (el navegador no siempre lo hace solo)
    var autoScroll = 0, autoDir = 0;
    function stopAutoScroll() { if (autoScroll) cancelAnimationFrame(autoScroll); autoScroll = 0; autoDir = 0; }
    function autoScrollStep() { if (!autoDir) { autoScroll = 0; return; } window.scrollBy(0, autoDir * 14); autoScroll = requestAnimationFrame(autoScrollStep); }
    function place(e) {
      var dragging = list.querySelector(".ad-sec-dragging"); if (!dragging) return;
      var after = null;
      list.querySelectorAll("[data-sec]:not(.ad-sec-dragging)").forEach(function (c) { var r = c.getBoundingClientRect(); if (e.clientY < r.top + r.height / 2 && after === null) after = c; });
      if (after) { if (after !== dragging.nextElementSibling) list.insertBefore(dragging, after); }
      else if (list.lastElementChild !== dragging) list.appendChild(dragging);
    }
    document.addEventListener("dragover", function (e) {
      if (!list.querySelector(".ad-sec-dragging")) return;
      e.preventDefault(); e.dataTransfer.dropEffect = "move";
      var edge = 70, h = window.innerHeight;
      autoDir = e.clientY < edge ? -1 : (e.clientY > h - edge ? 1 : 0);
      if (autoDir && !autoScroll) autoScroll = requestAnimationFrame(autoScrollStep);
      place(e);
    });
    document.addEventListener("drop", function (e) { if (list.querySelector(".ad-sec-dragging")) e.preventDefault(); });

    function fromTemplate(type, values) {
      var tpl = box.querySelector('template[data-section-tpl="' + type + '"]');
      if (!tpl) return null;
      var idx = "n" + (counter++), id = uid();
      var html = tpl.innerHTML.replace(/__IDX__/g, idx).replace(/__ID__/g, id);
      var holder = document.createElement("div"); holder.innerHTML = html;
      var card = holder.firstElementChild;
      card.setAttribute("data-sec-id", id);
      if (values) {
        card.querySelectorAll("[name]").forEach(function (el) {
          var key = el.name.replace(/^.*?\]\[/, "").replace(/\[.*$/, "") + "|" + el.name.replace(/^[^\]]*\]\[[^\]]*\]/, "");
          if (!(key in values)) return;
          if (el.type === "checkbox") el.checked = values[key] === "1" || values[key] === true;
          else if (el.type === "hidden" && /\[(id|type)\]$/.test(el.name)) return;
          else el.value = values[key];
        });
      }
      return card;
    }
    function add(type, values, after) {
      var card = fromTemplate(type, values);
      if (!card) return;
      if (after && after.parentNode === list) list.insertBefore(card, after.nextElementSibling); else list.appendChild(card);
      bindCard(card);
      if (window.cmsBindWidgets) window.cmsBindWidgets(card);
      if (window.cmsInitEditor) card.querySelectorAll("textarea[data-html]").forEach(window.cmsInitEditor);
      card.querySelectorAll("[data-image-input]").forEach(function (i) { i.dispatchEvent(new Event("change")); });
      renumber(); updateTitle(card); ping();
      card.scrollIntoView({ behavior: "smooth", block: "center" });
      return card;
    }
    function duplicate(card) {
      var values = {};
      card.querySelectorAll("[name]").forEach(function (el) {
        var key = el.name.replace(/^.*?\]\[/, "").replace(/\[.*$/, "") + "|" + el.name.replace(/^[^\]]*\]\[[^\]]*\]/, "");
        if (el.type === "checkbox") { if (el.checked) values[key] = "1"; else if (!(key in values)) values[key] = "0"; }
        else values[key] = el.value;
      });
      add(card.getAttribute("data-sec-type"), values, card);
    }

    // selector de bloques (con vista previa al pasar el ratón)
    var search = picker.querySelector("[data-picker-search]");
    function filterPicker() {
      var q = (search.value || "").trim().toLowerCase().replace(/\s+/g, " "), words = q ? q.split(" ") : [], shown = 0;
      picker.querySelectorAll("[data-picker-group]").forEach(function (g) {
        var n = 0;
        g.querySelectorAll("[data-block]").forEach(function (b) {
          var hay = (b.getAttribute("data-search") || "").toLowerCase();
          var ok = words.every(function (w) { return hay.indexOf(w) !== -1; });
          b.hidden = !ok; if (ok) n++;
        });
        g.hidden = n === 0; shown += n;
      });
      var none = picker.querySelector("[data-picker-none]"); if (none) none.hidden = shown > 0;
      if (pv) pv.hidden = true;
    }
    box.querySelector("[data-add-section]").addEventListener("click", function () { picker.hidden = false; if (search) { search.value = ""; filterPicker(); setTimeout(function () { search.focus(); }, 30); } });
    if (search) {
      search.addEventListener("input", filterPicker);
      search.addEventListener("keydown", function (e) {
        if (e.key === "Escape") { e.preventDefault(); if (search.value) { search.value = ""; filterPicker(); } else picker.hidden = true; }
        if (e.key === "Enter") { e.preventDefault(); var vis = [].filter.call(picker.querySelectorAll("[data-block]"), function (b) { return !b.hidden; }); if (vis.length === 1) vis[0].click(); }
      });
    }
    var pv = picker.querySelector("[data-picker-preview]"), pvBox = pv && pv.querySelector("[data-demo-box]"), pvImg = pv && pv.querySelector("img"), hoverT = null;
    picker.querySelectorAll("[data-block]").forEach(function (b) {
      b.addEventListener("mouseenter", function () {
        var demo = b.getAttribute("data-demo"), img = b.getAttribute("data-preview");
        if (!pv || (!demo && !img)) { if (pv) pv.hidden = true; return; }
        pv.querySelector("p").textContent = b.querySelector("strong").textContent; pv.hidden = false;
        pvImg.hidden = !!demo; if (pvBox) pvBox.hidden = !demo;
        if (demo) { clearTimeout(hoverT); hoverT = setTimeout(function () { if (window.CMS_ADMIN_DEMO) CMS_ADMIN_DEMO.show(pvBox, demo); }, 200); }   // pequeña espera: no cargar al pasar de largo
        else pvImg.src = img;
      });
    });
    picker.querySelector(".ad-picker-body").addEventListener("mouseleave", function () { if (pv) pv.hidden = true; });
    picker.querySelector("[data-close]").addEventListener("click", function () { picker.hidden = true; });
    picker.addEventListener("click", function (e) { if (e.target === picker) picker.hidden = true; });
    picker.querySelectorAll("[data-block]").forEach(function (b) {
      b.addEventListener("click", function () { picker.hidden = true; var c = add(b.getAttribute("data-block")); if (c) c.classList.remove("ad-sec-collapsed"); });
    });

    list.querySelectorAll("[data-sec]").forEach(function (card) { bindCard(card); card.classList.add("ad-sec-collapsed"); });
    if (form) form.addEventListener("submit", renumber);
    renumber();

    // selección (sincronizada con la vista previa)
    function select(card, fromForm) {
      list.querySelectorAll(".ad-sec-selected").forEach(function (c) { c.classList.remove("ad-sec-selected"); });
      card.classList.add("ad-sec-selected");
      var fr = document.querySelector("[data-preview-frame]");
      if (fr && fr.contentWindow) fr.contentWindow.postMessage({ cmsHighlight: card.getAttribute("data-sec-id"), cmsScrollIntoView: !!fromForm }, "*");
    }
    window.addEventListener("message", function (e) {
      var d = e.data || {};
      if (d.cmsSec) {
        var card = list.querySelector('[data-sec][data-sec-id="' + d.cmsSec + '"]');
        if (!card) return;
        card.classList.remove("ad-sec-collapsed");
        select(card, false);
        card.scrollIntoView({ behavior: "smooth", block: "start" });
      }
    });
    // ?sec=<id> (desde «Cambiar esta parte» en Ver y editar): esa sección llega abierta y la vista previa baja hasta ella
    var want = new URLSearchParams(location.search).get("sec");
    var wanted = want ? list.querySelector('[data-sec][data-sec-id="' + want.replace(/[^a-z0-9_-]/gi, "") + '"]') : null;
    if (wanted) {
      wanted.classList.remove("ad-sec-collapsed");
      list.querySelectorAll(".ad-sec-selected").forEach(function (c) { c.classList.remove("ad-sec-selected"); });
      wanted.classList.add("ad-sec-selected");
      window.__cmsSecFocus = true;
      setTimeout(function () { wanted.scrollIntoView({ block: "start" }); }, 60);
    }
  });

  /* ---------------- aprovechar el ancho: plegar menú del panel y columna de ajustes ---------------- */
  if (form) {
    document.body.classList.add("ad-has-builder");
    var panels = { nav: ["ad-nav-collapsed", document.body], side: ["ad-side-collapsed", form] };
    Object.keys(panels).forEach(function (k) {
      var cls = panels[k][0], target = panels[k][1], btn = form.querySelector('[data-toggle-panel="' + k + '"]');
      var on = false; try { on = localStorage.getItem("ad-builder-" + k) === "1"; } catch (e) {}
      if (on) { target.classList.add(cls); if (btn) btn.classList.add("on"); }
      if (btn) btn.addEventListener("click", function () {
        var now = target.classList.toggle(cls); btn.classList.toggle("on", now);
        try { localStorage.setItem("ad-builder-" + k, now ? "1" : "0"); } catch (e) {}
      });
    });
  }

  /* ---------------- vista previa en vivo ---------------- */
  if (!form) return;
  var frame = document.querySelector("[data-preview-frame]"), btn = form.querySelector("[data-preview-submit]");
  if (!frame || !btn) return;
  var lastScroll = 0, timer = null, pending = false, loading = false;
  window.addEventListener("message", function (e) {
    var d = e.data || {};
    if (typeof d.cmsScroll === "number") lastScroll = d.cmsScroll;
    if (d.cmsReady) { loading = false; frame.contentWindow.postMessage({ cmsScrollTo: lastScroll }, "*"); var sel = document.querySelector(".ad-sec-selected"); if (sel) frame.contentWindow.postMessage({ cmsHighlight: sel.getAttribute("data-sec-id"), cmsScrollIntoView: !!window.__cmsSecFocus }, "*"); window.__cmsSecFocus = false; if (pending) { pending = false; refresh(); } }
  });
  function refresh() {
    if (loading) { pending = true; return; }
    loading = true;
    frame.classList.add("ad-preview-loading");
    form.requestSubmit(btn);
    setTimeout(function () { loading = false; frame.classList.remove("ad-preview-loading"); }, 4000);
  }
  frame.addEventListener("load", function () { frame.classList.remove("ad-preview-loading"); });
  function schedule() { clearTimeout(timer); timer = setTimeout(refresh, 700); }
  form.addEventListener("input", schedule);
  form.addEventListener("change", schedule);
  form.addEventListener("cms:changed", schedule);
  var rb = form.querySelector("[data-preview-refresh]"); if (rb) rb.addEventListener("click", refresh);
  form.querySelectorAll("[data-device]").forEach(function (b) {
    b.addEventListener("click", function () {
      form.querySelectorAll("[data-device]").forEach(function (x) { x.classList.toggle("on", x === b); });
      frame.className = "ad-preview-frame ad-preview-" + b.getAttribute("data-device");
    });
  });
  refresh();
})();
