# -*- coding: utf-8 -*-
"""Construye el sitio GEBREY: dist/ (para el servidor) y preview/ (para la vista previa como artifact).
Una sola página con los proyectos y su texto propio, más el aviso legal y la política de privacidad y cookies."""
import os, shutil, html, datetime, hashlib

ROOT = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(ROOT, "src")
DIST = os.path.join(ROOT, "dist")
PREV = os.path.join(ROOT, "preview")
SITE = "https://gebrey.es"
TODAY = datetime.date.today().isoformat()
MESES = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"]
_hoy = datetime.date.today()
TODAY_ES = f"{_hoy.day} de {MESES[_hoy.month - 1]} de {_hoy.year}"

FONTS = ('<link rel="preconnect" href="https://fonts.googleapis.com">'
         '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
         '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800'
         '&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap">')

FAVICON = ("data:image/svg+xml," + html.escape(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#14100e"/>'
    '<text x="32" y="46" text-anchor="middle" font-family="Arial Narrow, Arial, sans-serif" font-weight="800" font-size="40" fill="#ff5a47">R</text></svg>', quote=True))

SUN = '<svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>'
MOON = '<svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a7 7 0 1 0 10.5 10.5z"/></svg>'

# El nombre solo aparece en el aviso legal y en la política de privacidad (lo exigen la LSSI y el RGPD).
PERSON = dict(
    name="Francisco Gebrié Vicente", email="hola@gebrey.es", phone="+34 822 276 190", phone_tel="+34822276190",
    address=["Avda. Tres de Mayo 30, Edificio Ahlers, 1.ª planta", "38005 Santa Cruz de Tenerife"],
)
ORG = "https://gebrey.es/#org"
INDEXNOW_KEY = "bf8285b213157c518309b0364a3946ae"
# Google AdSense (anuncios de GR Oposiciones en www.groposiciones.es) y AdMob (las apps de Android): sus ads.txt
# van en la raíz de gebrey.es. La portada lleva además la etiqueta de la cuenta de AdSense, que Google usa para
# comprobar el sitio; gebrey.es no carga anuncios.
ADSENSE = "ca-pub-8432371485934419"
ADS_TXT = "google.com, pub-8432371485934419, DIRECT, f08c47fec0942fa0\n"
APP_ADS_TXT = "google.com, pub-1409595238486491, DIRECT, f08c47fec0942fa0\n"

def v(rel):
    """Huella del contenido de un asset (src/assets/...) para romper la caché cuando cambia."""
    path = os.path.join(SRC, rel)
    with open(path, "rb") as f:
        return hashlib.sha256(f.read()).hexdigest()[:10]



def video_shot(lap, mob, lap_label, mob_label, local=True):
    """Pantalla con vídeo: el portátil a pantalla completa y el móvil asomando. `lap`/`mob` son la ruta
    sin extensión (el JS añade .mp4/.webm al acercarse la escena). Los vídeos locales (src/assets/video,
    grabados con record.js) llevan huella de contenido en data-v para romper la caché cuando cambian."""
    def tag(cls, base, label, i):
        vv = f' data-v="{v(base + ".mp4")}"' if local else ''
        return (f'<video class="{cls} pc" style="--i:{i}" muted playsinline loop preload="none" disablepictureinpicture disableremoteplayback'
                f' data-src="{base}"{vv} aria-label="{html.escape(label, quote=True)}"></video>')
    return (f'<div class="shot video">\n  {tag("lap", lap, lap_label, 0)}\n'
            f'  <div class="phone pc" style="--i:3">{tag("mob", mob, mob_label, 3)}</div>\n</div>')

# Desde el 3/12/2026 la web de GR Oposiciones está en www.groposiciones.es (oposiciones.gebrey.es redirige allí).
GROPOSICIONES = "https://www.groposiciones.es/"
OPOSICIONES = GROPOSICIONES
PLAY_SORTEO = "https://play.google.com/store/apps/details?id=es.gebrey.sorteoenregla"
PLAY_REPERTORIOS = "https://play.google.com/store/apps/details?id=es.gebrey.repertorioposicion"
# GR Gestor Plus, en Google Play (producción, solo España) desde el 20-12-2026
PLAY_PLUS = "https://play.google.com/store/apps/details?id=es.grgestor.plus"

def links(p):
    """La fila de botones de una escena; vacía si el proyecto no tiene enlace."""
    if not p.get("url"):
        return ""
    a = f'<a class="s-link" href="{p["url"]}"{" rel=\"noopener\"" if p["url"].startswith("http") else ""}{" data-quote" if p.get("quote") else ""}>{p["link"]}</a>'
    b = f'<a class="s-link s-link-2" href="{p["url2"]}" rel="noopener">{p["link2"]}</a>' if p.get("url2") else ""
    return f'<div class="s-links">{a}{b}</div>'

def apps_shot(apps):
    """Pantalla con un móvil 9:16 por app (vídeos de record-apps.js en src/assets/video/<slug>-movil)."""
    cols = []
    for i, (slug, name, label) in enumerate(apps):
        base = f"assets/video/{slug}-movil"
        cols.append(f'<div class="app pc" style="--i:{1 + i * 2}"><span class="cap">{html.escape(name)}</span>'
                    f'<div class="phone"><video class="mob" muted playsinline loop preload="none" disablepictureinpicture disableremoteplayback'
                    f' data-src="{base}" data-v="{v(base + ".mp4")}" aria-label="{html.escape(label, quote=True)}"></video></div></div>')
    return '<div class="shot video apps">\n  ' + '\n  '.join(cols) + '\n</div>'

def site_shot(slug, name):
    """Recorrido grabado por la web del proyecto (record.js): portátil y móvil."""
    return video_shot(f"assets/video/{slug}-portatil", f"assets/video/{slug}-movil",
                      f"Recorrido por la web de {name} en un portátil", f"Recorrido por la web de {name} en un móvil")

# Qué es cada escena: un producto nuestro, el trabajo para un cliente o un servicio. Marnin es un cliente con su
# propietario (la Asociación de Socorrismo Marnin): le hicimos la web y su portal del empleado funciona con AppEquipo.
KINDS = {"producto": "Producto", "cliente": "Cliente", "servicio": "Servicio"}

SHOT_JORNADA = """<div class="shot flujo" aria-hidden="true">
  <div class="pasos">
    <div class="paso pc" style="--i:0"><span class="chip on">GR Fichajes</span><span><b>08:02</b> Entrada, sellada en la cadena</span></div>
    <span class="linea pc" style="--i:1"></span>
    <div class="paso pc" style="--i:2"><span class="chip">Cierre del mes</span><span><b>1.284</b> fichajes, ninguno retocado</span></div>
    <span class="linea pc" style="--i:3"></span>
    <div class="paso pc" style="--i:4"><span class="chip">Tu gestoría</span><span>Octubre, listo para las nóminas</span></div>
  </div>
  <div class="nomina pc" style="--i:5">
    <span class="nomina-t">Variables del mes</span>
    <div class="row"><span>Ordinarias</span><span class="price">162,50 h</span></div>
    <div class="row"><span>Extra</span><span class="price">2,25 h</span></div>
    <div class="row"><span>Nocturnas</span><span class="price">147,33 h</span></div>
    <div class="row"><span>Vacaciones</span><span class="price">3 días</span></div>
    <span class="bar w4 hot pc" style="--i:7"></span>
  </div>
</div>"""

SHOT_CITRAS = """<div class="shot flujo" aria-hidden="true">
  <div class="pasos">
    <div class="paso pc" style="--i:0"><span class="chip on">Puesto 2</span><span><b>23:41</b> Asistencia registrada, sin cobertura</span></div>
    <span class="linea pc" style="--i:1"></span>
    <div class="paso pc" style="--i:2"><span class="chip">Coordinación</span><span><b>3</b> equipos en el mapa, en directo</span></div>
    <span class="linea pc" style="--i:3"></span>
    <div class="paso pc" style="--i:4"><span class="chip">Dirección</span><span>Memoria en PDF y Excel, con su logo</span></div>
  </div>
  <div class="nomina pc" style="--i:5">
    <span class="nomina-t">Carnaval · sábado</span>
    <div class="row"><span>Asistencias</span><span class="price">128</span></div>
    <div class="row"><span>Traslados</span><span class="price">6</span></div>
    <div class="row"><span>Puestos</span><span class="price">4</span></div>
    <div class="row"><span>Personal</span><span class="price">22</span></div>
    <span class="bar w4 hot pc" style="--i:7"></span>
  </div>
</div>"""

SHOT_FORMA = """<div class="shot flujo" aria-hidden="true">
  <div class="pasos">
    <div class="paso pc" style="--i:0"><span class="chip on">Tema 4</span><span>Lección leída y <b>20</b> preguntas, con su explicación</span></div>
    <span class="linea pc" style="--i:1"></span>
    <div class="paso pc" style="--i:2"><span class="chip">En directo</span><span><b>19:00</b> Clase con chat y preguntas</span></div>
    <span class="linea pc" style="--i:3"></span>
    <div class="paso pc" style="--i:4"><span class="chip">Certificado</span><span>Con un código que cualquiera puede comprobar</span></div>
  </div>
  <div class="nomina pc" style="--i:5">
    <span class="nomina-t">Tu academia · este mes</span>
    <div class="row"><span>Alumnos</span><span class="price">46</span></div>
    <div class="row"><span>Cursos</span><span class="price">5</span></div>
    <div class="row"><span>Clases en directo</span><span class="price">8</span></div>
    <div class="row"><span>Certificados</span><span class="price">12</span></div>
    <span class="bar w4 hot pc" style="--i:7"></span>
  </div>
</div>"""

SHOT_WEB = """<div class="shot web" aria-hidden="true">
  <div class="dots"><i class="pc" style="--i:0"></i><i class="pc" style="--i:1"></i><i class="pc" style="--i:2"></i></div>
  <div class="win pc" style="--i:1">
    <div class="col"><span class="bar w4 hot pc" style="--i:2"></span><span class="bar w3 pc" style="--i:3"></span><span class="bar w2 pc" style="--i:4"></span><span class="bar w3 pc" style="--i:5"></span></div>
    <div class="col"><span class="bar w4 pc" style="--i:3"></span><span class="bar w4 pc" style="--i:4"></span><span class="bar w3 pc" style="--i:5"></span><span class="bar w2 pc" style="--i:6"></span></div>
  </div>
  <div class="status pc" style="--i:7"><span><b>SSL</b> activo</span><span><b>Copias</b> cada noche</span><span><b>Correo</b> en tu dominio</span></div>
</div>"""

