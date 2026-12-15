<?php

return [

    // Sección informativa «Próximas incorporaciones» del Inicio. Oculta salvo que se active
    // de forma explícita. Solo muestra textos: no habilita ninguna función ni ruta.
    'proximas_incorporaciones' => filter_var(env('MOSTRAR_PROXIMAS_INCORPORACIONES', false), FILTER_VALIDATE_BOOLEAN),

];
