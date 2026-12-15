// Dibuja las arcadas en el documento A4 (views/periodontograma.blade.php) con el mismo
// componente de la pantalla. Si no carga, el documento conserva las tablas de valores.
import { createApp } from "vue";
import PeriodontogramaGrafico from "@/Components/Clinica/PeriodontogramaGrafico.vue";
import PeriodontogramaLeyenda from "@/Components/Clinica/PeriodontogramaLeyenda.vue";
import { ARCADAS, aFormulario } from "@/Composables/usePeriodontograma";

const piezas = aFormulario(JSON.parse(document.getElementById("datos-periodontograma").textContent));
ARCADAS.forEach((a, i) => createApp(PeriodontogramaGrafico, { titulo: a.titulo, piezas, numeros: a.piezas }).mount(`#arcada-${i}`));
createApp(PeriodontogramaLeyenda).mount("#referencias");
document.getElementById("imprimir").disabled = false;