PROJECTS = [
    # La web de GR Oposiciones (www.groposiciones.es) va la primera: es el contenido que más gente usa
    # (y el que mira Google al revisar gebrey.es para AdSense). Su recorrido lo graba record.js.
    dict(
        slug="oposiciones", name="GR Oposiciones", color="var(--c-oposiciones)", kind="producto",
        kicker="Test de oposiciones con las preguntas de examen",
        one="Practica con las preguntas de los repertorios y exámenes de más de cien oposiciones, con todas las del Servicio Canario de la Salud: test corregidos al momento, simulacros con tiempo y penalización, repaso de lo que fallas y estadísticas de tu avance. Gratis para empezar, en el ordenador y en el móvil.",
        url=OPOSICIONES, link="Entrar en groposiciones.es",
        url2=OPOSICIONES + "o/scs-celador", link2="Probar un test",
        llm="Test de oposiciones gratis con las preguntas de los repertorios y exámenes (más de cien oposiciones, con todas las del Servicio Canario de la Salud): "
            "test corregidos al momento, simulacros con tiempo y penalización, repaso de fallos y repaso espaciado. Gratis con anuncios (3 test al día de hasta 25 preguntas por oposición); "
            "Premium, 6,99 € al mes con impuestos incluidos, sin límites ni anuncios; Plus, 9,99 € al mes, con el temario de una oposición explicado tema a tema. No es una web oficial. Sitio: " + OPOSICIONES
            + ". Un test sin cuenta: " + OPOSICIONES + "o/scs-celador",
        schema='{"@type":"WebApplication","name":"GR Oposiciones","applicationCategory":"EducationalApplication","operatingSystem":"Web","url":"' + OPOSICIONES + '","description":"Test de oposiciones con las preguntas de los repertorios y exámenes: más de cien oposiciones, con todas las del Servicio Canario de la Salud. Simulacros, repaso de fallos y estadísticas. No es una web oficial.","author":{"@id":"' + ORG + '"},"offers":[{"@type":"Offer","price":"0","priceCurrency":"EUR","description":"Gratis con anuncios: 3 test al día de hasta 25 preguntas por oposición"},{"@type":"Offer","price":"6.99","priceCurrency":"EUR","description":"Premium: sin límites ni anuncios, con simulacros y repaso espaciado; al mes, impuestos incluidos"},{"@type":"Offer","price":"9.99","priceCurrency":"EUR","description":"Plus: lo de Premium y el temario de una oposición; al mes, impuestos incluidos"}]}',
        shot=site_shot("oposiciones", "GR Oposiciones")),
    dict(
        slug="grgestorplus", name="GR Gestor Plus", color="var(--c-grgestorplus)", kind="producto",
        kicker="Una app para la empresa, su asesoría fiscal y su gestoría, ya en Google Play",
        one="La empresa hace sus presupuestos y sus facturas con QR tributario, guarda sus papeles y lleva los fichajes de su equipo. Su asesoría fiscal entra a llevar sus cuentas y su gestoría, sus papeles y su plantilla, cada una solo con lo suyo. Gratis con anuncios o por módulos: se paga solo lo que se usa. Todo, en <a href=\"https://grgestor.es/\">grgestor.es</a>.",
        # Ya está en Google Play (desde el 20-12-2026): el primer botón lleva a su ficha y el segundo, a su demo sin cuenta.
        # Su web es grgestor.es (enlazada en el párrafo), que ya solo la presenta a ella (y a GR Fichajes aparte): GR Gestor,
        # la app de solo facturar, vuelve el 27-12-2026 en prueba cerrada: no se nombra hasta que sea pública. Solo dos botones: con tres, la
        # escena no cabe en un móvil.
        url=PLAY_PLUS, link="Descargar en Google Play",
        url2="https://plus.grgestor.es/app/demo/administrador", link2="Probar la demo",
        llm="La súper app de la familia GR Gestor para negocios (autónomos y empresas), sus empleados, su asesoría fiscal y su gestoría: "
            "presupuestos que el cliente acepta desde un enlace, facturas con su QR tributario, gastos con la foto del ticket, el trimestre, "
            "escáner y herramientas PDF, cartas de la Administración explicadas con su plazo, fichajes (también sin cobertura), cuadrante, "
            "ausencias, nóminas que se firman y el registro para la Inspección. Lo que lee con IA (tickets, cartas, facturas dictadas) lo lee con la clave "
            "de IA de cada negocio o despacho (por defecto, Google Gemini, gratis desde Google AI Studio). Android (Google Play: " + PLAY_PLUS + ") y web (https://plus.grgestor.es/app/), con la misma cuenta. "
            "Precios con impuestos incluidos: gratis con anuncios (3 facturas al mes y hasta 3 personas); Cuentas 6,99 € al mes por negocio; "
            "Papeles 6,99 € al mes por negocio; Equipo 1,39 € por persona y mes, el mismo para todas; "
            "al año, un 15 % menos. Cada negocio conecta su asesoría fiscal y su gestoría, y cada una ve solo lo suyo: la asesoría fiscal "
            "paga 6,99 € por cliente y mes y lleva sus Cuentas (el cliente ya no las paga); la gestoría paga 6,99 € por cliente y módulo, "
            "Fichajes y Papeles (13,98 € con los dos; el cliente ya no paga Papeles). Sin cuota del despacho, sin tramos ni límites, y 60 días gratis. "
            "Web: https://grgestor.es. Privacidad: https://grgestor.es/plus-privacidad.html. "
            "Demo sin cuenta: como la empresa, https://plus.grgestor.es/app/demo/administrador; como asesoría fiscal, https://plus.grgestor.es/app/demo/asesoria; "
            "como gestoría, https://plus.grgestor.es/app/demo/gestoria; como empleado, https://plus.grgestor.es/app/demo/empleado",
        schema='{"@type":"SoftwareApplication","name":"GR Gestor Plus","applicationCategory":"BusinessApplication","operatingSystem":"Android, Web","url":"https://grgestor.es/","installUrl":"' + PLAY_PLUS + '","sameAs":["' + PLAY_PLUS + '"],'
               '"description":"La app de la familia GR Gestor para la empresa, sus empleados, su asesoría fiscal y su gestoría, cada una con lo suyo: presupuestos, facturas con QR tributario, gastos, el trimestre, escáner y PDF, cartas de la Administración explicadas, fichajes, cuadrante, ausencias y nóminas firmadas. Gratis con anuncios o por módulos.",'
               '"author":{"@id":"' + ORG + '"},"offers":['
               '{"@type":"Offer","price":"0","priceCurrency":"EUR","description":"Gratis con anuncios: 3 facturas al mes y hasta 3 personas"},'
               '{"@type":"Offer","price":"6.99","priceCurrency":"EUR","description":"Cuentas: presupuestos, facturas con QR tributario, gastos y trimestre; al mes por negocio, impuestos incluidos"},'
               '{"@type":"Offer","price":"6.99","priceCurrency":"EUR","description":"Papeles: escáner, PDF, cartas explicadas y trámites; al mes por negocio, impuestos incluidos"},'
               '{"@type":"Offer","price":"1.39","priceCurrency":"EUR","description":"Equipo: fichajes, cuadrante, ausencias y documentos firmados; por persona y mes, impuestos incluidos, el mismo para todas"},'
               '{"@type":"Offer","price":"6.99","priceCurrency":"EUR","description":"Asesoría fiscal: por cliente y mes, impuestos incluidos, sin tramos ni cuota del despacho"},'
               '{"@type":"Offer","price":"6.99","priceCurrency":"EUR","description":"Gestoría: por cliente y módulo (Fichajes o Papeles) y mes, impuestos incluidos, sin tramos ni cuota del despacho"}]}',
        # la app de verdad, grabada en su demo (record-plus.js): el despacho en el portátil y la empresa en el móvil
        shot=video_shot("assets/video/grgestorplus-portatil", "assets/video/grgestorplus-movil",
                        "Vídeo de GR Gestor Plus en el portátil: el despacho repasa su cartera, entra en un cliente, mira su cuadrante y sus cuentas",
                        "Vídeo de GR Gestor Plus en el móvil: la empresa repasa lo pendiente, sus cuentas, sus papeles y quién trabaja hoy")),
    dict(
        slug="grfichajes", name="GR Fichajes", color="var(--c-jornada)", kind="producto",
        kicker="El registro de jornada de la familia GR Gestor, pronto en Google Play",
        # La app de control horario de la familia (es.grgestor.fichajes, de S-per-App), aparte de GR Gestor Plus (que la
        # lleva en su módulo Equipo); su web y su demo están en plus.grgestor.es/fichajes y su página de precios, en
        # grgestor.es/fichajes.html. AppEquipo no es de la familia. Su precio (con los impuestos incluidos, por debajo de
        # lo que cobra la competencia sin ellos) es el de FICHAJES_SOLO en App-Factura.
        one="El equipo ficha desde el móvil (también sin cobertura), cada fichaje queda sellado y la gestoría recibe las horas de cada mes, listas para las nóminas. Gratis hasta 3 personas; sin anuncios, 1,39 € por persona y mes, impuestos incluidos y sin cuota de empresa.",
        url="https://grgestor.es/fichajes.html", link="Ver precios",
        url2="https://plus.grgestor.es/fichajes/demo/encargado", link2="Probar la demo",
        schema='{"@type":"SoftwareApplication","name":"GR Fichajes","applicationCategory":"BusinessApplication","operatingSystem":"Web","url":"https://grgestor.es/fichajes.html","description":"El registro de jornada de la familia GR Gestor: el equipo ficha desde el móvil, también sin cobertura, cada fichaje queda sellado y la gestoría recibe las horas de cada mes para las nóminas.","author":{"@id":"' + ORG + '"},"offers":[{"@type":"Offer","price":"0","priceCurrency":"EUR","description":"Gratis hasta 3 personas, con anuncios"},{"@type":"Offer","price":"1.39","priceCurrency":"EUR","description":"Sin anuncios: por persona y mes, el mismo para todas, sin cuota de empresa. Impuestos incluidos"}]}',
        shot=SHOT_JORNADA),
    dict(
        slug="citras", name="Citras", color="var(--c-citras)", kind="producto",
        kicker="Registro asistencial para preventivos sanitarios",
        # Citras (citras.es, repo gr-preventivos) es la app de las empresas sanitarias que cubren preventivos: carnavales,
        # conciertos, festivales, pruebas deportivas y puestos médicos avanzados. Se instala desde el navegador (sin Google Play).
        one="Cada asistencia del preventivo, registrada en segundos, también sin cobertura. La coordinación lo sigue en un mapa en directo y la dirección saca la memoria en PDF y Excel. Para carnavales, conciertos, festivales y pruebas deportivas.",
        url="https://citras.es/", link="Entrar en citras.es",
        url2="https://citras.es/demo/", link2="Probar la demo",
        llm="App de registro asistencial para empresas sanitarias que cubren preventivos (carnavales, conciertos, festivales, pruebas deportivas y puestos médicos avanzados): "
            "el personal registra cada asistencia desde el móvil en segundos, también sin cobertura; la coordinación sigue la actividad en un mapa en directo, "
            "y la dirección saca las memorias en PDF y Excel con el logo de la empresa. Se instala desde el navegador, sin APK ni tiendas. "
            "Planes desde 74 € al mes (Básico, hasta 5 personas), impuestos aparte; también por evento. Sitio: https://citras.es/ Demo sin cuenta: https://citras.es/demo/",
        schema='{"@type":"SoftwareApplication","name":"Citras","applicationCategory":"MedicalApplication","operatingSystem":"Web","url":"https://citras.es/","description":"Registro asistencial para preventivos sanitarios: cada asistencia registrada en segundos desde el móvil, también sin cobertura, mapa en directo para la coordinación y memorias en PDF y Excel. Un producto de GebRey.","author":{"@id":"' + ORG + '"},"offers":{"@type":"Offer","price":"74","priceCurrency":"EUR","description":"Básico: hasta 5 personas y eventos ilimitados; al mes, impuestos aparte"}}',
        shot=SHOT_CITRAS),
    dict(
        slug="grforma", name="GR Forma", color="var(--c-grforma)", kind="producto",
        kicker="Plataforma de formación online para academias y centros",
        # GR Forma (forma.gebrey.es, repo GRForma). Los precios son los de su portada (Plataforma → Planes y precios).
        one="Tu campus con tu marca: lecciones, test con la explicación de cada respuesta, clases en directo, certificados que se pueden comprobar y venta de cursos. Para academias de oposiciones, centros de formación y empresas. Desde 49 € al mes, más impuestos.",
        url="https://forma.gebrey.es/", link="Entrar en forma.gebrey.es",
        url2="https://forma.gebrey.es/demo/", link2="Probar la demo",
        llm="Plataforma de formación online (LMS) en la nube para academias, también de oposiciones, centros de formación y empresas de España: cada cliente tiene su campus con su marca, "
            "con lecciones y vídeos, test con explicaciones, repaso espaciado, clases en directo, certificados verificables y venta de cursos con tarjeta. "
            "Básico, 49 € al mes (hasta 50 alumnos al año); Profesional, 99 € (hasta 200); Empresa, desde 199 € (hasta 500, ampliable); más impuestos. "
            "Sitio: https://forma.gebrey.es/ Demo sin cuenta: https://forma.gebrey.es/demo/ "
            "Para academias de oposiciones: https://forma.gebrey.es/guias/plataforma-para-academias-de-oposiciones",
        schema='{"@type":"SoftwareApplication","name":"GR Forma","applicationCategory":"EducationalApplication","operatingSystem":"Web","url":"https://forma.gebrey.es/","description":"Plataforma de formación online para academias, centros de formación y empresas: un campus propio con su marca, lecciones, test con explicaciones, clases en directo, certificados verificables y venta de cursos.","author":{"@id":"' + ORG + '"},"offers":[{"@type":"Offer","price":"49","priceCurrency":"EUR","description":"Básico: hasta 50 alumnos al año; al mes, más impuestos"},{"@type":"Offer","price":"99","priceCurrency":"EUR","description":"Profesional: hasta 200 alumnos al año; al mes, más impuestos"},{"@type":"Offer","price":"199","priceCurrency":"EUR","description":"Empresa: desde ese precio, hasta 500 alumnos al año, ampliable; al mes, más impuestos"}]}',
        shot=SHOT_FORMA),
    dict(
        slug="viaconextahub", name="ViaConextaHub", color="var(--c-vch)", kind="producto",
        kicker="Plataforma para agencias de viajes",
        one="Un solo buscador para que cada agencia reserve con todos sus mayoristas, usando sus propias claves.",
        url="https://viaconextahub.es", link="Entrar en viaconextahub.es",
        url2="https://app.conexta.es/demo", link2="Probar la demo",
        schema='{"@type":"SoftwareApplication","name":"ViaConextaHub","applicationCategory":"BusinessApplication","operatingSystem":"Web","url":"https://viaconextahub.es","description":"Plataforma SaaS que conecta a las agencias de viajes con sus mayoristas usando las claves de cada agencia.","author":{"@id":"' + ORG + '"},"offers":{"@type":"Offer","price":"25","priceCurrency":"EUR","description":"Suscripción mensual, más impuestos"}}',
        shot=site_shot("viaconextahub", "ViaConextaHub")),
    dict(
        slug="apps", name="Apps", color="var(--c-apps)", kind="producto",
        kicker="Apps para Android, ya en Google Play",
        # El párrafo va corto a propósito: los nombres ya salen en los botones y encima de cada móvil, y con los dos botones
        # apilados la escena no cabría en un móvil (lo que queda por debajo de la pantalla no llega a verse: las escenas son
        # sticky y la siguiente las tapa). Si se alarga, el segundo botón deja de verse en los móviles pequeños.
        one="Sorteos con bases legales y acta, y test de oposiciones con las preguntas de examen. Gratis, con anuncios.",
        # Las dos ya están en Google Play: cada botón lleva a la ficha de su app. GR Oposiciones · Test (es.gebrey.repertorioposicion,
        # solo en España) es la app que se llamaba Repertorios Oposiciones; no es la web GR Oposiciones de la primera escena.
        url=PLAY_SORTEO, link="Descargar Sorteo en Regla",
        url2=PLAY_REPERTORIOS, link2="Descargar GR Oposiciones&nbsp;·&nbsp;Test",
        llm=f"Sorteo en Regla (sorteos con bases legales y acta, por lista o con código QR; Android, gratis con anuncios). Google Play: {PLAY_SORTEO}. Privacidad: {SITE}/sorteo-en-regla-privacidad.html. "
            # su privacidad: la propia de la app en gebrey.es (REPERTORIOS_URL, más abajo), al día con la 1.4; la que enlaza la app.
            # La ficha de Google Play enlaza desde la 1.4.0 la de www.groposiciones.es, que trata la cuenta de la web.
            f"GR Oposiciones · Test, antes Repertorios Oposiciones (practicar con las preguntas de los repertorios de oposiciones; Android, solo en España, gratis con anuncios; Premium, 6,99 € al mes, y Plus, 9,99 €, sin ellos). Google Play: {PLAY_REPERTORIOS}. Privacidad: {SITE}/repertorios-scs-privacidad.html",
        schema='{"@type":"SoftwareApplication","name":"Sorteo en Regla","applicationCategory":"UtilitiesApplication","operatingSystem":"Android","url":"' + PLAY_SORTEO + '","description":"App para hacer sorteos con bases legales y acta: pegando una lista de nombres o con un código QR al que la gente se apunta desde su móvil. Gratuita, con anuncios.","author":{"@id":"' + ORG + '"},"offers":{"@type":"Offer","price":"0","priceCurrency":"EUR"}},'
               '{"@type":"SoftwareApplication","name":"GR Oposiciones · Test","alternateName":"Repertorios Oposiciones","applicationCategory":"EducationalApplication","operatingSystem":"Android","url":"' + PLAY_REPERTORIOS + '","countriesSupported":"ES","description":"App para practicar con las preguntas de los repertorios de oposiciones. Gratuita con anuncios; las suscripciones opcionales, Premium y Plus, los quitan.","author":{"@id":"' + ORG + '"},"offers":[{"@type":"Offer","price":"0","priceCurrency":"EUR"},{"@type":"Offer","price":"6.99","priceCurrency":"EUR","description":"Premium: sin límites ni anuncios; al mes, impuestos incluidos"},{"@type":"Offer","price":"9.99","priceCurrency":"EUR","description":"Plus: lo de Premium y el temario de una oposición; al mes, impuestos incluidos"}]}',
        # dos móviles: la interfaz real de Sorteo en Regla haciendo un sorteo y el pase de pantallas de GR Oposiciones · Test
        # (record-apps.js; su vídeo sigue siendo repertorios-movil). Ese pase es de la 1.3 (solo el SCS, con el temario dentro);
        # desde la 1.4 la app es solo test y el temario está en la web, así que la etiqueta no lo nombra. Hay que volver a montarlo
        # con las capturas de la ficha de ahora (--fichas).
        shot=apps_shot([("sorteoenregla", "Sorteo en Regla", "Vídeo de Sorteo en Regla: la lista de participantes, el sorteo con los nombres girando, el ganador con confeti y el acta"),
                        ("repertorios", "GR Oposiciones · Test", "Pantallas de GR Oposiciones · Test: inicio, test y repaso")])),
    dict(
        slug="marnin", name="Marnin", color="var(--c-marnin)", kind="cliente",
        kicker="Su web, y su portal del empleado con AppEquipo",
        one="La Asociación de Socorrismo Marnin tiene su propia web, que le hicimos nosotros, y su equipo trabaja con AppEquipo: sus socorristas fichan, firman documentos y organizan cada turno desde el móvil.",
        url="https://marnin.es", link="Ver marnin.es",
        url2="https://marnin.appequipo.es", link2="Su portal, con AppEquipo",
        schema='{"@type":"WebSite","name":"Marnin","url":"https://marnin.es","description":"Web de la Asociación de Socorrismo Marnin (Adeje, Tenerife), hecha por GEBREY. Su portal del empleado funciona con AppEquipo en https://marnin.appequipo.es.","publisher":{"@type":"Organization","name":"Asociación de Socorrismo Marnin","url":"https://marnin.es"},"creator":{"@id":"' + ORG + '"}}',
        shot=site_shot("marnin", "Marnin")),
    dict(
        slug="web", name="Web y hosting", color="var(--c-web)", kind="servicio",
        kicker="Webs y portales a medida, alojados y mantenidos",
        one="Tu web o tu herramienta interna, en un servidor gestionado en España, con correo, copias y certificados. Como la de Marnin.",
        url="mailto:hola@gebrey.es?subject=Presupuesto", link="Pedir presupuesto", quote=True,
        schema='{"@type":"Service","serviceType":"Diseño web, desarrollo y hosting","provider":{"@id":"' + ORG + '"},"areaServed":"ES","description":"Webs, portales internos y alojamiento gestionado para asociaciones y pymes."}',
        shot=SHOT_WEB),
]

