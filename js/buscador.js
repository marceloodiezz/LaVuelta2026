"use strict";

class Buscador {

    constructor() {
        this.ultimaBusqueda = "";
        this.coincidencias = [];
        this.indiceActual = -1;

        const imagen = document.querySelector("search label img");
        const input = document.querySelector('search input[type="search"]');

        imagen.addEventListener("click", this.buscar.bind(this));

        input.addEventListener("keypress", (event) => {
            if (event.key === "Enter")
                this.buscar();
        });
    }

    buscar() {
        const texto = document.querySelector(
            'search input[type="search"]'
        ).value.trim();

        // Si la búsqueda está vacía, eliminar los resultados anteriores
        if (texto === "") {
            this.limpiar_busqueda();
            return;
        }

        // Si se repite la búsqueda, mostrar la siguiente coincidencia
        if (texto === this.ultimaBusqueda && this.coincidencias.length > 0) {
            this.siguienteCoincidencia();
            return;
        }

        // Preparar una nueva búsqueda
        this.limpiar_busqueda();
        this.ultimaBusqueda = texto;

        const resultados = [];

        // Expresión regular
        const busqueda = texto.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        const regexp = new RegExp(busqueda, "gi");

        // Obtener nodos de texto
        const walker = document.createTreeWalker(
            document.querySelector("body"),
            NodeFilter.SHOW_TEXT
        );

        let nodo = walker.nextNode();

        // Buscar coincidencias
        while (nodo) {
            const padre = nodo.parentElement;

            if (padre && !padre.closest("script, style, search, mark")) {
                regexp.lastIndex = 0;

                if (regexp.test(nodo.textContent))
                    resultados.push(nodo);
            }

            nodo = walker.nextNode();
        }

        // Resaltar coincidencias
        resultados.forEach(nodo => {
            const partes = nodo.textContent.split(
                new RegExp(`(${busqueda})`, "gi")
            );

            nodo.replaceWith(...partes.map((parte, indice) => {
                if (indice % 2 === 0)
                    return document.createTextNode(parte);

                const marca = document.createElement("mark");
                marca.textContent = parte;
                this.coincidencias.push(marca);

                return marca;
            }));
        });

        // Mostrar la primera coincidencia
        this.siguienteCoincidencia();
    }

    siguienteCoincidencia() {
        if (this.coincidencias.length === 0)
            return;

        this.indiceActual = (this.indiceActual + 1) % this.coincidencias.length;

        this.coincidencias[this.indiceActual].scrollIntoView({
            block: "center"
        });
    }

    limpiar_busqueda() {
        this.coincidencias.forEach(marca => {
            const texto = document.createTextNode(marca.textContent);
            marca.replaceWith(texto);
        });

        document.body.normalize();

        this.ultimaBusqueda = "";
        this.coincidencias = [];
        this.indiceActual = -1;
    }

}

const buscador = new Buscador();