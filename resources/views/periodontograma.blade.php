@php
    $fecha = static fn ($f) => $f ? implode('/', array_reverse(explode('-', $f['fecha']))).' '.$f['hora'] : '';
    $tri = static fn ($v) => $v === null ? '' : ($v ? '+' : '−');
    $estado = ['draft' => 'BORRADOR', 'voided' => 'ANULADA'][$e['estado']] ?? null;
    $cuadrantes = [
        ['Superior derecho', range(18, 11)], ['Superior izquierdo', range(21, 28)],
        ['Inferior derecho', range(48, 41)], ['Inferior izquierdo', range(31, 38)],
    ];
    $filas = ['sondaje' => 'Sondaje', 'recesion' => 'Recesión', 'nic' => 'NIC', 'sangrado' => 'Sangrado', 'placa' => 'Placa', 'supuracion' => 'Supuración'];
    $proporcion = static fn ($r) => $r['registrados'] ? "{$r['con']} de {$r['registrados']} sitios registrados" : 'No registrado';
    // Al detalle numérico van solo los cuadrantes con algún dato; el gráfico muestra las 32 piezas.
    $conDatos = array_filter($cuadrantes, static fn ($c) => array_intersect($c[1], array_keys($piezas)) !== []);
    $sinDatos = array_column(array_udiff($cuadrantes, $conDatos, static fn ($a, $b) => $a[0] <=> $b[0]), 0);
    $grafico = array_map(static fn ($p) => array_diff_key($p, ['nota' => 1]), array_values($piezas));
    $notas = array_filter($piezas, fn ($p) => $p['nota'] !== null);
