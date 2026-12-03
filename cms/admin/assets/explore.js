/* cms_simple admin — Ver y editar (modo simple): el sitio en un recuadro, qué página es y «Cambiar esta parte» sobre cada sección */
(function () {
  "use strict";
  var root = document.querySelector("[data-explore]");
  if (!root) return;
  var frame = root.querySelector("[data-x-frame]"), stage = root.querySelector("[data-x-stage]");
  var info = root.querySelector("[data-x-info]"), actions = root.querySelector("[data-x-actions]");
  var pages = root.querySelector("[data-x-pages]"), hints = root.querySelector("[data-x-hints]");
  var btnBack = root.querySelector("[data-x-back]"), btnFwd = root.querySelector("[data-x-fwd]");
  var RESOLVE = root.getAttribute("data-resolve"), ADMIN = root.getAttribute("data-admin");
  var ADMIN_PAGE = location.pathname + "?p=sitio";
  var current = null, rel = "", req = 0, loads = 0, backs = 0;
  var STATUS = { published: ["visible en el sitio", "on"], draft: ["oculta (borrador)", ""], scheduled: ["programada", "warn"], expired: ["retirada", "warn"] };

  function esc(s) { var d = document.createElement("div"); d.textContent = s == null ? "" : String(s); return d.innerHTML; }
  function withBack(href, extra) {
    var u = new URL(href, location.href);
    u.searchParams.set("back", rel);
    if (extra) Object.keys(extra).forEach(function (k) { u.searchParams.set(k, extra[k]); });
    return u.pathname + u.search;
  }
  function go(url) { frame.src = url; }

  try { hints.checked = localStorage.getItem("ad-explore-hints") !== "0"; } catch (e) {}
  hints.addEventListener("change", function () {
    try { localStorage.setItem("ad-explore-hints", hints.checked ? "1" : "0"); } catch (e) {}
    var d = doc(); if (d) { undecorate(d); if (hints.checked && current) decorate(d, current); }
  });
  pages.addEventListener("change", function () { if (pages.value) go(pages.value); });
  root.querySelectorAll("[data-x-go]").forEach(function (b) { b.addEventListener("click", function () { go(b.getAttribute("data-x-go")); }); });
  root.querySelector("[data-x-reload]").addEventListener("click", function () { var w = win(); if (w) w.location.reload(); else go(rel || "/"); });
  // atrás y adelante solo dentro del recuadro: con el historial vacío, history.back() sacaría al usuario del panel
  btnBack.addEventListener("click", function () { var w = win(); if (w && loads > 1) { backs++; w.history.back(); } });
  btnFwd.addEventListener("click", function () { var w = win(); if (w && backs > 0) { backs--; w.history.forward(); } });
  root.querySelectorAll("[data-x-device]").forEach(function (b) {
    b.addEventListener("click", function () {
      root.querySelectorAll("[data-x-device]").forEach(function (x) { x.classList.toggle("on", x === b); });
      stage.classList.toggle("ad-explore-mobile", b.getAttribute("data-x-device") === "mobile");
    });
  });

  /* atajos (también con el foco dentro del recuadro): E edita esta página, / o G abre «Ir a una página», R recarga */
  function keys(e) {
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    var t = e.target, tag = t && t.tagName;
    if (tag === "INPUT" || tag === "TEXTAREA" || tag === "SELECT" || (t && t.isContentEditable)) return;
    var k = e.key.toLowerCase();
    if (k === "e" && current && current.edit) { e.preventDefault(); location.href = withBack(current.edit); }
    else if (k === "/" || k === "g") { e.preventDefault(); pages.focus(); if (pages.showPicker) try { pages.showPicker(); } catch (er) {} }
    else if (k === "r") { e.preventDefault(); var w = win(); if (w) w.location.reload(); }
  }
  document.addEventListener("keydown", keys);

  function win() { try { return frame.contentWindow && frame.contentWindow.location.href ? frame.contentWindow : null; } catch (e) { return null; } }
  function doc() { var w = win(); return w ? w.document : null; }

  frame.addEventListener("load", function () {
    var w = win();
    if (!w) { current = null; info.innerHTML = "<span class=\"ad-help\">Esta página está fuera de tu sitio.</span>"; actions.innerHTML = ""; return; }
    loads++;
    btnBack.disabled = loads <= 1; btnFwd.disabled = backs <= 0;
    rel = w.location.pathname + w.location.search;
    // la dirección del panel recuerda la página, así recargar o volver del editor deja al usuario donde estaba
    try { history.replaceState(null, "", ADMIN_PAGE + "&url=" + encodeURIComponent(rel)); } catch (e) {}
    pages.value = Array.prototype.some.call(pages.options, function (o) { return o.value === rel; }) ? rel : "";
    wire(w.document);
    w.document.addEventListener("keydown", keys);
    info.innerHTML = "<span class=\"ad-help\">Revisando qué página es…</span>"; actions.innerHTML = "";
    var mine = ++req;
    fetch(RESOLVE + encodeURIComponent(rel), { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (mine !== req) return; current = j; render(j); if (hints.checked) decorate(w.document, j); })
      .catch(function () { if (mine !== req) return; current = null; render({ kind: "other" }); });
  });

  /* barra: qué es esta página y qué se puede hacer con ella */
  function render(j) {
    var h = "", a = "";
    if (j.kind === "item") {
      var st = STATUS[j.status] || ["", ""];
      h = "<strong>" + esc(j.title) + "</strong> <span class=\"ad-help\">" + esc(j.what) + "</span> <span class=\"ad-pill " + st[1] + "\">" + esc(st[0]) + "</span>" + (j.updated ? " <span class=\"ad-help\">· cambiada el " + esc(j.updated) + "</span>" : "");
      a += "<a class=\"ad-btn\" href=\"" + esc(withBack(j.edit)) + "\">Editar esta " + esc((j.what || "página").toLowerCase()) + "</a>";
      if (j.new) a += "<a class=\"ad-btn ad-btn-light\" href=\"" + esc(withBack(j.new)) + "\">+ " + esc(j.newLabel) + "</a>";
      if (j.sections && j.sections.length && hints.checked) a += "<span class=\"ad-help\">" + (window.matchMedia && matchMedia("(hover: hover)").matches ? "o pasa el ratón sobre una parte" : "o toca una parte de la página") + " y elige «Cambiar esta parte».</span>";
    } else if (j.kind === "list") {
      h = "<strong>" + esc(j.title) + "</strong> <span class=\"ad-help\">" + esc(j.what) + "</span>";
      a += "<a class=\"ad-btn\" href=\"" + esc(withBack(j.new)) + "\">+ " + esc(j.newLabel) + "</a><a class=\"ad-btn ad-btn-light\" href=\"" + esc(j.list) + "\">Ver todas: " + esc(j.listLabel) + "</a>";
    } else if (j.kind === "page") {
      h = "<strong>" + esc(j.title) + "</strong> <span class=\"ad-help\">" + esc(j.what) + ": su diseño lo pone el tema.</span>";
      if (j.strings) a += "<a class=\"ad-btn ad-btn-light\" href=\"" + esc(j.strings) + "\">Cambiar sus textos</a>";
    } else if (j.kind === "404") {
      h = "<span class=\"ad-help\">Esta dirección no existe en tu sitio (página 404).</span>";
    } else {
      h = "<span class=\"ad-help\">Esta página la arma un paquete del sitio; no se edita desde aquí.</span>";
    }
    if (j.header && hints.checked) a += "<a class=\"ad-btn ad-btn-light\" href=\"" + esc(withBack(j.header.edit)) + "\">Cabecera</a>";
    if (j.footer && hints.checked) a += "<a class=\"ad-btn ad-btn-light\" href=\"" + esc(withBack(j.footer.edit)) + "\">Pie</a>";
    a += "<a class=\"ad-btn ad-btn-light\" href=\"" + esc(rel) + "\" target=\"_blank\" rel=\"noopener\" title=\"Abrir esta página en una pestaña nueva\">↗</a>";
    info.innerHTML = h; actions.innerHTML = a;
  }

  /* enlaces dentro del recuadro: los de otros sitios en una pestaña nueva; los del panel, en la ventana del panel */
  function wire(d) {
    d.addEventListener("click", function (e) {
      var link = e.target.closest && e.target.closest("a[href]");
      if (!link || e.defaultPrevented) return;
      var u; try { u = new URL(link.getAttribute("href"), d.baseURI); } catch (er) { return; }
      if (!/^https?:$/.test(u.protocol)) return;
      if (u.origin !== location.origin) { e.preventDefault(); window.open(u.href, "_blank", "noopener"); return; }
      if (u.pathname === ADMIN || u.pathname.indexOf(ADMIN + "/") === 0) { e.preventDefault(); location.href = u.href; return; }
      if (link.target === "_blank" || link.target === "_top" || link.target === "_parent") { link.target = ""; }
    }, true);
  }

  /* partes que se pueden cambiar: las secciones de la página, de la cabecera y del pie (o el menú, si la cabecera es del tema) */
  function targets(d, j) {
    var list = [];
    function add(secs, edit, label) {
      (secs || []).forEach(function (s) { var el = d.getElementById(s.dom); if (el) list.push({ el: el, label: label, title: s.label, href: withBack(edit, { sec: s.id }) }); });
    }
    if (j.kind === "item") {
      if (j.sections && j.sections.length) add(j.sections, j.edit, "Cambiar esta parte");
      else { var main = d.querySelector("main") || d.querySelector("article"); if (main) list.push({ el: main, label: "Cambiar este texto", title: j.title, href: withBack(j.edit) }); }
    }
    if (j.header && j.header.sections.length) add(j.header.sections, j.header.edit, "Cambiar la cabecera");
    else if (j.menu) { var hd = d.querySelector("body > header, header"); if (hd) list.push({ el: hd, label: "Cambiar el menú", title: "Menú del sitio", href: withBack(j.menu) }); }
    if (j.footer && j.footer.sections.length) add(j.footer.sections, j.footer.edit, "Cambiar el pie");
    else if (j.datos) { var ft = d.querySelector("body > footer, footer"); if (ft) list.push({ el: ft, label: "Cambiar mis datos", title: "Contacto y redes", href: withBack(j.datos) }); }
    return list;
  }

  var CSS = ".cmsx-on{outline:2px dashed rgba(79,70,229,.7)!important;outline-offset:-2px!important}"
    + ".cmsx-pill{all:initial;position:absolute;z-index:2147483646;display:none;cursor:pointer;background:#4f46e5;color:#fff;font:600 13px/1 system-ui,-apple-system,'Segoe UI',sans-serif;padding:9px 14px;border-radius:999px;box-shadow:0 4px 14px rgba(0,0,0,.25);white-space:nowrap}"
    + ".cmsx-pill:hover{background:#3730a3}.cmsx-pill small{all:unset;font:400 11px/1 system-ui,sans-serif;opacity:.85;margin-left:8px}";

  function undecorate(d) {
    ["cmsx-style", "cmsx-pill"].forEach(function (id) { var x = d.getElementById(id); if (x) x.remove(); });
    d.querySelectorAll(".cmsx-on").forEach(function (x) { x.classList.remove("cmsx-on"); });
    if (d.__cmsxOff) d.__cmsxOff();
  }

  function decorate(d, j) {
    undecorate(d);
    var list = targets(d, j);
    if (!list.length || !d.body) return;
    var st = d.createElement("style"); st.id = "cmsx-style"; st.textContent = CSS; d.head.appendChild(st);
    var pill = d.createElement("a"); pill.id = "cmsx-pill"; pill.className = "cmsx-pill"; pill.href = "#"; d.body.appendChild(pill);
    var on = null;
    function show(t) {
      if (on === t) return;
      if (on) on.el.classList.remove("cmsx-on");
      on = t;
      if (!t) { pill.style.display = "none"; return; }
      t.el.classList.add("cmsx-on");
      pill.innerHTML = "✎ " + esc(t.label) + (t.title ? "<small>" + esc(t.title) + "</small>" : "");
      pill.style.display = "block";
      place();
    }
    function place() {
      if (!on) return;
      var w = d.defaultView, r = on.el.getBoundingClientRect(), pw = pill.offsetWidth;
      var top = Math.max(r.top, 0) + 10, left = Math.min(r.right, w.innerWidth) - pw - 14;
      pill.style.top = (top + w.scrollY) + "px"; pill.style.left = (Math.max(left, 8) + w.scrollX) + "px";
    }
    // la parte bajo el ratón: la más pequeña que lo contiene (una sección dentro de <main> gana a <main>)
    function pick(node) {
      var best = null, area = Infinity;
      list.forEach(function (t) {
        if (!t.el.contains(node)) return;
        var r = t.el.getBoundingClientRect(), a = r.width * r.height;
        if (a < area) { area = a; best = t; }
      });
      return best;
    }
    function over(e) { if (e.target === pill || pill.contains(e.target)) return; show(pick(e.target)); }
    function leave(e) { if (!e.relatedTarget) show(null); }
    function scroll() { place(); }
    pill.addEventListener("click", function (e) { e.preventDefault(); e.stopPropagation(); if (on) location.href = on.href; });
    d.addEventListener("mouseover", over);
    d.addEventListener("mouseout", leave);
    d.defaultView.addEventListener("scroll", scroll, { passive: true });
    d.__cmsxOff = function () { d.removeEventListener("mouseover", over); d.removeEventListener("mouseout", leave); d.defaultView.removeEventListener("scroll", scroll); d.__cmsxOff = null; };
  }
})();
