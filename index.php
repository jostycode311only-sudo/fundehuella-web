<?php
declare(strict_types=1);

require_once __DIR__ . '/portal/auth.php';

$flashPqrs = $_SESSION['flash_pqrs'] ?? null;
$oldPqrs   = $_SESSION['old_pqrs'] ?? [];
unset($_SESSION['flash_pqrs'], $_SESSION['old_pqrs']);
?>
<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF8">

    <!-- Cambio de Bootstrap 3 a 5, línea obligatoria para mantener el diseño responsivo"-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FundeHuella - Sitio Oficial </title>

    <!-- CSS CAMBIO BOOTSTRAP 5-->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css?v=6">
  </head>
</html>

<body data-bs-spy="scroll" data-bs-target="#navbarNav">
  <!-- contenido principal -->
  <!-- Barra de navegación Bootstrap 5 -->
  <header class="corporate-header sticky-top">
    <nav class="navbar navbar-expand-lg py-2">
      <div class="container">
        
        <!-- Logo -->
        <a class="navbar-brand py-0" href="#inicio">
          <img src="img/newlogofundehuella.jpg" alt="Fundación Huella Para El Futuro" style="height: 65px; width: auto;">
        </a>

        <!-- Botón móvil -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menuMinimalista" aria-controls="menuMinimalista" aria-expanded="false" aria-label="Abrir menú">
          <i class="bi bi-list fs-1 text-dark"></i>
        </button>

        <!-- Todas las Opciones de Navegación -->
        <div class="collapse navbar-collapse" id="menuMinimalista">
          <ul class="navbar-nav mx-auto gap-1 mt-3 mt-lg-0">
            <li class="nav-item">
              <a class="nav-link nav-minimal-link" href="#inicio">Inicio</a>
            </li>
            
            <!-- Desplegable Nosotros -->
            <li class="nav-item dropdown hover-dropdown">
              <a class="nav-link nav-minimal-link dropdown-toggle" href="#nosotros" id="nosotrosDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                Nosotros
              </a>
              <ul class="dropdown-menu dropdown-menu-corporativo" aria-labelledby="nosotrosDropdown">
                <li>
                  <a class="dropdown-item" href="#nosotros">
                    <span class="dropdown-icon"><i class="bi bi-bullseye"></i></span>
                    <div>
                      <span class="d-block fw-bold">Misión y Visión</span>
                      <small class="text-muted dropdown-desc">Nuestra identidad desde 2007</small>
                    </div>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="#valores">
                    <span class="dropdown-icon"><i class="bi bi-shield-check"></i></span>
                    <div>
                      <span class="d-block fw-bold">Valores Corporativos</span>
                      <small class="text-muted dropdown-desc">Principios de gestión social</small>
                    </div>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="#politicas">
                    <span class="dropdown-icon"><i class="bi bi-file-earmark-ruled"></i></span>
                    <div>
                      <span class="d-block fw-bold">Políticas Empresariales</span>
                      <small class="text-muted dropdown-desc">Inocuidad, ética y PQRS</small>
                    </div>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="#objetivos">
                    <span class="dropdown-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    <div>
                      <span class="d-block fw-bold">Objetivos Institucionales</span>
                      <small class="text-muted dropdown-desc">Metas e impacto regional</small>
                    </div>
                  </a>
                </li>
              </ul>
            </li>

          
            <li class="nav-item">
              <a class="nav-link nav-minimal-link" href="#documentos">Documentos</a>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-minimal-link" href="#contacto">Contacto / PQRS</a>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-minimal-link" href="#comunidad-social">Redes Sociales</a>
            </li>
          </ul>

          <!-- Acceso Directo al Canal de WhatsApp -->
          <div class="d-flex flex-wrap align-items-center gap-2 mt-3 mt-lg-0">
            <div class="dropdown hover-dropdown">
              <a class="btn btn-sm rounded-pill px-3 py-2 fw-bold text-white dropdown-toggle d-inline-flex align-items-center gap-1"
                 href="portal/documentos.php" role="button" data-bs-toggle="dropdown" aria-expanded="false"
                 style="background-color: var(--fh-teal); font-size: 0.78rem;">
                <i class="bi bi-shield-lock-fill"></i>
                <span>Portal SG-SST</span>
              </a>
              <ul class="dropdown-menu dropdown-menu-end dropdown-menu-corporativo">
                <li>
                  <a class="dropdown-item" href="portal/documentos.php">
                    <span class="dropdown-icon"><i class="bi bi-file-earmark-pdf-fill"></i></span>
                    <div>
                      <span class="d-block fw-bold">Documentos SG-SST</span>
                      <small class="text-muted dropdown-desc">Reglamento Interno y portal</small>
                    </div>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="portal/login.php">
                    <span class="dropdown-icon"><i class="bi bi-box-arrow-in-right"></i></span>
                    <div>
                      <span class="d-block fw-bold">Iniciar sesión</span>
                      <small class="text-muted dropdown-desc">Acceso personal autorizado</small>
                    </div>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="portal/registro.php">
                    <span class="dropdown-icon"><i class="bi bi-person-plus-fill"></i></span>
                    <div>
                      <span class="d-block fw-bold">Registro trabajadores</span>
                      <small class="text-muted dropdown-desc">Solicitud de acceso interno</small>
                    </div>
                  </a>
                </li>
              </ul>
            </div>

            <a href="#canal-whatsapp" class="btn btn-whatsapp-minimal d-inline-flex align-items-center gap-2">
              <i class="bi bi-whatsapp fs-6"></i>
              <span>Canal PAE</span>
            </a>
          </div>
        </div>

      </div>
    </nav>
  </header>

  <!-- HERO CARRUSEL CON IMAGEN COMPLETA -->
  <section id="inicio" class="p-0">
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5500">
      <div class="carousel-inner">
        
        <!-- Slide 1 -->
        <div class="carousel-item active">
          <div class="hero-img-wrapper">
            <img src="img/katepae_resultado.webp" alt="Labor social con niñez en Puerto Boyacá" class="hero-full-img">
            <div class="hero-caption-overlay">
              <div class="container">
                <div class="col-lg-8 text-white">
                  <h1 class="h2 fw-bold text-uppercase lh-sm mb-3">
                    Construyendo una sociedad más digna y humana para la niñez y juventud de Puerto Boyacá
                  </h1>
                  <a href="#programas" class="btn fw-bold px-4 py-2 text-uppercase" style="background-color: var(--fh-gold); color: #1e293b;">
                    Conoce Nuestra Labor
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Slide 2 -->
        <div class="carousel-item">
          <div class="hero-img-wrapper">
            <img src="img/Funde_huella_bodega_resultado.webp" alt="Programa de Alimentación Escolar PAE" class="hero-full-img">
            <div class="hero-caption-overlay">
              <div class="container">
                <div class="col-lg-8 text-white">
                  <h2 class="h2 fw-bold text-uppercase lh-sm mb-3">
                    Ejecución transparente del Programa de Alimentación Escolar (PAE) con altos estándares de calidad
                  </h2>
                  <a href="#canal-whatsapp" class="btn btn-success fw-bold px-4 py-2 text-uppercase">
                    <i class="bi bi-whatsapp me-2"></i>Seguir Avances en Vivo
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Slide 3 -->
        <div class="carousel-item">
          <div class="hero-img-wrapper">
            <img src="img/bodegaslide3_resultado.webp" alt="Impacto regional Funde Huella" class="hero-full-img">
            <div class="hero-caption-overlay">
              <div class="container">
                <div class="col-lg-8 text-white">
                  <h2 class="h2 fw-bold text-uppercase lh-sm mb-3">
                    20 años liderando proyectos sociales y comunitarios de alto impacto regional
                  </h2>
                  <a href="#contacto" class="btn btn-outline-light fw-bold px-4 py-2 text-uppercase">
                    Contáctanos / PQRS
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>

      <!-- Controles Laterales -->
      <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Anterior</span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Siguiente</span>
      </button>
    </div>

    <!-- Franja Institucional Inferior -->
    <div class="hero-bottom-strip">
      Compromiso Social y Desarrollo Comunitario
    </div>
  </section>

  <!-- SECCIÓN NOSOTROS, PAE Y LABORES SOCIALES -->
  <section id="nosotros" class="py-5">
    <div class="container my-5">
      
      <!-- Quiénes Somos -->
      <div class="row text-center mb-5">
        <div class="col-lg-8 mx-auto">
          <span class="badge bg-primary rounded-pill px-3 py-2 text-uppercase mb-2 fw-semibold">Nuestra Esencia</span>
          <h2 class="fw-bold display-5 mb-3 text-dark">Quiénes Somos</h2>
          <p class="lead text-secondary">
            Fundación Huella para el Futuro es una entidad privada sin ánimo de lucro, creada en el año 2007. Estamos dedicados a desarrollar programas especiales en pro de los sectores más vulnerables de la población, para promover la construcción de una sociedad más digna y más humana.
          </p>
        </div>
      </div>

      <div class="row justify-content-center mb-5">
        <div class="col-lg-10">
          <img src="img/newlogofundehuella.jpg" alt="Banner Funde Huella" class="img-fluid rounded-4 shadow-sm drop-shadow w-100" style="max-height: 450px; object-fit: cover;">
        </div>
      </div>

      <!-- Tarjetas Misión y Visión con acento lateral azul -->
      <div class="row g-4 mb-5">
        <div class="col-md-6">
          <div class="card h-100 border-0 border-accent-primary shadow-sm bg-light p-4 rounded-4 card-accent">
            <div class="card-body">
              <h3 class="fw-bold text-dark mb-3">
                <i class="bi bi-bullseye text-primary me-2"></i>Nuestra Misión
              </h3>
              <p class="card-text text-secondary fs-5 mb-0">
                En la FUNDACIÓN HUELLA PARA EL FUTURO (FUNDEHUELLA) trabajamos por el bienestar 
