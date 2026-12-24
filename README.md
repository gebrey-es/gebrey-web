# gebrey.es

Web de GEBREY: una sola página con los productos (GR Oposiciones, el primero, con su destacado en la portada y en la cabecera; GR Gestor Plus, la app de la empresa, su asesoría fiscal y su gestoría, con su web en grgestor.es; GR Fichajes, el registro de jornada de la familia GR Gestor, aparte; Citras, el registro asistencial para preventivos sanitarios, con su web en citras.es; ViaConextaHub, y las Apps para Android), un cliente (Marnin: su web la hicimos nosotros y su portal del empleado funciona con AppEquipo; no es un producto de GEBREY) y el servicio de Web y hosting, con un texto propio al final («Qué hacemos y cómo»), más el aviso legal (`legal.html`), la política de privacidad y cookies (`privacidad.html`, con las cookies de publicidad de Google AdSense de GR Oposiciones), `ads.txt` y `app-ads.txt`, la página de gracias y `presupuesto.php` (el formulario de presupuesto, una frase con huecos, que manda el correo a hola@gebrey.es desde el propio hosting). Cada producto con demo sin cuenta la enlaza («Probar la demo»). El nombre del titular solo aparece en el aviso legal.

## Estructura

- `src/` — fuentes: `assets/css/site.css`, `assets/js/reel.js` (coreografía de scroll y vídeos), `assets/js/site.js` (tema y copiar correo), `assets/img/og.png`, `assets/video/` (los recorridos grabados por cada web).
- `build.py` — genera la página desde los datos de los proyectos (`PROJECTS`, cada uno con su tipo en `kind`: producto, cliente o servicio; el servicio va el último) y los textos de contacto (`PERSON`). Escribe `dist/` (para el servidor) y `preview/` (vista previa).
- `record.js` — graba con Playwright un recorrido por cada web (portátil 1200×750 y móvil 640×1386) y lo guarda en `src/assets/video/`; vuelve a ejecutarlo cuando cambie una web (`node record.js marnin` para una sola; `node record.js oposiciones` para GR Oposiciones).
- `record-plus.js` — graba GR Gestor Plus en su demo (la gestoría en el portátil y la empresa en el móvil) y lo deja en `src/assets/video/grgestorplus-*`; hace falta la demo en marcha (`pnpm demo` en su repositorio): `node record-plus.js http://localhost:8787`.
- `record-apps.js` — vídeos móviles 9:16 de la escena Apps: graba la interfaz real de Sorteo en Regla (hace falta la carpeta `assets/` de su proyecto Android) y monta el pase de pantallas de Repertorios Oposiciones con las capturas de su ficha de Google Play.
- `og.js` — regenera `src/assets/img/og.png` (la imagen al compartir) con Playwright; ejecútalo si cambia la lista de proyectos.
- `src/panel/` — el panel privado de las webs (`gebrey.es/panel/`, ver abajo). `build.py` lo copia tal cual.
- `src/assets/js/visto.js` y `src/visto-cookie.php` — el contador de visitas. Son los mismos ficheros en cuatro webs (ver abajo).
- `site/` — copia de `dist/` que se publica. **Es lo que sube el workflow.**
- `shot.js` — capturas con Playwright para revisar escritorio, móvil y tema claro.

## Cambiar algo

1. Edita `build.py` (textos, enlaces, teléfono) o `src/assets/…` (estilos, movimiento).
2. `python3 build.py` y copia `dist/` a `site/`.
3. Commit y push a `main`: el workflow **Publicar gebrey.es** sube `site/` por FTPS a `public_html`.

Los secretos del workflow (`FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`) están en Settings → Secrets and variables → Actions.

## Comprobar las demos

El workflow **Comprobar las demos** abre desde fuera la demo sin cuenta de cada proyecto que enlaza la web (ViaConextaHub, Citras, GR Fichajes y su página de precios, y GR Gestor Plus: su web y sus demos de la empresa, la asesoría fiscal, la gestoría y el empleado) y dice si responde. Para la que tiene interruptor (GR Gestor Plus), dice además si está abierta. Falla también si gebrey.es enlaza todavía la GR Gestor de antes (la app de solo facturar, retirada) o si nombra MBTenerife (gebrey.es no la presenta). No cambia nada.

