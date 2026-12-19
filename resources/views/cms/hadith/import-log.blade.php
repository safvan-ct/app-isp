@extends('layouts.cms')

@php
    use App\Enums\HadithImportStatus;
    use App\Enums\HadithImportType;

    // What staff can do after a run: [permission, link, button text]
    $again = fn($log) => ['import' => $log->source->value, 'collection_id' => $log->hadith_collection_id, 'import_book' => $log->hadith_book_id];
    $view = fn($log) => ['collection_id' => $log->hadith_collection_id, 'book_id' => $log->hadith_book_id];
    $nextStep = fn($log) => match ($log->type) {
        HadithImportType::COLLECTIONS => $log->isCompleted()
            ? ['view hadith-books', route('cms.hadith-books.index', ['import' => $log->source->value]), 'Next: import books']
            : ['view hadith-collections', route('cms.hadith-collections.index'), 'Import collections again'],
        HadithImportType::BOOKS => $log->isCompleted()
            ? [
                'view hadith-chapters',
                route('cms.hadith-chapters.index', array_filter(['import' => $log->source->value, 'collection_id' => $log->hadith_collection_id])),
                'Next: import chapters',
            ]
            : [
                'view hadith-books',
                route('cms.hadith-books.index', array_filter(['import' => $log->source->value, 'collection_id' => $log->hadith_collection_id])),
                'Import books again',
            ],
        HadithImportType::CHAPTERS => [
            'view hadith-chapters',
            route('cms.hadith-chapters.index', array_filter($log->isCompleted() ? $view($log) : $again($log))),
            $log->isCompleted() ? 'View the chapters' : 'Import chapters again',
        ],
        HadithImportType::VERSES => [
            'view hadith-verses',
            route('cms.hadith-verses.index', array_filter($log->isCompleted() ? $view($log) : $again($log))),
            $log->isCompleted() ? 'View the hadiths' : 'Import hadiths again',
        ],
    };

    $cards = [
        ['Total Imports', 'ti-history', 'primary', number_format($stats['total'])],
        ['Completed', 'ti-circle-check', 'success', number_format($stats['completed'])],
        ['Need Attention', 'ti-alert-triangle', 'warning', number_format($stats['attention'])],
        ['Last Import', 'ti-clock', 'info', $stats['last']?->created_at->locale('en')->diffForHumans() ?? 'Never'],
    ];
@endphp

