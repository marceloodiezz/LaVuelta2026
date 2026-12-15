"use strict";

class Etapa {

    constructor() {
        this.xml = null;

        document.getElementById("archivoXML").addEventListener(
            "change", () => this.cargarArchivo()
        );
    }

    cargarArchivo() {
        const archivo = document.getElementById("archivoXML").files[0];

        if (!archivo)
            return;

        if (!archivo.name.toLowerCase().endsWith(".xml")) {
            console.error("El archivo seleccionado no es un XML válido.");
            return;
        }

        const lector = new FileReader();

        lector.onload = () => {
            this.xml = lector.result;
            this.procesarXML();
        };

        lector.onerror = () => {
            console.error("Error al leer el archivo XML.");
        };

        lector.readAsText(archivo);
    }

    procesarXML() {
        const parser = new DOMParser();
        this.xml = parser.parseFromString(this.xml, "application/xml");

        if (this.xml.querySelector("parsererror")) {
            console.error("Error al procesar el archivo XML.");
            return;
        }

        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargador = new CargadorKML();
        cargador.leerArchivoKML();

        this.limpiarSelector();
    }

    actualizarTitulo() {
        const numero = this.xml.getElementsByTagNameNS("*", "numero")[0].textContent;
        const salida = this.xml.getElementsByTagNameNS("*", "salida")[0] .getElementsByTagNameNS("*", "lugar")[0].textContent;
        const meta = this.xml.getElementsByTagNameNS("*", "meta")[0] .getElementsByTagNameNS("*", "lugar")[0].textContent;
        const fecha = this.xml.getElementsByTagNameNS("*", "fecha")[0].textContent;

        const [anio, mes, dia] = fecha.split("-");

        const titulo = "Etapa " + numero + ": " + salida + " a " + meta + " (" + dia + "/" + mes + "/" + anio + ")";

        document.querySelector("main > h2").textContent = titulo;
    }

    generarInformacionGeneral() {
        const ns = "http://www.uniovi.es";

        const obtenerTexto = (elemento, etiqueta) => elemento.getElementsByTagNameNS(ns, etiqueta)[0].textContent;

        const longitud = obtenerTexto(this.xml, "longitud");
        const desnivel = obtenerTexto(this.xml, "desnivel");
        const tiempoGanador = obtenerTexto(this.xml, "tiempoGanador")
                                .replace("PT", "").replace("H", " h, ")
                                .replace("M", " min y ")
                                .replace("S", " s");

        const salida = this.xml.getElementsByTagNameNS(ns, "salida")[0];
        const latitudSalida = obtenerTexto(salida, "latitudGeografica");
        const longitudSalida = obtenerTexto(salida, "longitudGeografica");

        const meta = this.xml.getElementsByTagNameNS(ns, "meta")[0];
        const latitudMeta = obtenerTexto(meta, "latitudGeografica");
        const longitudMeta = obtenerTexto(meta, "longitudGeografica");

        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Datos";
        seccion.appendChild(titulo);

        const lista = document.createElement("ul");

        const datos = [
            "Longitud: " + longitud + " km",
            "Desnivel: " + desnivel + " m",
            "Tiempo del ganador: " + tiempoGanador,
            "Coordenadas de salida: " + latitudSalida + "°, " + longitudSalida + "°",
            "Coordenadas de meta: " + latitudMeta + "°, " + longitudMeta + "°"
        ];

        datos.forEach(dato => {
            const elemento = document.createElement("li");
            elemento.textContent = dato;
            lista.appendChild(elemento);
        });

        seccion.appendChild(lista);

        const tituloReferencias = document.createElement("h4");
        tituloReferencias.textContent = "Referencias";
        seccion.appendChild(tituloReferencias);

        const listaReferencias = document.createElement("ul");
        const referencias = this.xml.getElementsByTagNameNS(ns, "referencia");

        Array.from(referencias).forEach(referencia => {
            const elemento = document.createElement("li");
            const enlace = document.createElement("a");

            enlace.href = referencia.textContent.trim();
            enlace.textContent = referencia.textContent.trim();
            enlace.target = "_blank";
            enlace.rel = "noopener noreferrer";

            elemento.appendChild(enlace);
            listaReferencias.appendChild(elemento);
        });

        seccion.appendChild(listaReferencias);

        document.querySelector("main > h2").insertAdjacentElement("afterend", seccion);
    }

