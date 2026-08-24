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
    @if($mode === 'offline')
        <script src="{{ asset('build/assets/pdfjs/pdf.min.js') }}"></script>
        <script>
            pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('build/assets/pdfjs/pdf.worker.min.js') }}';
        </script>
    @else
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
        <script>
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        </script>
    @endif
    <style>
        .mesh-bg { background: #fdf8f0; }

        /* Disable text selection & copy */
        * {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-touch-callout: none;
        }

        /* Allow canvas for viewing only */
        canvas {
            pointer-events: none;
        }

        /* Responsive */
        .pdf-page canvas {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>
<body class="mesh-bg min-h-screen" oncontextmenu="return false" onselectstart="return false" ondragstart="return false">
    <!-- Header -->
    <nav class="bg-white/90 backdrop-blur-md border-b border-ink-100 sticky top-0 z-50">
        <div class="max-w-4xl mx-auto px-3 py-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <a href="{{ route('books.show', $book->slug) }}" class="flex items-center gap-1.5 text-primary-600 hover:text-primary-700 font-medium text-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span>{{ __('ebook_back') }}</span>
                    </a>
                    <div class="h-4 w-px bg-ink-200"></div>
                    <div>
                        <h1 class="text-sm font-semibold text-ink-900 truncate max-w-[150px] sm:max-w-[200px]">{{ $book->title }}</h1>
                        <p class="text-xs text-ink-500">{{ $book->author->name ?? __('ebook_unknown') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs sm:text-sm text-ink-600">📄 <span id="pageCount">-</span> {{ __('ebook_pages_label') }}</span>
                    {{-- Download button removed for security --}}
                </div>
            </div>
        </div>
    </nav>

    <!-- Watermark overlay -->
    <div class="fixed inset-0 pointer-events-none z-10 select-none" style="opacity: 0.12">
        <div class="h-full w-full flex flex-wrap items-center justify-center overflow-hidden p-8">
            @php
            $appName = config('app.name', 'LibraSix');
            @endphp
            @for($i = 0; $i < 30; $i++)
            <span class="text-4xl sm:text-6xl text-red-300 transform rotate-45 m-4 select-none">{{ $appName }}</span>
            @endfor
        </div>
    </div>

    <!-- Protected Content -->
    <main class="max-w-full mx-auto px-2 py-4 sm:px-4 space-y-4 sm:space-y-6 select-none" oncontextmenu="return false">
        <div id="pagesContainer"></div>
    </main>

    <!-- Loading -->
    <div id="loading" class="fixed inset-0 flex items-center justify-center bg-white/80 z-40">
        <div class="text-center">
            <svg class="animate-spin w-6 h-6 sm:w-8 sm:h-8 text-primary-500 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <p class="text-xs sm:text-sm text-ink-500">{{ __('ebook_loading') }}</p>
        </div>
    </div>

    <script>
        // Disable keyboard shortcuts for copy/save
        document.addEventListener('keydown', function(e) {
            // Block Ctrl+C, Ctrl+U, Ctrl+S, Ctrl+P, F12
            if (e.ctrlKey && ['c', 'u', 's', 'p', 'a'].includes(e.key.toLowerCase())) {
                e.preventDefault();
                return false;
            }
            // Block F12
            if (e.key === 'F12') {
                e.preventDefault();
                return false;
            }
            // Block Print screen
            if (e.key === 'PrintScreen') {
                e.preventDefault();
                return false;
            }
        });

        // Disable drag
        document.addEventListener('dragstart', function(e) {
            e.preventDefault();
            return false;
        });

        // Disable context menu
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            return false;
        });

        const container = document.getElementById('pagesContainer');
        const ebookUrl = '{{ $ebookUrl }}';

        // Fixed high scale for crisp quality
        let currentScale = 1.5;

        pdfjsLib.getDocument(ebookUrl).promise.then(function(pdf) {
            document.getElementById('pageCount').textContent = pdf.numPages;
            document.getElementById('loading').style.display = 'none';

            for (let i = 1; i <= pdf.numPages; i++) {
                pdf.getPage(i).then(function(page) {
                    const viewport = page.getViewport({scale: currentScale});

                    const wrapper = document.createElement('div');
                    wrapper.className = 'w-full flex flex-col items-center select-none';

                    const pageLabel = document.createElement('div');
                    pageLabel.className = 'text-xs sm:text-sm text-ink-400 mb-1 sm:mb-2 select-none';
                    pageLabel.textContent = '{{ __("ebook_page_of") }}'.replace(':page', i).replace(':total', pdf.numPages);

                    const canvas = document.createElement('canvas');
                    canvas.className = 'w-full max-w-full shadow-lg border border-ink-200 bg-white select-none';
                    canvas.style.maxWidth = '100%';
                    canvas.style.height = 'auto';
                    canvas.width = viewport.width;
                    canvas.height = viewport.height;

                    const context = canvas.getContext('2d');
                    page.render({canvasContext: context, viewport: viewport});

                    wrapper.appendChild(pageLabel);
                    wrapper.appendChild(canvas);
                    container.appendChild(wrapper);
                });
            }
        }).catch(function(error) {
            document.getElementById('loading').innerHTML = '<p class="text-red-500 text-sm select-none">' + '{{ __("ebook_failed") }}' + '</p>';
        });
    </script>
</body>
</html>
