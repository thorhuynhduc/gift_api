<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch Trực Ca - Shop Hoa</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            padding: 24px;
            color: #333;
        }

        h1 {
            text-align: center;
            margin-bottom: 8px;
            font-size: 1.6rem;
            color: #2d3748;
        }

        .subtitle {
            text-align: center;
            color: #718096;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        /* Filter form */
        .filter-form {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .filter-form label { font-size: 0.9rem; align-self: center; }
        .filter-form input[type=number] {
            width: 60px;
            padding: 6px 8px;
            border: 1px solid #cbd5e0;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        .filter-form button {
            padding: 7px 18px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .filter-form button:hover { background: #5a67d8; }

        /* Legend */
        .legend {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 0.85rem;
        }
        .legend-item { display: flex; align-items: center; gap: 6px; }
        .legend-box {
            width: 18px; height: 18px; border-radius: 4px;
            border: 1px solid rgba(0,0,0,0.15);
        }
        .senior-bg { background: #bee3f8; }
        .junior-bg { background: #c6f6d5; }

        /* Schedule table */
        .schedule-wrapper { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            min-width: 700px;
        }

        thead th {
            background: #4a5568;
            color: #fff;
            padding: 12px 8px;
            text-align: center;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }
        thead th.weekend { background: #2d3748; }

        tbody td {
            vertical-align: top;
            padding: 10px 8px;
            border: 1px solid #e2e8f0;
            min-width: 120px;
        }

        /* Employee card */
        .emp-card {
            border-radius: 6px;
            padding: 6px 8px;
            margin-bottom: 6px;
            font-size: 0.82rem;
            line-height: 1.5;
            border-left: 4px solid transparent;
        }
        .emp-card:last-child { margin-bottom: 0; }

        .emp-card.senior {
            background: #ebf8ff;
            border-left-color: #3182ce;
        }
        .emp-card.junior {
            background: #f0fff4;
            border-left-color: #38a169;
        }

        .emp-name { font-weight: 600; color: #2d3748; }
        .emp-meta { color: #718096; font-size: 0.78rem; margin-top: 2px; }

        .badge {
            display: inline-block;
            font-size: 0.7rem;
            padding: 1px 5px;
            border-radius: 99px;
            font-weight: 600;
            margin-right: 3px;
        }
        .badge-intro { background: #e9d8fd; color: #6b46c1; }
        .badge-extro { background: #feebc8; color: #c05621; }
        .badge-sens-high { background: #fed7d7; color: #c53030; }
        .badge-sens-low  { background: #c6f6d5; color: #276749; }

        .score-bar-wrap {
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            margin-top: 4px;
        }
        .score-bar {
            height: 4px;
            border-radius: 2px;
            background: #48bb78;
            transition: width 0.3s;
        }

        .empty-cell {
            color: #a0aec0;
            font-size: 0.8rem;
            text-align: center;
            padding: 6px 0;
        }

        /* Row labels */
        .row-label {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 8px 8px 4px;
            color: #4a5568;
        }

        .section-sep td {
            background: #f7fafc;
            border-top: 2px solid #e2e8f0;
        }
    </style>
</head>
<body>

<h1>🌸 Lịch Trực Ca – Shop Hoa</h1>
<p class="subtitle">
    Xếp tự động: {{ $seniorsPerDay }} Thợ Chính / {{ $juniorsPerDay }} Thợ Phụ mỗi ngày
</p>

<form class="filter-form" method="GET">
    <label>Thợ Chính/ngày:</label>
    <input type="number" name="seniors" value="{{ $seniorsPerDay }}" min="1" max="10">
    <label>Thợ Phụ/ngày:</label>
    <input type="number" name="juniors" value="{{ $juniorsPerDay }}" min="1" max="10">
    <button type="submit">Tạo Lịch</button>
</form>

<div class="legend">
    <div class="legend-item">
        <div class="legend-box senior-bg"></div>
        <span>Thợ Chính (Senior)</span>
    </div>
    <div class="legend-item">
        <div class="legend-box junior-bg"></div>
        <span>Thợ Phụ (Junior)</span>
    </div>
</div>

@php
    $dayLabels = [
        'Mon' => 'Thứ 2', 'Tue' => 'Thứ 3', 'Wed' => 'Thứ 4',
        'Thu' => 'Thứ 5', 'Fri' => 'Thứ 6', 'Sat' => 'Thứ 7', 'Sun' => 'CN',
    ];
    $weekends = ['Sat', 'Sun'];
@endphp

<div class="schedule-wrapper">
<table>
    <thead>
        <tr>
            <th style="width:80px">Loại</th>
            @foreach($schedule as $day => $shifts)
                <th class="{{ in_array($day, $weekends) ? 'weekend' : '' }}">
                    {{ $dayLabels[$day] ?? $day }}
                    @if(in_array($day, $weekends))
                        <br><span style="font-size:0.75rem;opacity:0.75">🔥 Bận</span>
                    @endif
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        {{-- ROW: Thợ Chính --}}
        <tr class="section-sep">
            <td class="row-label" style="background:#ebf8ff;color:#2b6cb0">Thợ<br>Chính</td>
            @foreach($schedule as $day => $shifts)
                <td>
                    @forelse($shifts['seniors'] as $emp)
                        @include('_shift_card', ['emp' => $emp, 'type' => 'senior'])
                    @empty
                        <div class="empty-cell">— Thiếu —</div>
                    @endforelse
                </td>
            @endforeach
        </tr>

        {{-- ROW: Thợ Phụ --}}
        <tr class="section-sep">
            <td class="row-label" style="background:#f0fff4;color:#276749">Thợ<br>Phụ</td>
            @foreach($schedule as $day => $shifts)
                <td>
                    @forelse($shifts['juniors'] as $emp)
                        @include('_shift_card', ['emp' => $emp, 'type' => 'junior'])
                    @empty
                        <div class="empty-cell">— Thiếu —</div>
                    @endforelse
                </td>
            @endforeach
        </tr>
    </tbody>
</table>
</div>

</body>
</html>
