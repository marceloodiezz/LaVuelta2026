"use strict";

class Noticias {

    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
    }

    buscar() {
        const apiKey = "6fAUOjrTBs4W4tsIEfron0f6U3pGWZAvA348fJ7z";

        const parametros = new URLSearchParams({
            api_token: apiKey,
            search: this.busqueda,
            language: "es",
            categories: "sports",
            limit: 3
        });

        return fetch(this.url + "?" + parametros.toString())
            .then(respuesta => {
                if (!respuesta.ok)
                    throw new Error("Error HTTP: " + respuesta.status);

                return respuesta.json();
            })
            .then(datos => {
                this.datos = datos;
                this.procesarInformacion();
                return datos;
            })
            .catch(error => {
                console.error("Error al obtener las noticias:", error);
                throw error;
            });
    }

    procesarInformacion() {
        this.noticias = [];

        this.datos.data.forEach(item => {
            const noticia = {
                titulo: item.title,
                descripcion: item.description || item.snippet,
                url: item.url,
                fuente: item.source,
                fecha: item.published_at
            };

            this.noticias.push(noticia);
        });

        this.mostrarNoticias();
    }

    mostrarNoticias() {
        const seccion = $("#noticias");
        const lista = $("<ul></ul>");

        this.noticias.forEach(noticia => {
            const elemento = $("<li></li>");

            const titular = $("<h3></h3>").text(noticia.titulo);

            const entradilla = $("<p></p>").text(
                noticia.descripcion || "Sin descripción disponible."
            );

            const enlace = $("<a></a>").attr({
                href: noticia.url
            }).text("Leer noticia en " + noticia.fuente);

            const parrafo = $("<p></p>").append(enlace);

            elemento.append(titular, entradilla, parrafo);
            lista.append(elemento);
        });

        seccion.find("ul, p").remove();

        if (this.noticias.length === 0) {
            seccion.append(
                $("<p></p>").text("No se han encontrado noticias.")
            );
        } else {
            seccion.append(lista);
        }
    }

}

const noticias = new Noticias('"Burgos BH" | "La Vuelta 2026" | "Ciclismo"');
noticias.buscar();