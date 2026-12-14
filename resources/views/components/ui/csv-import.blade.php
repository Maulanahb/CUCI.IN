@props([
    'title',
    'description' => 'Unggah berkas CSV sesuai template resmi untuk menambahkan data secara massal.',
    'action',
    'templateUrl',
    'buttonLabel' => 'Impor CSV',
    'columnsSummary' => '',
    'duplicateNote' => 'Data duplikat dilewati otomatis tanpa menimpa data lama.',
])

<div
    x-data="{
        importOpen: @js($errors->has('file')),
        submitting: false,
        fileName: ''
    }"
    class="inline-flex"
>
    <x-ui.button
        type="button"
        variant="soft"
        size="md"
        @click="importOpen = true"
    >
        <x-lucide-file-up class="size-4 text-brand-700" aria-hidden="true" />
        <span>{{ $buttonLabel }}</span>
    </x-ui.button>

    <x-ui.modal
        show="importOpen"
        :title="$title"
        :description="$description"
        maxWidth="lg"
    >
        <form
            method="POST"
            action="{{ $action }}"
            enctype="multipart/form-data"
            novalidate
            @submit="submitting = true"
            class="space-y-4"
        >
            @csrf

            <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 text-xs text-slate-600 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-slate-800">Panduan Format CSV</span>
                    <a
                        href="{{ $templateUrl }}"
                        class="inline-flex min-h-8 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg border border-brand-200 bg-white px-2.5 py-1 text-xs font-semibold text-brand-700 transition-colors hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <x-lucide-download class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>Unduh Template CSV</span>
                    </a>
                </div>
                <ul class="list-disc space-y-1 pl-4 leading-relaxed">
                    <li>Format berkas <strong>.csv</strong> UTF-8 dengan pemisah titik koma (<code>;</code>) atau koma (<code>,</code>).</li>
                    <li>Ukuran maksimal <strong>2 MB</strong> dan maksimal <strong>1.000 baris data</strong> per unggahan.</li>
                    @if ($columnsSummary !== '')
                        <li>Kolom: <span class="font-mono text-slate-800">{{ $columnsSummary }}</span>.</li>
                    @endif
                    <li>{{ $duplicateNote }}</li>
                </ul>
            </div>

            <div>
                <x-ui.label for="csv_import_file" class="mb-1.5" required>Pilih Berkas CSV</x-ui.label>
                <input
                    type="file"
                    id="csv_import_file"
                    name="file"
                    accept=".csv,text/csv"
                    required
                    @change="fileName = $event.target.files[0]?.name ?? ''"
                    @if ($errors->has('file')) aria-invalid="true" aria-describedby="csv-import-file-error" @endif
                    class="block min-h-11 w-full cursor-pointer rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 aria-invalid:border-rose-300"
                >
                @error('file')
                    <p id="csv-import-file-error" role="alert" class="mt-1.5 text-xs font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
                <p x-show="fileName !== ''" x-cloak class="mt-1.5 text-xs text-slate-500">
                    Berkas dipilih: <span class="font-medium text-slate-800" x-text="fileName"></span>
                </p>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-end">
                <x-ui.button
                    type="button"
                    variant="secondary"
                    size="md"
                    @click="importOpen = false"
                    x-bind:disabled="submitting"
                >
                    Batal
                </x-ui.button>
                <x-ui.button
                    type="submit"
                    size="md"
                    x-bind:disabled="submitting"
                >
                    <x-lucide-file-up class="size-4 shrink-0" aria-hidden="true" />
                    <span x-text="submitting ? 'Memproses...' : 'Impor Data'">Impor Data</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
