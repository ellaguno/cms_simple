/* Una actividad H5P dentro del curso exportado como SCORM (paquete lms de cms_simple). Va en su propia página, en un
   marco de index.html: player.js deja en window.H5P_HOST qué actividad es y recibe aquí la calificación y la altura.
   El reproductor está en h5p-player/ con su licencia (GPL-3.0). */
(function () {
  'use strict';
  var host = window.parent.H5P_HOST, stage = document.getElementById('stage'), lastKey = '', lastAt = 0;
  if (!host) return;
  document.documentElement.lang = host.lang;
  function abs(p) { return new URL(p, location.href).href; }   // el reproductor escribe su marco en about:blank

  /* dónde se quedó el alumno; lo pide player.js antes de quitar el marco y cada tanto */
  window.h5pState = function () {
    try {
      var i = stage.querySelector('iframe').contentWindow.H5P.instances[0], s = i && typeof i.getCurrentState === 'function' ? i.getCurrentState() : null;
      return s === undefined || s === null ? '' : JSON.stringify(s);
    } catch (e) { return ''; }
  };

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
    host.result(m > 0 ? Math.floor(Math.max(0, Math.min(m, s)) * 100 / m + 1e-9) : null);
  }

  var o = { id: host.id, h5pJsonPath: abs(host.path), frameJs: abs('h5p-player/player/frame.bundle.js'), frameCss: abs('h5p-player/player/styles/h5p.css'), customCss: [abs('h5p-frame.css')],
    title: host.title, frame: true, copyright: true, icon: false, fullScreen: true, reportingIsEnabled: true, saveFreq: 3600 };
  if (host.l10n) o.translations = JSON.parse(JSON.stringify(host.l10n));   // el reproductor ignora objetos de otra ventana
  if (host.state) o.contentUserData = [{ state: host.state }];
  if (!window.H5PStandalone) { host.error(); return; }
  new window.H5PStandalone.H5P(stage, o).then(function () {
    window.H5P.externalDispatcher.on('xAPI', onXapi);
    new ResizeObserver(function () { host.height(stage.offsetHeight); }).observe(stage);
  }).catch(function (e) { if (window.console) console.error('[curso] H5P', e); host.error(); });
})();