    generarClasificaciones() {
        const ns = "http://www.uniovi.es";

        const obtenerTexto = (elemento, etiqueta) => elemento.getElementsByTagNameNS(ns, etiqueta)[0].textContent;

        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Clasificaciones";
        seccion.appendChild(titulo);

        const clasificaciones = [
            ["clasificacionEtapa", "Clasificación de la etapa"],
            ["clasificacionGeneral", "Clasificación general"]
        ];

        clasificaciones.forEach(([etiqueta, nombre]) => {
            const clasificacion = this.xml.getElementsByTagNameNS(ns, etiqueta)[0];

            const encabezado = document.createElement("h4");
            encabezado.textContent = nombre;
            seccion.appendChild(encabezado);

            const lista = document.createElement("ol");
            const corredores = clasificacion.getElementsByTagNameNS(ns, "clasificado");

            Array.from(corredores).forEach(corredor => {
                const elemento = document.createElement("li");

                const nombreCorredor = obtenerTexto(corredor, "nombreCorredor");
                const nombreEquipo = obtenerTexto(corredor, "nombreEquipo");
                const diferencia = obtenerTexto(corredor, "diferencia");

                elemento.textContent = nombreCorredor + " (" + nombreEquipo + ") - Diferencia: " + diferencia;

                lista.appendChild(elemento);
            });

            seccion.appendChild(lista);
        });

        const encabezadoEquipos = document.createElement("h4");
        encabezadoEquipos.textContent = "Clasificación general por equipos";
        seccion.appendChild(encabezadoEquipos);

        const listaEquipos = document.createElement("ol");

        const clasificacionEquipos = this.xml.getElementsByTagNameNS(
            ns, "clasificacionEquipos"
        )[0];

        const equipos = clasificacionEquipos.getElementsByTagNameNS(
            ns, "equipoClasificado"
        );

        Array.from(equipos).forEach(equipo => {
            const elemento = document.createElement("li");

            const nombreEquipo = obtenerTexto(equipo, "nombreEquipo");
            const diferencia = obtenerTexto(equipo, "diferencia");

            elemento.textContent = nombreEquipo + " - Diferencia: " + diferencia;

            listaEquipos.appendChild(elemento);
        });

        seccion.appendChild(listaEquipos);

        const parrafo = document.createElement("p");
        const enlace = document.createElement("a");

        enlace.href = "clasificaciones.php";
        enlace.textContent = "Consultar las clasificaciones completas";

        parrafo.appendChild(enlace);
        seccion.appendChild(parrafo);

        document.querySelector("main > section").insertAdjacentElement(
            "afterend", seccion
        );
    }

    generarMultimedia() {
        const ns = "http://www.uniovi.es";

        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Multimedia";
        seccion.appendChild(titulo);

        const fotografias = this.xml.getElementsByTagNameNS(ns, "fotografia");

        Array.from(fotografias).forEach((fotografia, indice) => {
            const imagen = document.createElement("img");

            imagen.src = fotografia.textContent.trim();
            imagen.alt = "Fotografía " + (indice + 1) + " de la etapa";

            seccion.appendChild(imagen);
        });

        const videos = this.xml.getElementsByTagNameNS(ns, "video");

        Array.from(videos).forEach(video => {
            const elemento = document.createElement("video");

            elemento.src = video.textContent.trim();
            elemento.controls = true;

            seccion.appendChild(elemento);
        });

        const sonidos = this.xml.getElementsByTagNameNS(ns, "sonido");

        Array.from(sonidos).forEach(sonido => {
            const elemento = document.createElement("audio");

            elemento.src = sonido.textContent.trim();
            elemento.controls = true;

            seccion.appendChild(elemento);
        });

        const secciones = document.querySelectorAll("main > section");
        secciones[1].insertAdjacentElement("afterend", seccion);
    }