@endphp
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Tesaia | Periodontograma | Ficha {{ $ficha }}</title>
<style>
@page { size:A4; margin:13mm 12mm 15mm; @bottom-left { content:"Documento confidencial"; font:8pt Arial,sans-serif; color:#455b68 } @bottom-right { content:"Página " counter(page) " de " counter(pages); font:8pt Arial,sans-serif; color:#455b68 } }
* { box-sizing:border-box; -webkit-print-color-adjust:exact; print-color-adjust:exact }
body { margin:auto; max-width:186mm; color:#163448; font:9.5pt/1.4 Arial,sans-serif; overflow-wrap:anywhere }
.arcada { break-inside:avoid; margin-bottom:3mm }
.arcada svg { width:100%; height:auto }
.pg.pgl { font-size:7.5pt; gap:1mm 4mm; margin-bottom:2mm }
.nueva { break-before:page }
button:disabled { opacity:.5; cursor:wait }
button { margin:5mm 0; padding:10px 16px; background:#066e68; color:#fff; border:0; border-radius:5px; cursor:pointer }
h1 { margin:4mm 0 2mm; font-size:17pt; line-height:1.2 }
h2 { margin:0 0 1mm; font-size:9.5pt; color:#066e68 }
.hoja { width:100%; border-collapse:collapse }
.hoja > thead > tr > td, .hoja > tbody > tr > td { padding:0 }
.membrete { display:flex; justify-content:space-between; align-items:center; gap:6mm; padding-bottom:2mm; border-bottom:2px solid #067c78; font-weight:bold; font-size:12pt }
.membrete img { max-height:14mm; max-width:45mm }
.membrete strong { color:#067c78 }
.identidad { padding:1.5mm 0 3mm; font-size:8.5pt; color:#455b68 }
.marca { display:inline-block; margin-left:3mm; padding:0 2mm; border:1.5px solid #a32020; color:#a32020; font-size:10pt; vertical-align:middle }
dl { display:grid; grid-template-columns:repeat(3,1fr); gap:2mm 6mm; margin:0 0 4mm }
dt { font-size:8pt; color:#455b68 } dd { margin:0; font-weight:bold }
.cuadrante { break-inside:avoid; margin-bottom:4mm }
.grilla { table-layout:fixed; width:100%; border-collapse:collapse; font-size:8pt; line-height:1.15; text-align:center }
.grilla th, .grilla td { border:0.5px solid #c3d4da; padding:0.7mm 0; height:4.1mm }
.grilla th:first-child { width:21mm; text-align:left; padding-left:1mm; font-weight:normal }
.grilla .num { font-size:10pt; background:#e8f3f3 }
.grilla .borde { border-left:1.2px solid #58717e }
.grilla .si { color:#a32020; font-weight:bold }
.grilla .ausente { background:repeating-linear-gradient(45deg,#fff,#fff 3px,#dfe6e9 3px,#dfe6e9 4px) }
.grilla small { display:block; font-size:6.5pt; font-weight:normal }
.leyenda { margin:0 0 4mm; font-size:8pt; color:#455b68 }
.texto { white-space:pre-wrap }
.nota { margin:0 0 1mm }
.cierre { break-inside:avoid }
.firma { break-inside:avoid; margin-top:14mm; display:flex; justify-content:flex-end }
.firma span { width:75mm; border-top:1px solid; padding-top:1.5mm; text-align:center }
@media print { button { display:none } }
</style>
@vite('resources/js/periodontograma-impresion.js')
</head>
<body>
<button id="imprimir" disabled onclick="window.print()">Imprimir o guardar como PDF</button>
<table class="hoja">
<thead><tr><td>
    @include('partials.membrete', ['membrete' => $membrete])
    <div class="identidad">{{ $paciente['nombre'] }} {{ $paciente['apellido'] }} · Ficha {{ $ficha }} · Evaluación {{ $e['id'] }} · {{ $fecha($e['evaluado']) }}@if ($estado) · {{ $estado }}@endif</div>
</td></tr></thead>
<tbody><tr><td>
<h1>Periodontograma @if ($estado)<span class="marca">{{ $estado }}</span>@endif</h1>
<dl>
    <div><dt>Paciente</dt><dd>{{ $paciente['nombre'] }} {{ $paciente['apellido'] }}</dd></div>
    <div><dt>Documento</dt><dd>{{ $paciente['documento_numero'] ?? 'No registrado' }}</dd></div>
    <div><dt>Fecha de la evaluación</dt><dd>{{ $fecha($e['evaluado']) }}</dd></div>
    <div><dt>Profesional responsable</dt><dd>{{ $e['profesional']['nombre'] }}</dd></div>
    <div><dt>Sitios sondados</dt><dd>{{ $e['resumen']['sitios_sondados'] }}</dd></div>
    <div><dt>Sondaje mayor</dt><dd>{{ $e['resumen']['sondaje_max'] === null ? 'No registrado' : $e['resumen']['sondaje_max'].' mm' }}</dd></div>
    <div><dt>Sangrado</dt><dd>{{ $proporcion($e['resumen']['sangrado']) }}</dd></div>
    <div><dt>Placa</dt><dd>{{ $proporcion($e['resumen']['placa']) }}</dd></div>
    <div><dt>Supuración</dt><dd>{{ $proporcion($e['resumen']['supuracion']) }}</dd></div>
</dl>
@if ($e['estado'] === 'voided')
    <p><b>Evaluación anulada</b> el {{ $fecha($e['anulado']) }}. Motivo: {{ $e['motivo_anulacion'] }}</p>
@endif
<script type="application/json" id="datos-periodontograma">{!! json_encode($grafico, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>
@foreach (['Arcada superior', 'Arcada inferior'] as $i => $arcada)
<section class="arcada"><h2>{{ $arcada }}</h2><div id="arcada-{{ $i }}"></div></section>
@endforeach
<div id="referencias"></div>
<p class="leyenda">Vista frente al paciente: su derecha a la izquierda. Dientes esquemáticos. Los símbolos identifican el dato registrado, no un diagnóstico.</p>

@if ($conDatos)
<h2 class="nueva">Detalle de mediciones</h2>
<p class="leyenda">Medidas en milímetros. Casilla vacía: no registrado. 0: medido. +: presente. −: evaluado y ausente. NIC: nivel de inserción clínica (sondaje + recesión). D: distal, C: centro, M: mesial. Rayado: pieza ausente. Furcación: V vestibular, L lingual, M mesial, D distal.@if ($sinDatos) Sin datos registrados: {{ mb_strtolower(implode(', ', $sinDatos)) }}.@endif</p>

@foreach ($conDatos as [$titulo, $numeros])
@php
    $izquierda = intdiv($numeros[0], 10) === 1 || intdiv($numeros[0], 10) === 4;
    $orden = $izquierda ? ['D', '', 'M'] : ['M', '', 'D'];
    $sitios = [];
    foreach ($numeros as $n) $sitios[$n] = array_column($piezas[$n]['sitios'] ?? [], null, 'sitio');
@endphp
<section class="cuadrante">
<h2>{{ $titulo }}</h2>
<table class="grilla">
    <tr><th>Pieza</th>@foreach ($numeros as $n)<th class="num borde" colspan="3">{{ $n }}@if (($piezas[$n]['estado'] ?? 'presente') !== 'presente')<small>{{ $piezas[$n]['estado'] }}</small>@endif</th>@endforeach</tr>
    @foreach (['V' => 'Vestibular', 'L' => $numeros[0] < 30 ? 'Palatino' : 'Lingual'] as $cara => $nombreCara)
    <tr><th><b>{{ $nombreCara }}</b></th>@foreach ($numeros as $n)@foreach ($orden as $o)<th @class(['borde' => $loop->first])>{{ $o ?: 'C' }}</th>@endforeach @endforeach</tr>
    @foreach ($filas as $campo => $nombreFila)
    <tr><th>{{ $nombreFila }}</th>@foreach ($numeros as $n)@foreach ($orden as $o)@php $valor = $sitios[$n][$o.$cara][$campo] ?? null; @endphp<td @class(['borde' => $loop->first, 'si' => $valor === true, 'ausente' => ($piezas[$n]['estado'] ?? '') === 'ausente'])>{{ is_int($valor) ? $valor : $tri($valor) }}</td>@endforeach @endforeach</tr>
    @endforeach
    @endforeach
    <tr><th>Movilidad</th>@foreach ($numeros as $n)<td colspan="3" @class(['borde', 'ausente' => ($piezas[$n]['estado'] ?? '') === 'ausente'])>{{ $piezas[$n]['movilidad'] ?? '' }}</td>@endforeach</tr>
    <tr><th>Furcación</th>@foreach ($numeros as $n)<td colspan="3" @class(['borde', 'ausente' => ($piezas[$n]['estado'] ?? '') === 'ausente'])>{{ collect(['V' => 'furca_v', 'L' => 'furca_l', 'M' => 'furca_m', 'D' => 'furca_d'])->filter(fn ($c) => isset($piezas[$n][$c]))->map(fn ($c, $l) => $l.$piezas[$n][$c])->implode(' ') }}</td>@endforeach</tr>
</table>
</section>
@endforeach
@else
<p>Sin mediciones registradas.</p>
@endif

@if ($notas)
<h2>Notas por pieza</h2>
@foreach ($notas as $n => $p)<p class="texto nota"><b>{{ $n }}:</b> {{ $p['nota'] }}</p>@endforeach
@endif
{{-- Un texto corto viaja junto a la firma; uno largo puede ocupar varias hojas. --}}
<div @class(['cierre' => mb_strlen($e['observaciones'] ?? '') < 1200])>
<h2>Observaciones</h2>
<p class="texto">{{ $e['observaciones'] ?? 'Sin observaciones.' }}</p>
<div class="firma"><span>{{ $e['profesional']['nombre'] }}<br>Firma y sello</span></div>
</div>
</td></tr></tbody>
</table>
</body></html>