# Los productos propios, para las descripciones.
PRODUCTOS = [p for p in PROJECTS if p["kind"] == "producto"]

def letters(text, cls="l"):
    """Cada carácter en un span (para animarlos uno a uno). Los espacios se marcan."""
    out = []
    for i, ch in enumerate(text):
        if ch == " ":
            out.append(f'<span class="{cls} sp" style="--i:{i}"> </span>')
        else:
            out.append(f'<span class="{cls}" style="--i:{i}">{html.escape(ch)}</span>')
    return "".join(out)

def head(title, desc, canonical, css_rel, extra="", preview=False):
    base = (f'<title>{html.escape(title)}</title>'
            + ('<meta name="claude:viewport-fit-sides" content="cover">' if preview else '')
            + f'<meta name="description" content="{html.escape(desc, quote=True)}">'
            + f'<link rel="canonical" href="{canonical}">'
            + f'<meta property="og:title" content="{html.escape(title, quote=True)}">'
            + f'<meta property="og:description" content="{html.escape(desc, quote=True)}">'
            + f'<meta property="og:type" content="website"><meta property="og:url" content="{canonical}">'
            + f'<meta property="og:image" content="{SITE}/assets/img/og.png?v={v("assets/img/og.png")}"><meta name="twitter:card" content="summary_large_image">'
            + '<meta name="theme-color" content="#14100e" media="(prefers-color-scheme: dark)"><meta name="theme-color" content="#efe3cf" media="(prefers-color-scheme: light)">'
            + f'<link rel="icon" href="{FAVICON}">'
            + FONTS
            + f'<link rel="stylesheet" href="{css_rel}?v={v("assets/css/site.css")}">'
            + '<script>if(!matchMedia("(prefers-reduced-motion: reduce)").matches)document.documentElement.classList.add("motion");</script>'
            + extra)
    if preview:
        return base
    return ('<!doctype html><html lang="es"><head><meta charset="utf-8">'
            '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
            + base + '</head><body>')

def header(home):
    return (f'<a class="skip" href="#main">Saltar al contenido</a>'
            f'<header class="top"><div class="wrap">'
            f'<a class="logo" href="{home}" aria-label="GEBREY, inicio">GEB<span class="r">R</span>EY</a>'
            f'<div class="top-right"><a class="top-op" href="{OPOSICIONES}">GR Oposiciones</a><a class="top-mail" href="mailto:{PERSON["email"]}">{PERSON["email"]}</a>'
            f'<button class="theme" type="button" aria-label="Cambiar entre tema claro y oscuro">{SUN}{MOON}</button></div>'
            f'</div></header>')

def scripts(rel, reel=False):
    s = f'<script src="{rel}assets/js/site.js?v={v("assets/js/site.js")}" defer></script>'
    s += f'<script src="{rel}assets/js/temporada.js?v={v("assets/js/temporada.js")}" defer></script>'
    s += f'<script src="{rel}assets/js/visto.js?v={v("assets/js/visto.js")}" defer></script>'
    if reel:
        s += f'<script src="{rel}assets/js/reel.js?v={v("assets/js/reel.js")}" defer></script>'
    return s

