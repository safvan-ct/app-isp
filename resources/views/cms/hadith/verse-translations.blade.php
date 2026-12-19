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

        .arabic-verse-heading {
            color: rgba(255, 255, 255, 0.75);
            margin-bottom: 0.25rem;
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
        ['label' => 'Hadith Verses', 'link' => route('cms.hadith-verses.index')],
        ['label' => 'Translations'],
    ]" />

    {{-- Verse Banner Card --}}
    <div class="verse-banner-card mt-3 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <x-cms.back-button to="Hadith Verses" :href="route('cms.hadith-verses.index', array_filter(['book_id' => $verse->hadith_book_id, 'chapter_id' => $verse->hadith_chapter_id]))" />
            <span class="banner-pill">Hadith {{ $verse->hadith_number ?? 'without number' }}</span>
            <span class="banner-pill">{{ $verse->book->displayName() }}</span>
            @if ($verse->chapter)
                <span class="banner-pill">Chapter {{ $verse->chapter->chapter_number }}</span>
            @endif
            @if ($verse->volume)
                <span class="banner-pill">Volume {{ $verse->volume }}</span>
            @endif
            @if ($verse->status)
                <span class="banner-pill">{{ $verse->status }}{{ $verse->graded_by ? " ({$verse->graded_by})" : '' }}</span>
            @endif
        </div>

        @if ($verse->heading)
            <div class="arabic-verse-preview arabic-verse-heading" lang="ar">{{ $verse->heading }}</div>
        @endif
        @if ($verse->text)
            <div class="arabic-verse-preview" lang="ar">{{ $verse->text }}</div>
        @endif
    </div>

    <div class="row g-4">
        <x-cms.translation-list :translations="$translations" route="cms.hadith-verse-translations" :parent="$verse->id" :current="$translation?->id" />

        {{-- Form: Create or Edit Translation --}}
        <div class="col-lg-8">
            <div class="form-card p-4">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">
                            {{ $translation?->id ? 'Edit Translation' : 'Add New Translation' }}
                        </h5>
                        <small class="text-muted">Hadith {{ $verse->hadith_number }}</small>
                    </div>

                    @if ($translation?->id)
                        <a href="{{ route('cms.hadith-verse-translations.index', [$verse->id]) }}"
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
                        ? route('cms.hadith-verse-translations.update', $translation->id)
                        : route('cms.hadith-verse-translations.store');
                    $method = $translation?->id ? 'PUT' : 'POST';
                @endphp

                <form class="row g-3 needs-validation" novalidate action="{{ $url }}" method="POST">
                    @csrf
                    @method($method)
                    <input type="hidden" name="hadith_verse_id" value="{{ $verse?->id }}">

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Language <span class="text-danger">*</span></label>
                        <select class="form-select rounded-3 @error('lang') is-invalid @enderror" name="lang" required
                            {{ $translation?->id ? 'disabled' : '' }}>
                            <option value="">Select language</option>
                            @foreach (config('app.languages') as $key => $langName)
                                <option value="{{ $key }}"
                                    {{ old('lang', $translation?->lang) == $key ? 'selected' : '' }}>
                                    {{ $langName }} ({{ strtoupper($key) }})
                                </option>
                            @endforeach
                        </select>
                        @if ($translation?->id)
                            <input type="hidden" name="lang" value="{{ $translation->lang }}">
                        @endif
                        <div class="invalid-feedback">Please select a language.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status (Romanized)</label>
                        <input type="text" class="form-control rounded-3" name="status_romanized"
                            value="{{ old('status_romanized', $translation?->status_romanized) }}"
                            placeholder="e.g. Sahih, Hasan, Da'if">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Narrator</label>
                        <input type="text" class="form-control rounded-3" name="narrator"
                            value="{{ old('narrator', $translation?->narrator) }}" placeholder="e.g. Abu Huraira">
                        <small class="text-muted">Name of the hadith narrator in the target language.</small>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Heading</label>
                        <input type="text" class="form-control rounded-3 @error('heading') is-invalid @enderror"
                            name="heading" value="{{ old('heading', $translation?->heading) }}"
                            placeholder="Chapter/section heading for this hadith">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Hadith Text <span class="text-danger">*</span></label>
                        <textarea class="form-control rounded-3 @error('text') is-invalid @enderror" name="text" rows="8" required
                            placeholder="Full hadith text in the selected language...">{{ old('text', $translation?->text) }}</textarea>
                        <div class="invalid-feedback">Hadith text is required.</div>
                    </div>

                    <div class="col-12 text-end pt-2">
                        <button class="btn btn-primary rounded-3 px-4 shadow-sm" type="submit">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $translation?->id ? 'UPDATE TRANSLATION' : 'SAVE TRANSLATION' }}
                        </button>
                    </div>
                </form>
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
