@extends('layouts.cms')

@push('styles')
    <style>
        .chapter-banner-card {
            background: linear-gradient(135deg, #0f4c81 0%, #1a6bb5 60%, #2196f3 100%);
            color: #ffffff;
            border-radius: 20px;
            padding: 1.75rem;
            box-shadow: 0 10px 25px rgba(15, 76, 129, 0.25);
            position: relative;
            overflow: hidden;
        }

        .chapter-banner-card::before {
            content: "";
            position: absolute;
            right: -50px;
            top: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            pointer-events: none;
        }

        .chapter-banner-card::after {
            content: "";
            position: absolute;
            left: -20px;
            bottom: -40px;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.04);
            border-radius: 50%;
            pointer-events: none;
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
    <x-cms.page-header title="Chapter Translations" :breadcrumb="[
        ['label' => 'Dashboard', 'link' => route('cms.dashboard')],
        ['label' => 'Chapters', 'link' => route('cms.hadith-chapters.index', ['book_id' => $chapter->hadith_book_id])],
        ['label' => $chapter->name ?? 'Chapter'],
    ]" />

    {{-- Parent Chapter Details Banner --}}
    <div class="chapter-banner-card mt-3 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <x-cms.back-button to="Chapters" :href="route('cms.hadith-chapters.index', ['book_id' => $chapter->hadith_book_id])" />
                    <span class="banner-pill">
                        Chapter {{ $chapter->chapter_number }}
                    </span>
                    @if ($chapter->book)
                        <span class="banner-pill">
                            {{ $chapter->book->displayName() }}
                        </span>
                    @endif
                </div>

                <h2 class="fw-bold text-white mb-1" dir="auto">{{ $chapter->name }}</h2>
                <p class="text-white text-opacity-75 mb-0">
                    <i class="ti ti-notes me-1"></i> {{ number_format($chapter->hadith_count ?? 0) }} Hadiths
                    @if ($chapter->slug)
                        <span
                            class="ms-2 banner-pill">{{ $chapter->slug }}</span>
                    @endif
                </p>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-md-block">
                    <span class="d-block text-white text-opacity-75 small">Translations</span>
                    <h3 class="text-white fw-bold mb-0">{{ $translations->count() }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <x-cms.translation-list :translations="$translations" route="cms.hadith-chapter-translations" :parent="$chapter->id" :current="$translation?->id" />

        {{-- Form Section: Create or Edit Translation --}}
        <div class="col-lg-8">
            <div class="form-card p-4">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">
                            {{ $translation?->id ? 'Edit Translation' : 'Add New Translation' }}
                        </h5>
                        <small class="text-muted">Manage localized content for this chapter</small>
                    </div>

                    @if ($translation?->id)
                        <a href="{{ route('cms.hadith-chapter-translations.index', [$chapter->id]) }}"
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
                        ? route('cms.hadith-chapter-translations.update', $translation->id)
                        : route('cms.hadith-chapter-translations.store');

                    $method = $translation?->id ? 'PUT' : 'POST';
                @endphp

                <form class="row g-3 needs-validation" novalidate action="{{ $url }}" method="POST">
                    @csrf
                    @method($method)

                    <input type="hidden" name="hadith_chapter_id" value="{{ $chapter->id }}">

                    <div class="col-12">
                        <label for="lang" class="form-label fw-semibold">Language <span
                                class="text-danger">*</span></label>
                        <select class="form-select rounded-3 @error('lang') is-invalid @enderror" name="lang" required
                            {{ $translation?->id ? 'disabled' : '' }}>
                            <option value="">Select language</option>
                            @foreach (config('app.languages') as $key => $langName)
                                @continue($key == 'ar')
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

                    <div class="col-12">
                        <label for="name" class="form-label fw-semibold">Chapter Title <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3 @error('name') is-invalid @enderror"
                            name="name" id="name" value="{{ old('name', $translation?->name) }}"
                            placeholder="Localized chapter title" required>
                        <div class="invalid-feedback">Chapter title is required.</div>
                    </div>

                    <div class="col-12">
                        <label for="name_romanized" class="form-label fw-semibold">Title (Romanized)</label>
                        <input type="text" class="form-control rounded-3" name="name_romanized" id="name_romanized"
                            value="{{ old('name_romanized', $translation?->name_romanized) }}"
                            placeholder="e.g. Babu fi salat al-fajr">
                        <small class="text-muted">Transliteration of the Arabic/original title.</small>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <textarea class="form-control rounded-3" name="description" id="description" rows="4"
                            placeholder="Chapter overview, context or notes...">{{ old('description', $translation?->description) }}</textarea>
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
        // Bootstrap 5 form validation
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