# ---------- pedir presupuesto: una frase con huecos ----------
QUOTE_TIPOS = ["una web", "una tienda online", "un portal interno", "una app", "hosting y mantenimiento", "todavía no lo sé"]
QUOTE_CUANDO = ["sin prisa", "este trimestre", "este mes", "ayer"]

def chips(name, options, checked=0):
    out = []
    for i, o in enumerate(options):
        out.append(f'<input type="radio" name="{name}" id="{name}-{i}" value="{html.escape(o, quote=True)}"{" checked" if i == checked else ""}>'
                   f'<label for="{name}-{i}">{html.escape(o)}</label>')
    return f'<span class="q-chips">{"".join(out)}</span>'

def quote_dialog():
    return f'''
<dialog class="quote" id="presupuesto" aria-labelledby="q-title">
  <div class="q-in">
    <button class="q-close" type="button" data-quote-close aria-label="Cerrar">×</button>
    <p class="q-kicker" id="q-title">Pedir presupuesto</p>
    <form class="q-form" method="post" action="presupuesto.php" novalidate>
      <p class="q-line"><span>Quiero</span> {chips("tipo", QUOTE_TIPOS)}</p>
      <p class="q-line"><label for="q-para">para</label> <input type="text" id="q-para" name="para" placeholder="mi negocio o mi idea" maxlength="120" autocomplete="organization" required></p>
      <p class="q-line"><label for="q-que">que sobre todo tiene que</label> <input type="text" id="q-que" name="que" placeholder="vender, reservar, fichar…" maxlength="160" required><span>.</span></p>
      <p class="q-line"><span>Lo necesito</span> {chips("cuando", QUOTE_CUANDO)}</p>
      <p class="q-line"><label for="q-nombre">Me llamo</label> <input type="text" id="q-nombre" name="nombre" placeholder="tu nombre" maxlength="80" autocomplete="name" required> <label for="q-correo">y me escribes a</label> <input type="email" id="q-correo" name="correo" placeholder="tu@correo.es" maxlength="120" autocomplete="email" required><span>.</span></p>
      <textarea name="mas" rows="2" maxlength="3000" placeholder="Si quieres contarme algo más (un enlace, un plazo, lo que ya tienes)…"></textarea>
      <p class="q-hp"><label>No rellenes esto <input type="text" name="web" tabindex="-1" autocomplete="off"></label></p>
      <input type="hidden" name="t" value="">
      <div class="q-actions">
        <button class="s-link q-send" type="submit">Enviar</button>
        <span class="q-note">Te contesto yo, normalmente el mismo día. O escríbeme a <a href="mailto:{PERSON["email"]}">{PERSON["email"]}</a>.</span>
      </div>
      <p class="q-error" role="alert" hidden></p>
    </form>
    <div class="q-done" hidden><p>Recibido. Te escribo en cuanto lo lea.</p><button class="s-link s-link-2" type="button" data-quote-close>Cerrar</button></div>
  </div>
</dialog>'''

# ---------- qué hacemos y cómo: el texto propio de la portada ----------
ABOUT = f"""    <div class="about" id="nosotros" aria-labelledby="t-nosotros">
      <h2 id="t-nosotros">Qué hacemos y cómo</h2>
      <p class="about-lead">GebRey es un estudio de software de Santa Cruz de Tenerife. Hacemos productos propios para problemas concretos del día a día (estudiar una oposición, facturar, llevar el registro de jornada, dar cursos online, registrar las asistencias de un concierto) y los mantenemos nosotros: el código, los servidores y la atención a quien los usa.</p>
      <div class="about-cols">
        <article>
          <h3>Para quien prepara una oposición</h3>
          <p>En muchas oposiciones, como las del Servicio Canario de la Salud, el examen sale de un repertorio de preguntas que publica la Administración. Lo que más ayuda es practicar con esas preguntas hasta dominarlas, y para eso hicimos <a href="{OPOSICIONES}">GR Oposiciones</a>.</p>
          <p>Eliges tu oposición y haces test que se corrigen al momento, con la respuesta correcta a la vista. Los simulacros van con tiempo y con la penalización habitual (cada fallo resta un tercio de acierto con cuatro opciones). Con Premium, además, lo que fallas vuelve al día siguiente y lo que aciertas, al cabo de 1, 3, 7, 14 y 30 días, justo antes de olvidarlo. Empezar es gratis y no hace falta cuenta para probar un test.</p>
          <p>También tiene temarios explicados tema a tema: el de <a href="{OPOSICIONES}temario/scs-celador">Celador del Servicio Canario de la Salud</a>, el de <a href="{OPOSICIONES}temario/sacyl-tcae">TCAE del SACYL</a> o el de <a href="{OPOSICIONES}temario/age-auxiliar-administrativo-del-estado">Auxiliar Administrativo del Estado</a>, entre otros.</p>
          <p>GR Oposiciones no es una web oficial ni actúa en nombre de ninguna Administración: las convocatorias, los temarios y las fechas se consultan siempre en el boletín oficial de cada una.</p>
        </article>
        <article>
          <h3>Para negocios, asesorías y gestorías</h3>
          <p>GR Gestor Plus es una sola app para la empresa, su asesoría fiscal y su gestoría. La empresa lo lleva todo desde el móvil: presupuestos, facturas con su QR tributario, gastos, el trimestre, sus papeles y el registro de jornada de su equipo, obligatorio para todas las empresas desde 2019, en el que cada fichaje queda sellado en una cadena que nadie puede alterar después. Su asesoría fiscal entra a llevar sus cuentas y su gestoría, sus papeles y su plantilla, con las horas del mes listas para las nóminas: cada una ve solo lo suyo.</p>
          <p>Se usa gratis, con anuncios, o por módulos sin ellos, y la asesoría fiscal y la gestoría pagan 6,99&nbsp;€ al mes por cliente (la gestoría, por cliente y módulo). Para quien solo necesita fichar está GR Fichajes, el registro de jornada de la familia, aparte. Cada uno tiene su demo sin cuenta y su precio publicado, con los impuestos incluidos.</p>
        </article>
        <article>
          <h3>Cómo trabajamos</h3>
          <p>Lo gratuito se paga con anuncios y siempre hay una opción de pago sin ellos. Los anuncios los sirve Google y solo se personalizan si das tu permiso: lo explicamos en la <a href="privacidad.html">política de privacidad y cookies</a>.</p>
          <p>Pedimos los mínimos datos: la ubicación al fichar está desactivada por defecto, las demos usan personas inventadas y no vendemos datos a nadie. Y si necesitas una web o una herramienta a medida, te la hacemos y te la alojamos, como hicimos con la de Marnin.</p>
        </article>
      </div>
    </div>"""

# ---------- índice ----------
def index_page(preview=False):
    rel, home = "", "#inicio"
    # el índice, por tipos: cada etiqueta (Productos, Clientes, Servicios) va junto a sus enlaces
    grupos = []
    for p in PROJECTS:
        if not grupos or grupos[-1][0] != p["kind"]:
            grupos.append((p["kind"], []))
        grupos[-1][1].append(p)
    index, n = "", 0
    for kind, ps in grupos:
        enlaces = ""
        for p in ps:
            enlaces += f'<a href="#{p["slug"]}" style="--dot:{p["color"]};--i:{n}">{p["name"]}</a>'
            n += 1
        index += f'<span class="index-grupo"><span class="index-g" style="--i:{n - len(ps)}">{KINDS[kind]}s</span>{enlaces}</span>'
    rail = "".join(f'<a href="#{p["slug"]}" style="--dot:{p["color"]}" data-name="{p["name"]}" aria-label="{p["name"]}"></a>' for p in PROJECTS)
    scenes = ""
    for p in PROJECTS:
        scenes += f'''
<section class="scene" id="{p["slug"]}" style="--c:{p["color"]}" aria-labelledby="t-{p["slug"]}">
  <div class="wrap s-in">
    <p class="s-kicker"><span class="s-kind">{KINDS[p["kind"]]}</span>{p["kicker"]}</p>
    <h2 class="s-name" id="t-{p["slug"]}" data-fit="{p["name"]}"><span class="vh">{p["name"]}</span><span aria-hidden="true">{letters(p["name"])}</span></h2>
    <div class="s-row">
      <div class="s-text">
        <p class="s-one">{p["one"]}</p>
        {links(p)}
      </div>
      <div class="s-shot">{p["shot"]}</div>
    </div>
  </div>
</section>'''
    names = ", ".join(p["name"] for p in PRODUCTOS[:-1]) + " y " + PRODUCTOS[-1]["name"]
    street = html.escape(PERSON["address"][0], quote=True)
    schema = ('{"@context":"https://schema.org","@graph":['
              '{"@type":"Organization","@id":"' + ORG + '","name":"GEBREY","url":"https://gebrey.es","email":"hola@gebrey.es","telephone":"+34822276190",'
              '"address":{"@type":"PostalAddress","streetAddress":"' + street + '","postalCode":"38005","addressLocality":"Santa Cruz de Tenerife","addressRegion":"Canarias","addressCountry":"ES"},'
              '"description":"Software y webs a medida desde Tenerife: ' + names + ', y webs y portales para clientes como Marnin."},'
              + ",".join(p["schema"] for p in PROJECTS)
              + ']}')
    extra = f'<script type="application/ld+json">{schema}</script>'
    extra += f'<meta name="google-adsense-account" content="{ADSENSE}">'
    out = head("GEBREY — software y web desde Tenerife",
               "GR Oposiciones, test de oposiciones con las preguntas de examen; GR Gestor Plus, para la empresa, su asesoría y su gestoría; GR Fichajes, para fichar, y más.",
               SITE + "/", "assets/css/site.css", extra, preview)
    out += header(home)
    out += f'''
<main id="main">
<section class="scene hero" id="inicio" aria-label="GEBREY">
  <div class="wrap hero-in">
    <div class="mark-slot" data-fit="GEBREY" data-fit-wdth="88"><span class="mark-ph" aria-hidden="true">GEBREY</span><a class="mark" href="#inicio" aria-label="GEBREY, inicio"><span class="lw" style="--i:0"><span class="l">G</span></span><span class="lw" style="--i:1"><span class="l">E</span></span><span class="lw" style="--i:2"><span class="l">B</span></span><span class="lw r" style="--i:3"><span class="l">R</span></span><span class="lw" style="--i:4"><span class="l">E</span></span><span class="lw" style="--i:5"><span class="l">Y</span></span></a></div>
    <h1 class="tag">Proyectos de software y web.</h1>
    <p class="hero-lead">Hacemos y mantenemos nuestros productos, conectados entre sí, y las webs y los portales de nuestros clientes. Desde Tenerife.</p>
    <a class="hero-op" href="{OPOSICIONES}"><span class="hero-op-k">Para opositores</span><span class="hero-op-t">GR Oposiciones: test gratis con las preguntas de examen de más de cien oposiciones</span><span class="hero-op-u">groposiciones.es <span aria-hidden="true">→</span></span></a>
    <nav class="index" aria-label="Productos, clientes y servicios">{index}</nav>
  </div>
  <a class="cue" href="#{PROJECTS[0]["slug"]}" aria-label="Bajar al primer proyecto"></a>
</section>
{scenes}
<section class="scene end" id="contacto" aria-labelledby="t-contacto">
  <div class="wrap s-in end-in">
{ABOUT}
    <h2 class="end-t" id="t-contacto">Cuéntame tu proyecto.</h2>
    <div class="mail-row">
      <a class="mail" id="mail" href="mailto:{PERSON["email"]}" data-fit="{PERSON["email"]}"><span class="vh">{PERSON["email"]}</span><span aria-hidden="true">{letters(PERSON["email"])}</span></a>
      <button class="copy" type="button" data-copy="{PERSON["email"]}" aria-controls="mail">Copiar el correo</button>
      <a class="copy q-open" href="mailto:{PERSON["email"]}?subject=Presupuesto" data-quote>Pedir presupuesto</a>
    </div>
    <div class="end-meta">
      <a class="tel" href="tel:{PERSON["phone_tel"]}">{PERSON["phone"]}</a>
      <address>{PERSON["address"][0]}<br>{PERSON["address"][1]}</address>
    </div>
    <div class="end-foot">
      <span>GEBREY</span>
      <a href="{OPOSICIONES}">GR Oposiciones</a>
      <a href="https://grgestor.es/">GR Gestor Plus</a>
      <a href="https://citras.es/">Citras</a>
      <a href="https://forma.gebrey.es/">GR Forma</a>
      <a href="legal.html">Aviso legal</a>
      <a href="privacidad.html">Privacidad y cookies</a>
    </div>
  </div>
</section>
</main>
{quote_dialog()}
<nav class="rail" aria-label="Posición">{rail}</nav>
'''
    out += scripts(rel, reel=True)
    if not preview:
        out += '</body></html>'
    return out

