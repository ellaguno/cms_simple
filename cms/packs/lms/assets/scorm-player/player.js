/* Reproductor del curso exportado como SCORM 1.2 (paquete lms de cms_simple).
   Habla con el LMS por la API de SCORM 1.2: avance y respuestas en cmi.suspend_data, el paso actual en
   cmi.core.lesson_location, estado (incomplete / completed / passed / failed) y calificación (promedio de las
   evaluaciones y de las actividades H5P con calificación mínima) en cmi.core.score.raw. Sin LMS funciona igual y guarda en el navegador. */
(function () {
  'use strict';
  var C = window.COURSE, T = C.t, $ = function (s, el) { return (el || document).querySelector(s); };
  document.documentElement.style.setProperty('--acc', C.color || '#0369a1');

  /* ---- API de SCORM 1.2: se busca en las ventanas de arriba y en la que abrió esta */
  function findAPI(w) { for (var i = 0; w && i < 12; i++) { if (w.API) return w.API; if (w.parent === w) break; w = w.parent; } return null; }
  var api = findAPI(window) || (window.opener ? findAPI(window.opener) : null), t0 = Date.now();
  var lms = {
    init: function () { return api ? api.LMSInitialize('') === 'true' : false; },
    get: function (k) { return api ? api.LMSGetValue(k) : ''; },
    set: function (k, v) { if (api) api.LMSSetValue(k, String(v)); },
    commit: function () { if (api) api.LMSCommit(''); },
    finish: function () { if (!api) return; var s = Math.round((Date.now() - t0) / 1000); lms.set('cmi.core.session_time', ('000' + Math.floor(s / 3600)).slice(-4) + ':' + ('0' + Math.floor(s % 3600 / 60)).slice(-2) + ':' + ('0' + s % 60).slice(-2)); lms.set('cmi.core.exit', 'suspend'); lms.commit(); api.LMSFinish(''); api = null; }
  };
  var on = lms.init();
  // d: pasos hechos, q: mejor calificación por evaluación, a: por actividad H5P (-1 = terminada, sin calificación),
  // h: dónde se quedó en cada actividad [versión, estado]
  var S = { d: {}, q: {}, a: {}, h: {}, loc: 0 };
  try { var raw = on ? lms.get('cmi.suspend_data') : localStorage.getItem('scorm:' + C.title); if (raw) S = Object.assign(S, JSON.parse(raw)); } catch (e) {}
  if (on) { var l = parseInt(lms.get('cmi.core.lesson_location'), 10); if (!isNaN(l)) S.loc = l; }

  var steps = C.steps, graded = steps.filter(function (s) { return s.type === 'quiz' || (s.h5p && s.h5p.min); });
  function best(s) { return s.type === 'quiz' ? S.q[s.id] : (S.a[s.id] >= 0 ? S.a[s.id] : undefined); }
  /* SCORM 1.2 deja 4096 caracteres: si no cabe, se sueltan primero los estados de actividades más grandes (se empiezan
     de nuevo, sin perder la calificación) */
  function packed() {
    var o = Object.assign({}, S, { h: Object.assign({}, S.h) }), json = JSON.stringify(o);
    while (json.length > 4096) {
      var k = Object.keys(o.h).sort(function (a, b) { return JSON.stringify(o.h[b]).length - JSON.stringify(o.h[a]).length; })[0];
      if (!k) break;
      delete o.h[k]; json = JSON.stringify(o);
    }
    return json;
  }
  function save() {
    var done = steps.filter(function (s) { return S.d[s.id]; }).length, all = done === steps.length;
    // la calificación (promedio de las evaluaciones) se manda cuando ya se presentaron todas: antes, con una calificación
    // mínima en el manifiesto, el LMS daría el curso por reprobado
    var tried = graded.filter(function (q) { return best(q) !== undefined; });
    var avg = graded.length && tried.length === graded.length ? Math.round(tried.reduce(function (a, q) { return a + best(q); }, 0) / graded.length) : null;
    if (on) {
      lms.set('cmi.suspend_data', packed());
      lms.set('cmi.core.lesson_location', S.loc);
      if (avg !== null) { lms.set('cmi.core.score.min', 0); lms.set('cmi.core.score.max', 100); lms.set('cmi.core.score.raw', avg); }
      lms.set('cmi.core.lesson_status', all ? (graded.length ? 'passed' : 'completed') : 'incomplete');
      lms.commit();
    } else { try { localStorage.setItem('scorm:' + C.title, JSON.stringify(S)); } catch (e) {} }
    var pct = Math.round(done * 100 / steps.length);
    $('[data-bar]').style.width = pct + '%'; $('[data-pct]').textContent = pct + ' %';
    side();
    return all;
  }

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function norm(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ').trim().replace(/^[ .,;:¡!¿?"'«»]+|[ .,;:¡!¿?"'«»]+$/g, ''); }
  function num(s) { s = String(s).replace(/[\s ]/g, ''); if (/^-?\d+,\d+$/.test(s)) s = s.replace(',', '.'); else if (/^-?\d{1,3}(,\d{3})+(\.\d+)?$/.test(s)) s = s.replace(/,/g, ''); return s !== '' && !isNaN(s) ? parseFloat(s) : null; }

  function side() {
    var h = '', mod = null;
    steps.forEach(function (s, i) {
      if (s.module !== mod) { mod = s.module; if (mod) h += '<h3>' + esc(mod) + '</h3>'; }
      h += '<button type="button" data-go="' + i + '" class="' + (S.d[s.id] ? 'done ' : '') + (s.type === 'quiz' ? 'quiz' : '') + '"' + (i === S.loc ? ' aria-current="true"' : '') + '><i>' + (S.d[s.id] ? '✓' : '') + '</i><span>' + esc(s.title) + (best(s) !== undefined ? ' · ' + best(s) + ' %' : '') + '</span></button>';
    });
    if (C.files.length) h += '<div class="files"><strong>' + esc(T.materials) + '</strong>' + C.files.map(function (f) { return '<a href="' + esc(f[1]) + '" target="_blank" rel="noopener">' + esc(f[0]) + '</a>'; }).join('') + '</div>';
    var el = $('[data-side]'); el.innerHTML = h;
    el.querySelectorAll('[data-go]').forEach(function (b) { b.addEventListener('click', function () { go(+b.dataset.go); el.classList.remove('open'); }); });
  }

  function nav(i) {
    return '<div class="actions">' + (i > 0 ? '<button class="btn ghost" data-prev>← ' + esc(T.prev) + '</button>' : '') + (i < steps.length - 1 ? '<button class="btn ghost" data-next>' + esc(T.next) + ' →</button>' : '') + '</div>';
  }
  function bindNav(el, i) { var p = $('[data-prev]', el), n = $('[data-next]', el); if (p) p.onclick = function () { go(i - 1); }; if (n) n.onclick = function () { go(i + 1); }; }

  function markDone(s) { if (!S.d[s.id] && h5pOk(s)) { S.d[s.id] = 1; if (save() && !S.fin) { S.fin = 1; save(); alert(T.complete); } } }

  /* ---- actividad H5P: cada una en su propia página (h5p.html), que habla con esta por window.H5P_HOST */
  var act = null;   // { s, frame } de la que está en pantalla
  function h5pOk(s) { return !s.h5p || !s.h5p.min || S.a[s.id] >= s.h5p.min; }
  function h5pKeep() {   // guarda en S dónde va el alumno; true si cambió
    if (!act) return false;
    var st = ''; try { st = act.frame.contentWindow.h5pState(); } catch (e) {}
    if (!st || (S.h[act.s.id] || [])[1] === st) return false;
    S.h[act.s.id] = [act.s.h5p.rev, st];
    return true;
  }
  function h5pLeave() { h5pKeep(); act = null; window.H5P_HOST = null; }
  setInterval(function () { if (h5pKeep()) save(); }, 15000);

  function h5p(s, i, el) {
    var fr = document.createElement('iframe'), msg = $('[data-h5p-msg]', el), keep = S.h[s.id];
    window.H5P_HOST = {
      id: 'act-' + i, path: s.h5p.path, title: s.h5p.title, lang: C.lang, l10n: C.l10n, state: keep && keep[0] === s.h5p.rev ? keep[1] : '',
      height: function (h) { fr.style.height = Math.max(120, Math.ceil(h)) + 'px'; },
      error: function () { fr.remove(); msg.textContent = T.h5p_missing; },
      result: function (pct) {
        var old = S.a[s.id];
        S.a[s.id] = Math.max(old === undefined ? -1 : old, pct === null ? -1 : pct);
        msg.textContent = pct === null ? T.h5p_finished : T.h5p_score.replace('%s', pct) + (S.a[s.id] > pct ? ' · ' + T.h5p_best.replace('%s', S.a[s.id]) : '');
        h5pKeep();
        if (h5pOk(s)) markDone(s);
        save(); lessonState(s, i, el);
      }
    };
    fr.title = s.h5p.title; fr.setAttribute('allow', 'fullscreen; autoplay; encrypted-media'); fr.allowFullscreen = true;
    fr.src = 'h5p.html';
    $('[data-h5p]', el).appendChild(fr);
    act = { s: s, frame: fr };
  }

  /* botón o «Terminada»: aparte, para cambiarlo sin volver a dibujar la lección (y perder la actividad a medias) */
  function lessonState(s, i, el) {
    var a = $('[data-state]', el);
    a.innerHTML = S.d[s.id] ? '<span class="ok">✓ ' + esc(T.done) + '</span>' : '<button class="btn" data-mark' + (h5pOk(s) ? '' : ' disabled') + '>' + esc(T.mark) + '</button>';
    var mk = $('[data-mark]', a); if (mk) mk.onclick = function () { markDone(s); if (i < steps.length - 1) go(i + 1); else lessonState(s, i, el); };
  }

  function lesson(s, i) {
    var v = s.video, vh = '';
    if (v.kind === 'youtube') vh = '<div class="video"><iframe src="https://www.youtube-nocookie.com/embed/' + esc(v.src) + '?rel=0" allowfullscreen allow="encrypted-media; fullscreen"></iframe></div>';
    else if (v.kind === 'vimeo') vh = '<div class="video"><iframe src="https://player.vimeo.com/video/' + esc(v.src) + '?dnt=1" allowfullscreen allow="fullscreen"></iframe></div>';
    else if (v.kind === 'file') vh = '<div class="video"><video controls playsinline preload="metadata" src="' + esc(v.src) + '"' + (v.poster ? ' poster="' + esc(v.poster) + '"' : '') + '></video></div>';
    var h = '<div><p class="kicker">' + esc(s.module || '') + (s.duration ? ' · ' + esc(s.duration) : '') + '</p><h2>' + esc(s.title) + '</h2>' + (s.summary ? '<p class="lead">' + esc(s.summary) + '</p>' : '') + vh
      + '<div class="body">' + s.body + '</div>'
      + (s.h5p ? '<div class="h5p" data-h5p></div><p class="h5p-bar"><span data-h5p-msg role="status">' + esc(S.a[s.id] >= 0 ? T.h5p_best.replace('%s', S.a[s.id]) : (S.a[s.id] === -1 ? T.h5p_finished : '')) + '</span>' + (s.h5p.min ? '<span>' + esc(T.h5p_min.replace('%s', s.h5p.min)) + '</span>' : '') + '</p>' : '')
      + (s.files.length ? '<div class="files-l"><strong>' + esc(T.materials) + '</strong>' + s.files.map(function (f) { return '<a href="' + esc(f[1]) + '" target="_blank" rel="noopener">' + esc(f[0]) + '</a>'; }).join('') + '</div>' : '')
      + '<div class="actions" data-state></div>' + nav(i) + '</div>';
    var el = $('[data-main]'); el.innerHTML = h;
    lessonState(s, i, el);
    if (s.h5p) h5p(s, i, el);
    var vid = $('video', el);
    if (vid) { var seen = {}; vid.addEventListener('timeupdate', function () { if (vid.duration) seen[Math.floor(vid.currentTime / vid.duration * 20)] = 1; if (Object.keys(seen).length >= Math.ceil(20 * (C.videoPct || 90) / 100)) { markDone(s); lessonState(s, i, el); } }); vid.addEventListener('ended', function () { markDone(s); lessonState(s, i, el); }); }
    bindNav(el, i);
  }

  function quiz(s, i, result) {
    var h = '<div><p class="kicker">' + esc(T.quiz) + (s.pass ? ' · ' + s.pass + ' %' : '') + '</p><h2>' + esc(s.title) + (S.d[s.id] ? ' <span class="ok">✓</span>' : '') + '</h2>' + (s.intro ? '<div class="body">' + s.intro + '</div>' : '');
    if (result) h += '<p class="score">' + result.pct + ' %</p><p class="' + (result.pct >= s.pass ? 'ok' : '') + '">' + esc(result.pct >= s.pass ? T.passed : T.failed) + '</p>';
    h += '<form data-quiz>';
    s.questions.forEach(function (q, k) {
      var r = result ? result.marks[k] : null, cls = r === null || r === undefined ? '' : (r >= q.points ? 'right' : (r > 0 ? 'partial' : 'wrong'));
      h += '<fieldset class="q ' + cls + '"><legend>' + (k + 1) + '. ' + q.text + '</legend>';
      var nm = 'q' + k, a = result ? result.ans[k] : null;
      if (q.kind === 'single' || q.kind === 'multi') {
        if (q.kind === 'multi') h += '<p class="hint">' + esc(T.multi) + '</p>';
        q.options.forEach(function (o, j) { var chk = a !== null && (q.kind === 'multi' ? a.indexOf(j) >= 0 : a === j); h += '<label><input type="' + (q.kind === 'multi' ? 'checkbox' : 'radio') + '" name="' + nm + '" value="' + j + '"' + (chk ? ' checked' : '') + (result ? ' disabled' : '') + '><span>' + o[0] + '</span></label>'; });
      } else if (q.kind === 'tf') {
        [['v', T['true']], ['f', T['false']]].forEach(function (o) { h += '<label><input type="radio" name="' + nm + '" value="' + o[0] + '"' + (a === o[0] ? ' checked' : '') + (result ? ' disabled' : '') + '><span>' + esc(o[1]) + '</span></label>'; });
      } else if (q.kind === 'open') {
        h += '<p class="hint">' + esc(T.open_note) + '</p><textarea name="' + nm + '" rows="4"' + (result ? ' disabled' : '') + '>' + (a ? esc(a) : '') + '</textarea>';
      } else h += '<input type="text" name="' + nm + '" value="' + (a ? esc(a) : '') + '"' + (result ? ' disabled' : '') + '>';
      if (result && q.kind !== 'open') {
        var right = q.kind === 'single' || q.kind === 'multi' ? q.options.filter(function (o) { return o[1]; }).map(function (o) { return o[0]; }).join(' · ')
          : q.kind === 'tf' ? (q.answers[0] === 'v' ? T['true'] : T['false']) : q.kind === 'num' ? q.answers.join(' | ') + (q.tol ? ' ± ' + q.tol : '') : '';
        h += '<p class="fb"><strong>' + esc(r >= q.points ? T.correct : T.wrong) + '</strong>' + (r < q.points && right ? ' · ' + esc(T.right_answer) + ': ' + (q.kind === 'single' || q.kind === 'multi' ? right : esc(right)) : '') + (q.explain ? '<br>' + q.explain : '') + '</p>';
      }
      h += '</fieldset>';
    });
    h += '<div class="actions">' + (result ? '<button type="button" class="btn ghost" data-retry>' + esc(T.retry) + '</button>' : '<button class="btn">' + esc(T.submit) + '</button>') + '</div></form>' + nav(i) + '</div>';
    var el = $('[data-main]'); el.innerHTML = h;
    var f = $('[data-quiz]', el);
    f.onsubmit = function (e) {
      e.preventDefault();
      var ans = [], marks = [], pts = 0, max = 0, blank = 0;
      s.questions.forEach(function (q, k) {
        var nm = 'q' + k, a, m = 0;
        if (q.kind === 'multi') { a = [].map.call(f.querySelectorAll('[name="' + nm + '"]:checked'), function (x) { return +x.value; }); if (!a.length) blank++; }
        else if (q.kind === 'single') { var x = f.querySelector('[name="' + nm + '"]:checked'); a = x ? +x.value : null; if (a === null) blank++; }
        else if (q.kind === 'tf') { var y = f.querySelector('[name="' + nm + '"]:checked'); a = y ? y.value : null; if (a === null) blank++; }
        else { a = f.querySelector('[name="' + nm + '"]').value; if (!a.trim()) blank++; }
        if (q.kind === 'single') m = a !== null && q.options[a] && q.options[a][1] ? q.points : 0;
        else if (q.kind === 'multi') { var c = 0, w = 0, tot = q.options.filter(function (o) { return o[1]; }).length; a.forEach(function (j) { if (q.options[j][1]) c++; else w++; }); m = tot && a.length ? Math.max(0, (c - w) / tot) * q.points : 0; }
        else if (q.kind === 'tf') m = a === q.answers[0] ? q.points : 0;
        else if (q.kind === 'short') m = norm(a) !== '' && q.answers.indexOf(norm(a)) >= 0 ? q.points : 0;
        else if (q.kind === 'num') { var n = num(a); m = n !== null && q.answers.some(function (t) { return Math.abs(n - t) <= q.tol + 1e-9; }) ? q.points : 0; }
        if (q.kind !== 'open') { pts += m; max += q.points; }
        ans.push(a); marks.push(q.kind === 'open' ? null : m);
      });
      if (blank && !confirm(T.unanswered)) return;
      var pct = max ? Math.floor(pts * 100 / max + 1e-9) : 100;
      S.q[s.id] = Math.max(S.q[s.id] || 0, pct);
      if (pct >= s.pass) markDone(s); else save();
      quiz(s, i, { pct: pct, ans: ans, marks: marks });
      $('[data-main]').scrollTop = 0;
    };
    var rt = $('[data-retry]', el); if (rt) rt.onclick = function () { quiz(s, i, null); };
    bindNav(el, i);
  }

  function go(i) {
    h5pLeave();
    i = Math.max(0, Math.min(steps.length - 1, i)); S.loc = i;
    var s = steps[i];
    if (s.type === 'quiz') quiz(s, i, null); else lesson(s, i);
    save(); $('[data-main]').scrollTop = 0; $('[data-main]').focus();
  }

  $('[data-title]').textContent = C.title;
  $('[data-menu]').onclick = function () { $('[data-side]').classList.toggle('open'); };
  go(S.loc || 0);
  window.addEventListener('pagehide', function () { h5pKeep(); save(); lms.finish(); });
  window.addEventListener('beforeunload', function () { h5pKeep(); save(); lms.finish(); });
})();
