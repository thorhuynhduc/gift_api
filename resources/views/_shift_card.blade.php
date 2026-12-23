@php
    $isSensHigh = $emp->sensitivity_level >= 4;
    $badgePers  = $emp->personality_type === 'introvert' ? 'badge-intro' : 'badge-extro';
    $persLabel  = $emp->personality_type === 'introvert' ? 'Hướng nội' : 'Hướng ngoại';
    $sensClass  = $isSensHigh ? 'badge-sens-high' : 'badge-sens-low';
    $scoreBarW  = round($emp->attendance_score * 100);
@endphp

<div class="emp-card {{ $type }}">
    <div class="emp-name">{{ $emp->full_name ?? $emp->name }}</div>
    <div class="emp-meta">
        <span class="badge {{ $badgePers }}">{{ $persLabel }}</span>
        <span class="badge {{ $sensClass }}">NC: {{ $emp->sensitivity_level }}</span>
    </div>
    <div class="score-bar-wrap" title="Chuyên cần: {{ $scoreBarW }}%">
        <div class="score-bar" style="width:{{ $scoreBarW }}%; background: {{ $scoreBarW >= 80 ? '#48bb78' : ($scoreBarW >= 60 ? '#ed8936' : '#fc8181') }}"></div>
    </div>
</div>
