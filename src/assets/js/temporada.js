/* Decoración según la época del año (familia GR). Sin dependencias ni estilos escritos en la página, así que vale con
   cualquier CSP que permita los guiones de la propia web. Se activa sola por fechas; con ?temporada=<clave> se prueba
   una (navidad, sanvalentin, carnaval, primavera, canarias, verano, halloween) y con ?temporada=no se quita.
   Discreta: una tira fina arriba y, la primera vez de cada visita, unos segundos de copos, confeti o pétalos que no
   tapan nada (no reciben clics). Con movimiento reducido solo queda la tira, quieta. */
(function () {
  'use strict';
  if (window.__temporadaGR) return;
  window.__temporadaGR = true;

  var dia = 864e5;
  function pascua(a) {
    var b = a % 19, c = Math.floor(a / 100), d = a % 100, e = Math.floor(c / 4), f = c % 4, g = Math.floor((c + 8) / 25),
      h = Math.floor((c - g + 1) / 3), i = (19 * b + c - e - h + 15) % 30, k = Math.floor(d / 4), l = d % 4,
      m = (32 + 2 * f + 2 * k - i - l) % 7, n = Math.floor((b + 11 * i + 22 * m) / 451), mes = Math.floor((i + m - 7 * n + 114) / 31);
    return new Date(a, mes - 1, ((i + m - 7 * n + 114) % 31) + 1);
  }
  function entre(hoy, a, b) { return hoy >= a && hoy <= b; }

  var EPOCAS = {
    navidad: { cosas: ['❄', '❅', '❆'], colores: ['#9cc4e4', '#b8d6ee', '#d4e6f5'], luces: ['#e23b3b', '#f2c14e', '#2e9e5b', '#3b7be2'], cae: 1 },
    sanvalentin: { cosas: ['♥', '♡'], colores: ['#e0457b', '#f27aa0', '#c2185b'], luces: ['#e0457b', '#f6b3c8'], cae: 1 },
    carnaval: { cosas: ['▬', '●', '▲', '■'], colores: ['#e23b3b', '#f2c14e', '#2e9e5b', '#3b7be2', '#9b4de0', '#ff7a4d'], luces: ['#e23b3b', '#f2c14e', '#2e9e5b', '#3b7be2', '#9b4de0'], cae: 1, gira: 1 },
    primavera: { cosas: ['✿', '❀'], colores: ['#f2a7c3', '#f7c6d9', '#c9a7f2', '#f6d365'], luces: ['#f2a7c3', '#9ed29e', '#f6d365'], cae: 1, gira: 1 },
    canarias: { cosas: ['▬', '●', '■'], colores: ['#ffffff', '#0068b3', '#ffcc00'], luces: ['#ffffff', '#0068b3', '#ffcc00'], cae: 1, gira: 1 },
    verano: { cosas: ['○', '◦'], colores: ['#5fb6e6', '#8fd0f0', '#3aa0d8'], luces: ['#f6b73c', '#5fb6e6'], cae: -1 },
    halloween: { cosas: ['🎃', '🦇', '🍂'], colores: ['#e07b24'], luces: ['#e07b24', '#5b2a86'], cae: 1 }
  };

  function epocaDeHoy(f) {
    var a = f.getFullYear(), hoy = new Date(a, f.getMonth(), f.getDate()), p = pascua(a);
    function d(m, n) { return new Date(a, m - 1, n); }
    function desdePascua(n) { return new Date(p.getTime() + n * dia); }
    if (hoy >= d(12, 1) || hoy <= d(1, 6)) return 'navidad';
    if (entre(hoy, d(2, 10), d(2, 14))) return 'sanvalentin';
    if (entre(hoy, desdePascua(-60), desdePascua(-42))) return 'carnaval';
    if (entre(hoy, desdePascua(-7), desdePascua(1)) || entre(hoy, d(3, 20), d(4, 30))) return 'primavera';
    if (entre(hoy, d(5, 28), d(5, 30))) return 'canarias';
    if (entre(hoy, d(7, 1), d(8, 31))) return 'verano';
    if (entre(hoy, d(10, 25), d(11, 1))) return 'halloween';
    return null;
  }

  var pedida = null;
  try { pedida = new URLSearchParams(location.search).get('temporada'); } catch (e) {}
  if (pedida === 'no') return;
  var clave = pedida && EPOCAS[pedida] ? pedida : epocaDeHoy(new Date());
  if (!clave) return;
  var E = EPOCAS[clave];
  var quieto = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  function poner(el, estilos) { for (var k in estilos) el.style[k] = estilos[k]; return el; }

  function tira() {
    var paso = 26, capas = [];
    for (var c = 0; c < 2; c++) {
      var fondo = [];
      E.luces.forEach(function (color, i) {
        if (i % 2 !== c) return;
        var x = paso / 2 + i * paso;
        fondo.push('radial-gradient(circle at ' + x + 'px 3px, ' + color + ' 2.2px, transparent 3px)');
      });
      if (!fondo.length) continue;
      var capa = poner(document.createElement('div'), {
        position: 'absolute', inset: '0', backgroundImage: fondo.join(','),
        backgroundSize: (paso * E.luces.length) + 'px 7px', backgroundRepeat: 'repeat-x'
      });
      capas.push(capa);
    }
    var t = poner(document.createElement('div'), {
      position: 'fixed', top: '0', left: '0', right: '0', height: '7px', pointerEvents: 'none',
      zIndex: '2147483000', opacity: '0.85'
    });
    t.setAttribute('aria-hidden', 'true');
    t.className = 'temporada-gr temporada-' + clave;
    capas.forEach(function (capa, i) {
      t.appendChild(capa);
      if (!quieto && capa.animate) capa.animate([{ opacity: 1 }, { opacity: 0.35 }, { opacity: 1 }], { duration: 2400, delay: i * 1200, iterations: Infinity, easing: 'ease-in-out' });
    });
    document.body.appendChild(t);
  }

  function lluvia() {
    if (quieto || !document.body.animate) return;
    try {
      if (!pedida && sessionStorage.getItem('temporada-gr') === clave) return;
      sessionStorage.setItem('temporada-gr', clave);
    } catch (e) {}
    var caja = poner(document.createElement('div'), { position: 'fixed', inset: '0', overflow: 'hidden', pointerEvents: 'none', zIndex: '2147483000' });
    caja.setAttribute('aria-hidden', 'true');
    document.body.appendChild(caja);
    var ancho = window.innerWidth || 800, alto = window.innerHeight || 600, n = ancho < 600 ? 10 : 18, ultimo = 0;
    for (var i = 0; i < n; i++) {
      var tam = 10 + Math.random() * 10, dur = 7000 + Math.random() * 5000, retraso = Math.random() * 5000;
      var s = poner(document.createElement('span'), {
        position: 'absolute', left: (Math.random() * ancho) + 'px', top: E.cae > 0 ? '-30px' : (alto + 10) + 'px',
        fontSize: tam + 'px', lineHeight: '1', color: E.colores[i % E.colores.length], opacity: '0',
        textShadow: '0 0 1px rgba(0,0,0,.25)', fontFamily: 'system-ui, sans-serif'
      });
      s.textContent = E.cosas[i % E.cosas.length];
      caja.appendChild(s);
      var deriva = (Math.random() - 0.5) * 120, giro = E.gira ? (Math.random() * 720 - 360) : 0, recorrido = (alto + 60) * E.cae;
      s.animate([
        { transform: 'translate(0,0) rotate(0deg)', opacity: 0 },
        { opacity: 0.8, offset: 0.1 },
        { opacity: 0.8, offset: 0.8 },
        { transform: 'translate(' + deriva + 'px,' + recorrido + 'px) rotate(' + giro + 'deg)', opacity: 0 }
      ], { duration: dur, delay: retraso, easing: 'linear', fill: 'forwards' });
      ultimo = Math.max(ultimo, dur + retraso);
    }
    setTimeout(function () { caja.remove(); }, ultimo + 200);
  }

  function arrancar() { tira(); lluvia(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', arrancar);
  else arrancar();
})();
