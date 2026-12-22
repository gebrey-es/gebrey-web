/* Visitas de las webs de GEBREY, sin terceros. Es el mismo fichero en gebrey.es, grgestor.es, forma.gebrey.es y citras.es:
   si se cambia, hay que copiarlo a las cuatro. Avisa al panel de gebrey.es (panel/visto.php) de que una persona mira la
   página, tras un gesto suyo o cinco segundos con ella a la vista, y de los enlaces que pulsa hacia fuera.
   Para saber cuántas vuelven, cada web guarda su cookie «visto»: el día de la primera visita, el de la última y cuántos
   días van. No lleva identificador, no se comparte entre webs y caduca a los 13 meses de la primera visita. La repite
   visto-cookie.php, en cada web, porque Safari borra a los 7 días las que pone un guion.
   Con ?visto=no, este navegador deja de contar en esta web; con ?visto=si, vuelve a contar. */
(function () {
  var yo = document.currentScript, prueba = yo && yo.getAttribute('data-destino'), destino = prueba || 'https://gebrey.es/panel/visto.php';
  if (!prueba && (['gebrey.es', 'grgestor.es', 'forma.gebrey.es', 'citras.es'].indexOf(location.hostname) < 0 || navigator.webdriver)) return;
  if (window.top !== window.self) return;

  var FECHA = /^\d{4}-\d\d-\d\d$/;
  function cookie(v, hasta) {
    if (v === undefined) {
      var m = document.cookie.match(/(?:^|; )visto=([^;]*)/);
      return m ? m[1] : '';
    }
    document.cookie = 'visto=' + v + '; path=/; expires=' + hasta.toUTCString() + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }
  function hoy() {
    var p = {};
    new Intl.DateTimeFormat('es', { timeZone: 'Atlantic/Canary', year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
    return p.year + '-' + p.month + '-' + p.day;
  }
  function trece(dia) {
    var d = new Date(dia + 'T12:00:00Z');
    d.setUTCMonth(d.getUTCMonth() + 13);
    return d;
  }
  function repetir() { fetch('/visto-cookie.php', { method: 'POST', keepalive: true }).catch(function () {}); }
  function mandar(o) {
    var t = JSON.stringify(o);
    if ('keepalive' in Request.prototype) fetch(destino, { method: 'POST', body: t, mode: 'no-cors', credentials: 'omit', keepalive: true }).catch(function () {});
    else navigator.sendBeacon(destino, t);
  }

  var quiere = (location.search.match(/[?&]visto=(no|si)(?:&|$)/) || [])[1];
  if (quiere) {
    cookie(quiere === 'no' ? 'no' : '', quiere === 'no' ? trece(hoy()) : new Date(0));
    if (quiere === 'no') repetir();
    // fuera de la barra: si la dirección se comparte, quien la abra tiene que contar
    var u = new URL(location.href);
    u.searchParams.delete('visto');
    history.replaceState(history.state, '', u.pathname + u.search + u.hash);
  }
  if (cookie() === 'no') return;

  var hecho = false, contado = '', reloj = 0, GESTOS = ['pointerdown', 'keydown', 'wheel', 'touchmove'];
  function visto() {
    if (hecho) return;
    hecho = true;
    clearTimeout(reloj);
    GESTOS.forEach(function (g) { removeEventListener(g, gesto, true); });
    var dia = contado = hoy(), c = cookie().split('.'), persona = null;
    if (c.length !== 3 || !FECHA.test(c[0]) || !FECHA.test(c[1]) || !(+c[2] > 0) || trece(c[0]) < new Date()) persona = [dia, null, 1];
    else if (c[1] < dia) persona = [c[0], c[1], +c[2] + 1];
    if (persona) {
      var v = persona[0] + '.' + dia + '.' + persona[2];
      cookie(v, trece(persona[0]));
      if (cookie() === v) repetir();
      else persona = null; // sin cookies no se sabe si ya ha contado hoy: solo cuenta la página
    }
    var ref = '';
    try { ref = document.referrer ? new URL(document.referrer).hostname : ''; } catch (e) {}
    mandar({ d: dia, r: location.pathname, p: persona, o: ref, u: new URLSearchParams(location.search).get('utm_source') || '' });
  }
  function gesto(e) { if (e.isTrusted) visto(); }
  function esperar() {
    clearTimeout(reloj);
    if (!hecho && document.visibilityState === 'visible') reloj = setTimeout(visto, 5000);
  }
  function escuchar() { GESTOS.forEach(function (g) { addEventListener(g, gesto, { capture: true, passive: true }); }); }
  document.addEventListener('visibilitychange', function () {
    // una pestaña que se quedó abierta y se vuelve a mirar otro día es otra visita
    if (hecho && document.visibilityState === 'visible' && hoy() !== contado) { hecho = false; escuchar(); }
    esperar();
  });
  escuchar();
  esperar();

  function pulsado(e) {
    if (e.type === 'auxclick' && e.button !== 1) return;
    var a = e.isTrusted && e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    var s = a.protocol === 'mailto:' ? 'Correo' : a.protocol === 'tel:' ? 'Teléfono' : '';
    if (!s && /^https?:$/.test(a.protocol) && (a.host !== location.host || /^\/demo(\/|$)/.test(a.pathname))) {
      var id = a.hostname === 'play.google.com' && new URLSearchParams(a.search).get('id');
      s = id ? 'play.google.com/' + id : a.hostname + a.pathname.replace(/\/$/, '');
    }
    if (s) { visto(); mandar({ d: hoy(), s: s }); }
  }
  document.addEventListener('click', pulsado, true);
  document.addEventListener('auxclick', pulsado, true); // la rueda del ratón
})();