# ---------- legal: aviso legal (LSSI) y, aparte, la política de privacidad y cookies ----------
PRIVACIDAD_URL = SITE + "/privacidad.html"

def legal_page():
    out = head("Aviso legal — GEBREY", "Aviso legal de gebrey.es: quién es el titular, qué es este sitio y sus condiciones de uso.", SITE + "/legal.html", "assets/css/site.css")
    out += header("index.html")
    out += f"""
<main id="main" class="wrap"><div class="legal">
  <h1>Aviso legal</h1>
  <p>En cumplimiento de la Ley 34/2002, de servicios de la sociedad de la información y de comercio electrónico (LSSI), estos son los datos del titular de gebrey.es y las condiciones de uso del sitio.</p>
  <h2>Titular</h2>
  <p>{PERSON["name"]} (GEBREY). NIF 07.979.288-J. Domicilio: {PERSON["address"][0]}, {PERSON["address"][1]}. Correo: <a href="mailto:{PERSON["email"]}">{PERSON["email"]}</a>. Teléfono: {PERSON["phone"]}.</p>
  <h2>Qué es este sitio</h2>
  <p>gebrey.es presenta los productos que desarrolla su titular, como <a href="{OPOSICIONES}">GR Oposiciones</a> (www.groposiciones.es), GR Gestor Plus o GR Fichajes, y el trabajo hecho para sus clientes, y enlaza a cada uno. Cada producto tiene sus propias condiciones; cada web de un cliente (como la de Marnin, que es de la Asociación de Socorrismo Marnin) tiene su propio titular, condiciones y política de privacidad.</p>
  <p>GR Oposiciones es un servicio privado para practicar: no es una web oficial ni actúa en nombre de ninguna Administración.</p>
  <h2>Condiciones de uso</h2>
  <p>El uso de gebrey.es es libre y gratuito. Quien lo usa se compromete a hacerlo de buena fe y sin dañar el sitio ni a terceros. La información se ofrece con cuidado, pero puede cambiar sin aviso; los precios y condiciones válidos son los que figuran en la web de cada producto en el momento de contratarlo.</p>
  <h2>Enlaces</h2>
  <p>Los enlaces a sitios de terceros se ofrecen por comodidad. Su titular no controla ni responde de su contenido.</p>
  <h2>Propiedad intelectual</h2>
  <p>Los textos, el diseño, los vídeos y el código de gebrey.es son de su titular. Las marcas de los proyectos de clientes pertenecen a sus respectivos titulares. No se permite reproducirlos sin permiso, salvo para citarlos con enlace.</p>
  <h2>Privacidad y cookies</h2>
  <p>Cómo se tratan los datos personales y qué cookies se usan, también las de publicidad, se explica en la <a href="privacidad.html">política de privacidad y cookies</a>.</p>
  <h2>Ley aplicable</h2>
  <p>Este aviso se rige por la ley española. Para cualquier controversia, y salvo que la ley disponga otra cosa a favor de quien sea consumidor, serán competentes los juzgados de Santa Cruz de Tenerife.</p>
  <p><a class="back" href="index.html">Volver a la portada</a></p>
</div></main>
"""
    out += scripts("")
    out += '</body></html>'
    return out

# Cookies de publicidad de Google (AdSense en la web de GR Oposiciones). Nombres y plazos, según la documentación de Google.
COOKIES_ANUNCIOS = [
    ("__gads, __gpi", "Google AdSense, en el dominio de la web", "Mostrar anuncios, limitar las veces que ves el mismo y medir su rendimiento", "13 meses"),
    ("__eoi", "Google AdSense, en el dominio de la web", "Seguridad y prevención del fraude en los anuncios", "6 meses"),
    ("IDE, test_cookie", "Google (doubleclick.net)", "Mostrar y medir anuncios y, solo con tu permiso, personalizarlos según tu navegación anterior", "Hasta 13 meses (test_cookie, 15 minutos)"),
    ("FCCDCF, FCNEC", "Google (aviso de consentimiento)", "Guardar lo que eliges en el aviso de consentimiento", "Hasta 13 meses"),
]

def privacidad_page():
    filas = "".join(f"<tr><td>{html.escape(n)}</td><td>{html.escape(q)}</td><td>{html.escape(f)}</td><td>{html.escape(d)}</td></tr>" for n, q, f, d in COOKIES_ANUNCIOS)
    out = head("Política de privacidad y cookies — GEBREY",
               "Qué datos se tratan en gebrey.es y en GR Oposiciones, qué cookies se usan (también las de publicidad de Google) y cómo cambiar tu elección.",
               PRIVACIDAD_URL, "assets/css/site.css")
    out += header("index.html")
    out += f"""
<main id="main" class="wrap"><div class="legal">
  <h1>Política de privacidad y cookies</h1>
  <p>Esta política explica qué datos personales se tratan en gebrey.es y en la web de <a href="{GROPOSICIONES}">GR Oposiciones</a> (www.groposiciones.es), qué cookies se usan, también las de publicidad, y cómo puedes decidir sobre ellas. Las apps para Android tienen su propia política: <a href="sorteo-en-regla-privacidad.html">Sorteo en Regla</a> y <a href="repertorios-scs-privacidad.html">GR Oposiciones · Test</a>.</p>

  <h2>Responsable</h2>
  <p>{PERSON["name"]} (GEBREY), NIF 07.979.288-J, {PERSON["address"][0]}, {PERSON["address"][1]}. Correo: <a href="mailto:{PERSON["email"]}">{PERSON["email"]}</a>.</p>

  <h2>Qué datos se tratan en gebrey.es</h2>
  <p>gebrey.es no tiene cuentas ni muestra anuncios. Solo trata los datos que tú envías al escribir por correo, llamar o rellenar el formulario de presupuesto (tu nombre, tu correo y lo que cuentas): se usan para responderte y, si lo pides, para preparar un presupuesto. La base legal es tu consentimiento y, en su caso, la relación precontractual. Se conservan mientras dure la conversación o la relación profesional y, después, el tiempo que exija la ley.</p>
  <p>Como cualquier web, el servidor que la aloja registra datos técnicos de cada visita (la dirección IP, la página pedida y la hora) para su seguridad y funcionamiento, y los borra pasado un tiempo. Las tipografías se cargan desde Google Fonts, por lo que tu navegador se conecta a los servidores de Google, que reciben tu dirección IP.</p>

  <h2 id="visitas">Cómo se cuentan las visitas</h2>
  <p>En gebrey.es, grgestor.es, citras.es y la web de GR Forma (forma.gebrey.es, no en los campus) contamos cuántas personas entran, cuántas vuelven, qué páginas ven, desde qué web llegan, si usan móvil u ordenador y qué enlaces hacia fuera pulsan. Lo hacemos nosotros, sin Google Analytics ni ningún otro tercero, y solo guardamos apuntes por día sin nada que diga quién eres. Tu dirección IP no se guarda: se convierte en una clave, que se borra antes de dos días, para frenar los abusos.</p>
  <p>Para no contarte dos veces y saber si has vuelto, cada web guarda su propia cookie, <strong>visto</strong>, con el día de tu primera visita, el de la última y cuántos días has entrado. No lleva ningún identificador, no se comparte entre webs y caduca a los 13 meses de la primera visita. Los apuntes se borran a los 25 meses. La base es nuestro interés legítimo en saber si las webs sirven. Si no quieres que se te cuente, abre <a href="index.html?visto=no" rel="nofollow">gebrey.es/?visto=no</a>, <a href="https://grgestor.es/?visto=no" rel="nofollow">grgestor.es/?visto=no</a>, <a href="https://citras.es/?visto=no" rel="nofollow">citras.es/?visto=no</a> o <a href="https://forma.gebrey.es/?visto=no" rel="nofollow">forma.gebrey.es/?visto=no</a> en tu navegador.</p>

  <h2>Qué datos se tratan en GR Oposiciones</h2>
  <p>Para probar un test no hace falta cuenta. Si te creas una en www.groposiciones.es, se guardan tu nombre, tu correo y tu contraseña cifrada, y tu progreso (test, respuestas y notas) para tus estadísticas y el repaso; la base es el contrato del servicio. Si te haces Premium, el pago lo gestiona Stripe: no vemos ni guardamos los datos de tu tarjeta, y la factura se conserva el tiempo que exige la ley fiscal. Los avisos de convocatorias y novedades solo te llegan si los marcas. Desde <a href="{GROPOSICIONES}cuenta.php">Mi cuenta</a> puedes descargar una copia de los datos de tu cuenta y borrarla, y tu progreso se borra al momento. El detalle está en la <a href="{GROPOSICIONES}legal.php?d=privacidad">política de privacidad</a> y la <a href="{GROPOSICIONES}legal.php?d=cookies">de cookies</a> de GR Oposiciones.</p>

  <h2 id="cookies">Cookies</h2>
  <p>Una cookie es un pequeño archivo que una web guarda en tu navegador para recordar algo entre una visita y otra.</p>
  <h3>En gebrey.es</h3>
  <p>gebrey.es no usa cookies de publicidad ni de terceros. Guarda la cookie <strong>visto</strong>, propia, para <a href="#visitas">contar las visitas</a> (13 meses), y, si la eliges, la preferencia de tema claro u oscuro, que no sale de tu dispositivo.</p>
  <h3>Técnicas, en GR Oposiciones</h3>
  <p>Una cookie de sesión para mantenerte dentro de tu cuenta y la preferencia de tema. Son necesarias para que la web funcione y no se usan para nada más, así que no necesitan tu permiso.</p>
  <h3>De publicidad, en GR Oposiciones</h3>
  <p>El plan gratis de GR Oposiciones se financia con anuncios de <strong>Google AdSense</strong>. Proveedores externos, entre ellos Google, usan cookies para mostrar anuncios según las visitas anteriores de una persona a esta web y a otras. Gracias a esas cookies de publicidad, Google y sus socios pueden mostrarte anuncios según tus visitas a esta y a otras webs de internet. Con Premium, Plus o la suscripción sin anuncios de Google Play no hay anuncios.</p>
  <p>Al entrar por primera vez, en el Espacio Económico Europeo, el Reino Unido y Suiza, verás el <strong>aviso de consentimiento de Google</strong>, donde puedes aceptar, rechazar o elegir para qué fines y con qué proveedores. Si rechazas, los anuncios no se personalizan: se eligen por el contenido de la página y tu ubicación aproximada, y Google puede seguir usando cookies o datos técnicos para limitar las veces que ves un anuncio y prevenir el fraude.</p>
  <div class="table-wrap"><table>
    <caption>Cookies de publicidad de Google que puede usar GR Oposiciones</caption>
    <thead><tr><th scope="col">Cookie</th><th scope="col">De quién</th><th scope="col">Para qué</th><th scope="col">Dura</th></tr></thead>
    <tbody>{filas}</tbody>
  </table></div>
  <p>La lista puede cambiar porque la decide Google. Cómo usa Google la información de las webs que muestran sus anuncios: <a href="https://policies.google.com/technologies/partner-sites?hl=es" rel="noopener">policies.google.com/technologies/partner-sites</a>. Qué cookies usa y para qué: <a href="https://policies.google.com/technologies/cookies?hl=es" rel="noopener">policies.google.com/technologies/cookies</a>.</p>

  <h3>Cómo cambiar tu elección</h3>
  <ul>
    <li>En GR Oposiciones, desde el enlace de privacidad del aviso de consentimiento, en cualquier momento.</li>
    <li>Para quitar los anuncios personalizados de Google en todas las webs: <a href="https://adssettings.google.com/" rel="noopener">Mi centro de anuncios de Google</a>.</li>
    <li>Para rechazar los de otros proveedores: <a href="https://www.youronlinechoices.com/es/" rel="noopener">youronlinechoices.com</a>.</li>
    <li>Y desde tu navegador puedes borrar las cookies o bloquearlas; si bloqueas las técnicas, no podrás entrar en tu cuenta.</li>
  </ul>

  <h2>A quién se comunican los datos</h2>
  <p>No se venden ni se ceden datos a nadie, salvo obligación legal. Los proveedores que prestan el servicio (el alojamiento, el correo, Stripe para los pagos, GR Gestor Plus para emitir las facturas y Google para las tipografías y los anuncios) solo los tratan para eso. Google Ireland Limited puede tratar datos fuera del Espacio Económico Europeo con las garantías de su <a href="https://policies.google.com/privacy?hl=es" rel="noopener">política de privacidad</a>.</p>

  <h2>Tus derechos</h2>
  <p>Puedes pedir el acceso, la rectificación, la supresión, la oposición, la limitación y la portabilidad de tus datos, y retirar tu consentimiento cuando quieras, escribiendo a <a href="mailto:{PERSON["email"]}">{PERSON["email"]}</a>. Si crees que no se han atendido bien, puedes reclamar ante la <a href="https://www.aepd.es/" rel="noopener">Agencia Española de Protección de Datos</a>.</p>

  <p>Última actualización: {TODAY_ES}.</p>
  <p><a class="back" href="index.html">Volver a la portada</a></p>
</div></main>
"""
    out += scripts("")
    out += '</body></html>'
    return out

