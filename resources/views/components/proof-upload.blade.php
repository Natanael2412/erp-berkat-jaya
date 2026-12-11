@props([
    'name' => 'proof',
    'accept' => 'image/jpeg,image/png,image/webp,image/*',
    'required' => false,
    'pasteGlobal' => false,
    'hint' => 'Format JPG, PNG, WebP (maks. 2 MB). Mendukung Ctrl+V, Drag & Drop, atau Kamera/Galeri.',
])

<div x-data="{
        dragging: false,
        previewUrl: null,
        fileName: '',
        fileSize: '',
        isPdf: false,
        pasteHint: '',
        setFile(file) {
            if (!file) return;
            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.fileInput.files = dt.files;
            this.fileName = file.name || ('bukti-' + Date.now() + '.png');
            this.fileSize = (file.size / 1024).toFixed(1) + ' KB';
            this.isPdf = file.type === 'application/pdf' || this.fileName.toLowerCase().endsWith('.pdf');
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = null;
            }
            if (!this.isPdf && file.type.startsWith('image/')) {
                this.previewUrl = URL.createObjectURL(file);
            }
            this.pasteHint = '';
        },
        handleInputChange(e) {
            const file = e.target.files && e.target.files[0];
            if (file) this.setFile(file);
        },
        handleDrop(e) {
            this.dragging = false;
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (file) this.setFile(file);
        },
        handlePaste(e) {
            const items = e.clipboardData && e.clipboardData.items;
            if (!items) return;
            for (let i = 0; i < items.length; i++) {
                if (items[i].type && items[i].type.startsWith('image/')) {
                    const blob = items[i].getAsFile();
                    if (blob) {
                        const ext = (blob.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
                        const namedFile = new File([blob], 'paste-bukti-' + Date.now() + '.' + ext, { type: blob.type });
                        this.setFile(namedFile);
                        this.pasteHint = 'Gambar berhasil ditempel dari clipboard (Ctrl+V).';
                        e.preventDefault();
                        break;
                    }
                }
            }
        },
        clearFile() {
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }
            this.previewUrl = null;
            this.fileName = '';
            this.fileSize = '';
            this.isPdf = false;
            this.pasteHint = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        }
    }"
    @if($pasteGlobal) @paste.window="handlePaste($event)" @endif
    @paste="handlePaste($event)"
    class="space-y-2">

    <input type="file"
           x-ref="fileInput"
           name="{{ $name }}"
           accept="{{ $accept }}"
           @if($required) required @endif
           @change="handleInputChange($event)"
           class="sr-only">

    <div tabindex="0"
         @click="$refs.fileInput.click()"
         @dragover.prevent="dragging = true"
         @dragleave.prevent="dragging = false"
         @drop.prevent="handleDrop($event)"
         :class="dragging ? 'border-teal-500 bg-teal-50/70' : 'border-slate-300 bg-slate-50 hover:border-teal-400 hover:bg-teal-50/30'"
         class="cursor-pointer rounded-lg border-2 border-dashed p-4 text-center transition focus:outline-none focus:ring-2 focus:ring-teal-500">
        <template x-if="!fileName">
            <div class="space-y-1.5">
                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-white text-teal-600 shadow-sm border border-slate-200">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5-5m0 0l5 5m-5-5v12"/></svg>
                </div>
                <div class="text-xs font-bold text-slate-700">
                    Klik pilih file / kamera, Drag &amp; Drop, atau tekan <kbd class="rounded border border-slate-300 bg-white px-1.5 py-0.5 font-mono text-[10px]">Ctrl + V</kbd>
                </div>
                <div class="text-[11px] text-slate-500">{{ $hint }}</div>
            </div>
        </template>

        <template x-if="fileName">
            <div class="space-y-2" @click.stop>
                <template x-if="previewUrl">
                    <img :src="previewUrl" alt="Preview bukti pembayaran" class="mx-auto max-h-44 rounded-md border border-slate-200 object-contain shadow-sm bg-white">
                </template>
                <template x-if="isPdf">
                    <div class="mx-auto inline-flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                        <span>Dokumen PDF siap diunggah</span>
                    </div>
                </template>
                <div class="flex flex-wrap items-center justify-center gap-2 text-xs">
                    <span class="font-mono font-semibold text-teal-700 break-all" x-text="fileName"></span>
                    <span class="text-slate-400" x-text="'(' + fileSize + ')'"></span>
                    <button type="button" @click="$refs.fileInput.click()" class="font-semibold text-teal-600 hover:underline">Ganti</button>
                    <button type="button" @click="clearFile()" class="font-semibold text-red-600 hover:underline">Hapus</button>
                </div>
                <div x-show="pasteHint" class="text-[11px] font-semibold text-emerald-700" x-text="pasteHint"></div>
            </div>
        </template>
    </div>
</div>

