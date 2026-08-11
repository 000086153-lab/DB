<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
startAppSession();

$notice = $_SESSION['contact_notice'] ?? null;
$old = is_array($_SESSION['contact_old'] ?? null) ? $_SESSION['contact_old'] : [];
unset($_SESSION['contact_notice'], $_SESSION['contact_old']);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="GalaxyInterMedia crea contenido, identidad y estrategia digital para marcas, empresas y creadores.">
    <meta name="theme-color" content="#090611">
    <title>GalaxyInterMedia | Contenido, identidad y estrategia</title>
    <link rel="stylesheet" href="CSS/styles.css">
</head>
<body>
    <div class="space-glow glow-one"></div>
    <div class="space-glow glow-two"></div>

    <header class="navbar container" id="inicio">
        <a class="brand" href="#inicio" aria-label="GalaxyInterMedia, ir al inicio">
            <span class="brand-icon">✦</span>
            <span>Galaxy<span>InterMedia</span></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-menu">Menú</button>
        <nav id="main-menu" aria-label="Navegación principal">
            <a href="#nosotros">Nosotros</a>
            <a href="#servicios">Servicios</a>
            <a href="#proceso">Proceso</a>
            <a href="#contacto" class="nav-cta">Comenzar</a>
        </nav>
    </header>

    <main>
        <section class="hero container">
            <div class="hero-copy">
                <span class="eyebrow">MARKETING · CONTENIDO · IDENTIDAD</span>
                <h1>Convierte tu proyecto en una <span>marca con gravedad propia.</span></h1>
                <p>Estrategia, diseño y producción digital para creadores, emprendimientos y empresas que quieren dejar de improvisar y empezar a crecer con dirección.</p>
                <div class="hero-actions">
                    <a href="#contacto" class="button primary">Solicitar información</a>
                    <a href="#servicios" class="button secondary">Explorar servicios</a>
                </div>
                <div class="trust-row" aria-label="Beneficios">
                    <span>✓ Atención personalizada</span>
                    <span>✓ Soluciones a la medida</span>
                    <span>✓ Métricas claras</span>
                </div>
            </div>

            <div class="hero-card" aria-hidden="true">
                <div class="orbit orbit-one"></div>
                <div class="orbit orbit-two"></div>
                <div class="planet"><span>GI</span></div>
                <div class="floating-card card-one"><strong>Branding</strong><small>Identidad memorable</small></div>
                <div class="floating-card card-two"><strong>Contenido</strong><small>Ideas que conectan</small></div>
                <div class="floating-card card-three"><strong>Estrategia</strong><small>Crecimiento con rumbo</small></div>
            </div>
        </section>

        <section class="about-section" id="nosotros">
            <div class="container about-layout">
                <div>
                    <span class="eyebrow">QUIÉNES SOMOS</span>
                    <h2>No solo hacemos publicaciones: construimos sistemas de marca.</h2>
                </div>
                <div class="about-copy">
                    <p>GalaxyInterMedia une marketing, producción audiovisual y diseño para que cada pieza de contenido tenga una función dentro de una estrategia mayor.</p>
                    <p>Trabajamos con creadores y negocios que necesitan una presencia digital coherente, medible y capaz de convertirse en comunidad, oportunidades y ventas.</p>
                </div>
            </div>
        </section>

        <section class="services container" id="servicios">
            <div class="section-heading">
                <span class="eyebrow">LO QUE HACEMOS</span>
                <h2>Un ecosistema creativo para hacer crecer tu presencia digital</h2>
                <p>Servicios modulares que funcionan por separado y mejor todavía cuando orbitan juntos.</p>
            </div>
            <div class="service-grid">
                <article class="service-card"><span class="service-number">01</span><h3>Gestión de redes</h3><p>Planeación, publicación, conversación y análisis de contenido alineado con tus objetivos.</p></article>
                <article class="service-card"><span class="service-number">02</span><h3>Producción audiovisual</h3><p>Edición de video, reels, shorts y piezas diseñadas para captar atención sin sacrificar identidad.</p></article>
                <article class="service-card"><span class="service-number">03</span><h3>Branding y diseño</h3><p>Identidad visual, materiales gráficos y una voz consistente para que tu marca sea reconocible.</p></article>
                <article class="service-card"><span class="service-number">04</span><h3>Web y conversión</h3><p>Landing pages responsivas, formularios y recorridos digitales orientados a convertir visitas en oportunidades.</p></article>
            </div>
        </section>

        <section class="process-section" id="proceso">
            <div class="container">
                <div class="section-heading narrow">
                    <span class="eyebrow">CÓMO TRABAJAMOS</span>
                    <h2>De la nebulosa de ideas a un sistema que sí puede crecer</h2>
                </div>
                <div class="process-grid">
                    <article><span>01</span><h3>Diagnóstico</h3><p>Entendemos la marca, la audiencia, el problema y los recursos reales.</p></article>
                    <article><span>02</span><h3>Dirección</h3><p>Definimos propuesta, canales, formatos, objetivos e indicadores.</p></article>
                    <article><span>03</span><h3>Producción</h3><p>Diseñamos y publicamos piezas con coherencia visual y narrativa.</p></article>
                    <article><span>04</span><h3>Optimización</h3><p>Medimos resultados y ajustamos la estrategia con evidencia.</p></article>
                </div>
            </div>
        </section>

        <section class="fit-section container">
            <div class="fit-card">
                <div><span class="eyebrow">¿PARA QUIÉN?</span><h2>Una órbita distinta para cada proyecto</h2></div>
                <div class="fit-tags"><span>Creadores de contenido</span><span>Emprendimientos</span><span>PYMES</span><span>Marcas personales</span><span>Equipos en crecimiento</span></div>
            </div>
        </section>

        <section class="contact-section" id="contacto">
            <div class="container contact-layout">
                <div class="contact-copy">
                    <span class="eyebrow">HABLEMOS DE TU PROYECTO</span>
                    <h2>Cuéntanos qué quieres construir.</h2>
                    <p>Completa el formulario y tus datos quedarán registrados para que podamos contactarte con una propuesta adecuada a tus necesidades.</p>
                    <div class="contact-note"><span>✦</span><p><strong>No vendemos humo espacial.</strong><br>Primero entendemos tu proyecto; después proponemos.</p></div>
                </div>

                <div class="form-card">
                    <?php if (is_array($notice)): ?>
                        <div class="alert <?= h($notice['type'] ?? 'error') ?>" role="alert">
                            <strong><?= h($notice['title'] ?? 'Aviso') ?></strong>
                            <span><?= h($notice['message'] ?? '') ?></span>
                        </div>
                    <?php endif; ?>

                    <form action="guardar.php" method="post" autocomplete="on">
                        <input type="hidden" name="csrf_token" value="<?= h(publicCsrfToken()) ?>">
                        <div class="trap" aria-hidden="true"><label>Deja este campo vacío<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                        <div class="form-grid">
                            <div class="field full"><label for="nombre">Nombre completo *</label><input type="text" id="nombre" name="nombre" maxlength="100" required value="<?= h($old['nombre'] ?? '') ?>" placeholder="Ej. Rodrigo Gamboa"></div>
                            <div class="field"><label for="nombre_empresa">Empresa o proyecto</label><input type="text" id="nombre_empresa" name="nombre_empresa" maxlength="150" value="<?= h($old['nombre_empresa'] ?? '') ?>" placeholder="Ej. Mi marca"></div>
                            <div class="field"><label for="tipo_cliente">Tipo de cliente *</label><select id="tipo_cliente" name="tipo_cliente" required><option value="" disabled <?= empty($old['tipo_cliente']) ? 'selected' : '' ?>>Selecciona una opción</option><?php foreach (['Creador de contenido', 'Emprendedor', 'Empresa', 'Marca', 'Otro'] as $option): ?><option value="<?= h($option) ?>" <?= ($old['tipo_cliente'] ?? '') === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></div>
                            <div class="field"><label for="correo_contacto">Correo electrónico *</label><input type="email" id="correo_contacto" name="correo_contacto" maxlength="190" required value="<?= h($old['correo_contacto'] ?? '') ?>" placeholder="correo@ejemplo.com"></div>
                            <div class="field"><label for="telefono">Teléfono *</label><input type="tel" id="telefono" name="telefono" maxlength="20" required inputmode="tel" value="<?= h($old['telefono'] ?? '') ?>" placeholder="55 1234 5678"></div>
                            <div class="field"><label for="red_social_principal">Red social principal</label><select id="red_social_principal" name="red_social_principal"><?php foreach (['No especificada', 'Instagram', 'TikTok', 'Facebook', 'YouTube', 'Twitch', 'X / Twitter', 'LinkedIn', 'Otra'] as $option): ?><option value="<?= h($option) ?>" <?= ($old['red_social_principal'] ?? 'No especificada') === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></div>
                            <div class="field"><label for="servicio_interes">Servicio de interés *</label><select id="servicio_interes" name="servicio_interes" required><option value="" disabled <?= empty($old['servicio_interes']) ? 'selected' : '' ?>>Selecciona un servicio</option><?php foreach (['Gestión de redes sociales', 'Edición de video', 'Branding e identidad visual', 'Landing page o sitio web', 'Publicidad digital', 'Producción audiovisual', 'Paquete integral'] as $option): ?><option value="<?= h($option) ?>" <?= ($old['servicio_interes'] ?? '') === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></div>
                        </div>
                        <label class="privacy-check"><input type="checkbox" name="privacidad" value="1" required><span>Acepto que mis datos sean utilizados para recibir información sobre los servicios solicitados.</span></label>
                        <button type="submit" class="button primary submit-button">Enviar solicitud <span>→</span></button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container footer-grid">
            <div><a class="brand" href="#inicio"><span class="brand-icon">✦</span><span>Galaxy<span>InterMedia</span></span></a><p>Ideas que orbitan. Marcas que despegan.</p></div>
            <div><strong>Explora</strong><a href="#nosotros">Nosotros</a><a href="#servicios">Servicios</a><a href="#contacto">Contacto</a></div>
            <div><strong>Equipo</strong><a href="admin/login.php">Acceso al dashboard</a><span>© <?= date('Y') ?> GalaxyInterMedia</span></div>
        </div>
    </footer>

    <script>
        const toggle = document.querySelector('.menu-toggle');
        const menu = document.querySelector('#main-menu');
        toggle?.addEventListener('click', () => {
            const open = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!open));
            menu?.classList.toggle('open', !open);
        });
        menu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
            toggle?.setAttribute('aria-expanded', 'false');
            menu.classList.remove('open');
        }));
    </script>
</body>
</html>
