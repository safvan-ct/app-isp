@extends('layouts.cms')

@push('styles')
    <style>
        .verse-banner-card {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            color: #ffffff;
            border-radius: 20px;
            padding: 1.75rem;
            box-shadow: 0 10px 30px rgba(15, 52, 96, 0.35);
            position: relative;
            overflow: hidden;
        }

        .verse-banner-card::before {
            content: "";
            position: absolute;
            right: -40px;
            top: -40px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.04);
            border-radius: 50%;
            pointer-events: none;
        }

        .verse-banner-card::after {
            content: "";
            position: absolute;
            left: -20px;
            bottom: -50px;
            width: 160px;
            height: 160px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 50%;
            pointer-events: none;
        }

        .arabic-verse-preview {
            font-family: 'Amiri', 'Traditional Arabic', serif;
            font-size: 1.1rem;
            direction: rtl;
            text-align: right;
            line-height: 2;
            color: #fff;
        }

        .form-card {
            border-radius: 20px;
            border: 1px solid #f0f0f0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            background: #ffffff;
        }

    </style>
@endpush

@section('content')
    <x-cms.page-header title="Verse Translations" :breadcrumb="[
        ['label' => 'Dashboard', 'link' => route('cms.dashboard')],
        ['label' => 'Quran Verses', 'link' => route('cms.quran-verses.index')],
        ['label' => 'Translations'],
    ]" />

    {{-- Verse Banner Card --}}
    <div class="verse-banner-card mt-3 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <x-cms.back-button to="Quran Verses" :href="route('cms.quran-verses.index', array_filter(['chapter_id' => $verse->quran_chapter_id, 'lang' => $translation?->lang]))" />
            <span class="banner-pill">Verse {{ $verse->quran_chapter_id }}:{{ $verse->number_in_chapter }}</span>
            <span class="banner-pill">{{ $verse->chapter->translations->firstWhere('lang', 'en')?->name ?? $verse->chapter->name }}</span>
        </div>

        <div class="arabic-verse-preview" lang="ar">{{ $verse->text }}</div>
    </div>

    <div class="row g-4">
        <x-cms.translation-list :translations="$translations" route="cms.quran-verse-translations" :parent="$verse->id" :current="$translation?->id" />

        {{-- Form: Create or Edit Translation --}}
        <div class="col-lg-8">
            <div class="form-card p-4">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">
                            {{ $translation?->id ? 'Edit Translation' : 'Add New Translation' }}
                        </h5>
                        <small class="text-muted">Verse {{ $verse->quran_chapter_id }}:{{ $verse->number_in_chapter }}</small>
                    </div>

                    @if ($translation && $languages)
                        <a href="{{ route('cms.quran-verse-translations.index', [$verse->id]) }}"
                            class="btn btn-sm btn-light-secondary rounded-pill">
                            <i class="ti ti-plus me-1"></i> New
                        </a>
                    @endif
                </div>

                <x-cms.alert type="success" />
                <x-cms.alert type="error" />

                @if ($errors->any())
                    <div class="alert alert-danger rounded-3 mb-3">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li class="small">{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @php
                    $url = $translation?->id
                        ? route('cms.quran-verse-translations.update', $translation->id)
                        : route('cms.quran-verse-translations.store');
                    $method = $translation?->id ? 'PUT' : 'POST';
                @endphp

                @if (!$translation && !$languages)
                    <p class="mb-0">Every language has a translation. Choose one at the left to edit it.</p>
                @else
                <form class="row g-3 needs-validation" novalidate action="{{ $url }}" method="POST">
                    @csrf
                    @method($method)

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="lang">Language <span class="text-danger">*</span></label>
                        @if ($translation)
                            <input type="text" class="form-control rounded-3" id="lang" value="{{ config("app.languages.{$translation->lang}", $translation->lang) }}" disabled>
                        @else
                            <input type="hidden" name="quran_verse_id" value="{{ $verse->id }}">
                            <select class="form-select rounded-3 @error('lang') is-invalid @enderror" name="lang" id="lang" required>
                                <option value="">Select language</option>
                                @foreach ($languages as $key => $langName)
                                    <option value="{{ $key }}" @selected(old('lang') === $key)>{{ $langName }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback">Please select a language.</div>
                        @endif
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold" for="text">Text <span class="text-danger">*</span></label>
                        <textarea class="form-control rounded-3 @error('text') is-invalid @enderror" name="text" id="text" rows="6" required>{{ old('text', $translation?->text) }}</textarea>
                        <div class="invalid-feedback">Text is required.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold" for="text_romanized">Romanized text</label>
                        <textarea class="form-control rounded-3" name="text_romanized" id="text_romanized" rows="3">{{ old('text_romanized', $translation?->text_romanized) }}</textarea>
                    </div>

                    <div class="col-12 text-end pt-2">
                        <button class="btn btn-primary rounded-3 px-4 shadow-sm" type="submit">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $translation?->id ? 'UPDATE TRANSLATION' : 'SAVE TRANSLATION' }}
                        </button>
                    </div>
                </form>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            'use strict';
            var forms = document.querySelectorAll('.needs-validation');
            Array.prototype.slice.call(forms).forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
@endpush
