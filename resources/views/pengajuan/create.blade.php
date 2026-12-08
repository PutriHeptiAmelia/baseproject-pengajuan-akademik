<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pengajuan Layanan Akademik</title>
    @vite(['resources/css/app.css'])
    <style>
        .click-press {
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .click-press:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(29, 66, 154, 0.25);
        }
        .click-press:active {
            transform: translateY(0px) scale(0.97);
        }
        .service-card {
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: pointer;
        }
        .service-card:hover {
            transform: translateY(-2px);
            border-color: #2b58bf;
        }
        .service-card:active {
            transform: scale(0.98);
        }
        .service-choice { position: relative; display: block; cursor: pointer; }
        .service-radio { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
        .service-choice .service-card { height: 100%; border: 1px solid #dbe3ef; border-radius: 1rem; background: #fff; padding: 1rem; transition: all .18s ease; }
        .service-choice:hover .service-card { border-color: #2563eb; background: #f8fbff; transform: translateY(-1px); }
        .service-radio:checked + .service-card { border-color: #1d4ed8; background: #eff6ff; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .service-radio:focus-visible + .service-card { outline: 3px solid rgba(37,99,235,.35); outline-offset: 3px; }
        .service-choice[hidden] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased min-h-screen py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl mx-auto">
        <!-- Header Navigasi -->
        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('pengajuan.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-800 hover:-translate-x-1 transition-transform">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali ke Daftar Pengajuan
            </a>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white border border-slate-200 text-slate-500 shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Portal Terpadu
            </span>
        </div>

        <!-- Main Card -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/90 overflow-hidden">
            <!-- Header Banner -->
            <div class="relative bg-gradient-to-r from-slate-950 via-blue-900 to-blue-700 text-white p-6 sm:p-8 overflow-hidden">
                <div class="absolute -right-6 -bottom-6 w-32 h-32 rounded-full bg-white/5 blur-xl"></div>
                <div class="relative z-10 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-md flex items-center justify-center shrink-0 shadow-inner">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14v7" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight">Formulir Pengajuan Akademik</h1>
                        <p class="text-blue-100 text-xs sm:text-sm mt-0.5">Layanan administrasi permohonan digital mahasiswa</p>
                    </div>
                </div>
            </div>

            <!-- Petunjuk Singkat -->
            <div class="bg-blue-50/70 border-b border-blue-100 p-4 sm:px-8 text-xs text-blue-800 flex items-start gap-3">
                <div class="w-5 h-5 rounded-full bg-blue-100 flex items-center justify-center shrink-0 text-blue-800 font-bold text-xs mt-0.5">
                    i
                </div>
                <span class="leading-relaxed">
                    Pilih kategori layanan akademik yang Anda butuhkan. Setelah dikirim, pengajuan akan otomatis diteruskan ke <strong>Dosen Pembimbing Akademik (PA)</strong> Anda untuk diverifikasi secara daring.
                </span>
            </div>

            @if (! $hasValidDosenPa)
                <div class="mx-6 mt-6 sm:mx-8 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="alert" aria-live="polite">
                    <div class="font-bold">Pemetaan akademik akun belum lengkap</div>
                    <p class="mt-1 leading-relaxed">
                        Formulir dapat dibuka, tetapi pengajuan belum bisa dikirim karena akun mahasiswa atau Dosen PA belum memiliki Program Studi yang sama atau penugasan Dosen PA belum terhubung.
                        Hubungi administrator akademik untuk melengkapi data mahasiswa, Dosen PA, dan Program Studi.
                    </p>
                </div>
            @endif

            @if ($errors->has('pengajuan'))
                <div class="mx-6 mt-4 sm:mx-8 rounded-2xl border border-red-300 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    {{ $errors->first('pengajuan') }}
                </div>
            @endif

            <!-- Form Body -->
            <form id="pengajuan-form" action="{{ route('pengajuan.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6">
                @csrf

                <!-- Jenis Layanan -->
                <div id="service-picker" class="space-y-3">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <label class="block text-sm font-bold text-slate-800">
                                Pilih Kategori Layanan <span class="text-red-500">*</span>
                            </label>
                            <p class="mt-1 text-xs text-slate-500">Pilih salah satu kartu layanan. Gunakan pencarian untuk menemukan layanan dengan cepat.</p>
                        </div>
                        <span id="service-count" class="text-xs font-semibold text-slate-500" aria-live="polite">{{ $jenisLayanans->count() }} layanan tersedia</span>
                    </div>

                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" stroke-width="2" />
                            <path d="m16 16 4 4" stroke-width="2" stroke-linecap="round" />
                        </svg>
                        <input
                            id="service-search"
                            type="search"
                            autocomplete="off"
                            placeholder="Cari layanan, misalnya cuti, transkrip, magang..."
                            aria-label="Cari kategori layanan akademik"
                            class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm shadow-2xs outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                        >
                    </div>

                    <fieldset>
                        <legend class="sr-only">Pilih satu kategori layanan akademik</legend>
                        <div id="service-options" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @forelse($jenisLayanans as $layanan)
                                <label class="service-choice" data-service-card data-search="{{ strtolower($layanan->kode . ' ' . $layanan->nama . ' ' . ($layanan->deskripsi ?? '')) }}">
                                    <input
                                        class="service-radio"
                                        type="radio"
                                        name="jenis_layanan_id"
                                        value="{{ $layanan->id }}"
                                        {{ old('jenis_layanan_id') == $layanan->id ? 'checked' : '' }}
                                    >
                                    <span class="service-card block">
                                        <span class="mb-3 flex items-center justify-between gap-3">
                                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke-width="1.8" stroke-linejoin="round" />
                                                    <path d="M14 3v5h5M9 13h6M9 17h6" stroke-width="1.8" stroke-linecap="round" />
                                                </svg>
                                            </span>
                                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold tracking-wide text-slate-500">{{ $layanan->kode }}</span>
                                        </span>
                                        <span class="block text-sm font-bold leading-snug text-slate-800">{{ $layanan->nama }}</span>
                                        <span class="mt-1.5 block text-xs leading-relaxed text-slate-500">{{ $layanan->deskripsi ?: 'Layanan administrasi akademik mahasiswa.' }}</span>
                                        <span class="mt-3 flex items-center gap-1.5 text-xs font-semibold text-blue-700">
                                            <span class="service-select-label">Pilih layanan</span>
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path d="m9 18 6-6-6-6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </span>
                                    </span>
                                </label>
                            @empty
                                <div class="col-span-full rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                    Belum ada kategori layanan yang aktif. Hubungi administrator akademik untuk mengaktifkan katalog layanan.
                                </div>
                            @endforelse
                        </div>
                    </fieldset>

                    <div id="service-empty" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800" role="status">
                        Tidak ada layanan yang cocok dengan kata pencarian. Coba kata kunci lain.
                    </div>
                    <p id="selected-service" class="text-xs font-medium text-blue-700" aria-live="polite">
                        @if(old('jenis_layanan_id'))
                            @php($oldService = $jenisLayanans->firstWhere('id', (int) old('jenis_layanan_id')))
                            {{ $oldService ? 'Layanan dipilih: ' . $oldService->nama : '' }}
                        @else
                            Belum ada layanan yang dipilih.
                        @endif
                    </p>
                    @error('jenis_layanan_id')
                        <p class="flex items-center gap-1.5 text-xs font-semibold text-red-600" role="alert">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0 1 18 0z" />
                            </svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Keterangan / Keperluan -->
                <div>
                    <label for="keterangan" class="block text-sm font-bold text-slate-800 mb-2">
                        Keterangan / Keperluan Tambahan
                    </label>
                    <textarea
                        id="keterangan"
                        name="keterangan"
                        rows="4"
                        class="w-full border border-slate-300 rounded-2xl p-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-blue-500/15 focus:border-blue-500 bg-white transition duration-200 shadow-2xs @error('keterangan') border-red-500 ring-2 ring-red-500/20 @enderror"
                        placeholder="Contoh: Pengajuan surat aktif kuliah untuk keperluan kelengkapan beasiswa semester genap tahun akademik 2026/2027..."
                    >{{ old('keterangan') }}</textarea>
                    <p class="text-xs text-slate-400 mt-2">Opsional: Tuliskan tujuan permohonan atau catatan spesifik untuk mempermudah Dosen PA meninjau berkas.</p>
                    @error('keterangan')
                        <p class="text-red-600 text-xs mt-2 flex items-center gap-1.5 font-semibold">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Dokumen Persyaratan -->
                <div>
                    <label for="dokumen" class="mb-2 block text-sm font-bold text-slate-800">
                        Dokumen Persyaratan <span class="text-red-500">*</span>
                    </label>
                    <label for="dokumen" class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-5 py-7 text-center transition hover:border-blue-500 hover:bg-blue-50/50">
                        <svg class="mb-2 h-8 w-8 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 16V4m0 0L7 9m5-5 5 5M5 16v3a1 1 0 001 1h12a1 1 0 001-1v-3" />
                        </svg>
                        <span class="text-sm font-bold text-slate-800">Pilih dokumen atau klik untuk mengunggah</span>
                        <span class="mt-1 text-xs text-slate-500">PDF, JPG, JPEG, PNG · Maksimal 5 file · 5 MB per file</span>
                        <input id="dokumen" name="dokumen[]" type="file" accept=".pdf,.jpg,.jpeg,.png" multiple class="sr-only">
                    </label>
                    <p id="file-summary" class="mt-2 text-xs text-slate-500" aria-live="polite">Belum ada file dipilih.</p>
                    <ul id="file-list" class="mt-2 space-y-1 text-xs text-slate-600"></ul>
                    @error('dokumen')
                        <p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                    @foreach($errors->get('dokumen.*') as $messages)
                        @foreach($messages as $message)
                            <p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @endforeach
                    @endforeach
                </div>

                <!-- Actions dengan Click Animation -->
                <div class="pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a
                        href="{{ route('pengajuan.index') }}"
                        class="px-5 py-3 rounded-2xl border border-slate-200 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition active:scale-95 duration-150 cursor-pointer"
                    >
                        Batal
                    </a>
                    <button
                        id="submit-button"
                        type="submit"
                        @disabled(! $hasValidDosenPa)
                        @if (! $hasValidDosenPa) aria-describedby="submit-help" @endif
                        title="{{ $hasValidDosenPa ? 'Kirim pengajuan' : 'Lengkapi pemetaan Dosen PA dan Program Studi terlebih dahulu' }}"
                        class="click-press px-7 py-3 rounded-2xl bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-700/30 flex items-center gap-2 cursor-pointer disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <svg id="submit-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span id="submit-label">{{ $hasValidDosenPa ? 'Kirim Pengajuan' : 'Menunggu Pemetaan Akademik' }}</span>
                    </button>
                </div>
                @unless ($hasValidDosenPa)
                    <p id="submit-help" class="text-right text-xs text-amber-700">
                        Tombol kirim akan aktif setelah administrator melengkapi pemetaan akademik akun Anda.
                    </p>
                @endunless
            </form>
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">
            © {{ date('Y') }} Sistem Informasi Layanan Administrasi Akademik Terpadu
        </p>
    </div>

    <script>
        (() => {
            const input = document.getElementById('dokumen');
            const summary = document.getElementById('file-summary');
            const list = document.getElementById('file-list');
            const form = document.getElementById('pengajuan-form');
            const button = document.getElementById('submit-button');
            const label = document.getElementById('submit-label');
            const serviceSearch = document.getElementById('service-search');
            const serviceCards = Array.from(document.querySelectorAll('[data-service-card]'));
            const serviceCount = document.getElementById('service-count');
            const serviceEmpty = document.getElementById('service-empty');
            const selectedService = document.getElementById('selected-service');
            const maxBytes = 5 * 1024 * 1024;
            const allowed = ['application/pdf', 'image/jpeg', 'image/png'];

            serviceSearch?.addEventListener('input', () => {
                const query = serviceSearch.value.trim().toLocaleLowerCase('id-ID');
                let visible = 0;

                serviceCards.forEach((card) => {
                    const searchable = (card.dataset.search || '').toLocaleLowerCase('id-ID');
                    const matches = searchable.includes(query);
                    card.hidden = !matches;
                    if (matches) visible += 1;
                });

                if (serviceCount) {
                    serviceCount.textContent = `${visible} dari ${serviceCards.length} layanan ditampilkan`;
                }
                if (serviceEmpty) {
                    const noResults = visible === 0;
                    serviceEmpty.hidden = !noResults;
                    serviceEmpty.classList.toggle('hidden', !noResults);
                }
            });

            document.querySelectorAll('input[name="jenis_layanan_id"]').forEach((radio) => {
                radio.addEventListener('change', () => {
                    const card = radio.closest('[data-service-card]');
                    const serviceName = card?.querySelector('.service-card > span:nth-of-type(2)')?.textContent?.trim();
                    if (selectedService) selectedService.textContent = serviceName
                        ? `Layanan dipilih: ${serviceName}`
                        : 'Layanan berhasil dipilih.';

                    serviceCards.forEach((item) => {
                        const hint = item.querySelector('.service-select-label');
                        if (hint) hint.textContent = item.contains(radio) ? 'Layanan dipilih' : 'Pilih layanan';
                    });
                });
            });

            input?.addEventListener('change', () => {
                const files = Array.from(input.files || []);
                list.replaceChildren();
                let hasError = false;

                if (files.length > 5) {
                    summary.textContent = 'Maksimal 5 file dapat diunggah.';
                    summary.className = 'mt-2 text-xs font-semibold text-red-600';
                    input.value = '';
                    return;
                }

                files.forEach((file) => {
                    const item = document.createElement('li');
                    const valid = allowed.includes(file.type) && file.size <= maxBytes;
                    item.textContent = `${valid ? '✓' : '✕'} ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                    item.className = valid ? 'text-emerald-700' : 'text-red-600';
                    if (!valid) hasError = true;
                    list.appendChild(item);
                });

                summary.textContent = files.length ? `${files.length} file dipilih.` : 'Belum ada file dipilih.';
                summary.className = hasError ? 'mt-2 text-xs font-semibold text-red-600' : 'mt-2 text-xs text-slate-500';
                if (hasError) {
                    summary.textContent += ' Periksa format atau ukuran file.';
                    input.value = '';
                    list.replaceChildren();
                }
            });

            form?.addEventListener('submit', (event) => {
                // Validasi dibuat eksplisit agar field yang disembunyikan secara visual
                // tidak membuat browser menahan submit tanpa pesan yang terlihat.
                const selected = form.querySelector('input[name="jenis_layanan_id"]:checked');
                if (!selected) {
                    event.preventDefault();
                    if (selectedService) {
                        selectedService.textContent = 'Pilih satu kategori layanan sebelum mengirim pengajuan.';
                        selectedService.className = 'text-xs font-semibold text-red-600';
                    }
                    document.getElementById('service-picker')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }

                const files = Array.from(input?.files || []);
                if (!files.length) {
                    event.preventDefault();
                    if (summary) {
                        summary.textContent = 'Pilih minimal satu dokumen persyaratan.';
                        summary.className = 'mt-2 text-xs font-semibold text-red-600';
                    }
                    input?.closest('label')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }

                if (files.length > 5 || files.some((file) => !allowed.includes(file.type) || file.size > maxBytes)) {
                    event.preventDefault();
                    if (summary) {
                        summary.textContent = 'Periksa kembali dokumen: maksimal 5 file, format PDF/JPG/JPEG/PNG, dan ukuran maksimal 5 MB per file.';
                        summary.className = 'mt-2 text-xs font-semibold text-red-600';
                    }
                    return;
                }

                if (button) button.disabled = true;
                if (label) label.textContent = 'Mengirim pengajuan...';
            });
        })();
    </script>
</body>
</html>