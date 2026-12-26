<template>

    <nav :class="classFor('breadcrumb')" :aria-label="t('Breadcrumb')">

        <template v-for="(page, index) in pages" :key="page.link ?? page.title">

            <span v-if="index > 0" :class="classFor('breadcrumbSeparator')" aria-hidden="true">/</span>

            <!-- El ultimo es donde esta el usuario: no es un enlace, y se
                 anuncia como la pagina actual. Y es el titulo de la pagina:
                 sin un h1, un lector de pantalla no dice en cual esta. Se ve
                 igual que el resto de la miga. -->
            <h1
                v-if="index === pages.length - 1"
                :class="classFor('breadcrumbCurrent')"
                style="display: inline; margin: 0; font: inherit"
                aria-current="page">{{ page.title }}</h1>

            <RouterLink
                v-else
                :to="page.link"
                :class="classFor('breadcrumbLink')">{{ page.title }}</RouterLink>

        </template>

    </nav>

</template>

<script setup>

    /**
     * Las migas de pan del modulo.
     *
     * Existe aqui, dentro del modulo generado, y no como componente global de
     * la aplicacion: hasta ahora las vistas Vue usaban un
     * <BreadcrumbsComponent> que no estaba definido en ningun paquete del
     * ecosistema, asi que el codigo generado solo compilaba si la aplicacion
     * anfitriona lo habia registrado por su cuenta, sin que ningun import ni
     * peerDependency lo dijera.
     */

    import { RouterLink } from 'vue-router'
    import { classFor } from 'innoboxrr-form-core'
    import t from 'innoboxrr-i18n'

    defineProps({
        /** @type {{ link: string, title: string }[]} */
        pages: {
            type: Array,
            required: true,
        },
    })

</script>
