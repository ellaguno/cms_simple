/* Paquete lms — actividades H5P en una lección. Monta el reproductor (paquete aula-interactivas), manda a /aula/h5p el
   resultado cuando la actividad termina y guarda dónde se quedó el alumno (cada 15 s si cambió, y al salir). Sin alumno
   todo funciona, pero no se guarda. */
(function () {
  'use strict';
  var box = document.querySelector('[data-lms-h5p]');
  if (!box) return;
  var cfg = JSON.parse(box.querySelector('script[type="application/json"]').textContent);
  var stage = box.querySelector('[data-h5p-stage]'), statusEl = box.querySelector('[data-h5p-status]');
  var last = cfg.state || '', lastKey = '', lastAt = 0;

  function say(s) { statusEl.textContent = s + (cfg.save ? '' : (s ? ' · ' : '') + cfg.t.not_saved); }
  function fail(e) { stage.textContent = cfg.t.error; stage.classList.add('is-error'); if (window.console) console.error('[aula] H5P', e); }

  /* base64 al revés: el firewall de algunos hostings rechaza un POST con etiquetas HTML, y el estado puede traerlas */
  function pack(s) {
    var b = new TextEncoder().encode(s), o = '';
    for (var i = 0; i < b.length; i += 8192) o += String.fromCharCode.apply(null, b.subarray(i, i + 8192));
    return btoa(o).split('').reverse().join('');
  }
  function form(o) {
    var f = new FormData();
    f.append('lesson', cfg.lesson); f.append('_lms', cfg.csrf); f.append('rev', cfg.rev);
    Object.keys(o).forEach(function (k) { f.append(k, o[k]); });
    return f;
  }
  function state() {
    try {
      var w = stage.querySelector('iframe').contentWindow, i = w.H5P.instances[0];
      if (!i || typeof i.getCurrentState !== 'function') return '';
      var s = i.getCurrentState();
      return s === undefined || s === null ? '' : JSON.stringify(s);
    } catch (e) { return ''; }
  }
  function saveState(leaving) {
    if (!cfg.save) return;
    var s = state();
    if (!s || s === last) return;
    var f = form({ state: pack(s) }), prev = last;
    last = s;
    if (leaving && navigator.sendBeacon && navigator.sendBeacon(cfg.url, f)) return;
    fetch(cfg.url, { method: 'POST', body: f, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw 0; }).catch(function () { if (last === s) last = prev; });
  }

  function release() {   // se alcanzó el mínimo: el botón de la lección ya se puede usar (salvo que falte el video)
    var b = document.querySelector('[data-lms-need-h5p]'), n = document.querySelector('[data-lms-need-h5p-note]');
    if (n) n.hidden = true;
    if (b) { b.removeAttribute('data-lms-need-h5p'); if (!b.hasAttribute('data-lms-need-video')) { b.disabled = false; b.removeAttribute('aria-disabled'); } }
  }
  function result(score, max, tries) {
    var txt = max > 0 ? cfg.t.score.replace('%s', Math.floor(score * 100 / max + 1e-9)) : cfg.t.finished;
    say(txt);
    if (!cfg.save) return;
    fetch(cfg.url, { method: 'POST', body: form({ finished: 1, score: score, max: max }), credentials: 'same-origin', keepalive: true })
      .then(function (r) { if (r.status >= 500 || r.status === 429) throw 0; return r.json(); })
      .then(function (j) {
        if (!j.ok) { say(txt + ' · ' + cfg.t.save_error); return; }
        if (j.best !== null && j.best !== j.pct) txt += ' · ' + cfg.t.best.replace('%s', j.best);
        say(txt + (j.done ? ' · ' + cfg.t.done : ''));
        if (j.passed) { box.classList.add('is-done'); release(); }
      })
      .catch(function () { if (tries < 3) setTimeout(function () { result(score, max, tries + 1); }, 4000 * (tries + 1)); else say(txt + ' · ' + cfg.t.save_error); });
  }
  function onXapi(ev) {
    var verb = ev.getVerb && ev.getVerb();
    if (verb !== 'completed' && verb !== 'answered') return;
    var ctx = ((ev.data.statement || {}).context || {}).contextActivities || {};
    if (ctx.parent && [].concat(ctx.parent).length) return;   // una pregunta de dentro: cuenta la actividad completa
    var s = Number(ev.getScore()), m = Number(ev.getMaxScore());
    if (!isFinite(s) || !isFinite(m) || m <= 0) { if (verb === 'answered') return; s = 0; m = 0; }
    var key = s + '/' + m;   // algunas actividades avisan dos veces del mismo final
    if (key === lastKey && Date.now() - lastAt < 2000) return;
    lastKey = key; lastAt = Date.now();
    result(s, m, 0);
    setTimeout(function () { saveState(false); }, 1000);
  }

  function start() {
    var o = { id: 'lms-' + cfg.lesson, h5pJsonPath: cfg.path, frameJs: cfg.frame, frameCss: cfg.css, title: cfg.title, frame: true, copyright: true, icon: false, fullScreen: true,
      reportingIsEnabled: true, saveFreq: 3600, customCss: [cfg.fix] };
    if (cfg.l10n) o.translations = cfg.l10n;
    if (cfg.state) o.contentUserData = [{ state: cfg.state }];
    new window.H5PStandalone.H5P(stage, o).then(function () {
      window.H5P.externalDispatcher.on('xAPI', onXapi);
      if (!cfg.save) return;
      setInterval(function () { saveState(false); }, 15000);
      document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') saveState(true); });
      window.addEventListener('pagehide', function () { saveState(true); });
    }).catch(fail);
  }
  var s = document.createElement('script');
  s.src = cfg.main; s.onload = start; s.onerror = fail;
  document.head.appendChild(s);
})();
