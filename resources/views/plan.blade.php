<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Tesaia | Plan de tratamiento</title>
<style>
@page { size:A4; margin:17mm }
* { box-sizing:border-box }
body { margin:auto; max-width:176mm; color:#163448; font:10pt/1.45 Arial,sans-serif; overflow-wrap:anywhere }
header,section,footer { display:flex; justify-content:space-between; gap:8mm; align-items:baseline }
header { padding:5mm 0; border-bottom:2px solid #067c78; font-weight:bold; font-size:13pt }
strong { color:#067c78 }
h1 { margin:9mm 0 2mm; font-size:20pt; line-height:1.2 }
small { display:block; color:#455b68; font-size:9pt }
section { margin:7mm 0 }
table { table-layout:fixed; width:100%; border-collapse:collapse; font-size:9pt }
td,th { padding:3mm 1mm; text-align:right; border-bottom:1px solid #c3d4da; vertical-align:top }
th { color:#066e68 }
td:first-child,th:first-child { text-align:left }
thead { display:table-header-group }
thead .identity { text-align:left; font-weight:normal; color:#163448; border-top:1px solid #067c78 }
p,td { white-space:pre-line }
td { white-space:normal }
.notes { white-space:pre-wrap }
.summary { break-inside:avoid }
tr { page-break-inside:avoid }

tr,footer,aside { break-inside:avoid }
aside { text-align:right; margin-top:5mm }
aside b { display:block; font-size:14pt }
footer { margin-top:23mm; font-size:9pt }
footer span { border-top:1px solid; padding:2mm 8mm }
button { margin-top:6mm; padding:10px 16px; background:#066e68; color:white; border:none; border-radius:5px; cursor:pointer }
@media print { button { display:none } }
</style>
</head>
<body>
<button onclick="window.print()">Imprimir o guardar como PDF</button>
<header>{{ $clinic }} <strong>Tesaia</strong></header>
<h1>{{ $p['titulo'] }}</h1>
<small>Plan de tratamiento &middot; Versi&oacute;n {{ $p['version'] }} &middot; {{ $p['creado']['fecha'] ?? '' }}</small>
<section>
<div><small>Paciente &middot; Ficha {{ $record }}</small>{{ $patient['nombre'] }} {{ $patient['apellido'] }}</div>
<div><small>Profesional responsable</small>{{ $p['profesional']['nombre'] ?? '' }}</div>
</section>
<p>{{ $p['observaciones'] ?? '' }}</p>
@php
    $money = static fn ($n) => number_format($n, 0, ',', '.');
    $states = ['pending'=>'Pendiente', 'scheduled'=>'Programado', 'done'=>'Realizado', 'in_progress'=>'En curso'];
@endphp
<table>
<colgroup><col style="width:37%"><col style="width:11%"><col style="width:8%"><col style="width:21%"><col style="width:23%"></colgroup>
<thead>
<tr><th class="identity" colspan="5">{{ $clinic }} · Ficha {{ $record }} · Plan {{ $p['id'] ?? '' }} · v{{ $p['version'] }}</th></tr>
<tr><th>Procedimiento</th><th>Pieza</th><th>Cant.</th><th>Precio unitario</th><th>Importe</th></tr></thead>
<tbody>
@foreach ($p['items'] as $item)
    @continue($item['status'] === 'cancelled')
    <tr>
        <td><b>{{ $item['procedimiento']['name'] ?? '' }}</b>
            <small>{{ $states[$item['status']] ?? '' }} {{ $item['fecha_prevista'] ?? '' }}
            @if ($item['turno_id']) &middot; Turno {{ $item['turno_id'] }} @endif</small>
            <div class="notes">{{ $item['notas'] ?? '' }}</div></td>
        <td>{{ $item['pieza'] ?? '-' }} {{ $item['superficie'] ?? '' }}</td>
        <td>{{ $item['cantidad'] }}</td>
        <td>{{ $money($item['precio_unitario']) }}</td>
        <td>{{ $money($item['subtotal']) }}</td>
    </tr>
@endforeach
</tbody></table>
<div class="summary"><aside>Subtotal {{ $money($p['subtotal']) }} &middot; Descuento {{ $money($p['descuento']) }}
<b>Total {{ $p['moneda'] }} {{ $money($p['total']) }}</b></aside>
<footer>Documento confidencial <span>Firma profesional</span></footer></div>
</body></html>
