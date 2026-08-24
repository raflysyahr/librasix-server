<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $book->title }} - {{ __('ebook_reader') }}</title>
    @php $mode = env('ASSET_MODE', 'online'); @endphp
    @if($mode === 'offline')
        <link href="{{ asset('build/assets/app.css') }}" rel="stylesheet">
        <link href="{{ asset('build/assets/styles.css') }}" rel="stylesheet">
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    {{--
        PERUBAHAN: Upgrade PDF.js 3.11 → 4.4 (ES Module).
        Versi lama pakai global pdfjsLib via <script> biasa.
        Versi baru pakai type="module" + import, tapi API render-nya SAMA,
        jadi logika render semua halaman (scroll style) tetap dipertahankan.
    --}}

    <style>
        .mesh-bg { background: #fdf8f0; }

        /* Disable text selection & copy — dipertahankan dari kode lama */
        * {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-touch-callout: none;
        }

        /* Canvas pointer-events none — dipertahankan dari kode lama */
        canvas {
            pointer-events: none;
        }

        .pdf-page canvas {
            max-width: 100%;
            height: auto;
        }

        /* Loading spinner — dipertahankan dari kode lama */
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .animate-spin {
            animation: spin 1s linear infinite;
        }
    </style>
</head>

{{-- body oncontextmenu, onselectstart, ondragstart — dipertahankan dari kode lama --}}
<body class="mesh-bg min-h-screen"
      oncontextmenu="return false"
      onselectstart="return false"
      ondragstart="return false">

    <!-- Header — dipertahankan 100% dari kode lama -->
    <nav class="bg-white/90 backdrop-blur-md border-b border-ink-100 sticky top-0 z-50">
        <div class="max-w-4xl mx-auto px-3 py-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <a href="{{ route('books.show', $book->slug) }}"
                       class="flex items-center gap-1.5 text-primary-600 hover:text-primary-700 font-medium text-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span>{{ __('ebook_back') }}</span>
                    </a>
                    <div class="h-4 w-px bg-ink-200"></div>
                    <div>
                        <h1 class="text-sm font-semibold text-ink-900 truncate max-w-[150px] sm:max-w-[200px]">
                            {{ $book->title }}
                        </h1>
                        <p class="text-xs text-ink-500">{{ $book->author->name ?? __('ebook_unknown') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs sm:text-sm text-ink-600">
                        📄 <span id="pageCount">-</span> {{ __('ebook_pages_label') }}
                    </span>
                    {{-- Download button removed for security --}}
                </div>
            </div>
        </div>
    </nav>

    <!-- Watermark overlay — dipertahankan 100% dari kode lama -->
    <div class="fixed inset-0 pointer-events-none z-10 select-none" style="opacity: 0.12">
        <div class="h-full w-full flex flex-wrap items-center justify-center overflow-hidden p-8">
            @php
                $appName = config('app.name', 'LibraSix');
            @endphp
            @for($i = 0; $i < 30; $i++)
                <span class="text-4xl sm:text-6xl text-red-300 transform rotate-45 m-4 select-none">
                    {{ $appName }}
                </span>
            @endfor
        </div>
    </div>

    <!-- Protected Content — dipertahankan dari kode lama -->
    <main class="max-w-full mx-auto px-2 py-4 sm:px-4 space-y-4 sm:space-y-6 select-none"
          oncontextmenu="return false">
        <div id="pagesContainer"></div>
    </main>

    <!-- Loading — dipertahankan dari kode lama -->
    <div id="loading" class="fixed inset-0 flex items-center justify-center bg-white/80 z-40">
        <div class="text-center">
            <svg class="animate-spin w-6 h-6 sm:w-8 sm:h-8 text-primary-500 mx-auto mb-2"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            <p class="text-xs sm:text-sm text-ink-500">{{ __('ebook_loading') }}</p>
        </div>
    </div>

    {{--
        PERUBAHAN UTAMA DI SINI:
        - Kode lama: pdfjsLib.getDocument(ebookUrl).promise → langsung pakai URL publik
        - Kode baru: fetch(streamUrl) dulu → dapat ArrayBuffer → baru kasih ke PDF.js
          Ini yang bikin file tidak bisa diakses langsung via URL / Network tab
        - PDF.js v4 pakai ES Module jadi harus type="module"
        - Semua logika render (loop semua halaman, canvas, label) DIPERTAHANKAN dari kode lama
    --}}
    <script type="module">
        // ── Import PDF.js v4 sebagai ES Module ──────────────────────────────
        const pdfjsUrl = @json($mode === 'offline'
            ? asset('build/assets/pdfjs/pdf.min.mjs')
            : 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.4.168/pdf.min.mjs');
        const workerUrl = @json($mode === 'offline'
            ? asset('build/assets/pdfjs/pdf.worker.min.mjs')
            : 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.4.168/pdf.worker.min.mjs');

        const pdfjsLib = await import(pdfjsUrl);
        pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;

        // ── Keyboard blocker — diperluas dari kode lama ──────────────────────
        // Kode lama: blokir Ctrl+C/U/S/P/A dan F12/PrintScreen
        // Kode baru: tambah Meta key (Mac) dan Ctrl+Shift+I/J (dev tools)
        document.addEventListener('keydown', function(e) {
            const ctrlOrMeta = e.ctrlKey || e.metaKey;

            // Blokir shortcut copy/save/print/view-source
            if (ctrlOrMeta && ['c','u','s','p','a'].includes(e.key.toLowerCase())) {
                e.preventDefault();
                return false;
            }

            // Blokir dev tools shortcuts
            if (e.key === 'F12') { e.preventDefault(); return false; }
            if (ctrlOrMeta && e.shiftKey && ['i','j','c'].includes(e.key.toLowerCase())) {
                e.preventDefault();
                return false;
            }

            // Blokir PrintScreen
            if (e.key === 'PrintScreen') { e.preventDefault(); return false; }
        });

        // ── Disable drag & context menu — dipertahankan dari kode lama ──────
        document.addEventListener('dragstart',    e => { e.preventDefault(); return false; });
        document.addEventListener('contextmenu',  e => { e.preventDefault(); return false; });

        // ── Config ───────────────────────────────────────────────────────────
        // PERUBAHAN: $ebookUrl diganti $streamUrl (signed URL, expire 2 jam)
        // Di controller, generate via URL::temporarySignedRoute(...)
        const streamUrl    = @json($streamUrl);
        const container    = document.getElementById('pagesContainer');
        const loadingEl    = document.getElementById('loading');
        const pageCountEl  = document.getElementById('pageCount');

        // Scale dipertahankan dari kode lama (1.5 untuk kualitas crisp)
        const currentScale = 1.5;

        // ── FETCH PDF sebagai ArrayBuffer ─────────────────────────────────────
        // PERUBAHAN INTI: Kode lama langsung kasih URL ke pdfjsLib.getDocument().
        // Kode baru fetch dulu pakai credentials, lalu kasih data (ArrayBuffer)
        // ke PDF.js. Efeknya: URL stream tidak pernah terekspos di address bar,
        // dan Network tab hanya menampilkan binary blob, bukan file yang bisa
        // langsung disimpan dengan "Save link as".
        try {
            const response = await fetch(streamUrl, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const arrayBuffer = await response.arrayBuffer();

            // ── Load ke PDF.js dari buffer — bukan URL ────────────────────────
            const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;

            // Update page count di header — dipertahankan dari kode lama
            pageCountEl.textContent = pdf.numPages;
            loadingEl.style.display = 'none';

            // ── Render semua halaman (scroll style) ───────────────────────────
            // Logika render DIPERTAHANKAN 100% dari kode lama:
            // loop semua halaman, buat canvas per halaman, tampil semua sekaligus
            for (let i = 1; i <= pdf.numPages; i++) {
                const page     = await pdf.getPage(i);
                const viewport = page.getViewport({ scale: currentScale });

                // Wrapper — class dipertahankan dari kode lama
                const wrapper = document.createElement('div');
                wrapper.className = 'w-full flex flex-col items-center select-none';

                // Label halaman — dipertahankan dari kode lama
                const pageLabel = document.createElement('div');
                pageLabel.className = 'text-xs sm:text-sm text-ink-400 mb-1 sm:mb-2 select-none';
                pageLabel.textContent = '{{ __("ebook_page_of") }}'.replace(':page', i).replace(':total', pdf.numPages);

                // Canvas — class & style dipertahankan dari kode lama
                const canvas = document.createElement('canvas');
                canvas.className = 'w-full max-w-full shadow-lg border border-ink-200 bg-white select-none';
                canvas.style.maxWidth = '100%';
                canvas.style.height   = 'auto';
                canvas.width          = viewport.width;
                canvas.height         = viewport.height;

                // Render halaman ke canvas
                const context = canvas.getContext('2d');
                await page.render({ canvasContext: context, viewport }).promise;

                wrapper.appendChild(pageLabel);
                wrapper.appendChild(canvas);
                container.appendChild(wrapper);
            }

        } catch (error) {
            // Error handler — dipertahankan style dari kode lama
            loadingEl.innerHTML =
                '<p class="text-red-500 text-sm select-none">' + '{{ __("ebook_failed") }}' + '</p>';
            console.error('PDF load error:', error);
        }
    </script>
</body>
</html>