integral de las poblaciones más vulnerables de Puerto Boyacá, de su región de influencia y de los 
municipios y regiones del país donde ejecutamos nuestros programas, proyectos y eventos, entre 
ellos Puerto Triunfo, Puerto Berrío, Duitama y Santa Helena del Opón, con especial atención a las 
personas mayores, mediante la gestión comunitaria, la promoción de la participación social y la 
ejecución de programas, proyectos y alianzas que mejoren de manera real y sostenible su calidad 
de vida, entre ellos el Programa de Alimentación Escolar (PAE) dirigido a niños, niñas y 
adolescentes, y el cuidado integral de las personas mayores en casa hogar, hogares de paso, centros 
vida y demás programas de atención y envejecimiento activo, así como la ejecución de eventos 
comunitarios, culturales y recreativos de participación masiva. Lo hacemos con un equipo humano 
comprometido, cercano y respetuoso de la dignidad de quienes atendemos. 
              </p>
            </div>
          </div>
        </div>
        
        <div class="col-md-6">
          <div class="card h-100 border-0 border-accent-primary shadow-sm bg-light p-4 rounded-4 card-accent">
            <div class="card-body">
              <h3 class="fw-bold text-dark mb-3">
                <i class="bi bi-eye-fill text-primary me-2"></i>Nuestra Visión
              </h3>
              <p class="card-text text-secondary fs-5 mb-0">
                Para el año 2030, FUNDEHUELLA se proyecta como una organización de referencia en la gestión social y comunitaria del departamento de Boyacá y de las regiones del país donde opera, 
                reconocida por la calidad y calidez de sus programas de atención a la población vulnerable, en especial a las personas mayores, por la excelencia y seguridad con que opera el Programa de Alimentación Escolar (PAE), por la seguridad y calidad con que ejecuta sus programas para 
                personas mayores y los eventos de participación masiva a su cargo, por la solidez de su gobierno 
                corporativo y su transparencia en el manejo de los recursos que administra, y por su capacidad de 
                articular alianzas públicas, privadas y de cooperación que amplíen su impacto social.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- SECCIÓN PAE Y LABORES SOCIALES (LÍNEAS DE ACENTO LATERAL) -->
      <div class="row text-center mt-5 mb-4">
        <div class="col-lg-8 mx-auto">
          <h3 class="fw-bold text-dark display-6">Nuestros Programas de Impacto Directo</h3>
          <p class="text-secondary">Estrategias operativas de nutrición y transformación comunitaria en Puerto Boyacá.</p>
        </div>
      </div>

      <div class="row g-4">
        <!-- Tarjeta 1: PAE (Borde verde) -->
        <div class="col-lg-7">
          <div class="card h-100 border-0 border-accent-success shadow-sm bg-light p-4 rounded-4 card-accent">
            <div class="card-body d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex align-items-center mb-3">
                  <div class="bg-success text-white rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                    <i class="bi bi-apple fs-4"></i>
                  </div>
                  <div>
                    <h4 class="fw-bold text-dark mb-0">Programa de Alimentación Escolar (PAE)</h4>
                    <small class="text-success fw-bold text-uppercase">Alcaldía Municipal de Puerto Boyacá & Funde Huella</small>
                  </div>
                </div>
                <p class="card-text text-secondary fs-5">
                  Garantizamos raciones alimentarias con estrictos estándares de inocuidad y valor nutricional para los estudiantes de las instituciones educativas del municipio, asegurando permanencia escolar y desarrollo integral.
                </p>
              </div>
              
              <div class="row g-2 mt-3 pt-3 border-top text-center">
                <div class="col-4">
                  <span class="fw-bold text-dark d-block fs-6"><i class="bi bi-shield-check text-success me-1"></i>Inocuidad</span>
                  <small class="text-muted">Control estricto</small>
                </div>
                <div class="col-4">
                  <span class="fw-bold text-dark d-block fs-6"><i class="bi bi-pie-chart text-success me-1"></i>Balance</span>
                  <small class="text-muted">Menú nutricional</small>
                </div>
                <div class="col-4">
                  <span class="fw-bold text-dark d-block fs-6"><i class="bi bi-truck text-success me-1"></i>Cobertura</span>
                  <small class="text-muted">Urbano y rural</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tarjeta 2: Labores Sociales (Borde amarillo/dorado) -->
        <div class="col-lg-5">
          <div class="card h-100 border-0 border-accent-warning shadow-sm bg-light p-4 rounded-4 card-accent">
            <div class="card-body d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex align-items-center mb-3">
                  <div class="bg-warning text-dark rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                    <i class="bi bi-people-fill fs-4"></i>
                  </div>
                  <div>
                    <h4 class="fw-bold text-dark mb-0">Gestión y Acompañamiento Social</h4>
                    <small class="text-warning text-dark fw-bold text-uppercase">Trabajo de campo comunitario</small>
                  </div>
                </div>
                <p class="card-text text-secondary fs-5">
                  Desarrollamos intervenciones comunitarias focalizadas, jornadas recreativas, entrega de apoyos institucionales y fortalecimiento del tejido social en los barrios y corregimientos del municipio.
                </p>
              </div>

              <div class="bg-white p-3 rounded-3 shadow-sm mt-3">
                <div class="d-flex align-items-center justify-content-between">
                  <span class="fw-bold text-dark"><i class="bi bi-heart-fill text-danger me-2"></i>Impacto Comunitario</span>
                  <span class="badge bg-warning text-dark">Activo 2026</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- NUEVO MÓDULO: CANAL OFICIAL DE WHATSAPP -->
      <div class="row mt-5">
        <div class="col-12">
          <div class="p-4 p-md-5 text-white shadow-lg position-relative overflow-hidden rounded-4" 
               style="background: linear-gradient(135deg, #111b21 0%, #075e54 50%, #00a884 100%);">
            <div class="row align-items-center position-relative z-1">
              <div class="col-lg-8 mb-4 mb-lg-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                  <span class="bg-white text-success rounded-circle p-2 d-inline-flex align-items-center justify-content-center" style="width: 55px; height: 55px;">
                    <i class="bi bi-whatsapp fs-2"></i>
                  </span>
                  <div>
                    <span class="badge bg-success rounded-pill px-3 py-1 text-uppercase fw-semibold mb-1">¡Nuevo Canal Oficial!</span>
                    <h3 class="fw-bold mb-0 text-white">Canal de Avances de Funde Huella en WhatsApp</h3>
                  </div>
                </div>
                <p class="mb-0 text-white-50 fs-5">
                  Mantente informado sobre las entregas del PAE, comités técnicos, actividades en escuelas y labores sociales en tiempo real.
                </p>
              </div>
              <div class="col-lg-4 text-lg-end">
                <!-- Sustituir la URL con el enlace directo del Canal de Funde Huella -->
                <a href="https://whatsapp.com/channel/0029VbDyiyN9xVJjwtjQvu42" target="_blank" class="btn btn-light btn-lg rounded-pill px-4 py-3 fw-bold shadow-sm text-dark d-inline-flex align-items-center gap-2">
                  <i class="bi bi-whatsapp text-success fs-4"></i> Unirme al Canal
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
      
    </div>
  </section>

  <!-- ===================================================
       SECCIÓN VALORES CORPORATIVOS (ESTILO TARJETAS)
       =================================================== -->
  <section id="valores" class="valores-section py-5">
    <div class="container my-4">
      
      <div class="row text-center mb-5">
        <div class="col-lg-8 mx-auto">
          <span class="badge rounded-pill px-3 py-2 text-uppercase mb-2 fw-bold" style="background-color: rgba(234, 179, 8, 0.2); color: var(--fh-gold);">
            Principios Institucionales
          </span>
          <h2 class="fw-bold display-5 mb-2" style="color: var(--fh-gold);">Nuestros Valores Corporativos</h2>
          <p class="text-white-50 fs-5">Los pilares éticos y operativos que guían cada intervención social y nutricional en el territorio.</p>
        </div>
      </div>

      <div class="row g-4">
        <!-- Valor 1 -->
        <div class="col-md-4">
          <div class="valor-card">
            <img src="img/economa_resultado.webp" alt="Confiabilidad y Transparencia" class="valor-card-img" loading="lazy" decoding="async">
            <h3 class="valor-card-title">Confiabilidad y Transparencia</h3>
            <p class="text-secondary text-center mb-0">
              Administramos con rigor técnico y ético los recursos públicos y privados, brindando total seguridad y rendición de cuentas a las entidades aliadas y a la comunidad.
            </p>
          </div>
        </div>

        <!-- Valor 2 -->
        <div class="col-md-4">
          <div class="valor-card">
            <img src="img/revisiónpae_resultado.webp" alt="Calidad e Inocuidad" class="valor-card-img" loading="lazy" decoding="async">
            <h3 class="valor-card-title">Calidad e Inocuidad</h3>
            <p class="text-secondary text-center mb-0">
              Garantizamos procesos certificados en manipulación y entrega alimentaria dentro del PAE, asegurando bienestar nutricional y alta satisfacción en cada institución educativa.
            </p>
          </div>
        </div>

        <!-- Valor 3 -->
        <div class="col-md-4">
          <div class="valor-card">
            <img src="img/raulfundehuella_resultado.webp" alt="Vocación y Profesionalismo" class="valor-card-img" loading="lazy" decoding="async">
            <h3 class="valor-card-title">Vocación y Profesionalismo</h3>
            <p class="text-secondary text-center mb-0">
              Contamos con talento humano comprometido, capacitado y sensible frente a las necesidades de niños, jóvenes, adultos mayores y familias vulnerables.
            </p>
          </div>
        </div>

        <!-- Valor 4 -->
        <div class="col-md-4">
          <div class="valor-card">
            <img src="img/barriozapato.webp" alt="Compromiso Social y Comunitario" class="valor-card-img" loading="lazy" decoding="async">
            <h3 class="valor-card-title">Compromiso Social y Comunitario</h3>
            <p class="text-secondary text-center mb-0">
              Fomentamos la participación activa de la comunidad en programas sociales, promoviendo la cohesión, el liderazgo y el desarrollo integral de los territorios.
            </p>
          </div>
      </div>

      <!-- Valor 5 -->
      <div class="col-md-4">
          <div class="valor-card">
            <img src="img/salidasantamarta_resultado.webp" alt="Innovación y Mejora Continua" class="valor-card-img" loading="lazy" decoding="async">
            <h3 class="valor-card-title">Innovación y Mejora Continua</h3>
            <p class="text-secondary text-center mb-0">
              Implementamos soluciones creativas y eficientes en la gestión de programas, optimizando recursos y maximizando el impacto positivo en la comunidad.
            </p>
          </div>
        </div>

        <!-- Valor 6 -->
        <div class="col-md-4">
          <div class="valor-card">
            <img src="img/comite.webp" alt="Responsabilidad y Ética Profesional" class="valor-card-img" loading="lazy" decoding="async">
            <h3 class="valor-card-title">Responsabilidad y Ética Profesional</h3>
            <p class="text-secondary text-center mb-0">
              Actuamos con integridad, respeto y compromiso, asegurando que cada acción esté alineada con los principios éticos de nuestra fundación y las expectativas de la comunidad.
            </p>
          </div>
        </div>

    </div>
  </section>

  <!-- ===================================================
       SECCIÓN OBJETIVOS INSTITUCIONALES (ASIMÉTRICA)
       =================================================== -->
  <!-- ===================================================
       SECCIÓN POLÍTICAS EMPRESARIALES (ACORDEÓN)
       =================================================== -->
  <section id="politicas" class="politicas-section py-5">
    <div class="container my-4">
      
      <div class="row justify-content-center mb-5">
        <div class="col-lg-9 d-flex flex-column flex-md-row align-items-center justify-content-center gap-3 text-center text-md-start">
          <div class="rounded-4 p-3 d-inline-flex align-items-center justify-content-center shadow-sm" style="background-color: var(--fh-teal); color: #ffffff;">
            <i class="bi bi-shield-lock-fill fs-1"></i>
          </div>
          <div>
            <h2 class="fw-bold display-6 text-dark mb-1">Conoce nuestras políticas institucionales</h2>
            <p class="text-secondary mb-0 fs-5">Lineamientos de transparencia, inocuidad alimentaria y atención ciudadana.</p>
          </div>
        </div>
      </div>

      <div class="row justify-content-center">
        <div class="col-lg-10">
          <div class="accordion politicas-accordion shadow-sm rounded-4" id="accordionPoliticas">
            
            <!-- Política 1 -->
            <div class="accordion-item">
              <h3 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#polInocuidad">
                  Política de Inocuidad y Calidad Alimentaria (PAE)
                </button>
              </h3>
              <div id="polInocuidad" class="accordion-collapse collapse" data-bs-parent="#accordionPoliticas">
                <div class="accordion-body">
                  Fundación Huella Para El Futuro garantiza el cumplimiento estricto de las Buenas Prácticas de Manufactura (BPM), cadenas de frío, trazabilidad de materias primas y protocolos sanitarios vigentes en la preparación y entrega de raciones del Programa de Alimentación Escolar.
                </div>
              </div>
            </div>

            <!-- Política 2 -->
            <div class="accordion-item">
              <h3 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#polPqrs">
                  Política de Atención Ciudadana y Gestión de PQRS
                </button>
              </h3>
              <div id="polPqrs" class="accordion-collapse collapse" data-bs-parent="#accordionPoliticas">
                <div class="accordion-body">
                  Toda Petición, Queja, Reclamo o Sugerencia presentada por padres de familia, rectores, veedurías o ciudadanos es radicada, verificada en campo y respondida dentro de los términos legales establecidos, garantizando transparencia y mejora continua.
                </div>
              </div>
            </div>

            <!-- Política 3 -->
            <div class="accordion-item">
              <h3 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#polSarlaft">
                  Política de Transparencia, Ética y Prevención SARLAFT
                </button>
              </h3>
              <div id="polSarlaft" class="accordion-collapse collapse" data-bs-parent="#accordionPoliticas">
                <div class="accordion-body">
                  Como Entidad Sin Ánimo de Lucro (ESAL), rechazamos cualquier acto de corrupción, soborno o conflicto de intereses, asegurando que la totalidad de los recursos públicos y privados se destinen exclusivamente al objeto social de nuestros programas.
                </div>
              </div>
            </div>

            <!-- Política 4 -->
            <div class="accordion-item">
              <h3 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#polSocial">
                  Política de Responsabilidad Social y Derechos Humanos
                </button>
              </h3>
              <div id="polSocial" class="accordion-collapse collapse" data-bs-parent="#accordionPoliticas">
                <div class="accordion-body">
                  Promovemos la inclusión, el respeto por la dignidad humana y la protección integral de niños, niñas, adolescentes, jóvenes y población vulnerable en cada una de nuestras intervenciones comunitarias.
                </div>
              </div>
            </div>

            <!-- Política 5 -->
            <div class="accordion-item">
              <h3 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#polSst">
                  Política de Seguridad y Salud en el Trabajo (SG-SST)
                </button>
              </h3>
              <div id="polSst" class="accordion-collapse collapse" data-bs-parent="#accordionPoliticas">
                <div class="accordion-body">
                  Protegemos la integridad física y mental de nuestras manipuladoras de alimentos, coordinadores logísticos y equipo administrativo mediante capacitación continua, dotación adecuada y prevención de riesgos laborales.
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

    </div>
  </section>
  <section id="objetivos" class="objetivos-section py-5">
    <div class="container my-4">
      
      <div class="row text-center mb-5">
        <div class="col-lg-8 mx-auto">
          <h2 class="fw-bold display-5" style="color: var(--fh-teal);">Objetivos Institucionales</h2>
          <p class="text-secondary fs-5">Nuestra hoja de ruta estratégica para el fortalecimiento comunitario en Puerto Boyacá.</p>
        </div>
      </div>

      <div class="row align-items-center g-5">
        
        <!-- Columna Izquierda: Lista con Íconos Circulares -->
        <div class="col-lg-6">
          
          <div class="objetivo-item">
            <div class="objetivo-icon objetivo-icon-gold">
              <i class="bi bi-heart-pulse-fill"></i>
            </div>
            <div>
              <h5 class="fw-bold text-dark mb-1">Bienestar y Seguridad Alimentaria</h5>
              <p class="text-secondary mb-0">
                Garantizar el acceso oportuno a complementos nutricionales balanceados que contribuyan a la permanencia escolar y el desarrollo integral de la niñez y juventud.
              </p>
            </div>
          </div>

          <div class="objetivo-item">
            <div class="objetivo-icon objetivo-icon-teal">
              <i class="bi bi-people-fill"></i>
            </div>
            <div>
              <h5 class="fw-bold text-dark mb-1">Liderazgo y Aliado Estratégico</h5>
              <p class="text-secondary mb-0">
                Consolidarnos como una entidad sin ánimo de lucro referente en la ejecución transparente de proyectos sociales de alto impacto en Boyacá y el Magdalena Medio.
              </p>
            </div>
          </div>

          <div class="objetivo-item">
            <div class="objetivo-icon objetivo-icon-gold">
              <i class="bi bi-diagram-3-fill"></i>
            </div>
            <div>
              <h5 class="fw-bold text-dark mb-1">Alianzas Público-Privadas Sostenibles</h5>
              <p class="text-secondary mb-0">
                Articular esfuerzos institucionales con entidades gubernamentales, sector empresarial y organizaciones comunitarias para ampliar la cobertura de nuestros programas.
              </p>
            </div>
          </div>

          <div class="objetivo-item">
            <div class="objetivo-icon objetivo-icon-teal">
              <i class="bi bi-award-fill"></i>
            </div>
            <div>
              <h5 class="fw-bold text-dark mb-1">Mejora Continua y Excelencia Operativa</h5>
              <p class="text-secondary mb-0">
                Optimizar permanentemente nuestros estándares de calidad, logística y atención ciudadana (PQRS) en cada intervención social realizada.
              </p>
            </div>
          </div>

        </div>

        <!-- Columna Derecha: Fotografía con Barra Degradada Lateral -->
        <div class="col-lg-6">
          <div class="objetivos-media-wrapper">
            <div class="objetivos-deco-bar"></div>
            <img src="img/salidasantamarta_resultado.webp" alt="Equipo de trabajo Funde Huella" class="objetivos-photo">
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ===================================================
       SECCIÓN DOCUMENTOS PÚBLICOS Y PORTAL RESTRINGIDO
       =================================================== -->
  <section id="documentos" class="container my-5 py-4">
    <div class="text-center mb-5">
      <span class="badge rounded-pill px-3 py-2 text-uppercase mb-2 fw-bold"
            style="background-color: rgba(23, 133, 130, 0.12); color: var(--fh-teal);">
        Transparencia y Gestión
      </span>
      <h2 class="fw-bold display-6 text-dark mb-2">Documentos Oficiales</h2>
      <p class="text-secondary fs-6 mb-0">
        Consulta pública de documentos autorizados y acceso seguro al repositorio interno de Funde Huella.
      </p>
    </div>

    <!-- SOLO LOS 2 DOCUMENTOS PÚBLICOS -->
    <div class="row g-4 justify-content-center mb-4">
      <!-- ESAL público -->
      <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100 p-4 border-accent-primary">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">ESAL &middot; 01</span>
            <span class="badge bg-success rounded-pill px-2 py-1">
              <i class="bi bi-globe2 me-1"></i>Público
            </span>
          </div>
          <h3 class="h5 fw-bold text-dark mb-2">01 Informe de Gestión</h3>
          <p class="text-secondary small flex-grow-1 mb-4">
            Archivo oficial en formato PDF disponible para visualización pública en línea.
          </p>
          <a href="portal/visor.php?codigo=ESAL-01" class="btn btn-outline-primary rounded-pill fw-semibold w-100">
            <i class="bi bi-eye-fill me-2"></i>Visualizar documento
          </a>
        </div>
      </div>

      <!-- SG-SST público -->
      <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100 p-4 border-accent-success">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2">SG-SST &middot; SST-F-49</span>
            <span class="badge bg-success rounded-pill px-2 py-1">
              <i class="bi bi-globe2 me-1"></i>Público
            </span>
          </div>
          <h3 class="h5 fw-bold text-dark mb-2">Reglamento Interno de Trabajo</h3>
          <p class="text-secondary small flex-grow-1 mb-4">
            Normativa laboral oficial disponible para consulta pública sin necesidad de iniciar sesión.
          </p>
          <a href="portal/visor.php?codigo=SST-F-49" class="btn btn-outline-success rounded-pill fw-semibold w-100">
            <i class="bi bi-eye-fill me-2"></i>Visualizar documento
          </a>
        </div>
      </div>
    </div>

    <!-- ACCESO RESTRINGIDO POR ROLES -->
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="bg-white rounded-4 shadow-sm p-4 border">
          <div class="row g-4 align-items-center">
            <div class="col-md-7">
              <h3 class="h5 fw-bold text-dark mb-2">
                <i class="bi bi-shield-lock-fill me-2" style="color: var(--fh-teal);"></i>Documentación interna y administrativa
              </h3>
              <ul class="list-unstyled small text-secondary mb-0">
                <li class="mb-1">
                  <i class="bi bi-check-circle-fill text-success me-2"></i>
                  <strong>Trabajadores aprobados:</strong> acceden a los 12 documentos internos del SG-SST.
                </li>
                <li>
                  <i class="bi bi-lock-fill text-danger me-2"></i>
                  <strong>Administrador y Talento Humano:</strong> acceden además a los 9 documentos legales y financieros ESAL (02 al 10).
                </li>
              </ul>
            </div>
            <div class="col-md-5 d-flex flex-wrap justify-content-md-end gap-2">
              <a href="portal/login.php" class="btn text-white rounded-pill px-4 fw-semibold" style="background-color: var(--fh-teal);">
                <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar sesión
              </a>
              <a href="portal/registro.php" class="btn btn-outline-dark rounded-pill px-3 fw-semibold">
                <i class="bi bi-person-plus-fill me-1"></i>Registro trabajadores
              </a>
              <a href="portal/documentos.php" class="btn btn-sm btn-link text-decoration-none fw-semibold px-0 w-100 text-md-end" style="color: var(--fh-teal);">
                Ir al Centro Documental &rarr;
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================================================
       SECCIÓN CONTACTO Y ATENCIÓN PQRS
       =================================================== -->
  <section id="contacto" class="contacto-pqrs-section py-5">
    <div class="container my-4">
      <div class="row g-5 align-items-start">
        
        <!-- Columna Izquierda: Información Institucional y Redes -->
        <div class="col-lg-5">
          <span class="badge rounded-pill px-3 py-2 text-uppercase mb-3 fw-bold" style="background-color: rgba(234, 179, 8, 0.2); color: var(--fh-gold);">
            Canales de Atención
          </span>
          
          <div class="mb-4">
            <h3 class="h5 fw-bold text-uppercase mb-2" style="color: var(--fh-gold);">Teléfonos</h3>
            <p class="text-white-50 mb-1">Atención Institucional: <strong class="text-white">Diana Katalina Marulanda</strong></p>
            <p class="fs-5 fw-semibold mb-0">
              <a href="tel:+573208835919" class="text-white text-decoration-none">
                <i class="bi bi-telephone-fill me-2" style="color: var(--fh-gold);"></i>320 883 5919
              </a>
            </p>
          </div>

          <div class="mb-4">
            <h3 class="h5 fw-bold text-uppercase mb-2" style="color: var(--fh-gold);">Ubicación</h3>
            <p class="text-white mb-1">Cra 2 # 7 - 42 Segundo Piso</p>
            <p class="text-white-50 mb-2">Puerto Boyacá, Boyacá</p>
            <a href="https://www.google.com/maps/search/?api=1&query=Cra+2+%23+7+-+42+Puerto+Boyaca" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light rounded-pill px-3">
              <i class="bi bi-geo-alt-fill me-1"></i> Ver en Google Maps
            </a>
          </div>

          <div class="mb-4">
            <h3 class="h5 fw-bold text-uppercase mb-2" style="color: var(--fh-gold);">Correo Electrónico</h3>
            <p class="mb-0">
              <a href="mailto:info.fundehuellaboyaca@gmail.com" class="text-white text-decoration-none">
                <i class="bi bi-envelope-fill me-2" style="color: var(--fh-gold);"></i>info.fundehuellaboyaca@gmail.com
              </a>
            </p>
          </div>

          <div class="pt-2">
            <h3 class="h6 fw-bold text-uppercase mb-3 text-white">Síguenos en nuestras redes sociales</h3>
            <div class="d-flex gap-3">
              <a href="https://www.facebook.com/Fundehuellapt" target="_blank" rel="noopener noreferrer" class="social-circle-white" aria-label="Facebook">
                <i class="bi bi-facebook"></i>
              </a>
              <a href="https://www.instagram.com/funde_huella/" target="_blank" rel="noopener noreferrer" class="social-circle-white" aria-label="Instagram">
                <i class="bi bi-instagram"></i>
              </a>
              <a href="https://www.tiktok.com/@funde_huellapb?_r=1&_t=ZS-98uLbSGZtP3" target="_blank" rel="noopener noreferrer" class="social-circle-white" aria-label="TikTok">
                <i class="bi bi-tiktok"></i>
              </a>
              <a href="https://wa.me/573208835919" target="_blank" rel="noopener noreferrer" class="social-circle-white" aria-label="WhatsApp">
                <i class="bi bi-whatsapp"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- Columna Derecha: Formulario de Contacto y PQRS -->
        <div class="col-lg-7">
          <h2 class="h4 fw-bold text-uppercase mb-2">Llena tus datos para ponernos en contacto contigo</h2>
          <p class="text-uppercase fw-semibold mb-4" style="color: var(--fh-gold);">Aquí también puedes realizar tus PQRS</p>

          <!-- Alertas de respuesta PHP -->
          <!-- Alerta de confirmación / error con número de radicado -->
          <?php if ($flashPqrs !== null): ?>
            <div class="alert alert-<?= e($flashPqrs['tipo']) ?> alert-dismissible fade show rounded-3" role="alert">
              <i class="bi <?= $flashPqrs['tipo'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
              <?= e($flashPqrs['texto']) ?>
              <?php if (!empty($flashPqrs['radicado'])): ?>
                <div class="mt-2 p-2 bg-white bg-opacity-75 rounded-2 text-dark d-inline-block px-3">
                  Radicado: <strong class="user-select-all"><?= e($flashPqrs['radicado']) ?></strong>
                </div>
              <?php endif; ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
          <?php endif; ?>

          <form action="procesar_pqrs.php" method="POST">
            <?= csrf_field() ?>
            <!-- Campo oculto anti-spam -->
            <input type="text" name="website_check" style="display:none;" tabindex="-1" autocomplete="off">

            <div class="row g-3">
              <div class="col-md-6">
                <input type="text" name="nombre" class="form-control pqrs-input"
                       value="<?= e($oldPqrs['nombre'] ?? '') ?>" maxlength="120"
                       placeholder="Nombre completo *" required>
              </div>
              <div class="col-md-6">
                <input type="tel" name="telefono" class="form-control pqrs-input"
                       value="<?= e($oldPqrs['telefono'] ?? '') ?>" maxlength="25"
                       placeholder="Teléfono / Celular *" required>
              </div>
              <div class="col-md-6">
                <input type="text" name="entidad" class="form-control pqrs-input"
                       value="<?= e($oldPqrs['entidad'] ?? '') ?>" maxlength="120"
                       placeholder="Institución Educativa / Empresa (Opcional)">
              </div>
              <div class="col-md-6">
                <?php $tipoSel = (string) ($oldPqrs['tipo_pqrs'] ?? 'Petición'); ?>
                <select name="tipo_pqrs" class="form-select pqrs-input" required>
                  <option value="Petición" <?= $tipoSel === 'Petición' ? 'selected' : '' ?>>Tipo: Petición / Información</option>
                  <option value="Queja" <?= $tipoSel === 'Queja' ? 'selected' : '' ?>>Tipo: Queja</option>
                  <option value="Reclamo" <?= $tipoSel === 'Reclamo' ? 'selected' : '' ?>>Tipo: Reclamo</option>
                  <option value="Sugerencia" <?= $tipoSel === 'Sugerencia' ? 'selected' : '' ?>>Tipo: Sugerencia</option>
                  <option value="Felicitación" <?= $tipoSel === 'Felicitación' ? 'selected' : '' ?>>Tipo: Felicitación</option>
                </select>
              </div>
              <div class="col-12">
                <input type="email" name="email" class="form-control pqrs-input"
                       value="<?= e($oldPqrs['email'] ?? '') ?>" maxlength="150"
                       placeholder="Correo electrónico *" required>
              </div>
              <div class="col-12">
                <textarea name="mensaje" rows="4" maxlength="3000" class="form-control pqrs-input"
                          placeholder="Escribe tu mensaje o detalle de tu PQRS *" required><?= e($oldPqrs['mensaje'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <div class="form-check p-3 rounded-3" style="background-color: rgba(255, 255, 255, 0.1);">
                  <input class="form-check-input ms-0 me-2" type="checkbox" value="1" id="aceptaDatosPqrs" name="acepta_datos"
                         <?= !empty($oldPqrs['acepta_datos']) ? 'checked' : '' ?> required>
                  <label class="form-check-label small text-white-50" for="aceptaDatosPqrs">
                    Autorizo a <strong class="text-white">Fundación Huella Para El Futuro</strong> el tratamiento de mis datos personales para gestionar esta solicitud conforme a la
                    <a href="#" data-bs-toggle="modal" data-bs-target="#modalDatosPqrs" class="fw-semibold text-decoration-underline" style="color: var(--fh-gold);">
                      Ley 1581 de 2012
                    </a>.
                  </label>
                </div>
              </div>
              <div class="col-12 d-flex flex-wrap justify-content-center justify-content-md-start gap-3 mt-4">
                <button type="submit" class="btn btn-pqrs-gold">
                  <i class="bi bi-send-fill me-2"></i>Enviar
                </button>
                <a href="consultar_pqrs.php" class="btn btn-outline-light fw-bold text-uppercase px-4 py-2 d-inline-flex align-items-center" style="border-radius: 8px;">
                  <i class="bi bi-search me-2"></i>Consultar radicado
                </a>
                <a href="#politicas" class="btn btn-link text-white-50 text-decoration-none fw-semibold px-2 d-inline-flex align-items-center">
                  Ver Política PQRS
                </a>
              </div>
            </div>
          </form>
        </div>

      </div>
    </div>
  </section>

  <!-- SECCIÓN REDES SOCIALES - FUNDE HUELLA -->
  <section id="comunidad-social" class="py-5 bg-white">
      <div class="container my-5">
          <!-- Encabezado -->
          <div class="row text-center mb-5">
              <div class="col-lg-8 mx-auto">
                  <span class="badge bg-primary rounded-pill px-3 py-2 text-uppercase mb-2 fw-semibold">
                    <i class="bi bi-heart-fill me-1"></i> Nuestra Comunidad Funde Huella
                  </span>
                  <h2 class="fw-bold text-dark display-5 mb-3">Sigue nuestras huellas en redes</h2>
                  <p class="lead text-secondary">Descubre el impacto diario, eventos en vivo y la transformación de nuestros jóvenes en tiempo real.</p>
              </div>
          </div>
          <!-- Grid de Contenido Dinámico (Iframes) -->
          <div class="row g-4 mb-5">
            <!-- Tarjeta Dinámica 1: Instagram Post -->
            <div class="col-md-4">
              <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden social-card bg-light">
                <div class="card-body p-0 m-0 d-flex justify-content-center">
                  <!-- CÓDIGO DE INSTAGRAM LIMPIO -->
                  <blockquote class="instagram-media m-0" data-instgrm-captioned data-instgrm-permalink="https://www.instagram.com/p/De14CF-FPgF/" data-instgrm-version="14" style="background:#FFF; border:0; border-radius:0; box-shadow:none; max-width:100%; width:100%; padding:0;">
                  </blockquote>
                </div>
              </div>
            </div>
            
            <!-- Tarjeta Dinámica 2: Facebook Post -->
            <div class="col-md-4">
              <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden social-card bg-light">
                <div class="card-body p-0 m-0 d-flex justify-content-center w-100">
                  <!-- CÓDIGO DE FACEBOOK CON WIDTH 100% -->
                  <iframe loading="lazy" src="https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2FFundehuellapt%2Fposts%2Fpfbid0beLmHR5cbSBrZAdAA5PKxqj7qFxDz9XkgKqw7iXzctfBBTyLfhwU9HcyFmYnHHKxl&show_text=true&width=auto" width="100%" height="auto" style="border:none;overflow:hidden; min-height: 500px;" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>
                </div>
              </div>
            </div>
            
            <!-- Tarjeta Dinámica 3: Instagram Reel -->
            <div class="col-md-4">
              <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden social-card bg-light">
                <div class="card-body p-0 m-0 d-flex justify-content-center">
                  <!-- CÓDIGO DEL REEL LIMPIO -->
                  <blockquote class="instagram-media m-0" data-instgrm-captioned data-instgrm-permalink="https://www.instagram.com/reel/Dez7-ygSDpm/" data-instgrm-version="14" style="background:#FFF; border:0; border-radius:0; box-shadow:none; max-width:100%; width:100%; padding:0;">
                  </blockquote>
                </div>
              </div>
            </div>
          </div>
          
          <!-- SCRIPT OBLIGATORIO DE INSTAGRAM (Solo se pone UNA vez, puede ir justo antes de cerrar el </body>) -->
          <script async src="//www.instagram.com/embed.js"></script>
                        
          <!-- Banner Abrebocas: TikTok -->
          <div class="row">
              <div class="col-12">
                  <div class="p-4 p-md-5 rounded-4 text-white position-relative overflow-hidden shadow-sm" 
                       style="background: linear-gradient(135deg, #000000 0%, #25F4EE 50%, #FE2C55 100%);">
                      <div class="row align-items-center position-relative z-1">
                          <div class="col-lg-8 mb-3 mb-lg-0">
                              <div class="d-flex align-items-center gap-3 mb-2">
                                  <i class="bi bi-tiktok display-5"></i>
                                  <h3 class="fw-bold mb-0">¡También estamos rompiéndola en TikTok!</h3>
                              </div>
                              <p class="mb-0 text-white-50 fs-5">
                                  Mira el detrás de cámaras, trends y todo el contenido dinámico de la fundación.
                              </p>
                          </div>
                          <div class="col-lg-4 text-lg-end">
                              <a href="https://www.tiktok.com/@funde_huellapb?_r=1&_t=ZS-98uLbSGZtP3" target="_blank" class="btn btn-light btn-lg rounded-pill px-4 fw-bold shadow">
                                  <i class="bi bi-tiktok text-dark me-2"></i> Seguir en TikTok
                              </a>
                          </div>
                      </div>
                  </div>
              </div>
          </div>
      </div>
  </section>

  <!-- Footer y las redes sociales (Facebook, Instagram y Tik Tok)-->
  <footer class="bg-dark text-white text-center py-4">
    <div class="container text-center text-md-start">
      <div class="row text-center text-md-start">
        <!-- Parte 1 -->
          <div class="col-md4 col-lg-4 col-xl-4 mx-auto mt-3">
            <h5 class="text-uppercase mb-4 fw-bold text-primary">FundeHuella</h5>
            <p class="text-secondary">Estamos dedicados a desarrollar programas especiales en pro de los sectores más vulnerables de la población, para promover la construcción de una sociedad más digna y más humana.</p>
          </div>
        
        <!-- Parte 2 Enlaces rapidos-->
        <div class="col-md-3 col-lg-2 col-xl-2 mx-auto mt-3">
          <h5 class="text-uppercase mb-4 fw-bold text-primary">Enlaces</h5>
          <p><a href="#inicio" class="text-white text-decoration-none">Inicio</a></p>
          <p><a href="#nosotros" class="text-white text-decoration-none">Nosotros</a></p>
          <p><a href="#documentos" class="text-white text-decoration-none">Documentos</a></p>
          <p><a href="#contacto" class="text-white text-decoration-none">Contacto</a></p>
          <p><a href="#comunidad-social" class="text-white text-decoration-none">Redes Sociales</a></p>
        </div>
      </div>
    </div>
      <p class="mb-0">&copy; 2026 Fundación Huella Para El Futuro. Todos los derechos reservados.</p>
  </footer>
  
  <!-- BOTÓN FLOTANTE DE WHATSAPP -->
    <!-- El enlace incluye el código de Colombia (57) y un mensaje predeterminado -->
    <a href="https://wa.me/573208835919?text=Hola%20Fundehuella,%20me%20gustaría%20obtener%20más%20información." 
       class="whatsapp-btn shadow-lg" target="_blank" rel="noopener noreferrer">
        <i class="bi bi-whatsapp"></i>
    </a>

  <!-- JAVA SCRIPT DE BOOTSTRAP 5 (Va con Popper.js para los menús desplegables) JS nativo -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- ZONA DE SCRIPTS PERSONALIZADOS -->
  <!-- <script src="js/main.js"></script> -->
   <!-- Modal Autorización de Datos PQRS -->
  <div class="modal fade" id="modalDatosPqrs" tabindex="-1" aria-labelledby="modalDatosPqrsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 text-dark">
        <div class="modal-header">
          <h2 class="modal-title h6 fw-bold" id="modalDatosPqrsLabel">Tratamiento de Datos — PQRS (Ley 1581 de 2012)</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body small text-secondary">
          <p>Los datos suministrados en este formulario (nombre, teléfono, entidad opcional, correo y descripción de la solicitud) serán tratados por <strong>Fundación Huella Para El Futuro</strong> exclusivamente para radicar, verificar y responder tu Petición, Queja, Reclamo, Sugerencia o Felicitación.</p>
          <p class="mb-0">Puedes solicitar actualización o supresión de tus datos escribiendo a <strong>info.fundehuellaboyaca@gmail.com</strong>.</p>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-sm btn-dark rounded-pill px-4" data-bs-dismiss="modal">Entendido</button>
        </div>
      </div>
    </div>
  </div>
</body>
</html>     