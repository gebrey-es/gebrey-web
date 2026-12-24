/* Panel de las webs de GEBREY: ponerse al día, etiquetas del gráfico, «Ver más», instalar y entrar con la huella */
(function () {
  // al abrirlo con datos de hace rato, se piden y se cambia lo que hay sin parpadeos
  function alDia() {
    var p = document.getElementById('panel');
    if (!p || p.getAttribute('data-viejo') !== '1') return;
    p.setAttribute('data-viejo', '0');
    p.setAttribute('aria-busy', 'true');
    var l = p.querySelector('[data-al-dia]'), decia = l && l.textContent;
    if (l) l.textContent = 'Leyendo…';
    fetch('al-dia.php', { method: 'POST', headers: { 'X-Csrf': p.getAttribute('data-csrf') } }).then(function (r) {
      if (!r.ok) throw new Error();
      return fetch(location.href);
    }).then(function (r) { return r.text(); }).then(function (t) {
      var nuevo = new DOMParser().parseFromString(t, 'text/html').getElementById('panel');
      if (!nuevo) return;
      var abiertos = [].map.call(p.querySelectorAll('[data-abre][aria-expanded="true"]'), function (b) { return b.getAttribute('data-abre'); });
      nuevo = document.importNode(nuevo, true);
      p.replaceWith(nuevo);
      abiertos.forEach(function (m) { abrir(nuevo.querySelector('[data-abre="' + m + '"]')); });
    }).catch(function () { p.removeAttribute('aria-busy'); if (l) l.textContent = decia; });
  }
  alDia();
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState !== 'visible') return;
    var p = document.getElementById('panel');
    if (p && Date.now() - abierto > 300000) { abierto = Date.now(); p.setAttribute('data-viejo', '1'); alDia(); }
  });
  var abierto = Date.now();

  // cada mes se abre en sus semanas
  function abrir(b) {
    if (!b) return;
    var si = b.getAttribute('aria-expanded') !== 'true';
    b.setAttribute('aria-expanded', si);
    b.closest('table').querySelectorAll('[data-de="' + b.getAttribute('data-abre') + '"]').forEach(function (f) { f.hidden = !si; });
  }

  // etiquetas del gráfico: con el ratón, el dedo o el teclado
  var pista = document.getElementById('pista');
  function mostrar(c) {
    pista.textContent = '';
    JSON.parse(c.getAttribute('data-pista')).forEach(function (t, i) {
      var l = document.createElement(i === 1 ? 'b' : 'span');
      l.textContent = t;
      pista.appendChild(l);
    });
    pista.hidden = false;
    var r = c.getBoundingClientRect(), w = pista.offsetWidth;
    pista.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left + r.width / 2 - w / 2)) + 'px';
    pista.style.top = Math.max(8, r.top - pista.offsetHeight - 6) + 'px';
  }
  function ocultar() { if (pista) pista.hidden = true; }
  ['pointerover', 'focusin'].forEach(function (ev) {
    document.addEventListener(ev, function (e) {
      var c = e.target.closest && e.target.closest('[data-pista]');
      if (c) mostrar(c); else ocultar();
    });
  });
  document.addEventListener('focusout', ocultar);
  addEventListener('scroll', ocultar, { passive: true });

  var aviso = null;
  addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    aviso = e;
    document.querySelectorAll('[data-instalar]').forEach(function (b) { b.hidden = false; });
  });
  document.addEventListener('click', function (e) {
    var mas = e.target.closest('[data-mas]'), inst = e.target.closest('[data-instalar]'), mes = e.target.closest('[data-abre]');
    if (mes) abrir(mes);
    if (mas) {
      var ocultas = mas.parentNode.querySelectorAll('li[hidden], tr[hidden]');
      [].slice.call(ocultas, 0, +mas.getAttribute('data-mas')).forEach(function (f) { f.hidden = false; });
      if (ocultas.length <= +mas.getAttribute('data-mas')) mas.remove();
    }
    if (inst && aviso) { aviso.prompt(); aviso = null; inst.hidden = true; }
  });

  // Entrar con la huella (WebAuthn): el navegador la pide y aquí solo se manda lo que ha firmado
  var MARCA = 'panel_huella';
  function marca(v) {
    try {
      if (v === null) localStorage.removeItem(MARCA); else if (v !== undefined) localStorage.setItem(MARCA, v);
      return localStorage.getItem(MARCA) || '';
    } catch (e) { return ''; }
  }
  function leer(s) {
    return Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/')), function (c) { return c.charCodeAt(0); });
  }
  function texto(b) {
    return btoa(String.fromCharCode.apply(null, new Uint8Array(b))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }
  function llaves(lista) {
    return lista.filter(Boolean).map(function (id) { return { type: 'public-key', id: leer(id) }; });
  }
  function fallo(f, t) {
    var p = f.querySelector('[data-huella-error]');
    p.textContent = t;
    p.hidden = !t;
  }
  function pedir(f) {
    if (f.pidiendo) return;
    f.pidiendo = true;
    fallo(f, '');
    var alta = f.getAttribute('data-huella') === 'alta', reto = leer(f.getAttribute('data-reto')), dominio = f.getAttribute('data-dominio'), id = marca();
    (alta ? navigator.credentials.create({ publicKey: {
      challenge: reto, rp: { id: dominio, name: 'GEBREY' }, attestation: 'none', timeout: 120000,
      user: { id: leer(f.getAttribute('data-usuario')), name: f.getAttribute('data-correo'), displayName: 'Panel de GEBREY' },
      pubKeyCredParams: [{ type: 'public-key', alg: -7 }, { type: 'public-key', alg: -257 }],
      authenticatorSelection: { authenticatorAttachment: 'platform', residentKey: 'required', requireResidentKey: true, userVerification: 'required' },
      excludeCredentials: llaves(f.getAttribute('data-puestas').split(' '))
    } }) : navigator.credentials.get({ publicKey: {
      challenge: reto, rpId: dominio, userVerification: 'required', timeout: 120000, allowCredentials: llaves([id === '1' ? '' : id])
    } })).then(function (c) {
      var r = c.response;
      f.elements.id.value = texto(c.rawId);
      f.elements.cliente.value = texto(r.clientDataJSON);
      f.elements.datos.value = texto(alta ? r.getAuthenticatorData() : r.authenticatorData);
      if (alta) f.elements.publica.value = texto(r.getPublicKey() || new ArrayBuffer(0));
      else f.elements.firma.value = texto(r.signature);
      f.submit();
    }).catch(function (e) {
      f.pidiendo = false;
      if (alta && e.name === 'InvalidStateError') {
        marca('1');
        fallo(f, 'La huella de este aparato ya estaba activada.');
      } else {
        fallo(f, alta ? 'No se ha activado la huella. Inténtalo otra vez.' : 'No se ha leído la huella. Inténtalo otra vez o entra con el correo.');
      }
    });
  }
  var guardada = document.querySelector('[data-huella-guardada]');
  if (guardada) marca(guardada.getAttribute('data-huella-guardada'));
  document.querySelectorAll('[data-huella]').forEach(function (f) {
    var alta = f.getAttribute('data-huella') === 'alta';
    if (!window.PublicKeyCredential || !navigator.credentials) {
      if (alta) { f.querySelector('button').hidden = true; fallo(f, 'Este navegador no permite entrar con la huella.'); }
      return;
    }
    f.addEventListener('submit', function (e) { e.preventDefault(); pedir(f); });
    if (alta || !marca()) return;
    f.hidden = false;
    // al abrir la app se pide sola, una vez; si se cancela, queda el botón
    if (f.getAttribute('data-solo') !== '1') return;
    if (document.hasFocus()) pedir(f);
    else addEventListener('focus', function () { pedir(f); }, { once: true });
  });
})();
