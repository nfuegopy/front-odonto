{{-- Membrete de documentos. `logo` (URL o data URI) queda preparado para cuando cada clínica tenga el suyo. --}}
<div class="membrete">
    <span>@if ($membrete['logo'])<img src="{{ $membrete['logo'] }}" alt="{{ $membrete['clinica'] }}">@else{{ $membrete['clinica'] }}@endif</span>
    <strong>Tesaia</strong>
</div>
