"use strict";

class Carrusel {

    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;

        this.fotografias = [];
    }

    getFotografias() {
        const flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";

        $.getJSON(flickrAPI, {
            tags: this.busqueda,
            tagmode: "any",
            format: "json"
        })
        .done((data) => {
            this.data = data;
            this.procesarJSONFotografias();
        })
        .fail(() => {
            console.error("Error al obtener las fotografías de Flickr");
        });
    }

    procesarJSONFotografias() {
        this.fotografias = [];

        this.data.items.slice(0, 5).forEach(item => {
            const fotografia = {
                titulo: item.title,
                url: item.media.m.replace(/_m(\.[^.]+)$/, "_z$1")
            };

            this.fotografias.push(fotografia);
        });

        this.mostrarFotografias();
    }

    mostrarFotografias() {
        if (this.fotografias.length === 0)
            return;

        const articulo = $("<article></article>");
        const titulo = $("<h2></h2>").text("Instantáneas de LaVuelta");

        const imagen = $("<img>").attr({
            src: this.fotografias[0].url,
            alt: this.fotografias[0].titulo || "Fotografía de LaVuelta"
        });

        articulo.append(titulo, imagen);
        $("#noticias").before(articulo);

        if (this.fotografias.length === 5)
            setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        this.actual = this.actual < this.maximo ? this.actual + 1 : 0;

        const fotografia = this.fotografias[this.actual];

        $("main > article > img").attr({
            src: fotografia.url,
            alt: fotografia.titulo || "Fotografía de LaVuelta"
        });
    }

}