@php
    $pMode = $period['mode'] ?? 'monthly';
    $pMonth = (int) ($period['month'] ?? today()->month);
    $pYear = (int) ($period['year'] ?? today()->year);
    $pStart = $period['start_date'] ?? today()->startOfMonth()->toDateString();
    $pEnd = $period['end_date'] ?? today()->toDateString();
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $years = range(max(2024, today()->year - 2), today()->year + 1);
@endphp

<div x-data="{ mode: '{{ $pMode }}' }" class="flex flex-wrap gap-3 items-end">
    <div>
        <label class="label">Mode Periode</label>
        <select name="period_mode" x-model="mode" class="input w-40">
            <option value="monthly">Bulanan</option>
            <option value="yearly">Tahunan</option>
            <option value="custom">Rentang Kustom</option>
        </select>
    </div>

    <div x-show="mode === 'monthly'">
        <label class="label">Bulan</label>
        <select name="month" class="input w-36" :disabled="mode !== 'monthly'">
            @foreach ($months as $num => $name)
                <option value="{{ $num }}" @selected($pMonth === $num)>{{ $name }}</option>
            @endforeach
        </select>
    </div>

    <div x-show="mode === 'monthly' || mode === 'yearly'">
        <label class="label">Tahun</label>
        <select name="year" class="input w-28" :disabled="mode === 'custom'">
            @foreach ($years as $yr)
                <option value="{{ $yr }}" @selected($pYear === $yr)>{{ $yr }}</option>
            @endforeach
        </select>
    </div>

    <div x-show="mode === 'custom'" x-cloak>
        <label class="label">Mulai Tanggal</label>
        <input type="date" name="start_date" value="{{ $pStart }}" class="input w-40" :disabled="mode !== 'custom'">
    </div>

    <div x-show="mode === 'custom'" x-cloak>
        <label class="label">Sampai Tanggal</label>
        <input type="date" name="end_date" value="{{ $pEnd }}" class="input w-40" :disabled="mode !== 'custom'">
    </div>
</div>

