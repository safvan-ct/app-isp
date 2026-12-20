@extends('layouts.cms')

@php
    use App\Enums\ImportSource;
    use App\Enums\ImportStatus;
    use App\Enums\ImportType;

    // What staff can do after a run. An import button starts at once, with the choice of the log.
    $importStep = function ($log, string $entity, string $text) {
        // A deleted collection or book has no id here any more, and no id means "all".
        $isGone = $log->title !== 'All collections' && (!$log->hadith_collection_id || (!$log->hadith_book_id && str_contains($log->title, ': ')));

        return $isGone ? null : [
            'permission' => "update hadith-{$entity}",
            'text' => $text,
            'url' => route("cms.hadith-{$entity}s.import"),
            'choice' => ['type' => $log->source->value, 'collection_id' => $log->hadith_collection_id, 'book_id' => $log->hadith_book_id],
        ];
    };
    $viewStep = fn($log, string $entity, string $text) => [
        'permission' => "view hadith-{$entity}s",
        'text' => $text,
        'url' => route("cms.hadith-{$entity}s.index", array_filter(['collection_id' => $log->hadith_collection_id, 'book_id' => $log->hadith_book_id])),
    ];
    // The same for the Quran, where the choice is one chapter or all.
    $quranStep = fn($log, string $text) => $log->title !== 'All chapters' && !$log->quran_chapter_id ? null : [
        'permission' => 'update quran-verse',
        'text' => $text,
        'url' => route('cms.quran-verses.import'),
        'choice' => array_filter(['chapter_id' => $log->quran_chapter_id, 'languages' => $log->languages]) ?: new stdClass(),
    ];
    $nextStep = fn($log) => match ($log->type) {
        ImportType::QURAN_CHAPTERS => $log->isCompleted()
            ? $quranStep($log, 'Next: import verses')
            : ['permission' => 'update quran-chapter', 'text' => 'Import chapters again', 'url' => route('cms.quran-chapters.import'), 'choice' => new stdClass()],
        ImportType::QURAN_VERSES => $log->isCompleted()
            ? [
                'permission' => 'view quran-verses',
                'text' => 'View the verses',
                'url' => route('cms.quran-verses.index', array_filter(['chapter_id' => $log->quran_chapter_id])),
            ]
            : $quranStep($log, 'Import verses again'),
        ImportType::COLLECTIONS => $log->isCompleted()
            ? $importStep($log, 'book', 'Next: import books')
            : $importStep($log, 'collection', 'Import collections again'),
        ImportType::BOOKS => $log->isCompleted()
            ? $importStep($log, 'chapter', 'Next: import chapters')
            : $importStep($log, 'book', 'Import books again'),
        ImportType::CHAPTERS => $log->isCompleted()
            ? $viewStep($log, 'chapter', 'View the chapters')
            : $importStep($log, 'chapter', 'Import chapters again'),
        ImportType::VERSES => $log->isCompleted()
            ? $viewStep($log, 'verse', 'View the hadiths')
            : $importStep($log, 'verse', 'Import hadiths again'),
        ImportType::LESSONS => ['permission' => 'view lessons', 'text' => 'View the lessons', 'url' => route('cms.lessons.index')],
    };

    $cards = [
        ['Total Imports', 'ti-history', 'primary', number_format($stats['total'])],
        ['Completed', 'ti-circle-check', 'success', number_format($stats['completed'])],
        ['Need Attention', 'ti-alert-triangle', 'warning', number_format($stats['attention'])],
        ['Last Import', 'ti-clock', 'info', $stats['last']?->created_at->locale('en')->diffForHumans() ?? 'Never'],
    ];
    // What the table and the details of a log both show
    $rows = $logs->map(function ($log) use ($latestIds, $nextStep, $collections) {
        $status = $log->displayStatus();
        $isLatest = in_array($log->id, $latestIds);
        $unit = $log->type->unit();
        $done = count($log->done_parts ?? []);
        $failed = count($log->failed_parts ?? []);
        $counts = collect(['new' => $log->new_count, 'updated' => $log->updated_count, 'skipped' => $log->skipped_count])
            ->filter()
            ->map(fn($count, $word) => number_format($count) . " {$word}")
            ->join(', ');
        $timing = 'Started ' . $log->started_at->format('d M Y, H:i') . ' UTC'
            . ($log->completed_at ? ', took ' . $log->started_at->locale('en')->diffForHumans($log->completed_at, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2]) : '') . '.';
        $step = $isLatest && !in_array($status, [ImportStatus::QUEUED, ImportStatus::RUNNING]) ? $nextStep($log) : null;


        // The same import for one collection, by its name. Only sunnah.com has chapters inside a book.
        $entity = match ($log->type) {
            ImportType::BOOKS => 'book',
            ImportType::CHAPTERS => $log->source === ImportSource::SUNNAH ? 'chapter' : null,
            ImportType::VERSES => 'verse',
            default => null,
        };
        $one = $step && $entity && Auth::user()->can("update hadith-{$entity}") ? [
            'url' => route("cms.hadith-{$entity}s.import"),
            // A check that finds nothing leaves no log. The background imports need theirs.
            'check' => $entity === 'book' ? ['check' => 1] : [],
            'ids' => $collections->where('type', $log->source->collectionType())->pluck('id', 'name')->all(),
        ] : null;

        return compact('log', 'status', 'isLatest', 'unit', 'done', 'failed', 'counts', 'timing', 'step', 'one');
    });
