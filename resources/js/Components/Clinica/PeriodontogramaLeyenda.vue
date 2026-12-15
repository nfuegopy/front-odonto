<script setup>
// Referencias del gráfico. Los símbolos se distinguen por forma además de color, para que
// sirvan impresos en blanco y negro.
import "@/../css/periodontograma.css";
</script>

<template>
    <ul class="pg pgl" aria-label="Referencias">
        <li><svg viewBox="0 0 22 14" aria-hidden="true"><rect x="3" y="1" width="16" height="10" class="pg-bolsa" fill="var(--pg-azul-bg)" /><path d="M5,11 L9,1 M10,11 L14,1 M15,11 L18,3" class="pg-bolsa-trama" /><line x1="2" x2="20" y1="12" y2="12" class="pg-fondo" /></svg>Sondaje desde el margen</li>
        <li><svg viewBox="0 0 22 14" aria-hidden="true"><rect x="3" y="1" width="16" height="11" class="pg-estimado" fill="none" /></svg>Sondaje sin recesión registrada (desde el LAC, solo referencia)</li>
        <li><svg viewBox="0 0 22 14" aria-hidden="true"><line x1="1" x2="21" y1="7" y2="7" class="pg-margen" /><circle cx="11" cy="7" r="2.4" class="pg-punto" /></svg>Margen gingival (recesión)</li>
        <li><svg viewBox="0 0 14 14" aria-hidden="true"><circle cx="7" cy="7" r="4.5" class="pg-sangrado" /></svg>Sangrado</li>
        <li><svg viewBox="0 0 14 14" aria-hidden="true"><rect x="3" y="3" width="8" height="8" class="pg-placa" /></svg>Placa</li>
        <li><svg viewBox="0 0 14 14" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" transform="rotate(45 7 7)" class="pg-supuracion" /></svg>Supuración</li>
        <li><svg viewBox="0 0 34 14" aria-hidden="true"><circle cx="6" cy="7" r="3" class="pg-no" /><rect x="14" y="4" width="6" height="6" class="pg-no" /><rect x="25" y="4" width="6" height="6" transform="rotate(45 28 7)" class="pg-no" /></svg>Evaluado: no</li>
        <li><b>·</b>No registrado</li>
        <li><svg viewBox="0 0 14 14" aria-hidden="true"><path d="M7,1 L13,12.5 L1,12.5 Z" class="pg-furca" /></svg>Furcación (grado)</li>
        <li><b>Mov.</b>Movilidad (grado)</li>
        <li><b>LAC</b>Límite amelocementario</li>
    </ul>
</template>
