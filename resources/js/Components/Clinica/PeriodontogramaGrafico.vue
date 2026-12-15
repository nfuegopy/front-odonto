<script setup>
import { computed } from "vue";
import { esSuperior, sitiosDe } from "@/Composables/usePeriodontograma";
import {
    ALTO, ANCHO, CARA, CENTRO, ETIQUETAS, FILA, MAX_MM, MIN_MM, carasDe, describir, furcasVisibles, marcas, silueta, tramosMargen, y, yMm,
} from "@/Support/periodontogramaGrafico";
import "@/../css/periodontograma.css";

// Gráfico periodontal de una arcada o de una sola pieza. Solo dibuja lo registrado; los
// colores identifican el tipo de dato, no su gravedad.
const props = defineProps({
    piezas: { type: Object, required: true }, // resultado de aFormulario()
    numeros: { type: Array, required: true },
    selected: { type: Number, default: null },
    interactivo: { type: Boolean, default: false },
    titulo: { type: String, required: true },
    // "rotulos" y "piezas" separan la columna de rótulos para poder fijarla al desplazar.
    parte: { type: String, default: "todo" },
});
const emit = defineEmits(["select"]);

const uid = `pg${Math.random().toString(36).slice(2, 8)}`;
const superior = computed(() => esSuperior(props.numeros[0]));
const ancho = computed(() => ETIQUETAS + props.numeros.length * ANCHO + 2);
const vista = computed(() => ({ todo: [0, ancho.value], rotulos: [0, ETIQUETAS], piezas: [ETIQUETAS, ancho.value - ETIQUETAS] })[props.parte]);
const caras = computed(() => carasDe(props.numeros[0]).map((id, i) => ({ id, arriba: i === 0, titulo: id === "V" ? "Vestibular" : superior.value ? "Palatino" : "Lingual" })));
const REGLA = Array.from({ length: MAX_MM - MIN_MM + 1 }, (_, i) => i + MIN_MM);
const HALLAZGOS = ["sangrado", "placa", "supuracion"];
const ROTULOS = [["sondaje", "Sondaje mm"], ["recesion", "Recesión mm"], ["sangrado", "Sangrado"], ["placa", "Placa"], ["supuracion", "Supuración"]];

const dientes = computed(() =>
    (props.parte === "rotulos" ? [] : props.numeros).map((n, i) => {
        const datos = props.piezas[n];
        const cx = ETIQUETAS + i * ANCHO + ANCHO / 2;
        const pie = datos.estado !== "presente" ? datos.estado : datos.movilidad !== null ? `Mov. ${datos.movilidad}` : null;
        return {
            n, datos, cx, pie, x: cx - ANCHO / 2, medio: n === 11 || n === 41, etiqueta: describir(n, datos),
            caras: caras.value.map((c) => ({
                ...c,
                forma: silueta(n, c.id),
                sitios: sitiosDe(n, c.id).map((s, j) => ({ s, x: cx + (j - 1) * 16, d: datos.sitios[s], ...marcas(datos.sitios[s]) })),
                margen: tramosMargen(n, datos, c.id).map((t) => t.map((p) => `${cx + (p.i - 1) * 16},${yMm(c.arriba, p.mm)}`).join(" ")),
                furcas: datos.estado === "presente" ? furcasVisibles(n, c.id).filter((f) => datos[f.campo] !== null) : [],
            })),
        };
    }),
);
const barra = (c, s) => {
    const [a, b] = [yMm(c.arriba, s.recesion ?? 0), yMm(c.arriba, s.fondo)];
    return { x: s.x - 4.5, y: Math.min(a, b), width: 9, height: Math.abs(a - b) };
};
const elegir = (n, sitio = null) => props.interactivo && emit("select", n, sitio);
</script>