@endphp

@push('styles')
    <style>
        .log-table td {
            vertical-align: middle;
            white-space: normal;
        }
    </style>
@endpush

@section('content')
    <x-cms.page-header title="Import Logs" :breadcrumb="[['label' => 'Dashboard', 'link' => route('cms.dashboard')], ['label' => 'Import Logs']]" />

    @if ($workerCommand)
        <div class="alert alert-warning mt-3" role="alert">
            <strong>An import is waiting, but the background worker is not running.</strong>
            Start it in a terminal in the project folder, and keep it open: <code>{{ $workerCommand }}</code>
        </div>
    @endif

    <div class="row g-3 mb-4">
        @foreach ($cards as [$label, $icon, $color, $value])
            <x-cms.stat-card :label="$label" :icon="$icon" :color="$color" :value="$value" />
        @endforeach
    </div>

    <form method="GET" action="{{ route('cms.import-logs.index') }}" class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 row g-3 align-items-end">
            @foreach (['type' => ['What', $types], 'source' => ['Source', $sources], 'status' => ['Status', $statuses]] as $name => [$label, $options])
                <div class="col-xl-2 col-md-4">
                    <label class="form-label small fw-semibold mb-1" for="filter_{{ $name }}">{{ $label }}</label>
                    <select class="form-select rounded-3" id="filter_{{ $name }}" name="{{ $name }}"
                        onchange="this.form.submit()">
                        <option value="">All</option>
                        @foreach ($options as $option)
                            <option value="{{ $option->value }}" @selected(($filters[$name] ?? '') === $option->value)>
                                {{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach

            <div class="col-xl col-md-6">
                <label class="form-label small fw-semibold mb-1" for="filter_search">Name</label>
                <input type="search" class="form-control rounded-3" id="filter_search" name="search"
                    value="{{ $filters['search'] ?? '' }}" placeholder="Collection, book or chapter">
            </div>

            <div class="col-xl-auto col-md-6 d-flex gap-2">
                <button class="btn btn-primary rounded-3 fw-semibold">Search</button>
                <button type="button" class="btn btn-outline-primary rounded-3 text-nowrap" onclick="location.reload()">
                    <i class="ti ti-refresh me-1"></i>Reload
                </button>
                @if (array_filter($filters))
                    <a href="{{ route('cms.import-logs.index') }}"
                        class="btn btn-outline-secondary rounded-3">Clear</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm rounded-4">
        @if ($logs->isEmpty())
            <div class="card-body text-center py-5">
                <h5 class="fw-bold">{{ array_filter($filters) ? 'No import matches these filters' : 'Nothing has been imported yet' }}</h5>
                <p class="text-muted mb-0">
                    Every import of the Quran, the hadiths and the lessons is listed here.
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table log-table mb-0">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>What</th>
                            <th>Source</th>
                            <th>Result</th>
                            <th>When</th>
                            <th><span class="visually-hidden">Details</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as ['log' => $log, 'status' => $status, 'isLatest' => $isLatest, 'unit' => $unit, 'done' => $done, 'failed' => $failed, 'counts' => $counts, 'timing' => $timing, 'step' => $step])
                            <tr>
                                <td>
                                    <span class="badge bg-light-{{ $status->color() }} text-{{ $status->color() }}">
                                        <i class="ti {{ $status->icon() }} me-1"></i>{{ $status->label() }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $log->title }}</div>
                                    <div class="text-muted small">
                                        <i class="ti {{ $log->type->icon() }} me-1"></i>{{ $log->type->label() }}
                                    </div>
                                </td>
                                <td>{{ $log->source->label() }}</td>
                                <td>
                                    @if ($counts)
                                        <div>{{ $counts }}</div>
                                    @elseif ($log->isCompleted())
                                        <div>No changes</div>
                                    @endif

                                    @if ($unit && $log->total_parts && !$log->isCompleted())
                                        <div class="small text-muted">{{ $done }} of {{ $log->total_parts }}
                                            {{ $unit }} done</div>
                                    @elseif (!$counts && $status === ImportStatus::FAILED)
                                        <div class="small text-danger">{{ Str::limit($log->message, 90) }}</div>
                                    @endif

                                    @if ($log->issues)
                                        <div class="small text-muted">{{ number_format($log->issueCount()) }}
                                            {{ Str::plural('note', $log->issueCount()) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div title="{{ $log->started_at->format('d M Y, H:i') }} UTC">
                                        {{ $log->started_at->locale('en')->diffForHumans() }}</div>
                                    @if ($log->createdBy)
                                        <div class="small text-muted">by {{ $log->createdBy->name }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-secondary rounded-3 text-nowrap" type="button"
                                        data-bs-toggle="modal" data-bs-target="#log-{{ $log->id }}">
                                        Details
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="p-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </div>

    @foreach ($rows as ['log' => $log, 'status' => $status, 'isLatest' => $isLatest, 'unit' => $unit, 'done' => $done, 'failed' => $failed, 'counts' => $counts, 'timing' => $timing, 'step' => $step, 'one' => $one])
        <div class="modal fade log-modal" id="log-{{ $log->id }}" tabindex="-1" aria-labelledby="log-{{ $log->id }}-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header align-items-start pt-4 px-4">
                        <div>
                            <h4 class="modal-title fw-bold text-dark mb-2" id="log-{{ $log->id }}-title">{{ $log->title }}</h4>
                            <span class="badge bg-light-{{ $status->color() }} text-{{ $status->color() }} me-2">
                                <i class="ti {{ $status->icon() }} me-1"></i>{{ $status->label() }}
                            </span>
                            <span class="text-muted small">{{ $log->type->label() }}, source: {{ $log->source->label() }}</span>
                            @if ($log->languages)
                                <div class="text-muted small mt-1">Languages: {{ implode(', ', array_map(fn($lang) => config("app.languages.{$lang}", $lang), $log->languages)) }}</div>
                            @endif
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <h6 class="fw-bold mb-1">What happened</h6>
                        <p class="mb-1">
                            {{ $log->isCompleted() && $log->issues ? 'The import is finished. The notes below say what to check.' : $status->explanation() }}
                        </p>
                        @if ($log->message)
                            <p class="text-muted mb-1">{{ $log->message }}</p>
                        @endif
                        <p class="text-muted small mb-0">
                            {{ $timing }}
                        </p>

                        @if ($unit && $log->total_parts)
                            <div class="mt-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>{{ $done }} of {{ $log->total_parts }} {{ $unit }} done</span>
                                    <span>{{ $log->progressPercent() }}%</span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-{{ $status->color() }}"
                                        style="width: {{ $log->progressPercent() }}%"></div>
                                </div>
                            </div>
                        @endif

                        @if ($failed)
                            <p class="mt-2 mb-0 text-danger small">
                                Failed {{ $unit }}: {{ implode(', ', array_slice($log->failed_parts, 0, 50)) }}{{ $failed > 50 ? ', and ' . ($failed - 50) . ' more' : '' }}
                            </p>
                        @endif

                        @if ($log->issues)
                            <h6 class="fw-bold mt-4 mb-2">Notes</h6>
                            <ul class="list-unstyled mb-0">
                                @foreach ($log->issues as $issue)
                                    <li class="mb-2">
                                        <span>{{ rtrim($issue['reason'], '.') }}{{ $issue['refs'] ? ': ' : '' }}</span>
                                        @php $canCheck = $issue['unit'] === 'collection' && array_intersect_key($one['ids'] ?? [], array_flip($issue['refs'])); @endphp
                                        @if ($issue['refs'])
                                            <strong>{{ number_format($issue['count']) }}
                                                {{ Str::plural($issue['unit'], $issue['count']) }}</strong>
                                            @if ($canCheck)
                                                @foreach ($issue['refs'] as $name)
                                                    <div class="d-flex justify-content-between align-items-center gap-3 py-1 border-bottom">
                                                        <span>{{ $name }}</span>
                                                        @isset($one['ids'][$name])
                                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3 text-nowrap" data-import="{{ $one['url'] }}"
                                                                data-choice="{{ json_encode(['type' => $log->source->value, 'collection_id' => $one['ids'][$name]] + $one['check']) }}" onclick="importOne(this)">Check again</button>
                                                        @endisset
                                                    </div>
                                                @endforeach
                                            @endif
                                            <div class="text-muted small">
                                                {{ $canCheck ? '' : implode(', ', $issue['refs']) }}{{ $issue['count'] > count($issue['refs']) ? ($canCheck ? 'And ' : ', and ') . number_format($issue['count'] - count($issue['refs'])) . ' more' : '' }}
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($log->results)
                            <h6 class="fw-bold mt-4 mb-2">{{ $log->type->isQuran() || $log->type === ImportType::LESSONS ? 'Chapters' : 'Collections' }}</h6>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th class="text-end">New</th>
                                            <th class="text-end">Updated</th>
                                            @if ($one)
                                                <th><span class="visually-hidden">Import again</span></th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($log->results as $result)
                                            <tr class="align-middle">
                                                <td>{{ $result['name'] }}</td>
                                                <td class="text-end">{{ number_format($result['new']) }}</td>
                                                <td class="text-end">{{ number_format($result['updated']) }}</td>
                                                @if ($one)
                                                    <td class="text-end">
                                                        @isset($one['ids'][$result['name']])
                                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3 text-nowrap" data-import="{{ $one['url'] }}"
                                                                data-choice="{{ json_encode(['type' => $log->source->value, 'collection_id' => $one['ids'][$result['name']]]) }}" onclick="importOne(this)">Import again</button>
                                                        @endisset
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if (!$isLatest)
                            <p class="text-muted small mt-3 mb-0">Nothing to do here: this import was run again later.</p>
                        @endif
                    </div>
                    <div class="modal-footer px-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Close</button>
                        @if ($step)
                            @can($step['permission'])
                                @if (isset($step['choice']))
                                    <button type="button" class="btn btn-primary rounded-3" data-import="{{ $step['url'] }}"
                                        data-choice="{{ json_encode($step['choice']) }}" data-after="{{ route('cms.import-logs.index') }}" onclick="runImport(this)">{{ $step['text'] }}</button>
                                @else
                                    <a href="{{ $step['url'] }}" class="btn btn-primary rounded-3">{{ $step['text'] }} <i class="ti ti-arrow-right ms-1"></i></a>
                                @endif
                            @endcan
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