    generarAltimetria() {
        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Altimetría";
        seccion.appendChild(titulo);

        const imagen = document.createElement("img");
        imagen.src = "xml/altimetria.svg";
        imagen.alt = "Gráfico de altimetría de la etapa 10, de Alcaraz a Elche de la Sierra";

        seccion.appendChild(imagen);

        const secciones = document.querySelectorAll("main > section");
        secciones[2].insertAdjacentElement("afterend", seccion);
    }

    limpiarSelector() {
        const input = document.getElementById("archivoXML");
        const label = document.querySelector('label[for="archivoXML"]');

        input.remove();
        label.remove();
    }

}

const etapa = new Etapa();

class CargadorKML {

    constructor() {
        this.ruta_kml = "xml/etapa.kml";
        this.xml = null;
        this.puntos_kml = [];
        this.salida = null;
        this.marcadores = [];
        this.mapa = null;
    }

    leerArchivoKML() {
        return fetch(this.ruta_kml)
            .then(respuesta => {
                if (!respuesta.ok) {
                    throw new Error("Error al cargar el archivo KML.");
                }

                return respuesta.text();
            })
            .then(texto => {
                const parser = new DOMParser();
                this.xml = parser.parseFromString(texto, "application/xml");

                if (this.xml.querySelector("parsererror")) {
                    throw new Error("Error al procesar el archivo KML.");
                }

                this.procesarArchivoKML();
                this.insertarCapaKML();
            })
            .catch(error => {
                console.error(error);
            });
    }

    procesarArchivoKML() {
        const ns = "http://www.opengis.net/kml/2.2";

        const linea = this.xml.getElementsByTagNameNS(ns, "LineString")[0];
        const coordenadas = linea.getElementsByTagNameNS(
            ns, "coordinates"
        )[0].textContent.trim();

        this.puntos_kml = coordenadas.split(/\s+/).map(punto => {
            const [longitud, latitud] = punto.split(",").map(Number);
            return [latitud, longitud];
        });

        this.marcadores = [];
        this.salida = null;

        const lugares = this.xml.getElementsByTagNameNS(ns, "Placemark");

        Array.from(lugares).forEach(lugar => {
            const punto = lugar.getElementsByTagNameNS(ns, "Point")[0];

            if (!punto) {
                return;
            }

            const nombre = lugar.getElementsByTagNameNS(
                ns, "name"
            )[0].textContent;

            const coordenadas = punto.getElementsByTagNameNS(
                ns, "coordinates"
            )[0].textContent.trim();

            const [longitud, latitud] = coordenadas.split(",").map(Number);
            const posicion = [latitud, longitud];

            this.marcadores.push({
                nombre: nombre,
                posicion: posicion
            });

            if (nombre.startsWith("Salida")) {
                this.salida = posicion;
            }
        });
    }

    insertarCapaKML() {
        const seccion = document.createElement("section");

        const titulo = document.createElement("h3");
        titulo.textContent = "Mapa dinámico";
        seccion.appendChild(titulo);

        const contenedor = document.createElement("div");
        contenedor.id = "mapa";
        contenedor.setAttribute("role", "region");
        contenedor.setAttribute("aria-label", "Mapa del recorrido de la etapa 10");
        seccion.appendChild(contenedor);

        document.querySelector("main").appendChild(seccion);

        this.mapa = L.map("mapa").setView(this.salida, 10);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(this.mapa);

        const recorrido = L.polyline(this.puntos_kml, {
            color: "red",
            weight: 4
        }).addTo(this.mapa);

        L.marker(this.salida)
            .addTo(this.mapa)
            .bindPopup("Salida - Alcaraz");

        this.marcadores.forEach(marcador => {
            if (marcador.nombre.startsWith("Salida") || marcador.nombre.startsWith("Punto ")) {
                return;
            }

            const contenido = document.createElement("span");
            contenido.textContent = marcador.nombre;

            L.marker(marcador.posicion).addTo(this.mapa).bindPopup(contenido);
        });

        this.mapa.fitBounds(recorrido.getBounds());
    }
}