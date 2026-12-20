@extends('layouts.cms')

@php
    $cards = [
        ['Refused Today', 'ti-ban', 'primary', $stats['today'], null],
        ['Suspicious Addresses', 'ti-alert-triangle', 'warning', $stats['suspicious'], 'Reached a daily limit, last 7 days'],
        ['Blocked Addresses', 'ti-lock', 'danger', $stats['blocked'], null],
    ];
    $period = $filters['period'] ?? '7';
    $blockedIps = $blocked->pluck('ip')->all();
    $mayBlock = Auth::user()->can('update api-security');
@endphp

@push('styles')
    <style>
        .refusal-table td {
            vertical-align: middle;
            white-space: normal;
        }

        .refusal-table .from-visitor {
            max-width: 340px;
            overflow-wrap: anywhere;
        }
    </style>
@endpush

@section('content')
    <x-cms.page-header title="API Security" :breadcrumb="[['label' => 'Dashboard', 'link' => route('cms.dashboard')], ['label' => 'API Security']]" />

    <div class="row g-3 mb-4">
        @foreach ($cards as [$label, $icon, $color, $value, $note])
            <x-cms.stat-card :label="$label" :icon="$icon" :color="$color" :value="number_format($value)" :note="$note" />
        @endforeach
    </div>

    <form method="GET" action="{{ route('cms.api-security.index') }}" class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 row g-3 align-items-end">
            <div class="col-xl-2 col-md-4">
                <label class="form-label small fw-semibold mb-1" for="filter_period">Period</label>
                <select class="form-select rounded-3" id="filter_period" name="period" onchange="this.form.submit()">
                    @foreach (['1' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days'] as $days => $label)
                        <option value="{{ $days }}" @selected($period === (string) $days)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-3 col-md-4">
                <label class="form-label small fw-semibold mb-1" for="filter_reason">Reason</label>
                <select class="form-select rounded-3" id="filter_reason" name="reason" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason->value }}" @selected(($filters['reason'] ?? '') === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl col-md-4">
                <label class="form-label small fw-semibold mb-1" for="filter_ip">IP address</label>
                <input type="search" class="form-control rounded-3" id="filter_ip" name="ip" value="{{ $filters['ip'] ?? '' }}">
            </div>
            <div class="col-xl-auto d-flex gap-2">
                <button class="btn btn-primary rounded-3 fw-semibold">Search</button>
                <button type="button" class="btn btn-outline-primary rounded-3 text-nowrap" onclick="location.reload()">
                    <i class="ti ti-refresh me-1"></i>Reload
                </button>
                @if (array_filter($filters))
                    <a href="{{ route('cms.api-security.index') }}" class="btn btn-outline-secondary rounded-3">Clear</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        @if ($refusals->isEmpty())
            <div class="card-body text-center py-5">
                <h5 class="fw-bold mb-0">{{ array_filter($filters) ? 'No refused calls match these filters' : 'No refused calls in the last 7 days' }}</h5>
            </div>
        @else
            <div class="table-responsive">
                <table class="table refusal-table mb-0">
                    <thead>
                        <tr>
                            <th>IP address</th>
                            <th>Reason</th>
                            <th>Refused calls</th>
                            <th>When (UTC)</th>
                            <th>Last call</th>
                            <th><span class="visually-hidden">Block</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($refusals as $refusal)
                            <tr>
                                <td class="fw-semibold text-dark">{{ $refusal->ip }}</td>
                                <td>
                                    <span class="badge bg-light-{{ $refusal->reason->color() }} text-{{ $refusal->reason->color() }}">{{ $refusal->reason->label() }}</span>
                                </td>
                                <td>{{ number_format($refusal->hits) }}</td>
                                <td>
                                    <div>{{ $refusal->date->format('d M Y') }}</div>
                                    <div class="small text-muted">{{ $refusal->first_at->format('H:i') }} – {{ $refusal->last_at->format('H:i') }}</div>
                                </td>
                                <td class="from-visitor">
                                    <div class="small">{{ $refusal->last_url }}</div>
                                    <div class="small text-muted">{{ $refusal->user_agent ?? 'No browser name' }}</div>
                                </td>
                                <td class="text-end">
                                    @if (in_array($refusal->ip, $blockedIps, true))
                                        <span class="small text-muted">Blocked</span>
                                    @elseif ($refusal->ip === $ownIp)
                                        <span class="small text-muted">Your address</span>
                                    @elseif ($mayBlock)
                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-3" data-ip="{{ $refusal->ip }}"
                                            onclick="blockIp(this.dataset.ip)">Block</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($refusals->hasPages())
                <div class="p-3">{{ $refusals->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </div>

    @if ($blocked->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3">
                <h5 class="fw-bold mb-3">Blocked addresses</h5>
                @foreach ($blocked as $item)
                    <div class="d-flex justify-content-between align-items-center gap-3 py-2 border-top">
                        <div>
                            <div class="fw-semibold text-dark">{{ $item->ip }}</div>
                            <div class="small text-muted">
                                {{ $item->created_at->format('d M Y, H:i') }} UTC{{ $item->createdBy ? ', by ' . $item->createdBy->name : '' }}
                            </div>
                        </div>
                        @if ($mayBlock)
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-3"
                                onclick="changeBlock('{{ route('cms.api-security.destroy', $item) }}', 'DELETE')">Unblock</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        async function blockIp(ip) {
            const question = {
                title: `Block ${ip}?`,
                text: 'The website then shows no content to anyone who uses this address. A mosque, a school or a mobile network can share one address.',
                button: 'Block',
                danger: true,
            };
            if (await ask(question)) {
                changeBlock("{{ route('cms.api-security.store') }}", "POST", { ip });
            }
        }

        function changeBlock(url, type, data = {}) {
            toastr.clear();
            showLoader();

            $.ajax({
                url,
                type,
                data: { ...data, _token: "{{ csrf_token() }}" },
                success: () => location.reload(),
                error: (xhr) => {
                    hideLoader();
                    toastr.error(ajaxError(xhr));
                },
            });
        }
    </script>
@endpush