## Google AdSense

Google revisa gebrey.es, la raíz, para aprobar los anuncios de GR Oposiciones (www.groposiciones.es; antes oposiciones.gebrey.es). Por eso la portada lleva contenido propio, enlaza a GR Oposiciones desde la cabecera, el destacado y su escena, y tiene aviso legal y política de privacidad con las cookies de publicidad. `build.py` escribe `ads.txt` (AdSense, `ADS_TXT`) y `app-ads.txt` (AdMob, `APP_ADS_TXT`), y la etiqueta `google-adsense-account` de la portada (`ADSENSE`). gebrey.es no carga anuncios.

## Panel de las webs

`https://gebrey.es/panel/` reúne las visitas de todas las webs de la familia: personas, cuántas vuelven, de dónde llegan, páginas, enlaces que pulsan, si cada web responde y las cifras de negocio de GR Oposiciones y GR Gestor Plus. Es privado: se entra con un código que llega a hola@gebrey.es o con la huella (se activa en Ajustes), y se puede instalar como app desde Chrome. PHP y SQLite, sin dependencias.

- **Qué webs salen:** la lista `WEBS` de `src/panel/nucleo.php`. Para añadir una web estática: su entrada ahí, su dominio en la lista de `visto.js`, el `<script>` en sus páginas y `visto-cookie.php` en su raíz; si tiene CSP, `connect-src https://gebrey.es`.
- **Cómo cuentan gebrey.es, grgestor.es, forma.gebrey.es y citras.es:** cargan `visto.js`, que avisa a `panel/visto.php`. Es el mismo fichero en cuatro repositorios (este, App-Factura `apps/landing/public/`, GRForma `web/assets/js/` y gr-preventivos `web/`): si se cambia, se copia a todos. Con él va `visto-cookie.php`, en la raíz de cada web, que repite la cookie desde el servidor porque Safari borra a los 7 días las que pone un guion. Cuenta una persona cuando hace un gesto o pasa cinco segundos con la página a la vista; los robots no cuentan. La cookie `visto` lleva el día de la primera visita, el de la última y cuántos días van, sin identificador, y caduca a los 13 meses de la primera. Está explicado en `privacidad.html#visitas`, que enlazan las cuatro.
- **Cómo llegan los datos de groposiciones.es y GR Gestor Plus:** cada una cuenta lo suyo y el panel pide sus totales por día (`totales` en `WEBS`). No hay claves compartidas: el panel manda un vale de un solo uso en la cabecera `X-Vale` y la web pregunta en `panel/vale.php` si es bueno.
- **Apps y Publicidad:** las estadísticas de Google Play de cada app (instalaciones, dispositivos, visitas a la ficha, países, valoración, fallos) y lo que ganan AdMob y AdSense. Las lee cada día GR Gestor Plus (workflow «Servidor · ingresos» de S-per-App, `docs/ingresos.md`) y llegan con sus totales; en la tabla `cifras`, cada app o web de una fuente es un sitio (`play:<paquete>`, `admob:<app>`, `adsense:<web>`). Una app nueva sale sola. Google Play da sus datos con 3 a 7 días de retraso, así que los periodos acaban en el último día con datos; las ganancias son las estimadas por Google, en millonésimas de euro.
- **Personas y vuelven** se calculan igual que en groposiciones.es. Entre webs no se puede saber si es la misma persona: el total suma las de cada una.
- **Datos:** `panel/datos/` del servidor (SQLite con nombre al azar, cerrado al público). No está en el repositorio, el workflow no lo toca y las visitas se borran a los 25 meses.
- **No contar las visitas propias:** en Ajustes, «No contar», en cada navegador; y la conexión desde la que se abre el panel tampoco cuenta durante una semana.
- **En local:** `PANEL_DATOS=/tmp/panel php -S localhost:8101 -t src`; el código para entrar queda en `correo.txt`, en esa carpeta, en vez de salir por correo.