@push('styles')
    <style>
        .stats-card {
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .stats-icon-bg {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
        }

        .log-table td {
            vertical-align: middle;
            white-space: normal;
        }

        .log-details {
            background: #fafafa;
        }
    </style>
@endpush

@section('content')
    <x-cms.page-header title="Hadith Import Logs" :breadcrumb="[['label' => 'Dashboard', 'link' => route('cms.dashboard')], ['label' => 'Hadith Import Logs']]" />

    @if ($workerCommand)
        <div class="alert alert-warning mt-3" role="alert">
            <strong>An import is waiting, but the background worker is not running.</strong>
            Start it in a terminal in the project folder, and keep it open: <code>{{ $workerCommand }}</code>
        </div>
    @endif

    <div class="row g-3 mb-4">
        @foreach ($cards as [$label, $icon, $color, $value])
            <div class="col-xl-3 col-md-6">
                <div class="stats-card p-3 d-flex align-items-center">
                    <div class="stats-icon-bg bg-light-{{ $color }} text-{{ $color }} me-3">
                        <i class="ti {{ $icon }}"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 text-uppercase fw-semibold"
                            style="font-size: 0.75rem; letter-spacing: 0.5px;">{{ $label }}</h6>
                        <h4 class="mb-0 fw-bold">{{ $value }}</h4>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('cms.hadith-import-logs.index') }}" class="card border-0 shadow-sm rounded-4 mb-4">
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

            <div class="col-xl-4 col-md-8">
                <label class="form-label small fw-semibold mb-1" for="filter_search">Collection name</label>
                <input type="search" class="form-control rounded-3" id="filter_search" name="search"
                    value="{{ $filters['search'] ?? '' }}" placeholder="For example: Bukhari">
            </div>

            <div class="col-xl-2 col-md-4 d-flex gap-2">
                <button class="btn btn-primary rounded-3 fw-semibold">Search</button>
                @if (array_filter($filters))
                    <a href="{{ route('cms.hadith-import-logs.index') }}"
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
                    Every import of hadith collections, books and chapters is listed here.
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
                        @foreach ($logs as $log)
                            @php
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
                                $step = $isLatest && !in_array($status, [HadithImportStatus::QUEUED, HadithImportStatus::RUNNING]) ? $nextStep($log) : null;
                            @endphp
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
                                    @elseif (!$counts && $status === HadithImportStatus::FAILED)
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
                                        data-bs-toggle="collapse" data-bs-target="#log-{{ $log->id }}"
                                        aria-expanded="false" aria-controls="log-{{ $log->id }}">
                                        Details <i class="ti ti-chevron-down"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="6" class="p-0 border-0">
                                    <div class="collapse" id="log-{{ $log->id }}">
                                        <div class="log-details p-4 border-bottom">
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
                                                <div class="mt-3" style="max-width: 420px;">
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

                                            @if ($log->results)
                                                <h6 class="fw-bold mt-4 mb-2">Collections</h6>
                                                <div class="table-responsive" style="max-width: 640px; max-height: 320px;">
                                                    <table class="table table-sm mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Name</th>
                                                                <th class="text-end">New</th>
                                                                <th class="text-end">Updated</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($log->results as $result)
                                                                <tr>
                                                                    <td>{{ $result['name'] }}</td>
                                                                    <td class="text-end">{{ number_format($result['new']) }}</td>
                                                                    <td class="text-end">{{ number_format($result['updated']) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif

                                            @if ($log->issues)
                                                <h6 class="fw-bold mt-4 mb-2">Notes</h6>
                                                <ul class="list-unstyled mb-0">
                                                    @foreach ($log->issues as $issue)
                                                        <li class="mb-2">
                                                            <span>{{ rtrim($issue['reason'], '.') }}{{ $issue['refs'] ? ': ' : '' }}</span>
                                                            @if ($issue['refs'])
                                                                <strong>{{ number_format($issue['count']) }}
                                                                    {{ Str::plural($issue['unit'], $issue['count']) }}</strong>
                                                                <div class="text-muted small">
                                                                    {{ implode(', ', $issue['refs']) }}{{ $issue['count'] > count($issue['refs']) ? ', and ' . number_format($issue['count'] - count($issue['refs'])) . ' more' : '' }}
                                                                </div>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif

                                            @if ($step)
                                                @can($step[0])
                                                    <h6 class="fw-bold mt-4 mb-2">What to do next</h6>
                                                    <a href="{{ $step[1] }}"
                                                        class="btn btn-sm btn-primary rounded-3 fw-semibold">{{ $step[2] }}
                                                        <i class="ti ti-arrow-right ms-1"></i></a>
                                                @endcan
                                            @elseif (!$isLatest)
                                                <p class="text-muted small mt-3 mb-0">
                                                    Nothing to do here: this import was run again later.
                                                </p>
                                            @endif
                                        </div>
                                    </div>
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
@endsection

@if ($logs->contains(fn($log) => in_array($log->displayStatus(), [HadithImportStatus::QUEUED, HadithImportStatus::RUNNING])))
    @push('scripts')
        <script>
            // Show the progress, but not while someone reads the details or uses a filter.
            setInterval(function() {
                const busy = document.querySelector('.log-table .collapse.show') || document.activeElement.matches('input, select');
                if (!busy && !document.hidden) location.reload();
            }, 5000);
        </script>
    @endpush
@endif
