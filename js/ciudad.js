"use strict";

class Ciudad {

    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;

        this.poblacion = null;
        this.longitud = null;
        this.latitud = null;
    }

    rellenarAtributos() {
        this.poblacion = 1283;
        this.longitud = -2.4926058;
        this.latitud = 38.6701929;
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return "<ul>" + 
                    "<li>Gentilicio: " + this.gentilicio + "</li>" +
                    "<li>Población: " + this.poblacion + " habitantes</li>" +
                "</ul>";
    }

    escribeCoordenadas() {
        const seccion = document.querySelector("main > section");

        const parrafo = document.createElement("p");
        parrafo.textContent = "Coordenadas: " + this.latitud + "°, " + this.longitud + "°";

        seccion.appendChild(parrafo);
    }

    getMeteorologia() {
        const apiKey = "9ef4122dec7b8375a84ae21940e67699";

        const url = "https://api.openweathermap.org/data/2.5/weather";

        $.ajax({
            url: url,
            method: "GET",
            dataType: "xml",
            data: {
                lat: this.latitud,
                lon: this.longitud,
                appid: apiKey,
                mode: "xml",
                units: "metric",
                lang: "es"
            },
            success: (datos) => {
                this.datosMeteorologicos = datos;
                this.procesarXML();
            },
            error: () => {
                console.error("Error al obtener los datos meteorológicos de OpenWeatherMap");
            }
        });
    }

    procesarXML() {
        const xml = this.datosMeteorologicos;

        this.temperatura = $("temperature", xml).attr("value");
        this.sensacionTermica = $("feels_like", xml).attr("value");
        this.humedad = $("humidity", xml).attr("value");
        this.presion = $("pressure", xml).attr("value");

        this.velocidadViento = $("speed", xml).attr("value");
        this.direccionViento = $("direction", xml).attr("value");

        this.salidaSol = $("sun", xml).attr("rise");
        this.puestaSol = $("sun", xml).attr("set");

        this.icono = $("weather", xml).attr("icon");
        this.descripcionTiempo = $("weather", xml).attr("value");

        this.mostrarMeteorologia();
    }

    mostrarMeteorologia() {
        const fecha = new Date().toLocaleDateString("es-ES");

        const seccion = $("<section></section>");

        const titulo = $("<h3></h3>").text(
            "El tiempo meteorológico hoy (" + fecha + ")"
        );

        const imagen = $("<img>").attr({
            src: "https://openweathermap.org/img/wn/" + this.icono + "@2x.png",
            alt: this.descripcionTiempo || "Condiciones meteorológicas actuales"
        });

        const lista = $("<ul></ul>");

        const datos = [
            "Temperatura actual: " + this.temperatura + " °C",
            "Sensación térmica: " + this.sensacionTermica + " °C",
            "Humedad: " + this.humedad + " %",
            "Presión atmosférica: " + this.presion + " hPa",
            "Velocidad del viento: " + this.velocidadViento + " m/s",
            "Dirección del viento: " + this.direccionViento + "°",
            "Salida del sol: " + new Date(this.salidaSol + "Z").toLocaleTimeString(
                "es-ES", { timeZone: "Europe/Madrid" }
            ),
            "Puesta del sol: " + new Date(this.puestaSol + "Z").toLocaleTimeString(
                "es-ES", { timeZone: "Europe/Madrid" }
            )
        ];

        datos.forEach(dato => {
            lista.append($("<li></li>").text(dato));
        });

        seccion.append(titulo, imagen, lista);

        $("main").append(seccion);
    }

}

const alcaraz = new Ciudad("Alcaraz", "España", "alcaraceño");
alcaraz.rellenarAtributos();
alcaraz.getMeteorologia();

const seccion = document.createElement("section");

const titulo = document.createElement("h3");
titulo.textContent = alcaraz.getCiudad() + " (" + alcaraz.getPais() + ")";
seccion.appendChild(titulo);

seccion.insertAdjacentHTML("beforeend", alcaraz.getInformacionSecundaria());

const encabezado = document.querySelector("main > h2");
encabezado.insertAdjacentElement("afterend", seccion);

alcaraz.escribeCoordenadas();