# ---------- política de privacidad de la app Sorteo en Regla ----------
# La enlazan la ficha de Google Play y el mensaje de consentimiento de AdMob; no sale en la portada.
SORTEO_URL = SITE + "/sorteo-en-regla-privacidad.html"

def sorteo_privacy_page():
    out = head("Política de privacidad — Sorteo en Regla", "Política de privacidad de la app Sorteo en Regla para Android.", SORTEO_URL, "assets/css/site.css")
    out += header("index.html")
    out += f"""
<main id="main" class="wrap"><div class="legal">
  <h1>Política de privacidad de Sorteo en Regla</h1>
  <p>Última actualización: 11 de noviembre de 2026.</p>
  <p>Sorteo en Regla es una app para Android (paquete es.gebrey.sorteoenregla) que sirve para hacer sorteos con bases legales y acta. Es gratuita y muestra anuncios. Esta página explica qué datos trata y para qué.</p>
  <h2>Responsable</h2>
  <p>{PERSON["name"]}. Domicilio: {PERSON["address"][0]}, {PERSON["address"][1]}. Correo: {PERSON["email"]}.</p>
  <h2>Qué datos se tratan</h2>
  <p><strong>Sorteos con lista pegada.</strong> Los nombres que el organizador escribe o pega se quedan en su propio dispositivo: no se envían a ningún servidor.</p>
  <p><strong>Sorteos con código QR.</strong> Para que la gente pueda apuntarse desde su móvil, estos sorteos se guardan en la nube. Se guardan el título, el premio, el nombre del organizador y las bases que este escribe; el nombre que indica cada participante al apuntarse y, solo si el organizador lo pide, un dato de contacto; la fecha en que se apunta y el resultado del sorteo.</p>
  <p><strong>Identificador anónimo.</strong> La app no pide registro, correo ni contraseña. Al usar los sorteos con QR se crea un identificador anónimo ligado a la instalación, que sirve para que cada persona se apunte una sola vez y para que solo el organizador pueda gestionar su sorteo.</p>
  <p><strong>Anuncios.</strong> La app muestra anuncios de Google AdMob. Para ello Google puede tratar el identificador de publicidad del dispositivo, la dirección IP, datos del dispositivo y datos de uso de los anuncios.</p>
  <p>La app no accede a tus contactos, a tu ubicación ni a tus archivos. El lector de QR usa la cámara solo en el momento de escanear y no guarda ni envía imágenes.</p>
  <h2>Para qué y con qué base</h2>
  <p>Los datos de los sorteos se usan únicamente para hacer el sorteo, mostrar a cada participante su resultado y que el organizador pueda entregar el premio. La base es la participación voluntaria en el sorteo. Los anuncios personalizados solo se muestran con tu consentimiento, que se pide al abrir la app en el Espacio Económico Europeo, el Reino Unido y Suiza y que puedes cambiar cuando quieras desde las opciones de privacidad de la app.</p>
  <h2>Quién ve los datos</h2>
  <p>La lista de participantes de un sorteo solo la ve su organizador. Cada participante ve su propia participación y el resultado. El organizador decide por su cuenta qué hace con los datos de quienes se apuntan a su sorteo y responde de ese uso conforme a las bases que publica.</p>
  <p>Los datos se alojan en Google Firebase (Cloud Firestore y Firebase Authentication), con la base de datos situada en la Unión Europea. Los anuncios los sirve Google AdMob. Ambos servicios son de Google Ireland Limited, que actúa como proveedor y puede tratar datos fuera del Espacio Económico Europeo con las garantías de su <a href="https://policies.google.com/privacy" rel="noopener">política de privacidad</a>. No se ceden datos a nadie más, salvo obligación legal.</p>
  <h2>Cuánto tiempo se guardan</h2>
  <p>Mientras el sorteo sigue abierto, cada participante puede borrar su participación desde la app. Los sorteos y sus participaciones se conservan para que el resultado y el acta se puedan consultar, hasta que se pida su eliminación.</p>
  <h2>Cómo pedir que se borren tus datos</h2>
  <p>Escribe a {PERSON["email"]} indicando el código del sorteo (seis caracteres) y el nombre con el que te apuntaste, o que eres su organizador. Los datos se eliminan en un plazo máximo de 30 días.</p>
  <h2>Tus derechos</h2>
  <p>Puedes ejercer tus derechos de acceso, rectificación, supresión, oposición, limitación y portabilidad escribiendo a {PERSON["email"]}. También puedes reclamar ante la Agencia Española de Protección de Datos.</p>
  <h2>Menores</h2>
  <p>La app no está dirigida a menores de 14 años.</p>
  <h2>Cambios</h2>
  <p>Si esta política cambia, la nueva versión se publicará en esta misma página con su fecha.</p>
</div></main>
"""
    out += scripts("")
    out += '</body></html>'
    return out

# ---------- política de privacidad de la app GR Oposiciones · Test (antes Repertorios Oposiciones) ----------
# La enlazan la app (Cuenta > «Anuncios y privacidad» > «Política de privacidad»), el mensaje de consentimiento de AdMob,
# la política general (privacidad.html) y llms.txt; no sale en la portada. La dirección es la del nombre antiguo y no puede
# cambiar. La ficha de Google Play enlaza desde la 1.4.0 la de www.groposiciones.es, que trata la cuenta de la web; el apartado
# #borrar-cuenta de esta página puede servir como URL de eliminación de cuentas en Play Console (lo decide el titular).
# Al día con la 1.4 (7/12/2026): progreso en el móvil, cuenta de la web opcional, suscripción de Play ligada a la cuenta,
# AdMob, la pantalla de error y lo que la web borra o conserva al borrar la cuenta (cuenta.php). Si la app o la web cambian
# lo que tratan o cuánto lo guardan, hay que revisarla.
REPERTORIOS_URL = SITE + "/repertorios-scs-privacidad.html"

