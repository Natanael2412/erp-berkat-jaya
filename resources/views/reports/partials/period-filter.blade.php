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

<div x-data="{ mode: '{{ $pMode }}' }" class="flex w-full flex-wrap items-end gap-3 sm:w-auto">
    <div class="w-full sm:w-40">
        <label class="label">Mode Periode</label>
        <select name="period_mode" x-model="mode" class="input w-full">
            <option value="monthly">Bulanan</option>
            <option value="yearly">Tahunan</option>
            <option value="custom">Rentang Kustom</option>
        </select>
    </div>

    <div x-show="mode === 'monthly'" class="w-full sm:w-36">
        <label class="label">Bulan</label>
        <select name="month" class="input w-full" :disabled="mode !== 'monthly'">
            @foreach ($months as $num => $name)
                <option value="{{ $num }}" @selected($pMonth === $num)>{{ $name }}</option>
            @endforeach
        </select>
    </div>

    <div x-show="mode === 'monthly' || mode === 'yearly'" class="w-full sm:w-28">
        <label class="label">Tahun</label>
        <select name="year" class="input w-full" :disabled="mode === 'custom'">
            @foreach ($years as $yr)
                <option value="{{ $yr }}" @selected($pYear === $yr)>{{ $yr }}</option>
            @endforeach
        </select>
    </div>

    <div x-show="mode === 'custom'" x-cloak class="w-full sm:w-40">
        <label class="label">Mulai Tanggal</label>
        <input type="date" name="start_date" value="{{ $pStart }}" class="input w-full" :disabled="mode !== 'custom'">
    </div>

    <div x-show="mode === 'custom'" x-cloak class="w-full sm:w-40">
        <label class="label">Sampai Tanggal</label>
        <input type="date" name="end_date" value="{{ $pEnd }}" class="input w-full" :disabled="mode !== 'custom'">
    </div>
</div>

