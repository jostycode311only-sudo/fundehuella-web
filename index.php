<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF8">

    <!-- Cambio de Bootstrap 3 a 5, línea obligatoria para mantener el diseño responsivo"-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FundeHuella - Sitio Oficial </title>

    <!-- CSS CAMBIO BOOTSTRAP 5-->
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  </head>
</html>

<body data-bs-spy="scroll" data-bs-target="#navbarNav">
  <!-- contenido principal -->
  <!-- Barra de navegación Bootstrap 5 -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
    <div class="container-fluid">

    <!-- LOGO Y NOMBRE -->
    <a class="navbar-brand fw-bold" href="#">Fundación Huella Para El Futuro</a>
    
    <!-- BOTÓN MENÚ PARA MOVILES (CAMBIO A DATA-BS-) -->
     <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
     </button>

    <!-- MENÚ DE NAVEGACIÓN -->
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <a class="nav-link" href="#inicio">Inicio</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#nosotros">Nosotros</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#documentos">Documentos</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#contacto">Contacto</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#comunidad-social">Redes Sociales</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Sección de Bienvenida :) -->
  <!-- El id="inicio" sirve para que el menú principal salte aquí -->

  <header id="inicio" class="hero-section text-white d-flex align-items-center text-center">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-10">
          <!-- LOGO -->
          <img src="img/iconfunde.png" alt="Logo Fundehuella" class="img-fluid mb-4 drop-shadow" style="max-height:300px;">
          
          <h1 class="display-3 fw-bold mb-4">Bienvenidos a FundeHuella</h1>
          <p class="lead mb-5 fs-4">Construyendo una sociedad más digna y humana para los niños, niñas, adolecentes y jóvenes.</p>

          <!-- Botones de acción -->
          <a href="#nosotros" class="btn btn-primary btn-jg px-5 py-3 rounded-pill shadow me-3 fw-bold">Conoce Nuestra Labor</a>
          <a href="#contacto" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill shadow fw-bold">Contáctanos</a>
        </div>
      </div>
    </div>
  </header>

  <!-- SECCIÓN NOSOTROS, PAE Y LABORES SOCIALES -->
  <section id="nosotros" class="py-5">
    <div class="container my-5">
      
      <!-- Qué hacemos y Por qué lo hacemos -->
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
          <img src="img/bg-banner.jpg" alt="Banner Funde Huella" class="img-fluid rounded-4 shadow-sm drop-shadow w-100" style="max-height: 450px; object-fit: cover;">
        </div>
      </div>

      <!-- Tarjetas Misión y Visión con acento lateral -->
      <div class="row g-4 mb-5">
        <div class="col-md-6">
          <div class="card h-100 border-0 border-accent-primary shadow-sm bg-light p-4 rounded-4 card-accent">
            <div class="card-body">
              <h3 class="fw-bold text-dark mb-3">
                <i class="bi bi-bullseye text-primary me-2"></i>Nuestra Misión
              </h3>
              <p class="card-text text-secondary fs-5 mb-0">
                Promover el desarrollo social de nuestro país por medio de acciones y programas que propicien el mejoramiento de la calidad de vida de las personas más vulnerables, a través de la administración de recursos privados y públicos nacionales e internacionales con quienes trabajamos en alianza.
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
                Posicionarnos como una organización líder en el desarrollo de programas y proyectos innovadores y en la promoción de procesos sostenibles con impacto positivo en la comunidad en los que el individuo sea agente de su propio desarrollo y el cambio social que requiere nuestro país.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- TARJETAS DE PAE Y LABORES SOCIALES (LÍNEAS Y DISEÑO LATERAL) -->
      <div class="row text-center mt-5 mb-4">
        <div class="col-lg-8 mx-auto">
          <h3 class="fw-bold text-dark display-6">Nuestros Programas de Impacto Directo</h3>
          <p class="text-secondary">Estrategias operativas de nutrición y transformación comunitaria en Puerto Boyacá.</p>
        </div>
      </div>

      <div class="row g-4">
        <!-- Tarjeta 1: PAE -->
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
                    <small class="text-success fw-bold text-uppercase">Alianza Alcaldía Municipal de Puerto Boyacá</small>
                  </div>
                </div>
                <p class="card-text text-secondary fs-5">
                  Garantizamos raciones alimentarias con estrictos estándares de inocuidad y valor nutricional para los estudiantes de las instituciones educativas del municipio, asegurando permanencia escolar y bienestar integral.
                </p>
              </div>
              
              <div class="row g-2 mt-3 pt-3 border-top text-center">
                <div class="col-4">
                  <span class="fw-bold text-dark d-block fs-5"><i class="bi bi-shield-check text-success me-1"></i>Inocuidad</span>
                  <small class="text-muted">Control estricto</small>
                </div>
                <div class="col-4">
                  <span class="fw-bold text-dark d-block fs-5"><i class="bi bi-pie-chart text-success me-1"></i>Balance</span>
                  <small class="text-muted">Menú nutricional</small>
                </div>
                <div class="col-4">
                  <span class="fw-bold text-dark d-block fs-5"><i class="bi bi-truck text-success me-1"></i>Cobertura</span>
                  <small class="text-muted">Sector urbano y rural</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tarjeta 2: Labores Sociales Comunitarias -->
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
                    <small class="text-warning text-dark fw-bold text-uppercase">Trabajo de campo e infraestructura</small>
                  </div>
                </div>
                <p class="card-text text-secondary">
                  Desarrollamos intervenciones comunitarias focalizadas, jornadas recreativas, entrega de ayudas institucionales y fortalecimiento de espacios de desarrollo comunitario en los barrios y corregimientos.
                </p>
              </div>

              <div class="bg-white p-3 rounded-3 shadow-sm mt-3">
                <div class="d-flex align-items-center justify-content-between">
                  <span class="fw-bold text-dark"><i class="bi bi-heart-pulse text-danger me-2"></i>Impacto Comunitario</span>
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
          <div class="p-4 p-md-5 whatsapp-channel-card text-white shadow-lg position-relative overflow-hidden">
            <div class="row align-items-center position-relative z-1">
              <div class="col-lg-8 mb-4 mb-lg-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                  <span class="bg-white text-success rounded-circle p-2 d-inline-flex align-items-center justify-content-center" style="width: 55px; height: 55px;">
                    <i class="bi bi-whatsapp fs-2"></i>
                  </span>
                  <div>
                    <span class="badge bg-success rounded-pill px-3 py-1 text-uppercase fw-semibold mb-1">¡Nuevo Canal Oficial!</span>
                    <h3 class="fw-bold mb-0 text-white">Sigue los avances de Funde Huella en WhatsApp</h3>
                  </div>
                </div>
                <p class="mb-0 text-white-50 fs-5">
                  ¿Quieres ver de cerca las entregas del PAE, comités técnicos y labor social en tiempo real? Únete a nuestro canal exclusivo de actualizaciones.
                </p>
              </div>
              <div class="col-lg-4 text-lg-end">
                <!-- Sustituir la URL con el enlace directo del Canal de Funde Huella -->
                <a href="https://whatsapp.com/channel/TU_CODIGO_DE_CANAL_AQUI" target="_blank" class="btn btn-light btn-lg rounded-pill px-4 py-3 fw-bold shadow-sm text-dark d-inline-flex align-items-center gap-2">
                  <i class="bi bi-whatsapp text-success fs-4"></i> Unirme al Canal
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>
    
    <div class="container my-5" id="documentos">
      <h2 class="text-center mb-4 fw-bold text-primary text-dark">Documentos Institucionales</h2>
      <p class="text-center text-secondary mb-5">Aquí encontrarás los documentos oficiales de la Fundación Huella Para El Futuro.</p>
  
  <!-- FILA DE BOOTSTRAP - AQUÍ SE ORGANIZA LAS TARJETAS EN COLUMNAS DE MANERA RESPONSIVA -->
  <div class="row">
    <?php
    $directorio = "esal/doc/";

    // VERIFICACIÓN SI LA CARPETA EXISTE O ESTA EN EL SERVIDOR
    if (is_dir($directorio)) {
      // SE ESCANEA LOS ARCHIVOS DENTRO DEL DIRECTORIO.
      $archivos = scandir($directorio);
      
      foreach ($archivos as $archivo) {
        // FILTRO PARA IGNORAR LOS DIRECTORIOS "." Y ".." PARA SOLO ARCHIVOS PDF 
        if ($archivo != "." && $archivo != ".." && strtolower(pathinfo($archivo, PATHINFO_EXTENSION)) == "pdf") {
          // Limpiamos el nombre del archivo para que se vea estético (remplaza guiones/pisos por espacios)
          $nombre_limpio = ucwords(str_replace(['-', '_'], ' ', pathinfo($archivo, PATHINFO_FILENAME)));
      ?>
          <!-- Columna de Bootstrap 5 para cada tarjeta: 1 columna en celular (col-12), 2 en tablets (col-md-6), 3 en escritorios (col-lg-4) -->
          <div class="col-12 col-md-6 col-lg-4 mb-4">
            <div class="card h-100 shadow-sm border-0 bg-light">
              <div class="card-body d-flex flex-column justify-content-between">
                <div>
                  <h5 class="card-title fw-bold text-dark mb-2">
                    <?php echo $nombre_limpio; ?>
                  </h5>
                  <p class="card-text text-muted small">
                    Archivo oficial en formato PDF listo para visualizacicón o descarga.
                  </p>
                </div>
                <a href="<?php echo $directorio . $archivo; ?>" target="_blank" class="btn btn-outline-primary mt-3 w-100">
                    Abrir PDF 
                </a>
              </div>
            </div>
          </div>
      <?php 
          }
        }
    } else {
      echo '<div class="col-12"><p class="text-center text-danger">La carpeta de documentos no está disponible.</p></div>';
    }
    ?>
    </div>
  </div>

  <!-- Sección contacto y ubicación -->
  <section id="contacto" class="py-5 bg-light">
      <div class="container my-5">
        <div class="text-center mb-5">
          <h2 class="fw-bold text-primary display-5 mb-3 text-dark"> Contacto y Ubicación</h2>
          <p class="text-secondary lead">Comunícate con nuestros equipo de profesionales, estamos listos para atenderte y escucharte.</p>
        </div>

        <div class="row justify-content-center text-center g-4">
          <!-- Ubicación GOOGLE MAPS -->
          <div class="col-md-4">
            <div class="p-4 bg-white rounded-4 shadow-sm h-100">
              <h3 class="fw-bold text-dark mb-3">Ubicación</h3>
              <p class="text-secondary mb-1">Cra 2 # 7 -42 Segundo Piso</p>
              <p class="text-secondary fw-bold mb-4">Puerto Boyacá, Boyacá</p>
              <a href="https://www.google.com/maps/search/?api=1&query=Cra+2+%23+7+-+42+Puerto+Boyaca" target="_blank" class="btn btn-outline-primary rounded-pill px-4 mt-auto">Ver en Google Maps</a>
            </div>
          </div>
        <!--Telefono-->
        <div class="col-md-4">
          <div class="p-4 bg-white rounded-4 shadow-sm h-100">
            <h4 class="fw-bold text-dark mb-3">Teléfonos</h4>
            <p class="text-secondary mb-1">Atención: Diana Katalina Marulanda</p>
            <p class="text-secondary mb-1">320 883 5919</p>
            <a href="tel:+573155689338" class="btn btn-outline-primary rounded-pill px-4 mt-auto">Llamar Ahora</a>
          </div>
      </div>

      <!-- Correo -->
      <div class="col-md-4">
        <div class="p-4 bg-white rounded-4 shadow-sm h-100 d-flex flex-column align-items-center">
          <h4 class="fw-bold text-dark mb-3">Correo Electrónico</h4>
          <p class="text-secondary mb-0">info.fundehuellaboyaca@gmail.com</p>
          
          <!-- Botón para abrir directo el correo -->
          <a href="mailto:fundacionhuella@gmail.org" class="btn btn-outline-primary rounded-pill px-4 mt-auto">Escríbenos un correo</a>
        </div>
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
                  <iframe src="https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2FFundehuellapt%2Fposts%2Fpfbid0beLmHR5cbSBrZAdAA5PKxqj7qFxDz9XkgKqw7iXzctfBBTyLfhwU9HcyFmYnHHKxl&show_text=true&width=auto" width="100%" height="auto" style="border:none;overflow:hidden; min-height: 500px;" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>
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

        <!-- Parte 3 Redes Sociales -->
        <div class="col-md-4 col-lg-3 col-xl-3 mx-auto mt-3">
          <h5 class="text-uppercase mb-4 fw-bold text-primary">Síguenos</h5>
          <p class="text-secondary">Descubre más de nuestra labor diaria en nuestras redes:</p>
                    
          <!-- Botones de Redes -->
          <div class="d-flex justify-content-center justify-content-md-start gap-3 mt-4">
            <!-- Actualizar cada 3 meses los enlaces -->
            <a href="https://www.facebook.com/Fundehuellapt" class="btn btn-outline-light btn-floating"><i class="bi bi-facebook fs-5"></i></a>
            <a href="https://www.instagram.com/funde_huella/" class="btn btn-outline-light btn-floating"><i class="bi bi-instagram fs-5"></i></a>
            <a href="https://www.tiktok.com/@funde_huellapb?_r=1&_t=ZS-98uLbSGZtP3" class="btn btn-outline-light btn-floating"><i class="bi bi-tiktok fs-5"></i></a>
          </div>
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
</body>
</html>     