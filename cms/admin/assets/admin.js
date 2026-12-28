/* cms_simple admin — editor visual (Quill), idioma ES/EN, subida de archivos, biblioteca, slug, menú, confirmaciones */
(function () {
  "use strict";
  var A = window.CMS_ADMIN || { base: "", upload: "/admin/?p=upload", media: "/admin/?p=media&json=1", csrf: "", langs: ["es"], defaultLang: "es" };

  /* ---------------- atajos del editor: Ctrl/⌘+S guarda; Ctrl/⌘+Enter guarda y vuelve al sitio (modo simple) ---------------- */
  document.addEventListener("keydown", function (e) {
    if (!(e.ctrlKey || e.metaKey) || e.altKey) return;
    var k = e.key.toLowerCase();
    if (k !== "s" && k !== "enter") return;
    var form = document.querySelector("form.ad-form-wide");
    if (!form) return;
    var btn = k === "enter" ? form.querySelector('button[name="after"][value="sitio"]') : form.querySelector('.ad-sticky-save button[type="submit"]:not([name="after"])');
    if (!btn) return;
    e.preventDefault();
    form.requestSubmit(btn);
  });

  /* ---------------- menú lateral: grupos plegables (recuerda abierto/cerrado) ---------------- */
  document.querySelectorAll(".ad-nav-group").forEach(function (d) {
    var key = "adnav:" + d.getAttribute("data-nav-group");
    try {
      var saved = localStorage.getItem(key);
      if (!d.hasAttribute("data-active")) d.open = saved === null ? !d.hasAttribute("data-collapsed") : saved === "1";
    } catch (e) {}
    d.addEventListener("toggle", function () { try { localStorage.setItem(key, d.open ? "1" : "0"); } catch (e) {} });
  });

  /* ---------------- ejemplos en vivo de bloques y efectos (admin/?p=demo): iframe a 1200 px escalado a su caja; la página avisa su altura ---------------- */
  var DEMO_W = 1200, DEMO_MAX_H = 900;
  function demoFit(box) {
    var f = box.querySelector("iframe"); if (!f) return;
    var s = (box.clientWidth || DEMO_W) / DEMO_W, h = Math.min(parseInt(box.getAttribute("data-h") || "0", 10) || 0, DEMO_MAX_H);
    f.style.transform = "scale(" + s + ")";
    if (h) { f.style.height = h + "px"; box.style.height = Math.max(120, Math.round(h * s)) + "px"; box.classList.add("is-sized"); }
  }
  function demoShow(box, url) {
    if (!box) return;
    if (box.getAttribute("data-url") === url) return;
    box.setAttribute("data-url", url); box.removeAttribute("data-h"); box.classList.remove("is-sized"); box.style.height = "";
    var old = box.querySelector("iframe"); if (old) old.remove();
    var f = document.createElement("iframe"); f.src = url; f.title = "Ejemplo"; f.tabIndex = -1; f.setAttribute("loading", "lazy");
    box.appendChild(f); demoFit(box);
  }
  window.CMS_ADMIN_DEMO = { show: demoShow, fit: demoFit };
  window.addEventListener("message", function (e) {
    if (e.origin !== location.origin || !e.data || !e.data.cmsDemo) return;
    document.querySelectorAll(".ad-demo").forEach(function (box) {
      var f = box.querySelector("iframe");
      if (f && f.contentWindow === e.source) { box.setAttribute("data-h", String(Math.max(120, e.data.height | 0))); demoFit(box); }
    });
  });
  window.addEventListener("resize", function () { document.querySelectorAll(".ad-demo").forEach(demoFit); });
  // catálogo del manual: cada ejemplo se carga al acercarse a la pantalla
  var lazy = document.querySelectorAll(".ad-demo[data-demo]");
  if (lazy.length) {
    if ("IntersectionObserver" in window) {
      var io = new IntersectionObserver(function (entries) { entries.forEach(function (en) { if (en.isIntersecting) { io.unobserve(en.target); demoShow(en.target, en.target.getAttribute("data-demo")); } }); }, { rootMargin: "300px 0px" });
      lazy.forEach(function (b) { io.observe(b); });
    } else lazy.forEach(function (b) { demoShow(b, b.getAttribute("data-demo")); });
  }

  /* ---------------- listados: el selector de filtro (categoría, autor…) aplica al cambiar ---------------- */
  document.querySelectorAll("[data-filter-auto]").forEach(function (sel) { sel.addEventListener("change", function () { sel.form && sel.form.submit(); }); });
  // 1.61: un <input type=file data-auto-submit> (oculto en un botón) envía su formulario al elegir el archivo; con
  // requestSubmit para que corra el aviso de data-busy. Lo usan Archivos y carpetas, Medios, Diseño y el aula.
  document.querySelectorAll("input[type=file][data-auto-submit]").forEach(function (inp) { if (inp.closest("[data-dropzone]")) return; inp.addEventListener("change", function () { if (inp.files.length && inp.form) (inp.form.requestSubmit ? inp.form.requestSubmit() : inp.form.submit()); }); });

  /* ---------------- página padre → prefijo de la ruta ---------------- */
  var parentSel = document.querySelector('select[name="parent"]'), parentPath = document.querySelector("[data-parent-path]");
  if (parentSel && parentPath) parentSel.addEventListener("change", function () {
    var m = (parentSel.options[parentSel.selectedIndex].text || "").match(/\(\/([^)]*)\)\s*$/);
    parentPath.textContent = m ? m[1] + "/" : "";
  });

  /* ---------------- mapa del sitio: arrastrar una página bajo otra ---------------- */
  var moveForm = document.getElementById("map-move");
  if (moveForm) {
    document.querySelectorAll("[data-map-drag]").forEach(function (li) {
      li.addEventListener("dragstart", function (e) { e.stopPropagation(); e.dataTransfer.setData("text/plain", li.getAttribute("data-map-drag")); e.dataTransfer.effectAllowed = "move"; li.classList.add("ad-map-dragging"); });
      li.addEventListener("dragend", function () { li.classList.remove("ad-map-dragging"); document.querySelectorAll(".ad-map-over").forEach(function (x) { x.classList.remove("ad-map-over"); }); });
    });
    document.querySelectorAll("[data-map-drop]").forEach(function (li) {
      var row = li.querySelector(".ad-map-row");
      row.addEventListener("dragover", function (e) { e.preventDefault(); e.stopPropagation(); e.dataTransfer.dropEffect = "move"; row.classList.add("ad-map-over"); });
      row.addEventListener("dragleave", function () { row.classList.remove("ad-map-over"); });
      row.addEventListener("drop", function (e) {
        e.preventDefault(); e.stopPropagation(); row.classList.remove("ad-map-over");
        var src = (e.dataTransfer.getData("text/plain") || "").split(":"), dst = li.getAttribute("data-map-drop").split(":");
        if (src.length < 2 || src[0] !== dst[0] || src[1] === dst[1]) return;
        moveForm.querySelector('[name="type"]').value = src[0]; moveForm.querySelector('[name="slug"]').value = src[1]; moveForm.querySelector('[name="parent"]').value = dst[1] || "";
        moveForm.submit();
      });
    });
  }

  /* ---------------- utilidades ---------------- */
  function upload(file) {
    var fd = new FormData();
    fd.append("file", file);
    fd.append("_csrf", A.csrf);
    return fetch(A.upload, { method: "POST", body: fd, credentials: "same-origin" })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (!j.ok) throw new Error(j.error || "Error al subir"); return j; });
  }
  function pickFile(cb, accept) {
    var inp = document.createElement("input");
    inp.type = "file"; inp.accept = accept || "image/*";
    inp.onchange = function () { if (inp.files[0]) cb(inp.files[0]); };
    inp.click();
  }
  function toast(msg) {
    var t = document.createElement("div"); t.className = "ad-toast"; t.textContent = msg; document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 1800);
  }
  function imgUrl(v) {
    v = (v || "").trim();
    if (!v) return "";
    if (/^(https?:)?\/\//.test(v)) return v;
    return (v.indexOf("uploads/") === 0 || v.indexOf("assets/") === 0) ? A.base + "/" + v : A.base + "/assets/img/" + v;
  }
  function esc(s) { return String(s).replace(/[<>&"]/g, function (c) { return { "<": "&lt;", ">": "&gt;", "&": "&amp;", '"': "&quot;" }[c]; }); }

  /* ---------------- biblioteca de medios (selector) ---------------- */
  function openPicker(type, onPick) {
    fetch(A.media + "&type=" + encodeURIComponent(type || ""), { credentials: "same-origin" })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var m = document.createElement("div"); m.className = "ad-modal";
        var items = (j.items || []).map(function (it) {
          var th = it.type === "image" ? '<img src="' + esc(it.url) + '" alt="">' : '<div style="aspect-ratio:1;display:flex;align-items:center;justify-content:center;font-weight:600;color:#595959">' + esc(it.type.toUpperCase()) + '</div>';
          return '<button type="button" class="ad-pick" data-item="' + esc(JSON.stringify(it)) + '">' + th + '<span title="' + esc(it.path) + '">' + esc(it.name) + '</span></button>';
        }).join("");
        m.innerHTML = '<div class="ad-modal-box"><div class="ad-modal-head"><h3>Biblioteca de medios</h3><button type="button" class="ad-btn ad-btn-sm ad-btn-light" data-close>Cerrar</button></div><div class="ad-modal-body">' +
          (items ? '<div class="ad-pick-grid">' + items + '</div>' : '<p class="ad-help">No hay archivos subidos todavía. Súbelos en Medios o con el botón "Subir imagen".</p>') + '</div></div>';
        document.body.appendChild(m);
        m.addEventListener("click", function (e) {
          if (e.target === m || e.target.closest("[data-close]")) m.remove();
          var p = e.target.closest(".ad-pick");
          if (p) { onPick(JSON.parse(p.getAttribute("data-item"))); m.remove(); }
        });
      }).catch(function () { alert("No se pudo cargar la biblioteca."); });
  }
  window.CMS_openPicker = openPicker;

  /* ---------------- editor visual (Quill) ---------------- */
  if (window.Quill) {
    var BlockEmbed = Quill.import("blots/block/embed");
    var Delta = Quill.import("delta");

    /* Video de la Biblioteca (archivo mp4/webm) */
    class VideoFile extends BlockEmbed {
      static create(url) {
        var n = super.create();
        n.setAttribute("src", url); n.setAttribute("controls", ""); n.setAttribute("playsinline", ""); n.setAttribute("preload", "metadata");
        n.style.maxWidth = "100%";
        return n;
      }
      static value(n) { return n.getAttribute("src"); }
    }
    VideoFile.blotName = "videofile";
    VideoFile.tagName = "video";
    Quill.register(VideoFile);

    /* Video de YouTube / Vimeo: <div class="video-embed"><iframe …></div>, responsivo al 100 % del ancho.
       Sustituye al blot "video" de Quill (iframe suelto de 300 px). El tema debe estilizar .video-embed. */
    function embedUrl(url) {
      url = (url || "").trim();
      var m;
      if ((m = url.match(/(?:youtube(?:-nocookie)?\.com\/(?:embed\/|watch\?(?:.*&)?v=|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/))) return "https://www.youtube-nocookie.com/embed/" + m[1];
      if ((m = url.match(/vimeo\.com\/(?:video\/)?(\d+)/))) return "https://player.vimeo.com/video/" + m[1];
      return url;
    }
    class VideoEmbed extends BlockEmbed {
      static create(url) {
        var n = super.create();
        var f = document.createElement("iframe");
        f.className = "ql-video";   // los temas antiguos estilizan iframe.ql-video
        f.setAttribute("src", embedUrl(url));
        f.setAttribute("loading", "lazy");
        f.setAttribute("allow", "accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture");
        f.setAttribute("allowfullscreen", "");
        f.setAttribute("title", "Video");
        n.appendChild(f);
        return n;
      }
      static value(n) { var f = n.querySelector("iframe"); return f ? f.getAttribute("src") : ""; }
    }
    VideoEmbed.blotName = "video";
    VideoEmbed.tagName = "div";
    VideoEmbed.className = "video-embed";
    Quill.register(VideoEmbed, true);

    /* Imagen con tamaño (width en %, inline) y posición (clase cms-img-left/right/center; el núcleo imprime el CSS
       público en cms_head()). Se manejan con la barra que aparece al hacer clic sobre la imagen. */
    var QImage = Quill.import("formats/image");
    var IMG_POS = ["left", "right", "center"];
    class CmsImage extends QImage {
      static formats(n) {
        var f = super.formats(n) || {};
        IMG_POS.forEach(function (p) { if (n.classList.contains("cms-img-" + p)) f.imgpos = p; });
        var w = (n.style.width || "").match(/^(\d{1,3})%$/);
        if (w) f.imgsize = w[1];
        return f;
      }
      format(name, value) {
        if (name === "imgpos") {
          IMG_POS.forEach(function (p) { this.domNode.classList.remove("cms-img-" + p); }, this);
          if (value && IMG_POS.indexOf(value) > -1) this.domNode.classList.add("cms-img-" + value);
          if (!this.domNode.classList.length) this.domNode.removeAttribute("class");
        } else if (name === "imgsize") {
          var n = parseInt(value, 10);
          if (n > 0 && n <= 100) this.domNode.style.width = n + "%"; else this.domNode.style.removeProperty("width");
          if (!this.domNode.getAttribute("style")) this.domNode.removeAttribute("style");
        } else super.format(name, value);
      }
    }
    Quill.register(CmsImage, true);

    /* Línea horizontal */
    class Divider extends BlockEmbed {}
    Divider.blotName = "divider";
    Divider.tagName = "hr";
    Quill.register(Divider);

    var titles = { bold: "Negritas", italic: "Cursivas", underline: "Subrayado", strike: "Tachado", blockquote: "Cita", "code-block": "Bloque de código", link: "Enlace",
      image: "Insertar imagen", video: "Video de YouTube o Vimeo (pega la URL)", clean: "Quitar formato", upload: "Subir una imagen desde tu computadora",
      library: "Insertar imagen, PDF o video de la Biblioteca", hr: "Línea horizontal", html: "Editar el HTML directamente", indent: "Sangría" };

    /* Carga CodeMirror bajo demanda para el modo HTML */
    var cmLoading = null;
    function loadCodeMirror() {
      if (window.CodeMirror) return Promise.resolve();
      if (cmLoading) return cmLoading;
      var base = "https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/";
      var css = document.createElement("link"); css.rel = "stylesheet"; css.href = base + "codemirror.min.css"; document.head.appendChild(css);
      var files = ["codemirror.min.js", "mode/xml/xml.min.js", "mode/javascript/javascript.min.js", "mode/css/css.min.js", "mode/htmlmixed/htmlmixed.min.js", "addon/edit/closetag.min.js", "addon/selection/active-line.min.js"];
      cmLoading = files.reduce(function (p, f) {
        return p.then(function () { return new Promise(function (res, rej) { var sc = document.createElement("script"); sc.src = base + f; sc.onload = res; sc.onerror = rej; document.head.appendChild(sc); }); });
      }, Promise.resolve());
      return cmLoading;
    }
    /* HTML legible: un bloque por línea */
    function prettyHtml(h) {
      return h.replace(/></g, ">\n<")
        .replace(/\n<(\/?)(strong|em|u|s|a|br|span|code|mark|sub|sup|b|i)\b/g, "<$1$2")
        .replace(/(<\/(?:strong|em|u|s|a|span|code|mark|sub|sup|b|i)>)\n/g, "$1")
        .replace(/(<br\s*\/?>)\n/g, "$1")
        .replace(/\n{2,}/g, "\n").trim();
    }

    function initEditor(ta) {
      if (ta.hasAttribute("data-editor-ready")) return;
      ta.setAttribute("data-editor-ready", "1");
      var wrap = document.createElement("div");
      wrap.className = "ad-editor" + (ta.name.indexOf("body") === 0 || ta.getAttribute("data-size") === "lg" ? " ad-editor-lg" : "");
      var box = document.createElement("div");
      wrap.appendChild(box);
      ta.parentNode.insertBefore(wrap, ta);
      box.innerHTML = ta.value;
      // iframes antiguos de Quill (ql-video) o sueltos → bloque .video-embed
      box.querySelectorAll("iframe").forEach(function (f) {
        if (f.parentNode.classList && f.parentNode.classList.contains("video-embed")) return;
        var d = document.createElement("div"); d.className = "video-embed"; f.parentNode.insertBefore(d, f); d.appendChild(f);
        f.className = "ql-video"; f.removeAttribute("width"); f.removeAttribute("height");
      });

      var quill, cm = null, mode = "visual";
      var src = document.createElement("textarea");
      src.className = "ad-editor-src"; src.hidden = true; src.spellcheck = false;
      wrap.appendChild(src);

      var handlers = {
        upload: function () {
          pickFile(function (file) {
            toast("Subiendo…");
            upload(file).then(function (j) {
              var r = quill.getSelection(true);
              quill.insertEmbed(r.index, "image", j.url, "user");
              quill.setSelection(r.index + 1, 0, "silent");
            }).catch(function (e) { alert(e.message); });
          });
        },
        library: function () {
          openPicker("", function (it) {
            var r = quill.getSelection(true), i = r.index;
            if (it.type === "image") { quill.insertEmbed(i, "image", it.url, "user"); quill.setSelection(i + 1, 0, "silent"); }
            else if (it.type === "video") { quill.insertEmbed(i, "videofile", it.url, "user"); quill.setSelection(i + 1, 0, "silent"); }
            else { var txt = it.name + " (PDF)"; quill.insertText(i, txt, { link: it.url }, "user"); quill.setSelection(i + txt.length, 0, "silent"); }
          });
        },
        hr: function () {
          var r = quill.getSelection(true);
          quill.insertEmbed(r.index, "divider", true, "user");
          quill.setSelection(r.index + 1, 0, "silent");
        },
        html: function () { toggleMode(); }
      };
      handlers.image = handlers.upload;

      quill = new Quill(box, {
        theme: "snow",
        placeholder: "Escribe aquí…",
        modules: {
          toolbar: {
            container: [
              [{ header: [1, 2, 3, 4, false] }],
              ["bold", "italic", "underline", "strike"],
              [{ list: "ordered" }, { list: "bullet" }, { indent: "-1" }, { indent: "+1" }],
              ["blockquote", "code-block", "hr"],
              [{ align: [] }],
              ["link", "video"],
              ["upload", "library"],
              ["clean", "html"]
            ],
            handlers: handlers
          },
          uploader: {
            handler: function (range, files) {
              Array.prototype.forEach.call(files, function (f) {
                upload(f).then(function (j) { var r = quill.getSelection(true) || range; quill.insertEmbed(r.index, "image", j.url, "user"); })
                  .catch(function (e) { alert(e.message); });
              });
            }
          }
        }
      });
      // iframes pegados desde el portapapeles → video
      quill.clipboard.addMatcher("IFRAME", function (node) { return new Delta().insert({ video: node.getAttribute("src") }); });
      // al pegar desde Docs, Word o un visor de Markdown no se conservan colores ni fondos (fijan el negro y rompen el modo oscuro)
      quill.clipboard.addMatcher(Node.ELEMENT_NODE, function (node, delta) {
        delta.ops.forEach(function (op) { if (op.attributes) { delete op.attributes.color; delete op.attributes.background; } });
        return delta;
      });

      /* barra de imagen: tamaño, posición, texto alternativo, quitar */
      var imgBar = document.createElement("div"), curImg = null;
      imgBar.className = "ad-imgbar"; imgBar.hidden = true;
      imgBar.innerHTML = '<span>Tamaño</span>' + [["25", "25 %"], ["50", "50 %"], ["75", "75 %"], ["100", "100 %"], ["", "Original"]].map(function (o) { return '<button type="button" data-imgsize="' + o[0] + '">' + o[1] + '</button>'; }).join("")
        + '<span>Posición</span>' + [["left", "◧ Izquierda", "A la izquierda, con el texto alrededor"], ["center", "Centrada", "Centrada, en su propia línea"], ["right", "Derecha ◨", "A la derecha, con el texto alrededor"], ["", "Normal", "Como texto, sin flotar"]].map(function (o) { return '<button type="button" data-imgpos="' + o[0] + '" title="' + o[2] + '">' + o[1] + '</button>'; }).join("")
        + '<input type="text" data-imgalt placeholder="Texto alternativo (alt)"><button type="button" data-imgdel title="Quitar la imagen">✕</button>';
      wrap.appendChild(imgBar);
      function imgIndex() { var b = curImg && Quill.find(curImg); return b && b.scroll === quill.scroll ? quill.getIndex(b) : -1; }
      function imgBarShow(img) {
        curImg = img; imgBar.hidden = false;
        var f = CmsImage.formats(img);
        imgBar.querySelectorAll("[data-imgsize]").forEach(function (b) { b.classList.toggle("on", b.getAttribute("data-imgsize") === (f.imgsize || "")); });
        imgBar.querySelectorAll("[data-imgpos]").forEach(function (b) { b.classList.toggle("on", b.getAttribute("data-imgpos") === (f.imgpos || "")); });
        if (document.activeElement !== imgBar.querySelector("[data-imgalt]")) imgBar.querySelector("[data-imgalt]").value = img.getAttribute("alt") || "";
        quill.root.querySelectorAll("img.ad-img-on").forEach(function (i) { if (i !== img) i.classList.remove("ad-img-on"); });
        img.classList.add("ad-img-on");
        var r = img.getBoundingClientRect(), w = wrap.getBoundingClientRect();
        imgBar.style.left = Math.max(0, Math.min(r.left - w.left, w.width - imgBar.offsetWidth - 8)) + "px";
        var above = r.top - w.top - imgBar.offsetHeight - 6;   // encima de la imagen; si no cabe, debajo
        imgBar.style.top = (above >= 0 ? above : r.bottom - w.top + 6) + "px";
      }
      function imgBarHide() { if (curImg) curImg.classList.remove("ad-img-on"); curImg = null; imgBar.hidden = true; }
      quill.root.addEventListener("click", function (e) {
        var img = e.target.closest("img");
        if (!img) { imgBarHide(); return; }
        var b = Quill.find(img); if (!b) return;
        quill.setSelection(quill.getIndex(b), 1, "user");
        imgBarShow(img);
      });
      quill.on("selection-change", function (r) { if (curImg && r && !(r.length === 1 && r.index === imgIndex())) imgBarHide(); });
      quill.on("text-change", function () { if (curImg && !curImg.isConnected) imgBarHide(); });
      imgBar.addEventListener("mousedown", function (e) { if (e.target.tagName !== "INPUT") e.preventDefault(); });
      imgBar.addEventListener("click", function (e) {
        var b = e.target.closest("button"), i = imgIndex(); if (!b || i < 0) return;
        if (b.hasAttribute("data-imgsize")) quill.formatText(i, 1, "imgsize", b.getAttribute("data-imgsize"), "user");
        else if (b.hasAttribute("data-imgpos")) {
          var pos = b.getAttribute("data-imgpos");
          quill.formatText(i, 1, "imgpos", pos, "user");
          if ((pos === "left" || pos === "right") && !CmsImage.formats(curImg).imgsize) quill.formatText(i, 1, "imgsize", "50", "user");   // flotada sin tamaño = a la mitad
        } else if (b.hasAttribute("data-imgdel")) { quill.deleteText(i, 1, "user"); imgBarHide(); return; }
        var img = curImg; quill.setSelection(i, 1, "silent");
        setTimeout(function () { if (img.isConnected) imgBarShow(img); }, 30);
      });
      imgBar.querySelector("[data-imgalt]").addEventListener("input", function () { var i = imgIndex(); if (i >= 0) quill.formatText(i, 1, "alt", this.value.trim(), "user"); });
      imgBar.querySelector("[data-imgalt]").addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); this.blur(); } });

      var tb = wrap.querySelector(".ql-toolbar");
      tb.querySelector(".ql-upload").textContent = "Subir imagen";
      tb.querySelector(".ql-library").textContent = "Biblioteca";
      tb.querySelector(".ql-hr").textContent = "—";
      tb.querySelector(".ql-html").textContent = "HTML";
      tb.querySelector(".ql-html").classList.add("ql-html-toggle");
      Object.keys(titles).forEach(function (k) { tb.querySelectorAll(".ql-" + k).forEach(function (b) { b.title = titles[k]; }); });

      // sincronizar con el textarea oculto (en modo HTML manda el código tal cual se escribió)
      var visualHtml = function () {
        var empty = quill.getLength() <= 1 && !quill.root.querySelector("img,video,iframe,hr");
        if (empty) return "";
        var c = quill.root.cloneNode(true);   // sin la marca de imagen seleccionada
        c.querySelectorAll("img.ad-img-on").forEach(function (i) { i.classList.remove("ad-img-on"); if (!i.classList.length) i.removeAttribute("class"); });
        return c.innerHTML;
      };
      var sync = function () {
        if (mode === "html") { if (cm) cm.save(); ta.value = src.value.trim(); }
        else ta.value = visualHtml();
      };
      quill.on("text-change", function (d, o, source) { sync(); if (source === "user") ta.dispatchEvent(new Event("input", { bubbles: true })); });
      sync();
      var form = ta.closest("form");
      if (form) form.addEventListener("submit", sync);

      function toggleMode() {
        var btn = tb.querySelector(".ql-html");
        if (mode === "visual") {
          imgBarHide();
          src.value = prettyHtml(visualHtml());
          mode = "html";
          wrap.classList.add("ad-editor-html");
          btn.classList.add("ql-active");
          src.hidden = false;
          loadCodeMirror().then(function () {
            if (mode !== "html" || cm) return;
            cm = CodeMirror.fromTextArea(src, { mode: "htmlmixed", lineNumbers: true, lineWrapping: true, autoCloseTags: true, styleActiveLine: true, viewportMargin: 50 });
            cm.setSize("100%", wrap.classList.contains("ad-editor-lg") ? 520 : 360);
            cm.on("change", function () { cm.save(); ta.value = src.value.trim(); });
          }).catch(function () { /* sin CodeMirror: queda el textarea */ });
          src.addEventListener("input", function () { ta.value = src.value.trim(); });
        } else {
          if (cm) cm.save();
          var html = src.value.trim();
          mode = "visual";
          wrap.classList.remove("ad-editor-html");
          btn.classList.remove("ql-active");
          if (cm) { cm.toTextArea(); cm = null; }
          src.hidden = true;
          quill.setContents([], "silent");
          quill.clipboard.dangerouslyPasteHTML(0, html, "silent");
          sync();
        }
      }
    }
    window.cmsInitEditor = initEditor;
    document.querySelectorAll("textarea[data-html]").forEach(initEditor);
  }

  /* ---------------- conmutador Español / English ---------------- */
  document.querySelectorAll("[data-lang-switch]").forEach(function (sw) {
    var form = sw.closest("form");
    var key = "kt-edit-lang";
    function refValue(block) {
      var el = block.querySelector("input, textarea");
      if (!el) return "";
      if (el.hasAttribute("data-html")) { var d = document.createElement("div"); d.innerHTML = el.value; return d.textContent || ""; }
      return el.value || "";
    }
    function apply(lang) {
      form.setAttribute("data-edit-lang", lang);
      sw.querySelectorAll("[data-set-lang]").forEach(function (b) { b.classList.toggle("on", b.getAttribute("data-set-lang") === lang); });
      try { localStorage.setItem(key, lang); } catch (e) {}
      form.querySelectorAll(".ad-langs").forEach(function (g) {
        var es = g.querySelector('.ad-lang[data-lang="es"]'), en = g.querySelector('.ad-lang[data-lang="en"]');
        if (!es || !en) return;
        var old = g.querySelector(".ad-ref"); if (old) old.remove();
        var badge = g.parentNode.querySelector(".ad-missing"); if (badge) badge.remove();
        if (lang === "en") {
          var ref = refValue(es).trim();
          var r = document.createElement("div"); r.className = "ad-ref";
          r.innerHTML = "<b>ES:</b> " + (ref ? esc(ref.slice(0, 600)) : "<i>(vacío)</i>");
          en.appendChild(r);
          if (!refValue(en).trim() && ref) {
            var lbl = g.parentNode.querySelector("label");
            if (lbl) { var m = document.createElement("span"); m.className = "ad-missing"; m.textContent = "sin traducir"; lbl.appendChild(m); }
          }
        }
      });
    }
    sw.addEventListener("click", function (e) {
      var b = e.target.closest("[data-set-lang]");
      if (b) apply(b.getAttribute("data-set-lang"));
    });
    var initial = "es";
    try { initial = localStorage.getItem(key) === "en" ? "en" : "es"; } catch (e) {}
    apply(initial);
  });

  /* ---------------- campos de imagen: subir / biblioteca / vista previa ---------------- */
  function bindWidgets(root) {
  root.querySelectorAll("[data-upload]").forEach(function (btn) {
    if (btn.hasAttribute("data-bound")) return; btn.setAttribute("data-bound", "1");
    btn.addEventListener("click", function () {
      var row = btn.closest(".ad-image-row"), input = row.querySelector("[data-image-input]"), img = row.querySelector("[data-preview]");
      pickFile(function (file) {
        btn.disabled = true; btn.textContent = "Subiendo…";
        upload(file).then(function (j) { input.value = j.path; img.src = j.url; img.hidden = false; input.dispatchEvent(new Event("input", { bubbles: true })); })
          .catch(function (e) { alert(e.message); }).finally(function () { btn.disabled = false; btn.textContent = "Subir imagen"; });
      });
    });
  });
  root.querySelectorAll("[data-image-input]").forEach(function (input) {
    if (input.hasAttribute("data-bound")) return; input.setAttribute("data-bound", "1");
    input.addEventListener("change", function () {
      var img = input.closest(".ad-image-row").querySelector("[data-preview]");
      var v = imgUrl(input.value);
      if (!v) { img.hidden = true; return; }
      img.src = v; img.hidden = false;
    });
  });
  root.querySelectorAll("[data-pick]").forEach(function (btn) {
    if (btn.hasAttribute("data-bound")) return; btn.setAttribute("data-bound", "1");
    btn.addEventListener("click", function () {
      var input = btn.closest(".ad-image-row").querySelector("[data-image-input]");
      openPicker(btn.getAttribute("data-pick"), function (it) { input.value = it.path; input.dispatchEvent(new Event("change")); input.dispatchEvent(new Event("input", { bubbles: true })); });
    });
  });
  root.querySelectorAll("[data-upload-append]").forEach(function (btn) {
    if (btn.hasAttribute("data-bound")) return; btn.setAttribute("data-bound", "1");
    btn.addEventListener("click", function () {
      var ta = btn.closest(".ad-field").querySelector("textarea[data-image-list]"), suffix = ta.getAttribute("data-image-suffix") || "";
      pickFile(function (file) {
        btn.disabled = true; btn.textContent = "Subiendo…";
        upload(file).then(function (j) { ta.value = (ta.value.trim() ? ta.value.replace(/\s+$/, "") + "\n" : "") + j.path + suffix; })
          .catch(function (e) { alert(e.message); }).finally(function () { btn.disabled = false; btn.textContent = "Subir y agregar"; });
      });
    });
  });
  root.querySelectorAll("[data-pick-append]").forEach(function (btn) {
    if (btn.hasAttribute("data-bound")) return; btn.setAttribute("data-bound", "1");
    btn.addEventListener("click", function () {
      var ta = btn.closest(".ad-field").querySelector("textarea[data-image-list]"), suffix = ta.getAttribute("data-image-suffix") || "";
      openPicker(btn.getAttribute("data-pick-append"), function (it) { ta.value = (ta.value.trim() ? ta.value.replace(/\s+$/, "") + "\n" : "") + it.path + suffix; ta.dispatchEvent(new Event("input", { bubbles: true })); });
    });
  });
  /* ---------------- filas repetibles (campo 'rows', 1.55): agregar, subir, bajar, duplicar y quitar ---------------- */
  root.querySelectorAll("[data-rows]").forEach(function (box) {
    if (box.hasAttribute("data-bound")) return; box.setAttribute("data-bound", "1");
    var list = box.querySelector("[data-rows-list]"), tpl = box.querySelector("template[data-row-template]");
    var addBtn = box.querySelector("[data-row-add]"), empty = box.querySelector("[data-rows-empty]");
    var max = parseInt(box.getAttribute("data-max") || "0", 10), titleKey = box.getAttribute("data-row-title") || "";
    var seq = 0;
    function rows() { return Array.prototype.filter.call(list.children, function (el) { return el.hasAttribute("data-row"); }); }
    function own(el) { return el && el.closest("[data-rows]") === box; }
    function label(row) {
      var out = "";
      row.querySelectorAll("[name]").forEach(function (el) {
        if (out || !el.name || el.name.indexOf("[" + titleKey + "]") < 0 || el.type === "hidden") return;
        if (el.tagName === "SELECT") out = el.selectedIndex > 0 || el.value ? (el.options[el.selectedIndex] || {}).text || "" : "";
        else if (el.type !== "checkbox") out = el.value || "";
      });
      return out.replace(/<[^>]+>/g, "").replace(/\s+/g, " ").trim().slice(0, 80);
    }
    function refresh() {
      var rs = rows();
      rs.forEach(function (r, i) {
        var n = r.querySelector("[data-row-num]"); if (n) n.textContent = (i + 1) + ".";
        var t = r.querySelector("[data-row-label]"); if (t) t.textContent = label(r);
      });
      if (empty) empty.hidden = rs.length > 0;
      if (addBtn) addBtn.disabled = max > 0 && rs.length >= max;
    }
    function changed() { refresh(); box.dispatchEvent(new Event("input", { bubbles: true })); var f = box.closest("form"); if (f) f.dispatchEvent(new CustomEvent("cms:changed", { bubbles: true })); }
    function newKey() { return "n" + Date.now().toString(36) + (seq++); }
    function rekey(row, key) {
      var old = row.getAttribute("data-row-key"), name = box.getAttribute("data-rows");
      row.setAttribute("data-row-key", key);
      row.querySelectorAll("[name]").forEach(function (el) { el.name = el.name.split(name + "[" + old + "]").join(name + "[" + key + "]"); });
    }
    function make() {
      var w = document.createElement("div");
      w.innerHTML = tpl.innerHTML.replace(/__ROW__/g, newKey()).trim();
      return w.firstElementChild;
    }
    box.addEventListener("click", function (e) {
      var b = e.target.closest("button"); if (!b || !own(b)) return;
      var row = b.closest("[data-row]");
      if (b.hasAttribute("data-row-add")) {
        if (max > 0 && rows().length >= max) return;
        var nr = make(); list.appendChild(nr); bindWidgets(nr); changed();
        var f = nr.querySelector("input:not([type=hidden]), select, textarea"); if (f) f.focus();
      } else if (row && row.parentNode === list) {
        if (b.hasAttribute("data-row-up") && row.previousElementSibling) { list.insertBefore(row, row.previousElementSibling); changed(); }
        else if (b.hasAttribute("data-row-down") && row.nextElementSibling) { list.insertBefore(row.nextElementSibling, row); changed(); }
        else if (b.hasAttribute("data-row-dup")) {
          if (max > 0 && rows().length >= max) return;
          var c = row.cloneNode(true);
          c.querySelectorAll("[data-bound]").forEach(function (el) { el.removeAttribute("data-bound"); });
          rekey(c, newKey()); list.insertBefore(c, row.nextSibling); bindWidgets(c); changed();
        } else if (b.hasAttribute("data-row-del")) {
          if (!window.confirm("¿Quitar esta fila? Se pierde su contenido al guardar.")) return;
          row.remove(); changed();
        }
      }
    });
    box.addEventListener("input", function (e) { if (own(e.target)) refresh(); });
    box.addEventListener("change", function (e) { if (own(e.target)) refresh(); });
    refresh();
  });
  }
  window.cmsBindWidgets = bindWidgets;
  // un campo obligatorio dentro de un grupo plegado ('fieldset', 1.55): se abre el grupo para que el navegador pueda señalarlo
  document.addEventListener("invalid", function (e) {
    var d = e.target && e.target.closest ? e.target.closest("details.ad-fieldset") : null;
    if (d && !d.open) d.open = true;
  }, true);
  bindWidgets(document);

  /* ---------------- slug automático ---------------- */
  var form = document.querySelector("form[data-slug-source]");
  if (form) {
    var src = form.querySelector('[name="' + form.getAttribute("data-slug-source") + '"]'), slug = form.querySelector("[data-slug]"), prev = form.querySelector("[data-slug-preview]");
    var touched = !!(slug && slug.value) && !slug.hasAttribute("data-slug-auto");   // copia de Duplicar: la URL sigue al título hasta que se edite a mano
    var slugify = function (s) { return s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, ""); };
    // al teclear en el slug se conserva el guion final (si no, no se puede escribir "mi-articulo"); se remata al salir del campo
    var soft = function (s) { return s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/-{2,}/g, "-").replace(/^-+/, ""); };
    if (src && slug) {
      src.addEventListener("input", function () { if (!touched) { slug.value = slugify(src.value); if (prev) prev.textContent = slug.value; } });
      slug.addEventListener("input", function () { touched = slug.value !== ""; var v = soft(slug.value); if (v !== slug.value) slug.value = v; if (prev) prev.textContent = slugify(v); });
      slug.addEventListener("change", function () { slug.value = slugify(slug.value); if (prev) prev.textContent = slug.value; });
    }
  }

  /* ---------------- menú ---------------- */
  // cada fila elige la página de una lista (las de su idioma) o «Otra dirección…»; en el modo simple la dirección
  // escrita solo se ve con «Otra dirección…»
  function menuPicker(row, lang) {
    var input = row.querySelector('input[name^="url["]'), dl = document.getElementById("routes-" + lang);
    if (!input || !dl || row.querySelector("[data-menu-pick]")) return;
    var simple = document.body.classList.contains("ad-simple");
    var sel = document.createElement("select"); sel.setAttribute("data-menu-pick", ""); sel.setAttribute("aria-label", "Página del enlace");
    var known = false;
    Array.prototype.forEach.call(dl.options, function (o) {
      var op = document.createElement("option"); op.value = o.value; op.textContent = o.textContent || o.value;
      if (o.value === input.value) { op.selected = true; known = true; }
      sel.appendChild(op);
    });
    var other = document.createElement("option"); other.value = "__other"; other.textContent = "Otra dirección…"; if (!known) other.selected = true; sel.appendChild(other);
    input.parentNode.insertBefore(sel, input);
    function sync() { input.hidden = simple && sel.value !== "__other"; }
    sel.addEventListener("change", function () {
      if (sel.value === "__other") { input.hidden = false; input.focus(); input.select(); return; }
      input.value = sel.value;
      var label = row.querySelector('input[name^="label["]');
      if (label && !label.value.trim()) label.value = (sel.options[sel.selectedIndex].textContent || "").replace(/^[^:]+:\s*/, "");
      sync();
    });
    sync();
  }
  document.querySelectorAll("[data-menu-rows]").forEach(function (box) {
    var lang = box.getAttribute("data-lang");
    box.querySelectorAll(".ad-menu-row").forEach(function (r) { menuPicker(r, lang); });
    box.addEventListener("click", function (e) {
      var row = e.target.closest(".ad-menu-row");
      if (!row) return;
      if (e.target.matches("[data-remove]")) row.remove();
      if (e.target.matches("[data-up]") && row.previousElementSibling) row.parentNode.insertBefore(row, row.previousElementSibling);
      if (e.target.matches("[data-down]") && row.nextElementSibling) row.parentNode.insertBefore(row.nextElementSibling, row);
    });
    var add = box.parentNode.querySelector("[data-add-row]");
    if (add) add.addEventListener("click", function () {
      box.insertAdjacentHTML("beforeend", document.getElementById("menu-row-tpl").innerHTML.replace(/__L__/g, lang));
      var r = box.lastElementChild; menuPicker(r, lang); var s = r.querySelector("[data-menu-pick]"); if (s) s.focus();
    });
  });

  /* ---------------- medios: copiar, arrastrar, auto-envío ---------------- */
  document.querySelectorAll("[data-copy]").forEach(function (b) {
    b.addEventListener("click", function () {
      var v = b.getAttribute("data-copy");
      (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).then(function () { toast("Copiado: " + v); }, function () { window.prompt("Copia la ruta:", v); });
    });
  });
  var dz = document.querySelector("[data-dropzone]");
  if (dz) {
    var dform = dz.querySelector("form"), dinput = dform.querySelector("input[type=file]");
    dinput.addEventListener("change", function () { if (dinput.files.length) dform.submit(); });
    ["dragenter", "dragover"].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add("over"); }); });
    ["dragleave", "drop"].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove("over"); }); });
    dz.addEventListener("drop", function (e) {
      if (!e.dataTransfer || !e.dataTransfer.files.length) return;
      try { dinput.files = e.dataTransfer.files; dform.submit(); } catch (err) { alert("Tu navegador no permite soltar archivos aquí; usa el botón Subir archivos."); }
    });
  }

  /* ---------------- contadores SEO ---------------- */
  document.querySelectorAll('[name^="seo_title"], [name^="seo_desc"]').forEach(function (el) {
    var max = el.name.indexOf("seo_title") === 0 ? 60 : 160;
    var c = document.createElement("div"); c.className = "ad-count"; el.parentNode.appendChild(c);
    var upd = function () { c.textContent = el.value.length + " / " + max; c.classList.toggle("over", el.value.length > max); };
    el.addEventListener("input", upd); upd();
  });

  /* ---------------- editor de código (CodeMirror) ---------------- */
  document.querySelectorAll("textarea[data-code]").forEach(function (ta) {
    if (!window.CodeMirror) return;
    var mode = ta.getAttribute("data-mode") || "text/plain";
    var cm = CodeMirror.fromTextArea(ta, {
      mode: mode, theme: "eclipse", lineNumbers: true, lineWrapping: true, indentUnit: 4, tabSize: 4, indentWithTabs: false,
      matchBrackets: true, autoCloseBrackets: true, autoCloseTags: mode !== "text/css" && mode !== "text/javascript", styleActiveLine: true, viewportMargin: 50,
      extraKeys: { "Ctrl-S": function () { cm.save(); ta.form.requestSubmit(); }, "Cmd-S": function () { cm.save(); ta.form.requestSubmit(); }, Tab: function (c) { c.replaceSelection("    ", "end"); } }
    });
    cm.setSize("100%", "70vh");
    var dirty = false;
    cm.on("change", function () { dirty = true; });
    ta.form.addEventListener("submit", function () { cm.save(); dirty = false; });
    window.addEventListener("beforeunload", function (e) { if (dirty) { e.preventDefault(); e.returnValue = ""; } });
  });

  /* ---------------- campos condicionados: data-show-if='{"campo":"valor"}' se muestra solo si ese control tiene ese valor (o uno de la lista) ---------------- */
  document.querySelectorAll("[data-show-if]").forEach(function (el) {
    var cond; try { cond = JSON.parse(el.getAttribute("data-show-if")); } catch (e) { return; }
    var form = el.closest("form") || document;
    function val(name) {
      var c = form.querySelector('[name="' + name + '"]:not([type=hidden])') || form.querySelector('[name="' + name + '"]');
      if (!c) return "";
      if (c.type === "checkbox") return c.checked ? "1" : "0";
      return c.value;
    }
    function sync() {
      var ok = true;
      Object.keys(cond).forEach(function (k) { var want = cond[k], v = val(k); if (!(Array.isArray(want) ? want.indexOf(v) !== -1 : String(want) === v)) ok = false; });
      el.hidden = !ok;
    }
    Object.keys(cond).forEach(function (k) { form.querySelectorAll('[name="' + k + '"]').forEach(function (c) { c.addEventListener("change", sync); c.addEventListener("input", sync); }); });
    sync();
  });

  /* ---------------- pestañas (Ajustes): [data-tabs] con botones data-tab y paneles data-tab-panel; la activa va en ?tab= y en el campo oculto del formulario ---------------- */
  document.querySelectorAll("[data-tabs]").forEach(function (bar) {
    var scope = bar.closest("form") || document, btns = bar.querySelectorAll("[data-tab]"), panels = scope.querySelectorAll("[data-tab-panel]"), hidden = scope.querySelector("input[name=tab]");
    function show(key, push) {
      var found = false;
      panels.forEach(function (p) { var on = p.getAttribute("data-tab-panel") === key; p.hidden = !on; if (on) found = true; });
      if (!found && panels.length) { key = panels[0].getAttribute("data-tab-panel"); panels.forEach(function (p, i) { p.hidden = i !== 0; }); }
      btns.forEach(function (b) { b.classList.toggle("on", b.getAttribute("data-tab") === key); });
      if (hidden) hidden.value = key;
      if (push && window.history && history.replaceState) { var u = new URL(location.href); u.searchParams.set("tab", key); history.replaceState(null, "", u.toString()); }
    }
    btns.forEach(function (b) { b.addEventListener("click", function (e) { e.preventDefault(); show(b.getAttribute("data-tab"), true); }); });
    var q = new URL(location.href).searchParams.get("tab") || (hidden && hidden.value) || (btns[0] && btns[0].getAttribute("data-tab"));
    show(q, false);
  });

  /* ---------------- aviso de cambios sin guardar: form[data-dirty-warn]; marca [data-dirty-note] y avisa al salir ---------------- */
  document.querySelectorAll("form[data-dirty-warn]").forEach(function (f) {
    var dirty = false, note = f.querySelector("[data-dirty-note]");
    // un control dentro del editor que pertenece a otro formulario (form="…", p. ej. la voz de «Generar audio») no cuenta como cambio
    function mark(e) { if (e && e.target && e.target.form && e.target.form !== f) return; if (dirty) return; dirty = true; if (note) note.hidden = false; }
    f.addEventListener("input", mark); f.addEventListener("change", mark);
    f.addEventListener("submit", function () { dirty = false; });
    window.addEventListener("beforeunload", function (e) { if (dirty) { e.preventDefault(); e.returnValue = ""; } });
  });

  /* ---------------- campo categoría: "+ Nueva categoría…" muestra el cuadro del nombre ---------------- */
  document.querySelectorAll("[data-category]").forEach(function (box) {
    var sel = box.querySelector("[data-category-select]"), inp = box.querySelector("[data-category-new]");
    if (!sel || !inp) return;
    function sync() { inp.hidden = sel.value !== "__new__"; if (!inp.hidden) { inp.required = true; inp.focus(); } else inp.required = false; }
    sel.addEventListener("change", sync); sync();
  });

  /* ---------------- confirmaciones ---------------- */
  /* campo de color: el selector y el texto hex van a la par; × vuelve al color del tema */
  document.querySelectorAll(".ad-color-row").forEach(function (row) {
    var pick = row.querySelector("[data-color-pick]"), hex = row.querySelector("[data-color-hex]"), clear = row.querySelector("[data-color-clear]");
    pick.addEventListener("input", function () { hex.value = pick.value; pick.classList.remove("is-empty"); hex.dispatchEvent(new Event("input", { bubbles: true })); });
    hex.addEventListener("input", function () { if (/^#[0-9a-f]{6}$/i.test(hex.value)) { pick.value = hex.value; pick.classList.remove("is-empty"); } });
    clear.addEventListener("click", function () { hex.value = ""; pick.classList.add("is-empty"); hex.dispatchEvent(new Event("input", { bubbles: true })); });
  });
  /* blindaje contra mod_security: los campos con etiquetas (<script>, <?php…) viajan codificados (=?rb64?= = base64 con
     la cadena invertida) y auth.php los decodifica; si no, el firewall del hosting corta el POST con "Not Acceptable".
     Se invierte el base64 para que un firewall que lo decodifique obtenga bytes revueltos, no las etiquetas. Va en
     document (burbuja) para correr después de que Quill, CodeMirror y el constructor hayan volcado su contenido.
     Con data-armor-all (Ajustes) viaja codificado todo campo de texto con valor: claves de API (sk-…, AIza…), URL y
     textos libres también disparan reglas del firewall, y no hay forma de saber cuál de antemano. */
  document.addEventListener("submit", function (e) {
    var f = e.target; if (e.defaultPrevented || !f || f.hasAttribute("data-no-armor")) return;
    var all = f.hasAttribute("data-armor-all"), undo = [];
    f.querySelectorAll(all ? "textarea, input[type=hidden], input[type=text], input[type=password], input[type=url], input[type=email], input[type=tel], input[type=search], input:not([type])" : "textarea, input[type=hidden]").forEach(function (el) {
      if (el.disabled || !el.name || el.name === "_csrf" || el.value === "" || el.value.indexOf("=?rb64?=") === 0) return;
      if (!all && el.value.indexOf("<") === -1) return;
      var v = el.value;
      try { el.value = "=?rb64?=" + btoa(unescape(encodeURIComponent(v))).split("").reverse().join(""); undo.push([el, v]); } catch (err) {}
    });
    if (undo.length) setTimeout(function () { undo.forEach(function (u) { u[0].value = u[1]; }); }, 0);   // el envío ya tomó los valores
  });
  /* un campo obligatorio oculto (otro idioma, sección plegada) no debe bloquear el guardado: el navegador no puede enfocarlo */
  document.querySelectorAll("form").forEach(function (f) {
    f.addEventListener("submit", function () {
      f.querySelectorAll("[required]").forEach(function (el) { if (!el.offsetParent && el.type !== "hidden") el.removeAttribute("required"); });
    }, true);
  });
  document.querySelectorAll("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) { if (!window.confirm(f.getAttribute("data-confirm"))) e.preventDefault(); });
  });

  /* ---------------- tareas largas (1.60.1): <form data-busy="Generando audio…" data-busy-note="Tarda…"> ----------------
     Se envía con fetch para que la página siga viva: el botón pulsado muestra el texto de data-busy con un indicador,
     los botones del formulario (también los de fuera con form="id") se desactivan, aparece un aviso fijo y, si se intenta
     salir, el navegador pregunta. Al terminar se va adonde mande el servidor (admin_redirect responde JSON) y se ve el
     mensaje del resultado. Se registra después de data-confirm: si el usuario cancela, no se envía. */
  var busyNow = false;
  window.addEventListener("beforeunload", function (e) { if (busyNow) { e.preventDefault(); e.returnValue = ""; } });
  document.querySelectorAll("form[data-busy]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (e.defaultPrevented || !window.fetch || !window.FormData) return;
      e.preventDefault();
      if (busyNow) return;
      // 1.61.1: un archivo que pasa del máximo del servidor se avisa antes de mandarlo (PHP lo descartaría entero y
      // respondería «sesión inválida»); con data-chunked el archivo se manda en trozos y no hay máximo
      var maxIn = f.querySelector("input[name=MAX_FILE_SIZE]"), maxB = maxIn ? parseInt(maxIn.value, 10) || 0 : 0;
      var chunkAction = f.getAttribute("data-chunked"), bigFile = null, total = 0;
      Array.prototype.forEach.call(f.querySelectorAll("input[type=file]"), function (fi) {
        Array.prototype.forEach.call(fi.files || [], function (x) { total += x.size; if (!bigFile || x.size > bigFile.size) bigFile = x; });
      });
      if (maxB && total > maxB && !chunkAction) {
        alert("El archivo pesa " + mb(total) + " y el servidor acepta hasta " + mb(maxB) + ". Súbelo en partes más chicas o por FTP.");
        return;
      }
      busyNow = true;
      var btn = e.submitter || f.querySelector("[type=submit]");
      var body = new FormData(f);
      if (btn && btn.name) body.append(btn.name, btn.value);
      var buttons = Array.prototype.filter.call(f.elements, function (el) { return el.tagName === "BUTTON" || el.type === "submit"; });
      buttons.forEach(function (b) { b.disabled = true; });
      var label = btn ? btn.innerHTML : "";
      if (btn) { btn.classList.add("ad-busy"); btn.innerHTML = '<span class="ad-spin" aria-hidden="true"></span>' + escapeHtml(f.getAttribute("data-busy")); }
      var note = document.createElement("div");
      note.className = "ad-busy-note"; note.setAttribute("role", "status"); note.setAttribute("aria-live", "polite");
      var t0 = Date.now();
      function noteText(extra) {
        var s = Math.round((Date.now() - t0) / 1000);
        note.innerHTML = '<span class="ad-spin" aria-hidden="true"></span><div><strong>' + escapeHtml(f.getAttribute("data-busy")) + "</strong> <span class=\"ad-busy-time\">" + s + " s</span><br><small>" +
          escapeHtml(extra || f.getAttribute("data-busy-note") || "No cierres ni salgas de esta página hasta que termine.") + "</small></div>";
      }
      noteText(); document.body.appendChild(note);
      var timer = setInterval(function () { var el = note.querySelector(".ad-busy-time"); if (el) el.textContent = Math.round((Date.now() - t0) / 1000) + " s"; }, 1000);
      function fail(msg) {
        clearInterval(timer); busyNow = false;
        buttons.forEach(function (b) { b.disabled = false; });
        if (btn) { btn.classList.remove("ad-busy"); btn.innerHTML = label; }
        note.classList.add("is-error");
        note.innerHTML = "<div><strong>No se pudo terminar.</strong><br><small>" + escapeHtml(msg) + ' </small> <button type="button" class="ad-btn ad-btn-sm ad-btn-light">Recargar la página</button></div>';
        note.querySelector("button").addEventListener("click", function () { location.reload(); });
      }
      function why(r) {   // el texto del servidor si es un aviso corto (p. ej. «El envío pesa…»), si no, el código
        var t = (r.text || "").trim();
        return t && t.length < 300 && t.indexOf("<") < 0 ? t : "El servidor respondió " + r.status + ". Recarga para ver si se completó.";
      }
      if (chunkAction && bigFile) return sendChunks();
      function sendChunks() {   // 1.61.1: el archivo en trozos de hasta 8 MB, uno tras otro; el último ya hace la acción
        var size = Math.max(256 * 1024, Math.min(8 * 1024 * 1024, (maxB || 8 * 1024 * 1024) - 128 * 1024));
        var n = Math.max(1, Math.ceil(bigFile.size / size));
        var rnd = new Uint8Array(16); (window.crypto || window.msCrypto).getRandomValues(rnd);
        var token = Array.prototype.map.call(rnd, function (b) { return ("0" + b.toString(16)).slice(-2); }).join("");
        var csrf = f.querySelector("input[name=_csrf]");
        function one(i) {
          noteText("Subiendo " + mb(Math.min((i + 1) * size, bigFile.size)) + " de " + mb(bigFile.size) + " (" + Math.round(100 * i / n) + " %)" + (i === n - 1 ? "; ahora se descomprime…" : "") + ". No cierres esta página.");
          var b = new FormData();
          b.append("_csrf", csrf ? csrf.value : ""); b.append("action", chunkAction); b.append("token", token);
          b.append("index", String(i)); b.append("total", String(n)); b.append("offset", String(i * size)); b.append("name", bigFile.name);
          Array.prototype.forEach.call(f.elements, function (el) {   // los demás campos del formulario (1.62)
            if (!el.name || el.type === "file" || el.name === "MAX_FILE_SIZE" || b.has(el.name) || el.disabled || ((el.type === "checkbox" || el.type === "radio") && !el.checked)) return;
            b.append(el.name, el.value);
          });
          b.append("part", bigFile.slice(i * size, Math.min((i + 1) * size, bigFile.size)), "part");
          return fetch(f.getAttribute("action") || location.href, { method: "POST", body: b, credentials: "same-origin", headers: { "X-CMS-Busy": "1", "Accept": "application/json" } })
            .then(function (r) { return r.text().then(function (t) { return { ok: r.ok, status: r.status, text: t }; }); })
            .then(function (r) {
              var j = null; try { j = JSON.parse(r.text); } catch (x) {}
              if (!r.ok || !j) return fail(j && j.error ? j.error : why(r));
              if (j.redirect) { clearInterval(timer); busyNow = false; location.href = j.redirect; return; }
              return one(i + 1);
            });
        }
        one(0).catch(function () { fail("Se perdió la conexión con el servidor. Vuelve a elegir el archivo para subirlo otra vez."); });
      }
      fetch(f.getAttribute("action") || location.href, { method: "POST", body: body, credentials: "same-origin", headers: { "X-CMS-Busy": "1", "Accept": "application/json" } })
        .then(function (r) { return r.text().then(function (t) { return { ok: r.ok, status: r.status, text: t }; }); })
        .then(function (r) {
          var j = null; try { j = JSON.parse(r.text); } catch (x) {}
          if (!j || !j.redirect) return fail(r.ok ? "El servidor respondió algo inesperado. Recarga para ver si se completó." : why(r));
          clearInterval(timer); busyNow = false;
          location.href = j.redirect;
        })
        .catch(function () { fail("Se perdió la conexión con el servidor. Recarga la página para ver si se completó."); });
    });
  });
  function mb(n) { return (n / 1048576).toFixed(n < 10485760 ? 1 : 0) + " MB"; }
  function escapeHtml(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
})();
