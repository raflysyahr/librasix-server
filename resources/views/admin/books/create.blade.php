{{-- resources/views/admin/books/create.blade.php --}}
@extends('layouts.app')
@section('title', __('add_book'))

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('admin.books.index') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-primary-600 mb-6 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        {{ __('back_to_book_list') }}
    </a>

    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('add_book') }}</h1>
        <p class="text-ink-500 text-sm mt-0.5">{{ __('add_book_desc') }}</p>
    </div>

    <form method="POST" action="{{ route('admin.books.store') }}" enctype="multipart/form-data" x-data="bookForm()">
        @csrf
        <div class="grid lg:grid-cols-4 gap-6">

            {{-- Left: Cover Upload --}}
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-100 sticky top-24">
                    <h3 class="font-semibold text-ink-800 text-sm mb-4">{{ __('book_cover') }}</h3>
                    <div class="relative" x-data="{ dragging: false }">
                        <div x-show="!previewUrl"
                            class="aspect-[2/3] bg-ink-50 rounded-xl border-2 border-dashed transition-all cursor-pointer"
                            :class="dragging ? 'border-primary-500 bg-primary-50' : 'border-ink-200 hover:border-primary-400 hover:bg-primary-50/30'"
                            @dragover.prevent="dragging = true"
                            @dragleave.prevent="dragging = false"
                            @drop.prevent="dragging = false; handleDrop($event)"
                            @click="$refs.coverInput.click()">
                            <div class="w-full h-full flex flex-col items-center justify-center">
                                <svg class="w-12 h-12 text-ink-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <p class="text-xs text-ink-400 text-center px-4">
                                    {{ __('drag_image_here') }}
                                </p>
                                <p class="text-xs text-ink-300 mt-2">{{ __('cover_format_hint') }}</p>
                            </div>
                        </div>

                        <div x-show="previewUrl"  class="relative aspect-[2/3] rounded-xl overflow-hidden group">
                            <img :src="previewUrl" class="w-full h-full object-cover" id="coverPreview">
                            <div class="absolute inset-0 bg-ink-900/0 group-hover:bg-ink-900/50 transition-all flex items-center justify-center">
                                <div class="opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center gap-2">
                                    <button type="button" @click="$refs.coverInput.click()" class="p-2 bg-white/90 rounded-full hover:bg-white transition-colors">
                                        <svg class="w-5 h-5 text-ink-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                        </svg>
                                    </button>
                                    <button type="button" @click="removeImage()" class="p-2 bg-red-500/90 rounded-full hover:bg-red-500 transition-colors">
                                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div class="absolute bottom-0 left-0 right-0 p-2 bg-gradient-to-t from-ink-900/60 to-transparent opacity-0 group-hover:opacity-100 transition-opacity">
                                <p class="text-white text-xs text-center">{{ __('click_to_change') }}</p>
                            </div>
                        </div>

                        <input type="file" name="cover" accept="image/*" x-ref="coverInput" @change="handleFile($event)" class="hidden" id="coverInput">
                    </div>

                    {{-- Tambahan: Input URL Cover --}}
                    <div class="mt-4 pt-4 border-t border-ink-100">
                        <label class="text-xs font-medium text-ink-600 mb-2 block">{{ __('or_use_cover_url') }}</label>
                        <input type="url" name="cover_url" id="coverUrlInput"
                            class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                            placeholder="{{ __('cover_url_placeholder') }}"
                            oninput="updatePreviewFromUrl(this.value)">
                        <p class="text-xs text-ink-400 mt-1">{{ __('cover_url_hint') }}</p>
                    </div>

                    @if($errors->has('cover'))
                        <p class="text-red-500 text-xs mt-2 flex items-center gap-1">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $errors->first('cover') }}
                        </p>
                    @endif

                    {{-- Ebook Upload --}}
                    <div class="mt-4 pt-4 border-t border-ink-100">
                        <label class="text-xs font-medium text-ink-600 mb-2 block">{{ __('ebook_file') }}</label>
                        <div class="flex items-center gap-3">
                            <label for="ebookInput" class="flex-1 flex items-center justify-center gap-2 px-4 py-3 border-2 border-dashed border-ink-200 rounded-xl cursor-pointer hover:border-primary-400 hover:bg-primary-50/10 transition-colors">
                                <svg class="w-5 h-5 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                <span class="text-sm text-ink-500" id="ebookName">{{ __('click_upload_pdf') }}</span>
                            </label>
                            <input type="file" name="ebook" accept="application/pdf" id="ebookInput" class="hidden"
                                onchange="handleEbookUpload(this)">
                        </div>
                        <p id="ebookPages" class="text-xs text-primary-600 mt-2 hidden">
                            <span id="pageCount">0</span> {{ __('pages_detected', ['count' => '']) }}
                        </p>
                        @if($errors->has('ebook'))
                            <p class="text-red-500 text-xs mt-2 flex items-center gap-1">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                {{ $errors->first('ebook') }}
                            </p>
                        @endif
                    </div>

                    @if(env('ASSET_MODE', 'online') === 'offline')
                        <script src="{{ asset('build/assets/pdfjs/pdf.min.js') }}"></script>
                        <script>
                        pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('build/assets/pdfjs/pdf.worker.min.js') }}';
                    @else
                        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
                        <script>
                        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    @endif

                        function handleEbookUpload(input) {
                            const file = input.files[0];
                            if (!file) return;

                            const nameEl = document.getElementById('ebookName');
                            const pagesEl = document.getElementById('ebookPages');
                            const countEl = document.getElementById('pageCount');

                            if (nameEl) nameEl.textContent = file.name;
                            if (pagesEl) {
                                pagesEl.classList.remove('hidden');
                                if (countEl) countEl.textContent = '...';
                            }

const reader = new FileReader();
                            reader.onload = function(e) {
                                const typedarray = new Uint8Array(e.target.result);
                                pdfjsLib.getDocument(typedarray).promise.then(function(pdf) {
                                    if (countEl) countEl.textContent = pdf.numPages;

                                    // Also update manual input field
                                    const manualInput = document.querySelector('input[name="ebook_pages"]');
                                    if (manualInput) manualInput.value = pdf.numPages;

                                    let pagesInput = document.getElementById('ebookPagesInput');
                                    if (pagesInput) pagesInput.remove();
                                    pagesInput = document.createElement('input');
                                    pagesInput.type = 'hidden';
                                    pagesInput.name = 'ebook_pages';
                                    pagesInput.id = 'ebookPagesInput';
                                    pagesInput.value = pdf.numPages;
                                    input.parentElement.appendChild(pagesInput);
                                    console.log('Set ebook_pages to:', pdf.numPages);
                                }).catch(function() {
                                    if (countEl) countEl.textContent = '?';
                                });
                            };
                            reader.readAsArrayBuffer(file);
                        }
                    </script>

                    <div class="mt-4 p-3 bg-primary-50 rounded-xl">
                        <p class="text-xs text-primary-700 font-medium mb-1 flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ __('cover_tips') }}
                        </p>
                        <p class="text-xs text-primary-600">{{ __('cover_tips_desc') }}</p>
                    </div>
                </div>
            </div>

            {{-- Right: Book Details --}}
            <div class="lg:col-span-3 space-y-5">
                {{-- Basic Info --}}
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-100">
                    <h3 class="font-semibold text-ink-800 text-sm mb-4 flex items-center gap-2">
                        <span class="w-5 h-5 bg-primary-100 rounded-md flex items-center justify-center text-xs font-bold">1</span>
                        {{ __('basic_information') }}
                    </h3>
                    <div class="space-y-4">
                        <x-inputs.text name="title" :label="__('book_title')" :required="true" :placeholder="__('book_title_placeholder')" />

                        <div class="grid sm:grid-cols-2 gap-4">
                            <x-inputs.text name="isbn" :label="__('isbn')" :placeholder="__('isbn_placeholder')" />
                            <x-inputs.select name="language" :label="__('language')">
                                <option value="Indonesia" {{ old('language','Indonesia') == 'Indonesia' ? 'selected' : '' }}>{{ __('lang_indonesian') }}</option>
                                <option value="Inggris" {{ old('language') == 'Inggris' ? 'selected' : '' }}>{{ __('lang_english') }}</option>
                                <option value="Mandarin" {{ old('language') == 'Mandarin' ? 'selected' : '' }}>{{ __('lang_mandarin') }}</option>
                                <option value="Jepang" {{ old('language') == 'Jepang' ? 'selected' : '' }}>{{ __('lang_japanese') }}</option>
                                <option value="Arab" {{ old('language') == 'Arab' ? 'selected' : '' }}>{{ __('lang_arabic') }}</option>
                                <option value="Lainnya" {{ old('language') == 'Lainnya' ? 'selected' : '' }}>{{ __('lang_other') }}</option>
                            </x-inputs.select>
                        </div>

                        <x-inputs.textarea name="synopsis" :label="__('synopsis')" :placeholder="__('synopsis_placeholder')" />
                    </div>
                </div>

                {{-- Relations --}}
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-100">
                    <h3 class="font-semibold text-ink-800 text-sm mb-4 flex items-center gap-2">
                        <span class="w-5 h-5 bg-primary-100 rounded-md flex items-center justify-center text-xs font-bold">2</span>
                        {{ __('author_and_publisher') }}
                    </h3>
                    <div class="grid sm:grid-cols-3 gap-4">
                        <x-inputs.select name="author_id" :label="__('author')" :required="true">
                            <option value="">{{ __('select_author') }}</option>
                            @foreach($authors as $author)
                                <option value="{{ $author->id }}" {{ old('author_id') == $author->id ? 'selected' : '' }}>{{ $author->name }}</option>
                            @endforeach
                        </x-inputs.select>
                        <x-inputs.select name="publisher_id" :label="__('publisher')" :required="true">
                            <option value="">{{ __('select_publisher') }}</option>
                            @foreach($publishers as $pub)
                                <option value="{{ $pub->id }}" {{ old('publisher_id') == $pub->id ? 'selected' : '' }}>{{ $pub->name }}</option>
                            @endforeach
                        </x-inputs.select>
                        <x-inputs.select name="category_id" :label="__('category')" :required="true">
                            <option value="">{{ __('select_category') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </x-inputs.select>
                    </div>
                    <div class="flex gap-4 mt-2">
                        <a href="{{ route('admin.authors.create') }}" class="text-xs text-primary-600 hover:text-primary-700">+ {{ __('add_author') }}</a>
                        <a href="{{ route('admin.publishers.create') }}" class="text-xs text-primary-600 hover:text-primary-700">+ {{ __('add_publisher') }}</a>
                        <a href="{{ route('admin.categories.create') }}" class="text-xs text-primary-600 hover:text-primary-700">+ {{ __('add_category') }}</a>
                    </div>
                </div>

                {{-- Publication Details --}}
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-100">
                    <h3 class="font-semibold text-ink-800 text-sm mb-4 flex items-center gap-2">
                        <span class="w-5 h-5 bg-primary-100 rounded-md flex items-center justify-center text-xs font-bold">3</span>
                        {{ __('publication_details') }}
                    </h3>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('publication_year') }} <span class="text-red-500">*</span></label>
                            <input type="number" name="publish_year" value="{{ old('publish_year', date('Y')) }}" min="1000" max="{{ date('Y')+1 }}" required
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm @error('publish_year') border-red-400 @enderror">
                            @error('publish_year')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('number_of_pages') }}</label>
                            <input type="number" name="total_pages" value="{{ old('total_pages') }}" min="1"
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                                placeholder="0">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('ebook_pages') }}</label>
                            <input type="number" name="ebook_pages" value="{{ old('ebook_pages') }}" min="1"
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                                placeholder="{{ __('ebook_pages_placeholder') }}">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('edition') }}</label>
                            <input type="text" name="edition" value="{{ old('edition') }}"
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                                placeholder="{{ __('edition_placeholder') }}">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('stock') }} <span class="text-red-500">*</span></label>
                            <input type="number" name="stock" value="{{ old('stock', 1) }}" min="1" required
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm @error('stock') border-red-400 @enderror">
                            @error('stock')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('weight_gram') }}</label>
                            <input type="number" name="weight" value="{{ old('weight') }}" min="0" step="0.01"
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                                placeholder="0.00">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('width_cm') }}</label>
                            <input type="number" name="width" value="{{ old('width') }}" min="0" step="0.1"
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                                placeholder="0.0">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('length_cm') }}</label>
                            <input type="number" name="length" value="{{ old('length') }}" min="0" step="0.1"
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                                placeholder="0.0">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('fine_per_day') }}</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-400 text-sm">Rp</span>
                                <input type="number" name="late_fee_per_day" value="{{ old('late_fee_per_day', 1000) }}" min="0" step="500"
                                    class="w-full pl-8 pr-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('fine_multiplier') }}</label>
                            <div class="relative">
                                <input type="number" name="fine_multiplier" value="{{ old('fine_multiplier', 1) }}"
                                    min="1" max="10" step="1"
                                    class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm @error('fine_multiplier') border-red-400 @enderror"
                                    placeholder="1">
                                <p class="text-2xs text-ink-400 mt-1">{{ __('fine_multiplier_hint') }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('shelf_location') }}</label>
                            <input type="text" name="shelf_location" value="{{ old('shelf_location') }}"
                                class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                                placeholder="{{ __('shelf_location_placeholder') }}">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4 mt-4">
                        <x-inputs.select name="risk_level" :label="__('risk_level')">
                            <option value="low" {{ old('risk_level', 'low') == 'low' ? 'selected' : '' }}>{{ __('risk_low') }}</option>
                            <option value="medium" {{ old('risk_level') == 'medium' ? 'selected' : '' }}>{{ __('risk_medium') }}</option>
                            <option value="high" {{ old('risk_level') == 'high' ? 'selected' : '' }}>{{ __('risk_high') }}</option>
                        </x-inputs.select>
                        <div>
                            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('replacement_price') }}</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-400 text-sm">Rp</span>
                                <input type="number" name="replacement_price" value="{{ old('replacement_price') }}" min="0"
                                    class="w-full pl-8 pr-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                                    placeholder="{{ __('replacement_optional') }}">
                            </div>
                            <p class="text-xs text-ink-400 mt-1">{{ __('replacement_auto_hint') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Additional Options --}}
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-100">
                    <h3 class="font-semibold text-ink-800 text-sm mb-4 flex items-center gap-2">
                        <span class="w-5 h-5 bg-primary-100 rounded-md flex items-center justify-center text-xs font-bold">4</span>
                        {{ __('additional_options') }}
                    </h3>
                    <div class="space-y-3">
                        <label class="flex items-center gap-3 cursor-pointer group">
                            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }}
                                class="w-4 h-4 rounded text-primary-600 focus:ring-primary-400">
                            <div>
                                <span class="text-sm font-medium text-ink-700 group-hover:text-ink-900">{{ __('featured_book') }}</span>
                                <p class="text-xs text-ink-400">{{ __('featured_book_desc') }}</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 cursor-pointer group">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}
                                class="w-4 h-4 rounded text-primary-600 focus:ring-primary-400">
                            <div>
                                <span class="text-sm font-medium text-ink-700 group-hover:text-ink-900">{{ __('active_book') }}</span>
                                <p class="text-xs text-ink-400">{{ __('active_book_desc') }}</p>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Submit --}}
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="flex-1 sm:flex-none sm:px-8 py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all hover:-translate-y-0.5 text-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        {{ __('save_book') }}
                    </button>
                    <a href="{{ route('admin.books.index') }}" class="flex-1 sm:flex-none sm:px-8 py-3 border border-ink-300 text-ink-600 font-semibold rounded-xl hover:bg-ink-50 transition-colors text-sm text-center">
                        {{ __('cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function bookForm() {
    return {
        previewUrl: null,
        synopsis: '',

        handleFile(event) {
            const file = event.target.files[0];
            if (file) {
                if (file.size > 2 * 1024 * 1024) {
                    alert('{{ __('file_size_too_large') }}');
                    return;
                }
                if (!file.type.startsWith('image/')) {
                    alert('{{ __('file_must_be_image') }}');
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => { this.previewUrl = e.target.result; };
                reader.readAsDataURL(file);
            }
        },

        handleDrop(event) {
            const files = event.dataTransfer.files;
            if (files.length > 0) {
                const file = files[0];
                const input = this.$refs.coverInput;
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                input.files = dataTransfer.files;
                this.handleFile({ target: input });
            }
        },

        removeImage() {
            this.previewUrl = null;
            this.$refs.coverInput.value = '';
        }
    }
}

window.updatePreviewFromUrl = function(url) {
    const preview = document.getElementById('coverPreview');
    if (url && url.match(/^https?:\/\/.+/)) {
        preview.src = url;
        preview.parentElement.classList.remove('hidden');
    }
};
</script>
@endsection
