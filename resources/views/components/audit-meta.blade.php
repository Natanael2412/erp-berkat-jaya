@props(['model', 'creator' => null])

@php
    $createdAt = $model?->created_at;
    $updatedAt = $model?->updated_at;

    $creatorUser = $creator
        ?? (method_exists($model, 'creator') ? $model->creator : null)
        ?? (method_exists($model, 'cashier') ? $model->cashier : null)
        ?? (method_exists($model, 'receiver') ? $model->receiver : null);

    if (! $creatorUser && $model && $model->exists && method_exists($model, 'auditLogs')) {
        $firstLog = $model->auditLogs()->where('action', 'created')->with('user')->first();
        $creatorUser = $firstLog?->user;
    }

    $updaterUser = ($model && method_exists($model, 'updater') && $model->updated_by)
        ? $model->updater
        : null;
@endphp

@if($model && $model->exists)
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-slate-500']) }}>
        <span>
            Dibuat oleh <strong class="text-slate-700">{{ $creatorUser?->name ?? 'Sistem' }}</strong>
            @if($createdAt)
                <span class="font-mono">({{ $createdAt->format('d/m/Y H:i') }})</span>
            @endif
        </span>
        @if($updaterUser)
            <span class="text-slate-300">·</span>
            <span>
                Diubah oleh <strong class="text-slate-700">{{ $updaterUser->name }}</strong>
                @if($updatedAt)
                    <span class="font-mono">({{ $updatedAt->format('d/m/Y H:i') }})</span>
                @endif
            </span>
        @endif
    </div>
@endif