def repertorios_privacy_page():
    out = head("Política de privacidad — GR Oposiciones · Test", "Política de privacidad de la app GR Oposiciones · Test (antes Repertorios Oposiciones) para Android.", REPERTORIOS_URL, "assets/css/site.css")
    out += header("index.html")
    out += f"""
<main id="main" class="wrap"><div class="legal">
  <h1>Política de privacidad de GR Oposiciones · Test</h1>
  <p>Última actualización: 7 de diciembre de 2026.</p>
  <p>GR Oposiciones · Test es la app para Android de GR Oposiciones (paquete es.gebrey.repertorioposicion) que sirve para hacer test con las preguntas de los exámenes y repertorios. Antes se llamaba Repertorios Oposiciones. Es gratuita y muestra anuncios; una suscripción mensual opcional los quita. No es una app oficial: no pertenece a ninguna Administración ni la representa. Esta página explica qué datos trata y para qué.</p>
  <h2>Responsable</h2>
  <p>{PERSON["name"]}. Domicilio: {PERSON["address"][0]}, {PERSON["address"][1]}. Correo: {PERSON["email"]}.</p>
  <h2>Qué datos se tratan</h2>
  <p><strong>Progreso de estudio.</strong> Las preguntas que aciertas y fallas, cuándo te toca repasarlas, la oposición que tienes elegida y tus oposiciones favoritas y recientes se guardan solo en el móvil. La app no los envía a ningún servidor, tampoco a la web de GR Oposiciones aunque entres con tu cuenta, con una excepción: con Plus, para traerte sus preguntas propias, la app le dice a la web de qué oposición las quieres, como se explica más abajo. Si tienes activada la copia de seguridad de Android, o al pasar tus datos a otro móvil, el sistema puede copiar lo que la app guarda en el móvil y recuperarlo después, salvo tu sesión, los datos de tu cuenta y las preguntas propias, que no se copian. Nosotros no tenemos acceso a esa copia.</p>
  <p><strong>Tu cuenta de GR Oposiciones, si entras con ella.</strong> Para usar la app no hace falta cuenta. Si tienes una en www.groposiciones.es, puedes entrar con ella en la pestaña «Cuenta» para que tu plan Premium o Plus valga también en la app. La cuenta no se crea en la app: se crea y se gestiona en la web, que la app abre en tu navegador. Aquí se explica lo que tiene que ver con la app; lo que hace la web con el resto de tu cuenta, como tus test en la web o los pagos de Premium y Plus, está en la <a href="{GROPOSICIONES}legal.php?d=privacidad" rel="noopener">política de privacidad de GR Oposiciones</a>.</p>
  <p>Al entrar, la app envía a www.groposiciones.es, por una conexión cifrada, tu correo, tu contraseña, el código de tu app de verificación si tu cuenta lo pide, y el fabricante y el modelo del móvil. La web le devuelve una clave de sesión y los datos de tu cuenta que la app necesita: tu correo, tu nombre, tu plan, si tu cuenta está sin anuncios y, si has ligado la suscripción de Google Play, hasta cuándo dura. La app guarda la clave de sesión (cifrada con el almacén de claves de Android, si el móvil lo permite) y esos datos en su almacenamiento privado, fuera de las copias de seguridad. Tu contraseña no se guarda.</p>
  <p>Con la sesión abierta, la app usa esa clave para consultar tu plan cuando la abres o vuelves a ella y, con Plus, para pedirle a la web las preguntas propias de GR Oposiciones de la oposición que elijas, que guarda en el móvil para usarlas sin conexión.</p>
  <p>En la web quedan el fabricante y el modelo del móvil conectado, las fechas de la sesión y una huella irreversible de la clave de sesión (no la clave), para que veas en Mi cuenta qué móvil está conectado y puedas desconectarlo. Solo puede haber un móvil conectado por cuenta. Por seguridad, la web anota también cada intento de entrar, con la dirección IP, el correo escrito y si se pudo entrar, y cada entrada en la app, con el modelo del móvil.</p>
  <p><strong>Suscripción sin anuncios.</strong> Se compra en Google Play, que cobra y gestiona el pago: la app no ve ni guarda tus datos de pago. La app consulta a Google Play si la suscripción está activa en el móvil y guarda en él si lo está y su precio, para cuando no haya conexión. Si has entrado con tu cuenta, envía además el identificador de la compra a www.groposiciones.es, que lo comprueba con Google y lo liga a tu cuenta para quitarte los anuncios también en la web. La web guarda, ligados a tu cuenta, ese identificador (cifrado), el número de pedido, el estado de la suscripción y hasta cuándo dura. Si no entras con tu cuenta, no se envía nada de la compra a la web.</p>
  <p><strong>Anuncios.</strong> Salvo que tengas la suscripción o hayas entrado con una cuenta sin anuncios (Premium, Plus o con la suscripción ligada), la app muestra anuncios de Google AdMob: uno fijo en la parte de abajo y, al terminar un test de varias preguntas, de vez en cuando uno a pantalla completa. Para mostrar y medir los anuncios, sacar estadísticas y prevenir el fraude, Google puede tratar el identificador de publicidad y otros identificadores del móvil y de la app, la dirección IP (y, con ella, tu ubicación aproximada), datos del móvil, tus interacciones con la app y con los anuncios, y datos de diagnóstico. Tu elección sobre el consentimiento se guarda en el móvil.</p>
  <p><strong>Errores.</strong> Si la app se cierra por un error, guarda en el móvil un informe técnico (la versión de la app, el fabricante y el modelo del móvil, la versión de Android y el detalle del error) y te lo enseña al volver a abrirla. La app no lo envía por su cuenta: si quieres, pulsa «Copiar el error» y mándanoslo a {PERSON["email"]}. Se borra del móvil al pulsar «Volver a intentarlo». Aparte, si tienes activado en Android el envío de datos de uso y diagnóstico, Google Play nos da informes de los cierres de la app sin tu nombre ni tu correo: la versión, el modelo del móvil, la versión de Android y el detalle técnico.</p>
  <p>La app no tiene permiso para usar la ubicación del móvil, tus contactos, la cámara, el micrófono ni tus archivos.</p>
  <h2>Para qué y con qué base</h2>
  <p>El progreso se guarda en el móvil para tus estadísticas, el repaso y tus listas de oposiciones, y no nos llega. Los datos de tu cuenta sirven para comprobar quién eres, darte en la app lo que incluye tu plan (sin anuncios y, con Plus, las preguntas propias) y ligar a tu cuenta la suscripción de Google Play; la base es el contrato que aceptas al crear la cuenta en la web. Las anotaciones de los intentos de entrar y de las entradas en la app sirven para proteger las cuentas; la base es nuestro interés legítimo en la seguridad del servicio. Los informes de errores, los que nos mandes y los de Google Play, solo sirven para corregir los fallos; la base es nuestro interés legítimo en que la app funcione bien.</p>
  <p>Los anuncios financian la app. Guardar o leer datos en el móvil para ellos, y personalizarlos, solo se hace si das tu consentimiento: en el Espacio Económico Europeo, el Reino Unido y Suiza, la app te lo pide con el formulario de Google antes de mostrar ninguno. Si no lo das, los anuncios no se personalizan: se eligen por el contenido de la app y tu ubicación aproximada, y Google puede seguir usando datos técnicos para limitar las veces que ves un mismo anuncio y prevenir el fraude; la base de estos anuncios es nuestro interés legítimo en financiar la app. Mientras la app te muestre anuncios, puedes cambiar tu elección cuando quieras en la pestaña «Cuenta», recuadro «Anuncios y privacidad», con el botón «Opciones de privacidad de los anuncios».</p>
  <h2>Quién recibe los datos</h2>
  <p>Los anuncios los sirve Google AdMob y la suscripción la gestiona Google Play, servicios de Google Ireland Limited. Google trata esos datos por su cuenta, como responsable, según su <a href="https://policies.google.com/privacy" rel="noopener">política de privacidad</a>, que explica también sus transferencias de datos fuera del Espacio Económico Europeo. Cómo usa Google la información de las apps que usan sus servicios: <a href="https://policies.google.com/technologies/partner-sites?hl=es" rel="noopener">policies.google.com/technologies/partner-sites</a>. Si en el formulario de consentimiento aceptas también a otros socios publicitarios, ellos pueden tratar esos datos; el formulario dice quiénes son y para qué los usan.</p>
  <p>Si entras con tu cuenta, los datos de la cuenta, del móvil y de la suscripción que se explican arriba van a www.groposiciones.es, la web de GR Oposiciones, que es del mismo responsable que la app, y a su proveedor de alojamiento, que solo los trata para prestar ese servicio. No se ceden datos a nadie más, salvo obligación legal. Los enlaces de la app que se abren en el navegador (la web de GR Oposiciones, las fuentes oficiales de cada oposición o Google Play) llevan a sitios con su propia política de privacidad.</p>
  <h2>Cuánto tiempo se guardan</h2>
  <p>El progreso y tus oposiciones favoritas y recientes se quedan en el móvil hasta que los borres; cómo hacerlo se explica en el apartado siguiente. La sesión, los datos de tu cuenta y las preguntas propias se borran del móvil al pulsar «Salir» en la pestaña «Cuenta», que además, si hay conexión, desconecta el móvil en la web. También se borran la próxima vez que la app consulte tu plan si la sesión ya no vale: porque has desconectado el móvil en Mi cuenta, has entrado en otro móvil, has cambiado la contraseña, has borrado la cuenta o han pasado 180 días sin usarla. Las preguntas propias se borran también si tu cuenta deja de ser Plus. Salir no borra tu progreso.</p>
  <p>En la web, el móvil conectado se guarda hasta que salgas, lo desconectes en <a href="{GROPOSICIONES}cuenta.php" rel="noopener">Mi cuenta</a> («App de Android», «Desconectar el móvil»), entres en otro móvil, cambies la contraseña o borres la cuenta. Desinstalar la app o borrar sus datos no lo desconecta: hazlo antes con «Salir» o después en Mi cuenta. La compra de Google Play ligada se guarda mientras exista la cuenta. Las anotaciones de seguridad de los intentos de entrar y de las entradas en la app se conservan aunque salgas o borres la cuenta.</p>
  <p>El identificador de publicidad puedes restablecerlo o eliminarlo en los ajustes de Android.</p>
  <h2 id="borrar-cuenta">Cómo borrar tu cuenta y tus datos</h2>
  <p><strong>En el móvil.</strong> Para borrar el progreso de la oposición que tienes elegida, ve a la pestaña «Cuenta», recuadro «Tu progreso», pulsa «Borrar el progreso de esta oposición» y confírmalo; si tienes abiertas las preguntas de GR Oposiciones (Plus), solo se borra el progreso de esas. Una oposición se quita de favoritas con su estrella. Para borrarlo todo, también las oposiciones recientes y el progreso que guardó la app cuando se llamaba Repertorios Oposiciones, borra los datos de la app en los ajustes de Android o desinstálala. Si restauras una copia de seguridad de Android, lo que hubiera en ella puede volver.</p>
  <p><strong>Tu cuenta de GR Oposiciones.</strong> Antes de nada: borrar la cuenta no cancela la suscripción de Google Play; si la tienes y ya no la quieres, cancélala aparte, como se explica en el apartado siguiente. Para borrar la cuenta, entra en <a href="{GROPOSICIONES}cuenta.php" rel="noopener">Mi cuenta</a> (www.groposiciones.es/cuenta.php; si no tienes la sesión abierta, te pedirá entrar), abre «Borrar mi cuenta» en el recuadro «Tus datos y tu cuenta», escribe tu contraseña, pulsa «Borrar para siempre» y confírmalo. Si has entrado con tu cuenta en la app, también llegas a Mi cuenta con el botón «Mi cuenta en la web» de la pestaña «Cuenta». Si lo prefieres, pídelo escribiendo a {PERSON["email"]} desde el correo de tu cuenta.</p>
  <p>Al borrar la cuenta se eliminan tus test y tus respuestas de la web, el móvil conectado y la compra de Google Play ligada, se cancela tu plan Premium o Plus y se quitan de la cuenta tu nombre y tu correo; la app cierra la sesión la próxima vez que consulte tu plan. Se conservan:</p>
  <ul>
    <li>Los pagos y sus facturas, el tiempo que exige la ley fiscal.</li>
    <li>Las anotaciones de seguridad: los intentos de entrar, con la dirección IP y el correo, y las entradas en la app, con el modelo del móvil.</li>
    <li>Lo demás que hubiera en la web ligado a tu cuenta, como las oposiciones que seguías o los temas del temario que habías abierto, ya sin tu nombre ni tu correo.</li>
    <li>Las copias de seguridad de la base de datos de la web, hasta que se sustituyan por otras más nuevas.</li>
  </ul>
  <h2>Cancelar la suscripción</h2>
  <p>La suscripción se renueva cada mes hasta que la canceles. Puedes cancelarla cuando quieras en Google Play, en «Pagos y suscripciones», o con el botón «Gestionar suscripción» de la app. Ni salir de tu cuenta ni borrarla cancelan la suscripción.</p>
  <h2>Tus derechos</h2>
  <p>Puedes ejercer tus derechos de acceso, rectificación, supresión, oposición, limitación y portabilidad escribiendo a {PERSON["email"]}, y retirar cuando quieras tu consentimiento para los anuncios con el botón «Opciones de privacidad de los anuncios», sin que eso afecte a lo hecho antes. Si tienes cuenta en www.groposiciones.es, desde <a href="{GROPOSICIONES}cuenta.php" rel="noopener">Mi cuenta</a> puedes además descargar una copia de los datos de tu cuenta y borrarla. También puedes reclamar ante la Agencia Española de Protección de Datos.</p>
  <h2>Menores</h2>
  <p>La app no está dirigida a menores de 14 años.</p>
  <h2>Cambios</h2>
  <p>Si esta política cambia, la nueva versión se publicará en esta misma página con su fecha.</p>
</div></main>
"""
    out += scripts("")
    out += '</body></html>'
    return out

