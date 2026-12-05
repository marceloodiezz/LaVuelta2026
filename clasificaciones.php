<?php
// Declarar el uso estricto de tipos
declare(strict_types=1);

// Cargar controladorClasificaciones.php
require_once 'php/controladorClasificaciones.php';

// Crear instancia de la clase ControladorClasificaciones
$controlador = new ControladorClasificaciones();

// Obtener el contenido dinámico de las clasificaciones
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>

<html lang="es">
<head>
    <!-- Datos que describen el documento -->
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Clasificaciones</title>

    <meta name="author" content="Marcelo Díez Domínguez" />
    <meta name="description" content="Documento clasificaciones.php del proyecto LaVuelta2026" />

    <meta name ="viewport" content ="width=device-width, initial-scale=1.0" />

    <link rel="icon" href="multimedia/favicon.ico" />

    <!-- Enlace a las hojas de estilo -->
    <link rel="stylesheet" type="text/css" href="estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="estilo/layout.css" />

    <!-- Enlace al archivo JavaScript menu.js -->
    <script src="js/menu.js" defer></script>

    <!-- Enlace al archivo JavaScript buscador.js -->
    <script src="js/buscador.js" defer></script>
</head>

<body>

    <header>
        <!-- Cabecera de la página -->
        <h1><a href="index.html">LaVuelta2026</a></h1>

        <!-- Botón del menú para dispositivos móviles -->
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>

        <!-- Menú de navegación -->
        <nav>
            <a href="index.html" title="Página de inicio del proyecto LaVuelta2026">Inicio</a>
            <a href="ciclista.html" title="Información sobre el ciclista">Ciclista</a>
            <a href="equipo.html" title="Información sobre el equipo">Equipo</a>
            <a href="etapa.html" title="Información sobre la etapa">Etapa</a>
            <a href="meteorologia.html" title="Información sobre la meteorología">Meteorología</a>
            <a href="clasificaciones.php" title="Clasificaciones de LaVuelta2026" aria-current="page">Clasificaciones</a>
            <a href="juegos.html" title="Juegos de LaVuelta2026">Juegos</a>
            <a href="ayuda.html" title="Ayuda de LaVuelta2026">Ayuda</a>
        </nav>
    </header>

    <!-- Herramientas -->
    <div>
        <!-- Buscador -->
        <search aria-label="Buscador">
            <label for="busqueda">
                <img width="16" height="16" src="multimedia/buscador.png" alt="icono lupa" />
            </label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar..." />
        </search>

        <!-- Zona de administración -->
        <a href="php/admin.php" title="Acceder a la zona de administración">
            <img src="multimedia/admin.png" alt="icono admin" width="16" height="16" />
            Admin
        </a>
    </div>

    <nav aria-label="migas">
        <ol>
            <li><a href="index.html" title="Página de Inicio">Inicio</a> &raquo;</li>
            <li>Clasificaciones</li>
        </ol>
    </nav>

    <main>
        <?= $contenidoMain ?>
    </main>

    <footer>
        <p>Marcelo Díez Domínguez</p>

        <address>
            <a href="mailto:UO293820@uniovi.es">UO293820@uniovi.es</a>
        </address>
    </footer>
    
</body>
</html>