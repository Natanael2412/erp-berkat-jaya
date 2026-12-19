<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Point of Sales (POS) · Toko Listrik Berkat Jaya</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-100 text-slate-800 min-h-screen overflow-x-hidden select-none transition-colors duration-200"
          x-data="posSystem()"
          :class="{ 'pos-dark': darkMode }"
          @keydown.window.f2.prevent="checkout()"
          @keydown.window.f4.prevent="$refs.searchInput.focus()"
          @keydown.window.escape.prevent="if(cart.length > 0 && confirm('Kosongkan keranjang belanja?')) cart = []">

        {{-- Header Bar (R6: Tanpa nominal omzet harian; R4: Responsif mobile/tablet/desktop) --}}
        <header class="sticky top-0 z-30 bg-brand-ink text-white px-4 sm:px-5 py-3 flex flex-wrap justify-between items-center gap-2 shadow-md border-b border-white/10">
            <div class="flex items-center gap-3 min-w-0">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-400 ring-1 ring-emerald-400/25">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 2L4.5 13.5H11.5L10.5 22L19.5 10.5H12.5L13 2Z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="truncate text-base sm:text-lg font-black tracking-tight leading-none text-white">Point of Sales (POS) · Berkat Jaya</h1>
                    <span class="hidden sm:inline text-[11px] text-slate-400 font-medium">Point of Sales (POS) Toko Listrik &amp; Instalasi</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 text-xs font-semibold">
                <div class="flex items-center gap-2 sm:gap-3 bg-white/10 px-2.5 sm:px-3 py-1.5 rounded-lg border border-white/10">
                    <span class="text-slate-300">Kasir: <strong class="text-white">{{ auth()->user()->name }}</strong></span>
                    <span class="text-slate-500">|</span>
                    <span class="text-emerald-400"><strong>{{ $todayCount ?? 0 }}</strong> Transaksi Hari Ini</span>
                </div>

                {{-- Toggle Mode Malam / Terang --}}
                <button type="button"
                        @click="toggleDarkMode()"
                        :title="darkMode ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Malam (Nyaman di Mata)'"
                        :class="darkMode ? 'bg-amber-400/15 border-amber-400/40 text-amber-200 hover:bg-amber-400/25' : 'bg-white/10 border-white/10 text-slate-200 hover:bg-white/15'"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border transition">
                    <svg x-show="!darkMode" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
                    </svg>
                    <svg x-show="darkMode" x-cloak class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                    </svg>
                    <span class="hidden md:inline" x-text="darkMode ? 'Mode Terang' : 'Mode Malam'"></span>
                </button>

                {{-- Toggle Mode Ringkas --}}
                <button type="button"
                        @click="toggleCompactMode()"
                        :title="compactMode ? 'Beralih ke Tampilan Standar' : 'Beralih ke Tampilan Ringkas (Lebih Banyak Produk)'"
                        :class="compactMode ? 'bg-teal-500/25 border-teal-400/50 text-teal-200 hover:bg-teal-500/35' : 'bg-white/10 border-white/10 text-slate-200 hover:bg-white/15'"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border transition">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1" />
                        <rect x="14" y="3" width="7" height="7" rx="1" />
                        <rect x="3" y="14" width="7" height="7" rx="1" />
                        <rect x="14" y="14" width="7" height="7" rx="1" />
                    </svg>
                    <span class="hidden md:inline">Ringkas</span>
                </button>

                @if(auth()->user()->hasRole('owner', 'admin'))
                    <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition flex items-center gap-1">
                        <span>&larr; Dashboard</span>
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-600/20 hover:bg-red-600 text-red-200 hover:text-white border border-red-500/30 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        {{-- Main Responsive Layout (R4: 2 kolom di lg:, vertikal + sticky bar di < lg) --}}
        <div class="flex flex-col lg:flex-row lg:h-[calc(100vh-61px)] lg:overflow-hidden pb-24 lg:pb-0">

            {{-- Bagian Kiri: Katalog & Pencarian Produk --}}
            <div class="pos-surface w-full lg:w-7/12 xl:w-8/12 p-3 sm:p-4 flex flex-col bg-white border-b lg:border-b-0 lg:border-r border-slate-200 lg:overflow-hidden transition-colors">

                {{-- Search & Shortcut Header --}}
                <div class="mb-2.5 flex flex-wrap items-center gap-2 sm:gap-3">
                    <div class="relative flex-1 min-w-[200px]">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text"
                               x-ref="searchInput"
                               x-model="searchQuery"
                               @keydown.enter.prevent="handleBarcodeScan"
                               placeholder="[F4] Cari nama produk, kode SKU, atau SKU Batch Rol..."
                               class="pos-input w-full pl-10 pr-8 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-medium focus:bg-white focus:border-brand-teal focus:ring-2 focus:ring-brand-teal/20 transition">
                        <button type="button"
                                x-show="searchQuery.trim() !== ''"
                                x-cloak
                                @click="searchQuery = ''; $refs.searchInput.focus()"
                                title="Bersihkan pencarian"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <span class="pos-text-sub text-xs text-slate-400 font-semibold hidden xl:inline-block">
                        Tekan <kbd class="pos-chip px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono text-[10px]">Enter</kbd> untuk scan otomatis
                    </span>
                </div>

                {{-- Quick Category Filter Pills --}}
                <div class="mb-3 flex items-center gap-1.5 overflow-x-auto pb-1">
                    <template x-for="cat in categories" :key="cat.key">
                        <button type="button"
                                @click="categoryFilter = cat.key"
                                :class="categoryFilter === cat.key
                                    ? 'bg-brand-teal text-white border-brand-teal font-bold shadow-sm'
                                    : 'pos-chip bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 font-semibold'"
                                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs transition">
                            <span x-text="cat.label"></span>
                            <span class="text-[10px] font-mono px-1.5 py-0.2 rounded-full"
                                  :class="categoryFilter === cat.key ? 'bg-white/20 text-white' : 'bg-black/5 opacity-75'"
                                  x-text="categoryCount(cat.key)"></span>
                        </button>
                    </template>
                </div>

                {{-- Product Grid --}}
                <div class="flex-1 lg:overflow-y-auto pr-0.5 grid content-start"
                     :class="compactMode ? 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-2' : 'grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3'">
                    <template x-for="product in filteredProducts" :key="product.id">
                        <div @click="addToCart(product)"
                             :class="compactMode ? 'p-2.5' : 'p-3.5'"
                             class="pos-card rounded-xl border border-slate-200 hover:border-brand-teal bg-white hover:bg-teal-50/20 cursor-pointer shadow-sm hover:shadow transition-all flex flex-col justify-between group">

                            <div>
                                <div class="flex items-center justify-between gap-1 text-[11px] text-slate-500 mb-1">
                                    <span class="pos-chip font-mono bg-slate-100 px-1.5 py-0.5 rounded text-[10px] group-hover:bg-teal-100 text-slate-700 transition truncate" x-text="product.sku"></span>
                                    <template x-if="product.has_rolls">
                                        <span class="shrink-0 text-[10px] font-bold text-teal-700 bg-teal-50 px-1.5 py-0.5 rounded border border-teal-200" x-text="product.batches.length + ' Rol'"></span>
                                    </template>
                                </div>
                                <h3 class="pos-text-main font-bold text-slate-900 line-clamp-2 leading-snug group-hover:text-brand-teal transition"
                                    :class="compactMode ? 'text-xs' : 'text-sm'"
                                    x-text="product.name"></h3>

                                <template x-if="product.has_rolls && product.batches.length > 0 && !compactMode">
                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        <template x-for="b in product.batches.slice(0, 3)" :key="b.id">
                                            <span class="pos-chip text-[10px] font-mono bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded" x-text="b.batch_sku.split('-').pop() + ': ' + b.remaining_qty + product.base_unit_code"></span>
                                        </template>
                                        <template x-if="product.batches.length > 3">
                                            <span class="pos-text-sub text-[10px] text-slate-400" x-text="'+' + (product.batches.length - 3) + ' rol'"></span>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <div class="pos-border border-t border-slate-100 flex items-end justify-between gap-1.5"
                                 :class="compactMode ? 'mt-2 pt-1.5' : 'mt-3 pt-2'">
                                <div class="min-w-0">
                                    <div x-show="!compactMode" class="pos-text-sub text-[11px] text-slate-400">Harga Satuan:</div>
                                    <div class="font-extrabold text-brand-teal truncate" :class="compactMode ? 'text-xs' : 'text-sm'">
                                        Rp <span x-text="formatNumber(product.default_price)"></span>
                                        <span class="pos-text-sub text-[10px] text-slate-500 font-normal">/<span x-text="product.base_unit"></span></span>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="inline-block px-1.5 py-0.5 rounded-md font-semibold"
                                          :class="[
                                              compactMode ? 'text-[10px]' : 'text-[11px] px-2',
                                              product.stock > 10 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (product.stock > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-red-50 text-red-700 border border-red-200')
                                          ]">
                                        <span x-show="!compactMode">Stok: </span><span x-text="product.formatted_stock"></span>
                                    </span>
                                </div>
                            </div>

                        </div>
                    </template>

                    <div x-show="filteredProducts.length === 0" class="col-span-full py-16 text-center pos-text-sub text-slate-400 text-sm space-y-2">
                        <p>
                            Produk tidak ditemukan
                            <template x-if="searchQuery.trim() !== ''">
                                <span> dengan kata kunci "<span class="pos-text-main font-bold text-slate-600" x-text="searchQuery"></span>"</span>
                            </template>
                            <template x-if="categoryFilter !== 'all'">
                                <span> pada kategori ini</span>
                            </template>.
                        </p>
                        <button type="button"
                                @click="searchQuery = ''; categoryFilter = 'all'"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-teal/10 text-brand-teal hover:bg-brand-teal/20 text-xs font-bold transition">
                            Tampilkan Semua Produk
                        </button>
                    </div>
                </div>

            </div>

            {{-- Bagian Kanan (di bawah pada mobile/tablet): Keranjang POS & Pembayaran --}}
            <div id="pos-cart" class="pos-surface-muted w-full lg:w-5/12 xl:w-4/12 bg-slate-50 flex flex-col justify-between lg:h-full lg:border-l border-slate-200 shadow-lg transition-colors">

                {{-- Cart Header --}}
                <div class="pos-surface p-4 bg-white border-b border-slate-200 flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-2">
                        <span class="pos-text-main text-base font-bold text-slate-900">Keranjang Belanja</span>
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-brand-teal/15 text-brand-teal" x-text="cart.length + ' item'"></span>
                    </div>
                    <button type="button"
                            x-show="cart.length > 0"
                            @click="if(confirm('Kosongkan keranjang?')) cart = []"
                            class="text-xs text-red-500 hover:text-red-400 font-semibold hover:underline">
                        Kosongkan [Esc]
                    </button>
                </div>

                {{-- Cart Items List (R7: stabil pakai :key="item.uid") --}}
                <div class="flex-1 lg:overflow-y-auto" :class="compactMode ? 'p-2 space-y-1.5' : 'p-3 space-y-2.5'">
                    <template x-for="(item, index) in cart" :key="item.uid">
                        <div class="pos-surface bg-white rounded-xl border border-slate-200/90 shadow-sm relative group"
                             :class="compactMode ? 'p-2.5' : 'p-3'">

                            {{-- Remove Button --}}
                            <button type="button"
                                    @click="removeFromCart(index)"
                                    class="absolute top-2.5 right-2.5 w-6 h-6 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-500/10 flex items-center justify-center font-bold text-sm transition"
                                    title="Hapus baris">
                                &times;
                            </button>

                            {{-- Product Title --}}
                            <div class="pr-6">
                                <div class="pos-text-main font-bold text-slate-900 text-xs sm:text-sm line-clamp-1" x-text="item.name"></div>
                                <div class="pos-text-sub text-[11px] text-slate-400 font-mono mt-0.5" x-text="item.sku"></div>
                            </div>

                            {{-- Pilihan Batch / Rol Fisik (Khusus Kabel Rol) --}}
                            <template x-if="item.available_batches && item.available_batches.length > 0">
                                <div class="pos-border mt-2 pt-2 border-t border-slate-100">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-teal-600 mb-1">
                                        Pilih Rol Fisik (Batch SKU):
                                    </label>
                                    <select :value="item.product_batch_id"
                                            @change="onBatchChanged(item, $event.target.value)"
                                            class="pos-input w-full text-xs py-1 px-2 border border-teal-300 rounded-lg bg-teal-50/50 font-mono font-semibold text-teal-900 focus:ring-1 focus:ring-brand-teal focus:border-brand-teal">
                                        <template x-for="b in item.available_batches" :key="b.id">
                                            <option :value="b.id"
                                                    :selected="Number(b.id) === Number(item.product_batch_id)"
                                                    x-text="b.batch_sku + ' (Sisa: ' + b.remaining_qty + ' ' + item.base_unit + ')'">
                                            </option>
                                        </template>
                                    </select>
                                </div>
                            </template>

                            {{-- Unit Dropdown & Pricing (R7: reactive unit switch with Number() matching) --}}
                            <div class="mt-2.5 flex items-center justify-between gap-2">
                                <div class="flex-1">
                                    <template x-if="item.available_units.length > 1">
                                        <select :value="item.product_unit_id"
                                                @change="onUnitChanged(item, $event.target.value)"
                                                class="pos-input w-full text-xs py-1 px-2 border border-slate-300 rounded-lg bg-slate-50 font-semibold text-slate-700 focus:ring-1 focus:ring-brand-teal focus:border-brand-teal">
                                            <template x-for="u in item.available_units" :key="u.id">
                                                <option :value="u.id"
                                                        :selected="Number(u.id) === Number(item.product_unit_id)"
                                                        x-text="u.name + ' (' + u.formatted_price + ')'">
                                                </option>
                                            </template>
                                        </select>
                                    </template>
                                    <template x-if="item.available_units.length <= 1">
                                        <span class="pos-chip text-xs font-semibold text-slate-600 bg-slate-100 px-2 py-1 rounded-md" x-text="item.unit_name"></span>
                                    </template>
                                </div>

                                <div class="text-right shrink-0">
                                    <span class="pos-text-sub text-xs font-bold text-slate-600">@ Rp <span x-text="formatNumber(item.price)"></span></span>
                                </div>
                            </div>

                            {{-- Qty Counter & Subtotal --}}
                            <div class="pos-border mt-2.5 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div class="pos-border flex items-center border border-slate-300 rounded-lg overflow-hidden">
                                    <button type="button"
                                            @click="updateQty(index, -1)"
                                            class="pos-chip w-7 h-7 flex items-center justify-center font-bold bg-slate-50 text-slate-600 hover:bg-slate-200 transition">
                                        -
                                    </button>

                                    <input type="number"
                                           x-model.number="item.qty"
                                           @input="validateItemQty(item)"
                                           @change="validateItemQty(item)"
                                           step="1"
                                           min="1"
                                           class="pos-input w-16 h-7 text-center border-0 p-0 text-xs font-bold text-slate-900 bg-white focus:ring-0">

                                    <button type="button"
                                            @click="updateQty(index, 1)"
                                            class="pos-chip w-7 h-7 flex items-center justify-center font-bold bg-slate-50 text-slate-600 hover:bg-slate-200 transition">
                                        +
                                    </button>
                                </div>

                                <div class="pos-text-sub text-[11px] text-slate-400 font-medium truncate">
                                    <span x-text="item.unit_name"></span>
                                    <span x-show="item.factor > 1" x-text="'(×' + item.factor + ')'"></span>
                                </div>

                                <div class="pos-text-main text-right font-black text-sm text-slate-900 shrink-0">
                                    Rp <span x-text="formatNumber(itemSubtotal(item))"></span>
                                </div>
                            </div>

                        </div>
                    </template>

                    {{-- Empty State --}}
                    <div x-show="cart.length === 0" class="py-12 lg:py-16 text-center pos-text-sub text-slate-400 text-sm">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-200/70 pos-chip text-slate-400">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 10.4a2 2 0 001.95 1.6h8.9a2 2 0 001.94-1.52L21.5 8H6.2" />
                                <circle cx="9.5" cy="19.5" r="1.5" />
                                <circle cx="17.5" cy="19.5" r="1.5" />
                            </svg>
                        </div>
                        <p class="pos-text-main font-semibold text-slate-600">Keranjang Masih Kosong</p>
                        <p class="pos-text-sub text-xs text-slate-400 mt-1">Klik produk di katalog atau scan barcode SKU</p>
                    </div>
                </div>

                {{-- Payment Panel (Bawah) --}}
                <div class="pos-surface p-4 bg-white border-t border-slate-200 shadow-md space-y-3.5">

                    <div class="flex items-baseline justify-between gap-2">
                        <span class="pos-text-sub text-xs font-bold uppercase tracking-wider text-slate-500">Total Pembayaran</span>
                        <div class="text-2xl font-black text-brand-teal">
                            Rp <span x-text="formatNumber(totalAmount)"></span>
                        </div>
                    </div>

                    {{-- Metode Pembayaran --}}
                    <div>
                        <label class="pos-text-sub block text-xs font-bold text-slate-600 mb-1">Metode Pembayaran</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button"
                                    @click="paymentMethod = 'cash'"
                                    :class="paymentMethod === 'cash' ? 'bg-brand-teal text-white font-bold border-brand-teal' : 'pos-chip bg-slate-50 text-slate-700 hover:bg-slate-100 border-slate-300'"
                                    class="py-2 text-xs rounded-xl border transition text-center">
                                Tunai / Cash
                            </button>
                            <button type="button"
                                    @click="paymentMethod = 'transfer'"
                                    :class="paymentMethod === 'transfer' ? 'bg-brand-teal text-white font-bold border-brand-teal' : 'pos-chip bg-slate-50 text-slate-700 hover:bg-slate-100 border-slate-300'"
                                    class="py-2 text-xs rounded-xl border transition text-center">
                                Transfer Bank
                            </button>
                            <button type="button"
                                    @click="paymentMethod = 'qris'"
                                    :class="paymentMethod === 'qris' ? 'bg-brand-teal text-white font-bold border-brand-teal' : 'pos-chip bg-slate-50 text-slate-700 hover:bg-slate-100 border-slate-300'"
                                    class="py-2 text-xs rounded-xl border transition text-center">
                                QRIS
                            </button>
                        </div>
                    </div>

                    {{-- Input Referensi Pembayaran (Transfer / QRIS) — Zero-Bottleneck tanpa wajib upload bukti --}}
                    <div x-show="paymentMethod !== 'cash'" x-cloak class="pos-border space-y-1 pt-1 border-t border-slate-100">
                        <label class="pos-text-sub block text-xs font-bold text-slate-600">No. Referensi (Transfer/QRIS)</label>
                        <input type="text"
                               x-model="paymentReference"
                               maxlength="100"
                               placeholder="Opsional: No. Ref / RRN (bukti bisa diunggah saat closing)"
                               class="pos-input w-full py-1.5 px-2.5 border border-slate-300 rounded-lg text-xs font-mono font-medium text-slate-900 focus:ring-1 focus:ring-brand-teal focus:border-brand-teal">
                    </div>

                    {{-- Input Uang Tunai & Kembalian (Khusus Tunai) --}}
                    <div x-show="paymentMethod === 'cash'" class="pos-border space-y-2 pt-1 border-t border-slate-100">
                        <div class="flex items-center justify-between gap-3">
                            <label class="pos-text-sub text-xs font-bold text-slate-600">Uang Diterima (Rp):</label>
                            <input type="number"
                                   x-model.number="amountPaid"
                                   min="0"
                                   step="1000"
                                   placeholder="0"
                                   class="pos-input w-36 text-right py-1.5 px-2.5 border border-slate-300 rounded-lg text-sm font-bold text-slate-900 focus:ring-1 focus:ring-brand-teal focus:border-brand-teal">
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <button type="button" @click="amountPaid = totalAmount" class="pos-chip px-2 py-1 bg-slate-100 hover:bg-slate-200 rounded text-slate-700 font-semibold transition">Uang Pas</button>
                            <button type="button" @click="amountPaid = 50000" class="pos-chip px-2 py-1 bg-slate-100 hover:bg-slate-200 rounded text-slate-700 transition">50.000</button>
                            <button type="button" @click="amountPaid = 100000" class="pos-chip px-2 py-1 bg-slate-100 hover:bg-slate-200 rounded text-slate-700 transition">100.000</button>
                            <button type="button" @click="amountPaid = 200000" class="pos-chip px-2 py-1 bg-slate-100 hover:bg-slate-200 rounded text-slate-700 transition">200.000</button>
                            <button type="button" @click="amountPaid = 500000" class="pos-chip px-2 py-1 bg-slate-100 hover:bg-slate-200 rounded text-slate-700 transition">500.000</button>
                        </div>

                        <div class="flex items-baseline justify-between pt-1">
                            <span class="pos-text-sub text-xs font-semibold text-slate-500">Kembalian:</span>
                            <span class="text-sm font-black" :class="changeAmount >= 0 ? 'text-emerald-500' : 'text-red-500'">
                                Rp <span x-text="formatNumber(changeAmount >= 0 ? changeAmount : 0)"></span>
                            </span>
                        </div>
                    </div>

                    {{-- Tombol Checkout F2 --}}
                    <button type="button"
                            @click="checkout()"
                            :disabled="cart.length === 0 || isProcessing || (paymentMethod === 'cash' && amountPaid < totalAmount)"
                            class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-brand-teal to-emerald-700 hover:from-teal-700 hover:to-emerald-800 disabled:from-slate-400/50 disabled:to-slate-400/50 disabled:cursor-not-allowed text-white font-extrabold text-sm uppercase tracking-wide shadow-md transition-all">
                        <span x-show="!isProcessing">[F2] Bayar &amp; Cetak Struk</span>
                        <span x-show="isProcessing" class="inline-flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            Memproses Transaksi...
                        </span>
                    </button>

                </div>

            </div>

        </div>

        {{-- Sticky Bottom Cart Summary Bar untuk Mobile & Tablet (< lg) --}}
        <div class="pos-surface lg:hidden fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur px-4 py-3 shadow-lg">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <div class="pos-text-sub text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        Keranjang (<span x-text="cart.length"></span> item)
                    </div>
                    <div class="font-mono text-base font-black text-brand-teal">
                        Rp <span x-text="formatNumber(totalAmount)"></span>
                    </div>
                </div>
                <button type="button"
                        @click="document.getElementById('pos-cart').scrollIntoView({ behavior: 'smooth' })"
                        class="rounded-xl bg-brand-teal px-4 py-2.5 text-xs font-extrabold uppercase tracking-wide text-white shadow hover:bg-teal-700 transition">
                    Lihat Keranjang &amp; Bayar
                </button>
            </div>
        </div>

        {{-- POS JavaScript Logic --}}
        <script>
            function posSystem() {
                const readPref = (key) => {
                    try { return localStorage.getItem(key) === '1'; } catch (e) { return false; }
                };

                return {
                    searchQuery: '',
                    categoryFilter: 'all',
                    darkMode: readPref('pos_dark_mode'),
                    compactMode: readPref('pos_compact_mode'),
                    categories: [
                        { key: 'all', label: 'Semua' },
                        { key: 'kabel', label: 'Kabel' },
                        { key: 'lampu', label: 'Lampu' },
                        { key: 'saklar', label: 'Saklar & Stop Kontak' },
                        { key: 'mcb', label: 'MCB' },
                        { key: 'aksesoris', label: 'Pipa & Aksesoris' }
                    ],
                    products: @json($products),
                    cart: [],
                    cartSeq: 0,
                    paymentMethod: 'cash',
                    paymentReference: '',
                    amountPaid: 0,
                    isProcessing: false,

                    init() {
                        this.$nextTick(() => {
                            if (this.$refs.searchInput && window.innerWidth >= 1024) {
                                this.$refs.searchInput.focus();
                            }
                        });
                    },

                    toggleDarkMode() {
                        this.darkMode = !this.darkMode;
                        try { localStorage.setItem('pos_dark_mode', this.darkMode ? '1' : '0'); } catch (e) {}
                    },

                    toggleCompactMode() {
                        this.compactMode = !this.compactMode;
                        try { localStorage.setItem('pos_compact_mode', this.compactMode ? '1' : '0'); } catch (e) {}
                    },

                    productCategory(p) {
                        const sku = (p.sku || '').toUpperCase();
                        const name = (p.name || '').toLowerCase();
                        if (sku.startsWith('KBL') || p.has_rolls || (name.includes('kabel') && !name.includes('stop kontak'))) return 'kabel';
                        if (sku.startsWith('LMP') || name.includes('lampu') || name.includes('led') || name.includes('fitting')) return 'lampu';
                        if (sku.startsWith('MCB') || name.includes('mcb') || name.includes('elcb') || name.includes('panel')) return 'mcb';
                        if (sku.startsWith('SKL') || sku.startsWith('STK') || name.includes('saklar') || name.includes('stop kontak') || name.includes('steker')) return 'saklar';
                        return 'aksesoris';
                    },

                    categoryCount(key) {
                        if (key === 'all') return this.products.length;
                        return this.products.filter(p => this.productCategory(p) === key).length;
                    },

                    get filteredProducts() {
                        let list = this.products;
                        if (this.categoryFilter !== 'all') {
                            list = list.filter(p => this.productCategory(p) === this.categoryFilter);
                        }
                        if (!this.searchQuery || this.searchQuery.trim() === '') {
                            return list;
                        }
                        const q = this.searchQuery.toLowerCase().trim();
                        return list.filter(p =>
                            (p.name && p.name.toLowerCase().includes(q)) ||
                            (p.sku && p.sku.toLowerCase().includes(q)) ||
                            (p.batches && p.batches.some(b => b.batch_sku.toLowerCase().includes(q)))
                        );
                    },

                    handleBarcodeScan() {
                        if (!this.searchQuery || this.searchQuery.trim() === '') return;
                        const q = this.searchQuery.toLowerCase().trim();

                        for (const p of this.products) {
                            if (p.batches && p.batches.length > 0) {
                                const matchedBatch = p.batches.find(b => b.batch_sku.toLowerCase() === q);
                                if (matchedBatch) {
                                    this.addToCart(p, matchedBatch.id);
                                    this.searchQuery = '';
                                    return;
                                }
                            }
                        }

                        const exactSku = this.products.find(p => p.sku && p.sku.toLowerCase() === q);
                        if (exactSku) {
                            this.addToCart(exactSku);
                            this.searchQuery = '';
                            return;
                        }

                        if (this.filteredProducts.length === 1) {
                            this.addToCart(this.filteredProducts[0]);
                            this.searchQuery = '';
                        }
                    },

                    addToCart(product, preferredBatchId = null) {
                        const defaultUnitId = Number(product.default_unit_id || (product.units && product.units[0] ? product.units[0].id : 0));
                        const selectedUnit = (product.units || []).find(u => Number(u.id) === defaultUnitId) || (product.units || [])[0];

                        if (!selectedUnit) {
                            alert('Produk ini belum memiliki satuan aktif.');
                            return;
                        }

                        if (Number(product.stock) <= 0) {
                            alert(`Stok tersedia ${product.name} sedang kosong.`);
                            return;
                        }

                        const batches = product.batches || [];
                        let chosenBatchId = preferredBatchId ? Number(preferredBatchId) : null;
                        if (!chosenBatchId && batches.length > 0) {
                            chosenBatchId = Number(batches[0].id);
                        }

                        const existing = this.cart.find(i =>
                            Number(i.product_id) === Number(product.id) &&
                            Number(i.product_unit_id) === Number(selectedUnit.id) &&
                            Number(i.product_batch_id || 0) === Number(chosenBatchId || 0)
                        );

                        if (existing) {
                            existing.qty = Math.round((Number(existing.qty) || 0) + 1);
                            this.validateItemQty(existing);
                        } else {
                            const newItem = {
                                uid: ++this.cartSeq,
                                product_id: Number(product.id),
                                product_unit_id: Number(selectedUnit.id),
                                product_batch_id: chosenBatchId,
                                sku: product.sku,
                                name: product.name,
                                base_unit: product.base_unit,
                                unit_name: selectedUnit.name,
                                factor: Math.max(1, parseInt(selectedUnit.factor, 10) || 1),
                                allows_decimal: false,
                                price: parseFloat(selectedUnit.price) || 0,
                                qty: 1,
                                max_stock_base: parseInt(product.stock, 10) || 0,
                                available_units: product.units || [],
                                available_batches: batches
                            };
                            this.validateItemQty(newItem);
                            this.cart.push(newItem);
                        }
                    },

                    onUnitChanged(item, selectedUnitId) {
                        const targetId = Number(selectedUnitId ?? item.product_unit_id);
                        const newUnit = (item.available_units || []).find(u => Number(u.id) === targetId);
                        if (!newUnit) return;

                        const newFactor = Math.max(1, parseInt(newUnit.factor, 10) || 1);
                        const availBase = this.availableBaseStockFor(item);
                        const maxAllowed = Math.floor(availBase / newFactor);

                        if (maxAllowed < 1) {
                            alert(`Stok tersedia (${availBase} ${item.base_unit}) tidak cukup untuk 1 ${newUnit.name} (butuh ${newFactor} ${item.base_unit}).`);
                            // Kembalikan nilai dropdown agar tetap sinkron dengan satuan sebelumnya
                            this.$nextTick(() => {
                                item.product_unit_id = Number(item.product_unit_id);
                            });
                            return;
                        }

                        item.product_unit_id = Number(newUnit.id);
                        item.unit_name = newUnit.name;
                        item.factor = newFactor;
                        item.price = parseFloat(newUnit.price) || 0;
                        item.allows_decimal = false;
                        this.validateItemQty(item);
                    },

                    onBatchChanged(item, selectedBatchId) {
                        item.product_batch_id = selectedBatchId ? Number(selectedBatchId) : null;
                        this.validateItemQty(item);
                    },

                    availableBaseStockFor(item) {
                        if (item.product_batch_id && item.available_batches && item.available_batches.length > 0) {
                            const batch = item.available_batches.find(b => Number(b.id) === Number(item.product_batch_id));
                            if (batch) {
                                return parseInt(batch.remaining_qty, 10) || 0;
                            }
                        }

                        return parseInt(item.max_stock_base, 10) || 0;
                    },

                    validateItemQty(item) {
                        let val = Math.round(parseFloat(item.qty));
                        if (isNaN(val) || val < 1) {
                            val = 1;
                        }

                        const factor = Math.max(1, parseInt(item.factor, 10) || 1);
                        const availBase = this.availableBaseStockFor(item);
                        const maxAllowedInUnit = Math.floor(availBase / factor);

                        if (maxAllowedInUnit >= 1 && val > maxAllowedInUnit) {
                            if (item.product_batch_id && item.available_batches && item.available_batches.length > 0) {
                                const batch = item.available_batches.find(b => Number(b.id) === Number(item.product_batch_id));
                                alert(`Stok pada rol ${batch ? batch.batch_sku : ''} hanya tersisa ${availBase} ${item.base_unit} (maks. ${maxAllowedInUnit} ${item.unit_name}).`);
                            } else {
                                alert(`Stok tersedia ${item.name} hanya ${availBase} ${item.base_unit} (maks. ${maxAllowedInUnit} ${item.unit_name}).`);
                            }
                            val = maxAllowedInUnit;
                        }

                        item.qty = val;
                    },

                    itemSubtotal(item) {
                        const q = parseInt(item.qty, 10) || 0;
                        const p = parseFloat(item.price) || 0;
                        return Math.round(q * p);
                    },

                    updateQty(index, delta) {
                        const item = this.cart[index];
                        if (!item) return;

                        const newQty = Math.round((parseFloat(item.qty) || 0) + delta);
                        if (newQty > 0) {
                            item.qty = newQty;
                            this.validateItemQty(item);
                        } else {
                            this.removeFromCart(index);
                        }
                    },

                    removeFromCart(index) {
                        this.cart.splice(index, 1);
                    },

                    get totalAmount() {
                        return this.cart.reduce((total, item) => total + this.itemSubtotal(item), 0);
                    },

                    get changeAmount() {
                        if (this.paymentMethod !== 'cash') return 0;
                        const paid = parseFloat(this.amountPaid) || 0;
                        return paid - this.totalAmount;
                    },

                    formatNumber(val) {
                        const num = parseFloat(val);
                        if (isNaN(num)) return '0';
                        return Math.round(num).toLocaleString('id-ID');
                    },

                    async checkout() {
                        if (this.cart.length === 0) {
                            alert('Keranjang belanja masih kosong.');
                            return;
                        }

                        if (this.paymentMethod === 'cash' && this.amountPaid < this.totalAmount) {
                            alert('Uang yang diterima kurang dari total belanja (Rp ' + this.formatNumber(this.totalAmount) + ').');
                            return;
                        }

                        this.isProcessing = true;

                        try {
                            const payload = {
                                payment_method: this.paymentMethod,
                                payment_reference: this.paymentMethod !== 'cash' ? (this.paymentReference || null) : null,
                                amount_paid: this.paymentMethod === 'cash' ? this.amountPaid : this.totalAmount,
                                cart: this.cart.map(item => ({
                                    product_unit_id: Number(item.product_unit_id),
                                    product_batch_id: item.product_batch_id ? Number(item.product_batch_id) : null,
                                    qty: Math.round(item.qty)
                                }))
                            };

                            const response = await fetch('{{ route("pos.checkout") }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify(payload)
                            });

                            const data = await response.json();

                            if (response.ok && data.message) {
                                if (data.receipt_url) {
                                    window.open(data.receipt_url, '_blank', 'width=420,height=600');
                                }
                                alert('Transaksi ' + (data.invoice_number || '') + ' BERHASIL!');
                                window.location.reload();
                            } else {
                                alert(data.message || 'Terjadi kesalahan saat memproses transaksi.');
                            }
                        } catch (err) {
                            console.error(err);
                            alert('Terjadi kesalahan jaringan/koneksi saat checkout.');
                        } finally {
                            this.isProcessing = false;
                        }
                    }
                };
            }
        </script>
    </body>
</html>