<template>
    <svg class="pg" :viewBox="`${vista[0]} 0 ${vista[1]} ${ALTO}`" :role="interactivo ? 'group' : 'img'" :aria-label="titulo" :aria-hidden="parte === 'rotulos' || undefined" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <pattern :id="uid" width="4" height="4" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="4" height="4" class="pg-bolsa-fondo" /><line x1="0" y1="0" x2="0" y2="4" class="pg-bolsa-trama" /></pattern>
        </defs>

        <!-- Reglas en milímetros desde el LAC y rótulos -->
        <g v-for="c in caras" :key="c.id" aria-hidden="true">
            <line v-for="mm in REGLA" :key="mm" :x1="ETIQUETAS" :x2="ancho - 2" :y1="yMm(c.arriba, mm)" :y2="yMm(c.arriba, mm)" :class="mm === 0 ? 'pg-lac' : mm % 5 === 0 ? 'pg-regla5' : 'pg-regla'" />
            <text v-for="mm in [0, 5, 10, 15]" :key="`t${mm}`" :x="ETIQUETAS - 3" :y="yMm(c.arriba, mm)" class="pg-rotulo" text-anchor="end">{{ mm === 0 ? "LAC" : mm }}</text>
            <text v-for="[k, t] in ROTULOS" :key="k" :x="ETIQUETAS - 3" :y="y(c.arriba, FILA[k])" class="pg-rotulo" text-anchor="end">{{ t }}</text>
            <text x="1" :y="y(c.arriba, FILA.lac - 29)" class="pg-cara">{{ c.titulo }}</text>
        </g>

        <g v-for="d in dientes" :key="d.n" class="pg-pieza" :class="{ 'pg-activa': selected === d.n, 'pg-boton': interactivo }" :data-pieza="interactivo ? d.n : undefined"
            :role="interactivo ? 'button' : undefined" :tabindex="interactivo ? 0 : undefined" :aria-pressed="interactivo ? selected === d.n : undefined" :aria-label="interactivo ? d.etiqueta : undefined"
            @click="elegir(d.n)" @keydown.enter.prevent="elegir(d.n)" @keydown.space.prevent="elegir(d.n)">
            <rect class="pg-celda" :x="d.x" y="0" :width="ANCHO" :height="ALTO" />

            <g v-for="c in d.caras" :key="c.id">
                <g :transform="`translate(${d.cx} ${y(c.arriba, FILA.lac)}) scale(1 ${c.arriba ? -1 : 1})`">
                    <template v-if="d.datos.estado === 'implante'">
                        <path :d="c.forma.corona" class="pg-corona pg-protesis" />
                        <path d="M-9,0 H9 L7,40 Q0,47 -7,40 Z" class="pg-implante" />
                        <path d="M-10.5,7 L10.5,11 M-10,15 L10,19 M-9.5,23 L9.5,27 M-9,31 L9,35" class="pg-rosca" />
                    </template>
                    <g v-else :class="{ 'pg-ausente': d.datos.estado === 'ausente' }">
                        <path v-if="c.forma.atras" :d="c.forma.atras" class="pg-raiz pg-atras" />
                        <path :d="c.forma.raiz" class="pg-raiz" />
                        <path :d="c.forma.corona" class="pg-corona" />
                        <path v-if="d.datos.estado === 'ausente'" d="M-16,-20 L16,46 M16,-20 L-16,46" class="pg-cruz" />
                    </g>
                </g>

                <template v-if="d.datos.estado !== 'ausente'">
                    <g v-for="s in c.sitios" :key="s.s">
                        <template v-if="s.fondo !== null">
                            <rect v-bind="barra(c, s)" :class="s.estimado ? 'pg-estimado' : 'pg-bolsa'" :fill="s.estimado ? 'none' : `url(#${uid})`" />
                            <line :x1="s.x - 5.5" :x2="s.x + 5.5" :y1="yMm(c.arriba, s.fondo)" :y2="yMm(c.arriba, s.fondo)" class="pg-fondo" :class="{ 'pg-fondo-estimado': s.estimado }" />
                            <path v-if="s.excede" :d="c.arriba ? 'M-4,5 L0,0 L4,5 Z' : 'M-4,-5 L0,0 L4,-5 Z'" :transform="`translate(${s.x} ${yMm(c.arriba, MAX_MM) + (c.arriba ? -6 : 6)})`" class="pg-excede" />
                        </template>
                        <text :x="s.x" :y="y(c.arriba, FILA.sondaje)" class="pg-num" :class="{ 'pg-vacio': s.sondaje === null }">{{ s.sondaje ?? "·" }}</text>
                        <text :x="s.x" :y="y(c.arriba, FILA.recesion)" class="pg-num pg-num-rec" :class="{ 'pg-vacio': s.recesion === null }">{{ s.recesion ?? "·" }}</text>
                        <template v-for="h in HALLAZGOS" :key="h">
                            <circle v-if="h === 'sangrado' && s.d[h] !== null" :cx="s.x" :cy="y(c.arriba, FILA[h])" :r="s.d[h] ? 3.2 : 2" :class="s.d[h] ? 'pg-sangrado' : 'pg-no'" />
                            <rect v-else-if="s.d[h] !== null" :x="s.x - (s.d[h] ? 2.8 : 1.8)" :y="y(c.arriba, FILA[h]) - (s.d[h] ? 2.8 : 1.8)" :width="s.d[h] ? 5.6 : 3.6" :height="s.d[h] ? 5.6 : 3.6"
                                :transform="h === 'supuracion' ? `rotate(45 ${s.x} ${y(c.arriba, FILA[h])})` : undefined" :class="s.d[h] ? `pg-${h}` : 'pg-no'" />
                        </template>
                    </g>
                    <polyline v-for="(p, i) in c.margen" :key="`m${i}`" :points="p" class="pg-margen" />
                    <g v-for="s in c.sitios" :key="`p${s.s}`"><circle v-if="s.recesion !== null" :cx="s.x" :cy="yMm(c.arriba, s.recesion)" r="1.9" class="pg-punto" /></g>
                    <g v-for="f in c.furcas" :key="f.campo" :transform="`translate(${d.cx + f.x} ${yMm(c.arriba, 5)})`"><path d="M0,-9 L8,5.5 L-8,5.5 Z" class="pg-furca" /><text y="1.2" class="pg-furca-num">{{ d.datos[f.campo] }}</text></g>
                </template>
                <!-- Zona de toque de cada sitio: además de la pieza, lleva al campo correspondiente -->
                <template v-if="interactivo"><rect v-for="s in c.sitios" :key="`z${s.s}`" :x="s.x - 8" :y="c.arriba ? 0 : CARA + CENTRO" width="16" :height="CARA" class="pg-zona" :data-sitio="s.s" @click.stop="elegir(d.n, s.s)" /></template>
            </g>

            <rect class="pg-placa-num" :class="{ 'pg-placa-impl': d.datos.estado === 'implante' }" :x="d.cx - 19" :y="CARA + 3" width="38" :height="CENTRO - 6" rx="6" />
            <text :x="d.cx" :y="CARA + (d.pie ? 12.5 : CENTRO / 2)" class="pg-fdi">{{ d.n }}</text>
            <text v-if="d.pie" :x="d.cx" :y="CARA + 24" class="pg-estado">{{ d.pie }}</text>
            <line v-if="d.medio && numeros.length > 1" :x1="d.x + ANCHO" :x2="d.x + ANCHO" y1="0" :y2="ALTO" class="pg-media" />
        </g>
    </svg>
</template>