# ---------- GR Gestor Plus: su política de privacidad está en grgestor.es ----------
# Vive en grgestor.es, la web de la familia GR Gestor (se publica desde App-Factura). Esta dirección la usaron la
# ficha de Google Play, el mensaje de consentimiento de AdMob y versiones anteriores de la app: el .htaccess la
# redirige con un 301 (el navegador conserva #borrar-cuenta) y, si aun así se llega aquí, esta página lleva a la nueva.
PLUS_URL = "https://grgestor.es/plus-privacidad.html"

def plus_privacy_page():
    extra = ('<meta name="robots" content="noindex">'
             f'<script>location.replace("{PLUS_URL}"+location.hash)</script>'
             f'<noscript><meta http-equiv="refresh" content="0; url={PLUS_URL}"></noscript>')
    out = head("Política de privacidad — GR Gestor Plus", "La política de privacidad de GR Gestor Plus está en grgestor.es.", PLUS_URL, "assets/css/site.css", extra)
    out += header("index.html")
    out += f"""
<main id="main" class="wrap"><div class="legal">
  <h1>Política de privacidad de GR Gestor Plus</h1>
  <p>Está en grgestor.es, la web de la familia GR Gestor: <a href="{PLUS_URL}">grgestor.es/plus-privacidad.html</a>.</p>
  <p>Para borrar tu cuenta: <a href="{PLUS_URL}#borrar-cuenta">grgestor.es/plus-privacidad.html#borrar-cuenta</a>.</p>
</div></main>
"""
    out += scripts("")
    out += '</body></html>'
    return out

PHP = r"""<?php
// Recibe el formulario de presupuesto de gebrey.es y lo manda por correo a hola@gebrey.es.
// Responde JSON si lo pide el JS de la página; si no (sin JS), redirige a gracias.html.
$json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$responder = function (bool $ok, string $error = '') use ($json) {
    if ($json) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => $ok, 'error' => $error]); }
    elseif ($ok) { header('Location: /gracias.html', true, 303); }
    else { header('Content-Type: text/plain; charset=utf-8'); if (http_response_code() === 200) http_response_code(400); echo $error; }
    exit;
};
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); $responder(false, 'Solo se admite POST.'); }
// cebo para robots: el campo "web" lo rellenan ellos, nunca una persona (va oculto); y nadie escribe en menos de 3 s
if (!empty($_POST['web'])) $responder(true);
$t = (int)($_POST['t'] ?? 0);
if ($t > 0 && time() - $t < 3) $responder(true);

$campo = function (string $k, int $max) {
    $v = trim(strip_tags((string)($_POST[$k] ?? '')));
    $v = preg_replace('/[\r\n\t\x00-\x1f]+/', ' ', $v);
    return mb_substr($v, 0, $max);
};
$tipo = $campo('tipo', 60); $para = $campo('para', 120); $que = $campo('que', 160); $cuando = $campo('cuando', 40);
$nombre = $campo('nombre', 80); $correo = filter_var($campo('correo', 120), FILTER_VALIDATE_EMAIL);
$mas = mb_substr(trim(strip_tags((string)($_POST['mas'] ?? ''))), 0, 3000);
if ($nombre === '' || !$correo) $responder(false, 'Falta tu nombre o un correo válido.');
if ($para === '' && $que === '' && $mas === '') $responder(false, 'Cuéntame al menos qué quieres.');

$frase = "Quiero $tipo para $para, que sobre todo tiene que $que. Lo necesito $cuando.\nMe llamo $nombre y me escribes a $correo.";
$cuerpo = $frase . ($mas !== '' ? "\n\n$mas" : '') . "\n\n— Enviado desde el formulario de gebrey.es el " . date('d/m/Y H:i') . " · IP " . ($_SERVER['REMOTE_ADDR'] ?? '?');
$asunto = '=?UTF-8?B?' . base64_encode("Presupuesto: $tipo para $para") . '?=';
$nombreCod = '=?UTF-8?B?' . base64_encode($nombre) . '?=';
$cabeceras = "From: GEBREY <hola@gebrey.es>\r\nReply-To: $nombreCod <$correo>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
$ok = @mail('hola@gebrey.es', $asunto, $cuerpo, $cabeceras);
$responder($ok, $ok ? '' : 'No se ha podido enviar. Escríbeme a hola@gebrey.es.');
"""

def gracias_page():
    out = head("Recibido — GEBREY", "Tu petición de presupuesto ha llegado.", SITE + "/gracias.html", "assets/css/site.css",
               '<meta name="robots" content="noindex">')
    out += header("index.html")
    out += '''
<main id="main" class="wrap"><div class="legal">
  <h1>Recibido.</h1>
  <p>Te escribo en cuanto lo lea, normalmente el mismo día.</p>
  <p><a class="back" href="index.html">Volver a los proyectos</a></p>
</div></main>
'''
    out += scripts("")
    out += '</body></html>'
    return out

ROBOTS = """User-agent: *
Allow: /

User-agent: GPTBot
Allow: /
User-agent: ClaudeBot
Allow: /
User-agent: Google-Extended
Allow: /
User-agent: PerplexityBot
Allow: /

Sitemap: https://gebrey.es/sitemap.xml
"""

def sitemap():
    urls = [SITE + "/", SITE + "/legal.html", PRIVACIDAD_URL]
    body = "".join(f"<url><loc>{u}</loc><lastmod>{TODAY}</lastmod></url>" for u in urls)
    return f'<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">{body}</urlset>'

def llms():
    lines = ["# GEBREY", "", "> Software y webs a medida desde Tenerife: productos propios (GR Oposiciones, test de oposiciones con las preguntas de examen en www.groposiciones.es; GR Gestor Plus, GR Fichajes, Citras, GR Forma y ViaConextaHub), apps para Android y webs y portales para clientes.", "",
             f"Contacto: {PERSON['email']} · {PERSON['phone']} · {PERSON['address'][0]}, {PERSON['address'][1]}"]
    for kind, titulo in (("producto", "Productos"), ("cliente", "Clientes"), ("servicio", "Servicios")):
        lines += ["", f"## {titulo}", ""]
        for p in (x for x in PROJECTS if x["kind"] == kind):
            site = p["url"] if (p.get("url") or "").startswith("http") else "https://gebrey.es/#web"
            # el segundo enlace: su demo sin cuenta («Probar…») u otra página suya
            app = (f" Demo sin cuenta: {p['url2']}" if p["link2"].startswith("Probar") else f" Más: {p['url2']}") if p.get("url2") else ""
            primera = p["kicker"].split()[0]
            # solo la inicial, y no en un nombre propio como AppEquipo: VERI*FACTU y GR Gestor se quedan como son
            kicker = p["kicker"] if any(c.isupper() for c in primera[1:]) else p["kicker"][0].lower() + p["kicker"][1:]
            lines.append(f"- {p['name']} ({kicker}): {p.get('llm') or (p['one'] + ' Sitio: ' + site + app)}")
    lines += ["", "## Páginas", "", "- [Inicio](https://gebrey.es/)", "- [Aviso legal](https://gebrey.es/legal.html)", f"- [Política de privacidad y cookies]({PRIVACIDAD_URL})"]
    return "\n".join(lines) + "\n"

HTACCESS = """RewriteEngine On
# https siempre
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
# www y gebrey.com redirigen a gebrey.es
RewriteCond %{HTTP_HOST} !^gebrey\\.es$ [NC]
RewriteRule ^ https://gebrey.es%{REQUEST_URI} [L,R=301]
# las antiguas páginas de proyecto van a su escena
RedirectMatch 301 ^/proyectos/viaconextahub\\.html$ /#viaconextahub
RedirectMatch 301 ^/proyectos/citras\\.html$ /#citras
RedirectMatch 301 ^/proyectos/teidetravel\\.html$ /
RedirectMatch 301 ^/proyectos/web-hosting\\.html$ /#web
# la privacidad de GR Gestor Plus está en grgestor.es (el navegador conserva #borrar-cuenta)
RedirectMatch 301 ^/grgestor-plus-privacidad\\.html$ https://grgestor.es/plus-privacidad.html
# tipos y caché: el HTML se revalida siempre; CSS/JS/imágenes llevan ?v=huella y pueden cachearse mucho
AddType text/plain .txt
AddType video/mp4 .mp4
AddType video/webm .webm
<IfModule mod_headers.c>
  <FilesMatch "\\.(html|xml|txt)$">
    Header set Cache-Control "no-cache, must-revalidate"
  </FilesMatch>
  <FilesMatch "\\.(css|js|png|svg|webp|jpg|mp4|webm)$">
    Header set Cache-Control "public, max-age=31536000, immutable"
  </FilesMatch>
</IfModule>
<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType text/html "access plus 0 seconds"
  ExpiresByType text/css "access plus 1 year"
  ExpiresByType application/javascript "access plus 1 year"
  ExpiresByType image/svg+xml "access plus 1 year"
  ExpiresByType image/png "access plus 1 year"
  ExpiresByType video/mp4 "access plus 1 year"
  ExpiresByType video/webm "access plus 1 year"
</IfModule>
"""

def write(path, content, binary=False):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "wb" if binary else "w", encoding=None if binary else "utf-8") as f:
        f.write(content)

def build():
    for d in (DIST, PREV):
        if os.path.isdir(d):
            shutil.rmtree(d)
        shutil.copytree(os.path.join(SRC, "assets"), os.path.join(d, "assets"))
    # el panel de las webs (privado) va tal cual, con sus .htaccess; no sale en el mapa del sitio ni lo enlaza nadie
    shutil.copytree(os.path.join(SRC, "panel"), os.path.join(DIST, "panel"), ignore=shutil.ignore_patterns("*.sqlite*", "correo.txt"))
    shutil.copy(os.path.join(SRC, "visto-cookie.php"), DIST)
    write(os.path.join(DIST, "index.html"), index_page(False))
    write(os.path.join(DIST, "legal.html"), legal_page())
    write(os.path.join(DIST, "privacidad.html"), privacidad_page())
    write(os.path.join(DIST, "ads.txt"), ADS_TXT)
    write(os.path.join(DIST, "app-ads.txt"), APP_ADS_TXT)
    write(os.path.join(DIST, "sorteo-en-regla-privacidad.html"), sorteo_privacy_page())
    write(os.path.join(DIST, "repertorios-scs-privacidad.html"), repertorios_privacy_page())
    write(os.path.join(DIST, "grgestor-plus-privacidad.html"), plus_privacy_page())
    write(os.path.join(DIST, "robots.txt"), ROBOTS)
    write(os.path.join(DIST, "sitemap.xml"), sitemap())
    write(os.path.join(DIST, "llms.txt"), llms())
    write(os.path.join(DIST, ".htaccess"), HTACCESS)
    write(os.path.join(DIST, "presupuesto.php"), PHP)
    # IndexNow: la clave publicada en la raíz permite avisar a Bing, Yandex y otros buscadores de cada cambio
    # (python3 indexnow.py tras publicar)
    write(os.path.join(DIST, INDEXNOW_KEY + ".txt"), INDEXNOW_KEY)
    write(os.path.join(DIST, "gracias.html"), gracias_page())
    # preview (artifact): index sin esqueleto, resto igual
    write(os.path.join(PREV, "index.html"), index_page(True))
    write(os.path.join(PREV, "legal.html"), legal_page())
    write(os.path.join(PREV, "privacidad.html"), privacidad_page())
    print("ok")

if __name__ == "__main__":
    build()
