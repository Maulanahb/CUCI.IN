<x-layouts::app title="Ajukan Pengaduan Baru">
    <div class="mx-auto max-w-3xl space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <nav aria-label="Breadcrumb" class="mb-2 text-xs font-medium text-slate-500">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li><span class="font-semibold text-brand-700">CUCI.IN</span></li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <a
                            href="{{ route('customer.complaints.index') }}"
                            class="rounded transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            Pengaduan
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li><span class="font-medium text-slate-700" aria-current="page">Buat Baru</span></li>
                </ol>
            </nav>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Formulir Pengaduan Pelanggan
                    </h1>
                    <p class="mt-2 text-sm text-slate-600">
                        Laporkan kendala cucian Anda untuk ditindaklanjuti staf kami dalam batas waktu maksimal 2 hari kerja.
                    </p>
                </div>
                <div class="shrink-0">
                    <x-ui.button :href="route('customer.complaints.index')" variant="soft" size="md">
                        <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                        <span>Kembali</span>
                    </x-ui.button>
                </div>
            </div>
        </div>

        {{-- Banner SLA & Edukasi Layanan --}}
        <div class="rounded-2xl border border-brand-200 bg-brand-50/70 p-5 text-sm text-brand-900">
            <div class="flex gap-3.5">
                <div class="shrink-0 text-brand-700">
                    <x-lucide-shield-alert class="size-5" aria-hidden="true" />
                </div>
                <div class="space-y-1">
                    <p class="font-bold text-brand-900">Komitmen Layanan &amp; Batas Waktu (SLA 2 Hari Kerja)</p>
                    <p class="leading-relaxed text-brand-800">
                        Setiap laporan pengaduan wajib terhubung ke nomor nota transaksi yang sah dan dijamin tuntas diselesaikan maksimal dalam <strong>2 hari kerja</strong>. Mohon berikan rincian kendala secara jelas agar tim workshop kami dapat segera melakukan pemeriksaan fisik atau penanganan ulang pakaian Anda.
                    </p>
                </div>
            </div>
        </div>

        {{-- Form Pengaduan --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
            @if ($eligibleTransactions->isEmpty())
                <div class="py-8 text-center">
                    <div class="mx-auto mb-3 flex size-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                        <x-lucide-alert-circle class="size-6" aria-hidden="true" />
                    </div>
                    <h2 class="text-base font-bold text-slate-900">Tidak Ada Transaksi yang Dapat Dilaporkan</h2>
                    <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-slate-600">
                        Anda saat ini belum memiliki transaksi aktif yang selesai/diproses, atau transaksi Anda telah memiliki tiket pengaduan aktif yang sedang ditangani staf kami.
                    </p>
                    <div class="mt-6 flex flex-wrap justify-center gap-2.5">
                        <x-ui.button :href="route('customer.complaints.index')" variant="primary" size="md">
                            <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                            <span>Lihat Pengaduan Terdaftar</span>
                        </x-ui.button>
                        <x-ui.button :href="route('customer.transactions.index')" variant="secondary" size="md">
                            <span>Lihat Riwayat Transaksi</span>
                        </x-ui.button>
                    </div>
                </div>
            @else
                <form
                    method="POST"
                    action="{{ route('customer.complaints.store') }}"
                    enctype="multipart/form-data"
                    novalidate
                    class="space-y-6"
                    x-data="{
                        submitting: false,
                        descriptionLength: @js(mb_strlen((string) old('description', ''))),
                    }"
                    @submit="submitting = true"
                >
                    @csrf

                    {{-- Pilih Nota Transaksi --}}
                    <div>
                        <label for="transaction_id" class="block text-sm font-bold text-slate-700">
                            Pilih Nota Transaksi <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <p id="transaction_id-help" class="mt-0.5 text-xs text-slate-500">
                            Pilih nomor nota cucian yang mengalami kendala (pakaian bernoda, tertukar, atau belum rapi).
                        </p>
                        <div class="mt-2">
                            <select
                                id="transaction_id"
                                name="transaction_id"
                                required
                                aria-describedby="transaction_id-help @error('transaction_id') transaction_id-error @enderror"
                                @error('transaction_id') aria-invalid="true" @enderror
                                class="min-h-11 w-full rounded-xl border @error('transaction_id') border-rose-300 ring-2 ring-rose-100 @else border-slate-300 @enderror bg-white px-3.5 text-base text-slate-900 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                                <option value="">-- Pilih Nomor Nota Transaksi --</option>
                                @foreach ($eligibleTransactions as $trx)
                                    @php
                                        $isSelected = (string) old('transaction_id') === (string) $trx->id
                                            || ($selectedTransaction && $selectedTransaction->id === $trx->id);

                                        $serviceNames = $trx->details->map(fn ($d) => $d->service?->name)->filter()->join(', ');
                                    @endphp
                                    <option value="{{ $trx->id }}" @selected($isSelected)>
                                        {{ $trx->transaction_code }} &mdash; {{ $trx->created_at->translatedFormat('d M Y') }} &bull; {{ $trx->status instanceof \App\Enums\TransactionStatus ? $trx->status->value : $trx->status }} ({{ $serviceNames ?: 'Layanan Laundry' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('transaction_id')
                            <p id="transaction_id-error" role="alert" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Subjek Keluhan --}}
                    <div>
                        <label for="subject" class="block text-sm font-bold text-slate-700">
                            Subjek / Judul Kendala <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <p id="subject-help" class="mt-0.5 text-xs text-slate-500">
                            Ringkasan singkat kendala yang dialami (minimal 5 karakter).
                        </p>
                        <div class="mt-2">
                            <input
                                type="text"
                                id="subject"
                                name="subject"
                                value="{{ old('subject') }}"
                                required
                                minlength="5"
                                maxlength="150"
                                aria-describedby="subject-help @error('subject') subject-error @enderror"
                                @error('subject') aria-invalid="true" @enderror
                                placeholder="Contoh: Kemeja putih tertukar / Noda di celana belum bersih"
                                class="min-h-11 w-full rounded-xl border @error('subject') border-rose-300 ring-2 ring-rose-100 @else border-slate-300 @enderror bg-white px-3.5 text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            />
                        </div>
                        @error('subject')
                            <p id="subject-error" role="alert" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Deskripsi Kendala --}}
                    <div>
                        <label for="description" class="block text-sm font-bold text-slate-700">
                            Rincian Kendala &amp; Kronologi Lengkap <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <p id="description-help" class="mt-0.5 text-xs text-slate-500">
                            Jelaskan masalah secara terperinci (minimal 10 karakter, sebutkan warna atau ciri pakaian terkait).
                        </p>
                        <div class="mt-2">
                            <textarea
                                id="description"
                                name="description"
                                rows="5"
                                required
                                minlength="10"
                                maxlength="2000"
                                x-on:input="descriptionLength = $event.target.value.length"
                                aria-describedby="description-help @error('description') description-error @enderror"
                                @error('description') aria-invalid="true" @enderror
                                placeholder="Tuliskan kendala secara rinci, misalnya: Ada kemeja batik warna biru lengan panjang yang tidak ada di dalam bungkusan cucian saat saya periksa..."
                                class="w-full rounded-xl border @error('description') border-rose-300 ring-2 ring-rose-100 @else border-slate-300 @enderror bg-white p-3.5 text-base leading-relaxed text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >{{ old('description') }}</textarea>
                        </div>
                        <p class="mt-1.5 text-right text-xs tabular-nums text-slate-500" x-text="descriptionLength + ' / 2000 karakter'">
                            {{ mb_strlen((string) old('description', '')) }} / 2000 karakter
                        </p>
                        @error('description')
                            <p id="description-error" role="alert" class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Unggah Bukti Foto Pakaian (Opsional) --}}
                    <div
                        x-data="{
                            previewUrl: null,
                            fileName: '',
                            fileSize: '',
                            clientError: '',
                            isDragging: false,
                            statusText: '',
                            allowedTypes: ['image/jpeg', 'image/png', 'image/webp'],
                            maxBytes: 5 * 1024 * 1024,
                            processFile(file) {
                                this.clientError = '';
                                this.statusText = '';
                                if (! file) {
                                    this.clearPreview();
                                    return;
                                }
                                if (! this.allowedTypes.includes(file.type)) {
                                    this.clearPreview();
                                    this.clientError = 'Format foto hanya JPG, PNG, atau WEBP.';
                                    $refs.photoInput.value = '';
                                    return;
                                }
                                if (file.size > this.maxBytes) {
                                    this.clearPreview();
                                    this.clientError = 'Ukuran foto maksimal 5 MB.';
                                    $refs.photoInput.value = '';
                                    return;
                                }
                                this.clearPreview();
                                this.fileName = file.name;
                                this.fileSize = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
                                this.previewUrl = URL.createObjectURL(file);
                                this.statusText = 'Foto ' + file.name + ' siap diunggah.';
                            },
                            handleFile(event) {
                                this.processFile(event.target.files[0] ?? null);
                            },
                            handleDrop(event) {
                                this.isDragging = false;
                                const file = event.dataTransfer?.files?.[0] ?? null;
                                if (! file) {
                                    return;
                                }
                                try {
                                    const dt = new DataTransfer();
                                    dt.items.add(file);
                                    $refs.photoInput.files = dt.files;
                                } catch (e) {}
                                this.processFile(file);
                            },
                            clearPreview() {
                                if (this.previewUrl) {
                                    URL.revokeObjectURL(this.previewUrl);
                                    this.previewUrl = null;
                                }
                                this.fileName = '';
                                this.fileSize = '';
                            },
                            removeFile() {
                                this.clearPreview();
                                this.clientError = '';
                                this.statusText = 'Foto dihapus.';
                                $refs.photoInput.value = '';
                            }
                        }"
                    >
                        <label for="photo" class="block text-sm font-bold text-slate-700">
                            Foto Bukti Pakaian Kendala / Noda <span class="text-xs font-normal lowercase text-slate-500">(opsional)</span>
                        </label>
                        <p id="photo-help" class="mt-0.5 text-xs text-slate-500">
                            Unggah foto jelas bagian noda, kancing hilang, atau pakaian yang rusak (JPG, PNG, WEBP maks. 5 MB).
                        </p>

                        <div class="mt-2.5">
                            <input
                                type="file"
                                id="photo"
                                name="photo"
                                x-ref="photoInput"
                                accept="image/jpeg,image/png,image/webp,image/jpg"
                                aria-describedby="photo-help photo-client-error @error('photo') photo-error @enderror"
                                x-bind:aria-invalid="clientError ? 'true' : @js($errors->has('photo') ? 'true' : 'false')"
                                @change="handleFile($event)"
                                class="peer sr-only"
                            />

                            {{-- Area Drop / Pilih Berkas --}}
                            <label
                                for="photo"
                                x-show="! previewUrl"
                                @dragover.prevent="isDragging = true"
                                @dragleave.prevent="isDragging = false"
                                @drop.prevent="handleDrop($event)"
                                :class="isDragging ? 'border-brand-600 bg-brand-50/40' : 'border-slate-300 bg-slate-50/60'"
                                class="block cursor-pointer rounded-2xl border-2 border-dashed p-6 text-center transition hover:border-brand-600 hover:bg-brand-50/20 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600"
                            >
                                <span class="mx-auto flex size-12 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600">
                                    <x-lucide-camera class="size-6" aria-hidden="true" />
                                </span>
                                <span class="mt-3 block text-sm font-semibold text-slate-800">
                                    Klik atau seret foto bukti pakaian ke sini
                                </span>
                                <span class="mt-1 block text-xs text-slate-500">
                                    PNG, JPG, atau WEBP hingga 5 MB. Otomatis dikompresi oleh sistem.
                                </span>
                            </label>

                            {{-- Live Preview Berkas --}}
                            <div
                                x-show="previewUrl"
                                x-cloak
                                class="relative rounded-2xl border border-slate-200 bg-white p-3.5"
                            >
                                <div class="flex items-center gap-4">
                                    <img
                                        :src="previewUrl"
                                        :alt="'Pratinjau ' + fileName"
                                        class="size-20 rounded-xl border border-slate-200 object-cover"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold text-slate-800" x-text="fileName"></p>
                                        <p class="mt-0.5 text-xs text-slate-500" x-text="fileSize"></p>
                                        <span class="mt-1 inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">
                                            <x-lucide-check class="size-3.5" aria-hidden="true" />
                                            Foto Siap Diunggah
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeFile()"
                                        class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 cursor-pointer"
                                        aria-label="Hapus foto"
                                    >
                                        <x-lucide-trash-2 class="size-5" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>

                            <span class="sr-only" role="status" aria-live="polite" x-text="statusText"></span>
                        </div>

                        <p id="photo-client-error" x-show="clientError" x-text="clientError" x-cloak role="alert" class="mt-1.5 text-xs font-medium text-rose-600"></p>
                        @error('photo')
                            <p id="photo-error" role="alert" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tombol Aksi Simpan --}}
                    <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-100 pt-5">
                        <x-ui.button :href="route('customer.complaints.index')" variant="secondary" size="md">
                            Batal
                        </x-ui.button>
                        <button
                            type="submit"
                            x-bind:disabled="submitting"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-60 cursor-pointer"
                        >
                            <x-lucide-send class="size-4 shrink-0" aria-hidden="true" />
                            <span x-text="submitting ? 'Mengirim...' : 'Kirim Pengaduan'">Kirim Pengaduan</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-layouts::app>
