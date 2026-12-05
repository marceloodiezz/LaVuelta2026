<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Datos de conexión a la base de datos */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    public function crearBaseDatos(): string
    {
        $conexion = null;

        try {
            $conexion = $this->conectarServidor();

            $sql = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");

            $conexion->multi_query($sql);

            while ($conexion->more_results()) {
                $conexion->next_result();
            }

            return "Base de datos '{$this->database}' creada correctamente.";

        } catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();

        } catch (Exception $e) {
            return "Error general: " . $e->getMessage();

        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    public function borrarBaseDatos(): string
    {
        $conexion = null;

        try {
            $conexion = $this->conectarServidor();

            $sql = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion->query($sql);

            return "Base de datos '{$this->database}' eliminada correctamente.";

        } catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();

        } catch (Exception $e) {
            return "Error general: " . $e->getMessage();

        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }
    
    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;

        try {
            $conexion = $this->conectarServidor();

            $sql = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion->multi_query($sql);

            while ($conexion->more_results()) {
                $conexion->next_result();
            }

            return "Base de datos '{$this->database}' reinicializada correctamente.";

        } catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();

        } catch (Exception $e) {
            return "Error general: " . $e->getMessage();

        } finally {
            if ($conexion !== null) {
                try {
                    $conexion->query("SET FOREIGN_KEY_CHECKS = 1;");
                } finally {
                    $conexion->close();
                }
            }
        }
    }
    
    /* Carga la información de las 21 etapas de la carrera desde etapas.csv */
    public function cargarCSV(): string
    {
        $conexion = null;
        $fichero = null;
        $stmt = null;

        try {
            $conexion = $this->conectarBaseDatos();

            $sql = $this->leerScriptSQL("insertarEtapa.sql");
            $stmt = $conexion->prepare($sql);

            $ruta = __DIR__ . "/etapas.csv";
            $fichero = fopen($ruta, "r");

            if ($fichero === false) {
                throw new Exception("No se pudo abrir el fichero etapas.csv.");
            }

            fgetcsv($fichero, 0, ";", '"', "");

            $contador = 0;

            while (($fila = fgetcsv($fichero, 0, ";", '"', "")) !== false) {
                $etapa = (int) $fila[0];
                $fecha = $fila[1];
                $salida = $fila[2];
                $llegada = $fila[3];
                $kilometros = (float) str_replace(" km", "", $fila[4]);

                $stmt->bind_param(
                    "isssd",
                    $etapa,
                    $fecha,
                    $salida,
                    $llegada,
                    $kilometros
                );

                $stmt->execute();
                $contador++;
            }

            return "Se han cargado correctamente $contador etapas desde el fichero CSV.";

        } catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();

        } catch (Exception $e) {
            return "Error general: " . $e->getMessage();

        } finally {
            if (is_resource($fichero)) {
                fclose($fichero);
            }

            if ($stmt !== null) {
                $stmt->close();
            }

            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    public function cargarJSON(): string
    {
        $conexion = null;
        $stmtEquipo = null;
        $stmtCorredor = null;

        try {
            $conexion = $this->conectarBaseDatos();

            $sqlEquipo = $this->leerScriptSQL("insertarEquipo.sql");
            $sqlCorredor = $this->leerScriptSQL("insertarCorredor.sql");

            $stmtEquipo = $conexion->prepare($sqlEquipo);
            $stmtCorredor = $conexion->prepare($sqlCorredor);

            $ruta = __DIR__ . "/../js/lavuelta.json";
            $datos = file_get_contents($ruta);

            if ($datos === false) {
                throw new Exception("No se pudo leer el fichero lavuelta.json.");
            }

            $json = json_decode($datos, true);

            if ($json === null || !isset($json["equipos"])) {
                throw new Exception("El contenido del fichero JSON no es válido.");
            }

            $idEquipo = 0;
            $contadorCorredores = 0;

            foreach ($json["equipos"] as $equipo) {
                $idEquipo++;
                $codigoUci = $equipo["codigo_uci"];
                $nombreEquipo = $equipo["nombre"];

                $stmtEquipo->bind_param(
                    "iss",
                    $idEquipo,
                    $codigoUci,
                    $nombreEquipo
                );

                $stmtEquipo->execute();

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombreCorredor = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad_codigo"];

                    $stmtCorredor->bind_param(
                        "issi",
                        $dorsal,
                        $nombreCorredor,
                        $nacionalidad,
                        $idEquipo
                    );

                    $stmtCorredor->execute();
                    $contadorCorredores++;
                }
            }

            return "Se han cargado correctamente $idEquipo equipos y $contadorCorredores corredores desde el fichero JSON.";

        } catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();

        } catch (Exception $e) {
            return "Error general: " . $e->getMessage();

        } finally {
            if ($stmtEquipo !== null) {
                $stmtEquipo->close();
            }

            if ($stmtCorredor !== null) {
                $stmtCorredor->close();
            }

            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    public function cargarXML(): string
    {
        $conexion = null;
        $stmt = null;

        try {
            $conexion = $this->conectarBaseDatos();

            $sql = $this->leerScriptSQL("insertarAbandono.sql");
            $stmt = $conexion->prepare($sql);

            $ruta = __DIR__ . "/abandonos.xml";
            $datos = file_get_contents($ruta);

            if ($datos === false) {
                throw new Exception("No se pudo leer el fichero abandonos.xml.");
            }

            $xml = new SimpleXMLElement($datos);

            $contador = 0;

            foreach ($xml->etapa as $etapa) {
                $numeroEtapa = (int) $etapa["numero"];

                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = (string) $abandono;

                    $stmt->bind_param(
                        "iis",
                        $dorsal,
                        $numeroEtapa,
                        $motivo
                    );

                    $stmt->execute();
                    $contador++;
                }
            }

            return "Se han cargado correctamente $contador abandonos desde el fichero XML.";

        } catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();

        } catch (Exception $e) {
            return "Error general: " . $e->getMessage();

        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }

            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            $fichero = null;
            $corredores = [];

            try {
                $ruta = __DIR__ . "/etapa21.csv";
                $fichero = fopen($ruta, "r");

                if ($fichero === false) {
                    throw new Exception("No se pudo abrir el fichero etapa21.csv.");
                }

                fgetcsv($fichero, 0, ";", '"', "");

                while (($fila = fgetcsv($fichero, 0, ";", '"', "")) !== false) {
                    $corredores[] = new Corredor(
                        $fila[0],
                        $fila[1],
                        $fila[2],
                        $fila[3],
                        $fila[4],
                        $fila[5],
                        $fila[6],
                        $fila[7]
                    );
                }

                return $corredores;

            } catch (Exception $e) {
                throw new Exception("Error al cargar la etapa 21: " . $e->getMessage());

            } finally {
                if (is_resource($fichero)) {
                    fclose($fichero);
                }
            }
        }

        $url = $this->urlBaseEtapa . $numEtapa;
        $scraper = new ScraperVuelta($url);

        return $scraper->procesar();
    }
    
    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $conexion = null;
        $stmt = null;

        try {
            if ($etapa < 1 || $etapa > 21) {
                throw new Exception("El número de etapa debe estar entre 1 y 21.");
            }

            set_time_limit(0);

            $conexion = $this->conectarBaseDatos();

            $sqlVaciar = $this->leerScriptSQL("vaciarClasificacionEtapa.sql");
            $conexion->query($sqlVaciar);

            $sqlInsertar = $this->leerScriptSQL("insertarClasificacionEtapa.sql");
            $stmt = $conexion->prepare($sqlInsertar);

            $contador = 0;
            $etapasSinDatos = [];

            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                $corredores = $this->descargarDatosEtapa($numEtapa);
                $contadorEtapa = 0;

                foreach ($corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    $posicion = (int) $corredor->puesto;

                    if ($dorsal <= 0 || $posicion <= 0) {
                        continue;
                    }

                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $stmt->bind_param(
                        "iiiiii",
                        $numEtapa,
                        $dorsal,
                        $posicion,
                        $tiempo,
                        $bonificacion,
                        $penalizacion
                    );

                    $stmt->execute();

                    $contador++;
                    $contadorEtapa++;
                }

                if ($contadorEtapa === 0) {
                    $etapasSinDatos[] = $numEtapa;
                }
            }

            $mensaje = "Se han cargado $contador registros de clasificación hasta la etapa $etapa.";

            if (!empty($etapasSinDatos)) {
                $mensaje .= " Etapas sin datos: " . implode(", ", $etapasSinDatos) . ".";
            }

            return $mensaje;

        } catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();

        } catch (Exception $e) {
            return "Error general: " . $e->getMessage();

        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }

            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }
    
    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;

        try {
            $conexion = $this->conectarBaseDatos();

            $sql = $this->leerScriptSQL("consultarUltimaEtapa.sql");
            $resultado = $conexion->query($sql);
            $fila = $resultado->fetch_assoc();

            $etapaActual = (int) ($fila["ultima"] ?? 0);

            $resultado->free();

            if ($etapaActual === 0) {
                return [
                    "etapaActual" => 0,
                    "infoEtapa" => "",
                    "etapa" => [],
                    "general" => [],
                    "equipos" => []
                ];
            }

            return [
                "etapaActual" => $etapaActual,
                "infoEtapa" => $this->obtenerInfoEtapa($conexion, $etapaActual),
                "etapa" => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                "general" => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                "equipos" => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL: " . $e->getMessage());

        } catch (Exception $e) {
            throw new Exception("Error general: " . $e->getMessage());

        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $stmt = null;

        try {
            $sql = $this->leerScriptSQL("consultarInfoEtapa.sql");
            $stmt = $conexion->prepare($sql);

            $stmt->bind_param("i", $etapa);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $fila = $resultado->fetch_assoc();

            if (!$fila) {
                return "";
            }

            $fecha = new DateTime($fila["fecha"]);
            $fechaFormateada = $fecha->format("d/m/Y");

            return $fila["salida"] . " > " . $fila["llegada"] . " - " . $fechaFormateada;

        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
        }
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $stmt = null;

        try {
            $sql = $this->leerScriptSQL("consultarClasificacionEtapa.sql");
            $stmt = $conexion->prepare($sql);

            $stmt->bind_param("i", $etapa);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $clasificacion = [];

            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = $fila;
            }

            $resultado->free();

            return $clasificacion;

        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
        }
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $stmt = null;

        try {
            $sql = $this->leerScriptSQL("consultarClasificacionGeneral.sql");
            $stmt = $conexion->prepare($sql);

            $stmt->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $clasificacion = [];
            $posicion = 1;

            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    "posicion" => $posicion,
                    "dorsal" => $fila["dorsal"],
                    "ciclista" => $fila["ciclista"],
                    "nacionalidad" => $fila["nacionalidad"],
                    "equipo" => $fila["equipo"],
                    "tiempo" => $fila["tiempo_total"]
                ];

                $posicion++;
            }

            $resultado->free();

            return $clasificacion;

        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
        }
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $stmt = null;

        try {
            $sql = $this->leerScriptSQL("consultarClasificacionEquipos.sql");
            $stmt = $conexion->prepare($sql);

            $stmt->bind_param("i", $hastaEtapa);
            $stmt->execute();

            $resultado = $stmt->get_result();

            $tiemposPorEtapa = [];
            $equipos = [];

            while ($fila = $resultado->fetch_assoc()) {
                $etapa = (int) $fila["etapa"];
                $idEquipo = (int) $fila["id_equipo"];
                $tiempo = (int) $fila["tiempo_segundos"];

                $tiemposPorEtapa[$etapa][$idEquipo][] = $tiempo;

                if (!isset($equipos[$idEquipo])) {
                    $equipos[$idEquipo] = [
                        "codigo_uci" => $fila["codigo_uci"],
                        "equipo" => $fila["equipo"],
                        "total_segundos" => 0,
                        "etapas_completadas" => 0
                    ];
                }
            }

            $resultado->free();

            foreach ($tiemposPorEtapa as $etapa => $equiposEtapa) {
                foreach ($equiposEtapa as $idEquipo => $tiempos) {
                    if (count($tiempos) >= 3) {
                        $mejoresTiempos = array_slice($tiempos, 0, 3);

                        $equipos[$idEquipo]["total_segundos"] += array_sum($mejoresTiempos);
                        $equipos[$idEquipo]["etapas_completadas"]++;
                    }
                }
            }

            $numeroEtapas = count($tiemposPorEtapa);

            foreach ($equipos as $idEquipo => $equipo) {
                if ($equipo["etapas_completadas"] !== $numeroEtapas) {
                    unset($equipos[$idEquipo]);
                }
            }

            usort($equipos, function ($a, $b) {
                return $a["total_segundos"] <=> $b["total_segundos"];
            });

            $clasificacion = [];
            $posicion = 1;

            foreach ($equipos as $equipo) {
                $segundos = $equipo["total_segundos"];

                $horas = intdiv($segundos, 3600);
                $minutos = intdiv($segundos % 3600, 60);
                $segundosRestantes = $segundos % 60;

                $tiempoFormateado = sprintf(
                    "%02d:%02d:%02d",
                    $horas,
                    $minutos,
                    $segundosRestantes
                );

                $clasificacion[] = [
                    "posicion" => $posicion,
                    "codigo_uci" => $equipo["codigo_uci"],
                    "equipo" => $equipo["equipo"],
                    "tiempo" => $tiempoFormateado
                ];

                $posicion++;
            }

            return $clasificacion;

        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
        }
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
