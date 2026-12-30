# Share2SocialWP

Plugin autónomo, ultraligero, modular (OOP PSR-4) y **100% cookieless** para WordPress diseñado para compartir contenido en más de 40 redes sociales, mostrar contadores híbridos, capturar leads, generar citas compartibles y medir resultados con analítica interna privada optimizada para Core Web Vitals.

- **Versión:** `1.0.1`
- **Requisitos:** WordPress 6.2+ | PHP 8.1+
- **Autor:** Abel Daza
- **Soporte:** [WhatsApp +51 994447715](https://wa.me/51994447715)
- **Licencia:** GPL-2.0-or-later

---

## Ventajas Clave y Arquitectura

- **Arquitectura Zero-JS por defecto:** Los botones estáticos se renderizan como enlaces `<a>` puros con `rel="noopener noreferrer nofollow"` y funcionan sin JavaScript. El script ligero en `defer` (Vanilla ES6, sin jQuery) solo se carga cuando hay funciones interactivas activas.
- **Carga condicional estricta:** CSS y JS solo se encolan en vistas que realmente muestran una ubicación activa, shortcode o bloque del plugin.
- **Íconos SVG inline (sin FontAwesome):** Más de 40 íconos sociales embebidos como SVG optimizados sin peticiones HTTP externas.
- **Privacidad nativa (GDPR / Cookieless):** No instala cookies ni almacena direcciones IP en la base de datos.
- **Tablas SQL limpias:** Al activar el plugin se inicializan `s2swp_analytics`, `s2swp_counters` y `s2swp_leads` completamente vacías (sin datos de prueba).
- **Seguridad reforzada:** Validación `ABSPATH`, verificación de capacidades (`manage_options`), nonces en formularios/AJAX/REST, consultas preparadas con `$wpdb->prepare()`, sanitización/escape estricto y cifrado OpenSSL (`AES-256-GCM` con respaldo `AES-256-CBC` + HMAC) para tokens de API.

---

## Funcionalidades Incluidas

### 1. 40+ Redes Sociales y Acciones
Facebook, X (Twitter), WhatsApp, Telegram, LinkedIn, Pinterest, Reddit, Threads, Bluesky, Mastodon, Messenger, Pocket, Tumblr, Email, Copiar Enlace (con toast), Imprimir (solo zona de contenido), Exportar PDF (solo zona de contenido), SMS, Gmail, Outlook, Yahoo Mail, Flipboard, Buffer, Hacker News, Mix, Evernote, Xing, VK, LINE, Viber, Skype, Weibo, Blogger, WordPress, Digg, Instapaper, Trello, MS Teams, Slack, Substack, Signal, Nextdoor y Web Share API nativa.
- Reordenamiento **Drag & Drop** en el panel.
- Botón **"Más redes"** en modo modal o despliegue inline.

### 2. Ubicaciones de Visualización
- **Estáticas:** Arriba del contenido, abajo del contenido, arriba y abajo, y dentro de extractos.
- **Flotantes:** Barra lateral flotante (izquierda/derecha, ocultable en móvil y al llegar al footer con `IntersectionObserver`), botón circular desplegable (FAB), **Fly-in** al hacer scroll y **Pop-up** por intención de salida (*Exit Intent*).
- **Móvil:** Barra inferior fija exclusiva para smartphones con botón destacado de **WhatsApp** e integración real de **Web Share API (`navigator.share`)**.
- **Imágenes:** Botones *Pin It* y *Compartir* al pasar el cursor sobre imágenes del contenido.
- **WooCommerce:** Botones configurables debajo de *Añadir al carrito* o en la ficha de producto.

### 3. Estilos, Modo Oscuro y Live Preview
- **16 plantillas CSS modernas:** `flat`, `metro`, `outline`, `pill`, `minimal`, `gradient`, `3d`, `glass`, `rounded`, `circle`, `square`, `shadow`, `underline`, `soft`, `neon`, `monochrome`.
- Tamaños (`sm`, `md`, `lg`, `xl`), 4 alineaciones, colores globales y por red, control de radio/espaciado y **Modo Oscuro automático (`prefers-color-scheme: dark`)** y manual.
- **Live Preview en tiempo real** dentro del panel de administración.

### 4. Contadores Híbridos y Analítica Cookieless
- Conteo local **First-Party** en SQL + sincronización opcional vía WP-Cron (Pinterest, Reddit y Facebook Graph API cifrado).
- Umbral mínimo configurable para mostrar contadores y **Share Recovery** (`http` → `https`).
- Dashboard de analítica interna con gráficos nativos en `<canvas>` (7, 30 y 90 días), Top 10 contenidos más compartidos, Top redes y distribución por dispositivo.

### 5. Conversión, Shortcodes y Page Builders
- **Highlight to Share:** Micro-menú contextual al subrayar texto (X, WhatsApp y Copiar Cita).
- **Click to Tweet / Share Quote:** Bloque Gutenberg, botón en editor clásico y shortcode `[s2swp_quote]`.
- **Social Followers Counter:** Shortcode `[s2swp_followers]`.
- **After Share Actions & Leads:** Mensaje de agradecimiento, cupón copiable o formulario de suscripción (`[s2swp_subscribe]`) con exportación CSV protegida.
- **Optimización Social:** Generador opcional de etiquetas Open Graph / Twitter Cards y acortador de enlaces (`wp_shortlink` o Bitly).
- **Bloques nativos de Gutenberg** (`share2socialwp/share-buttons`, `share2socialwp/click-to-tweet`) y **elementos nativos de WPBakery Page Builder**.

---

## Shortcodes

```text
[share2socialwp networks="facebook,x,whatsapp,telegram,copy" style="pill" size="md" align="center" counters="true"]
[s2swp_quote text="Cita compartible destacada" style="modern"]
[s2swp_followers facebook="1500" facebook_url="https://facebook.com/..." x="820" columns="3"]
[s2swp_subscribe title="Suscríbete a nuestras novedades" button="Suscribirme"]
```

---

## Instalación

1. Descarga `share2socialwp-1.0.1.zip` desde la sección de [Releases](https://github.com/AbelDM/Share2SocialWP/releases).
2. En tu panel de WordPress ve a **Plugins → Añadir nuevo → Subir plugin**.
3. Selecciona el archivo `.zip`, instala y activa **Share2SocialWP**.
4. Configura tus redes, estilos y ubicaciones desde el menú **Share2SocialWP**.

---

## Actualizaciones Automáticas

Share2SocialWP incluye un motor de actualizaciones conectado al repositorio público `AbelDM/wp-plugins-updates` (`share2socialwp/info.json`) con caché de 12 horas en transient y botón manual **Buscar actualizaciones** tanto en la lista de plugins como en la pestaña de ajustes.
