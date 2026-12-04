@extends('layouts/layoutMaster')

@section('title', 'شجرة الحسابات')

@section('vendor-style')
    <link rel="stylesheet" href="{{asset('assets/vendor/libs/select2/select2.css')}}" />
    <link rel="stylesheet" href="{{asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css')}}" />
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endsection

@section('page-script')
    <script>
        $(document).ready(function () {

            // =========================================
            // البحث والفلتر مع Refresh للصفحة
            // =========================================

            let timeout = null;

            $('#gradesSearchInput').on('input', function () {
                clearTimeout(timeout);

                timeout = setTimeout(() => {
                    let search = $(this).val();
                    let nature = $('#natureAccountFilter').val();

                    let url = new URL(window.location.href);

                    if (search) {
                        url.searchParams.set('search', search);
                    } else {
                        url.searchParams.delete('search');
                    }

                    if (nature) {
                        url.searchParams.set('natureAccount', nature);
                    } else {
                        url.searchParams.delete('natureAccount');
                    }

                    window.location.href = url.toString();
                }, 500);
            });

            $('#natureAccountFilter').on('change', function () {
                let nature = $(this).val();
                let search = $('#gradesSearchInput').val();

                let url = new URL(window.location.href);

                if (nature) {
                    url.searchParams.set('natureAccount', nature);
                } else {
                    url.searchParams.delete('natureAccount');
                }

                if (search) {
                    url.searchParams.set('search', search);
                } else {
                    url.searchParams.delete('search');
                }

                window.location.href = url.toString();
            });

            // =========================================
            // فتح/إغلاق الفروع بالضغط على السطر
            // =========================================

            const tbody = document.getElementById('accountsTableBody');

            function collapseDescendants(code) {
                tbody.querySelectorAll('tr[data-parent="' + code + '"]').forEach(function (child) {
                    child.classList.add('d-none');
                    child.setAttribute('aria-expanded', 'false');
                    const chev = child.querySelector('.chevron');
                    if (chev) chev.classList.remove('rotated');
                    collapseDescendants(child.dataset.code);
                });
            }

            tbody.querySelectorAll('tr[data-has-children="1"]').forEach(function (row) {
                row.addEventListener('click', function (e) {
                    if (e.target.closest('a')) return;

                    const code = row.dataset.code;
                    const expanded = row.getAttribute('aria-expanded') === 'true';

                    row.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                    row.querySelector('.chevron').classList.toggle('rotated', !expanded);

                    tbody.querySelectorAll('tr[data-parent="' + code + '"]').forEach(function (child) {
                        child.classList.toggle('d-none', expanded);
                        if (expanded) collapseDescendants(child.dataset.code);
                    });
                });
            });
        });
    </script>
@endsection

@section('content')

    @php
        $allAccounts = $accounts->sortBy('code')->values();

        $byId = $allAccounts->keyBy('id');

        $childCount = $allAccounts->whereNotNull('parent_id')->countBy('parent_id');

        $levelOf = function ($account) use ($byId) {
            $level = 0;
            $parentId = $account->parent_id;
            while ($parentId && isset($byId[$parentId])) {
                $level++;
                $parentId = $byId[$parentId]->parent_id;
            }
            return $level;
        };

        $natureMap = [
            'debit' => ['label' => 'مدين'],
            'credit' => ['label' => 'دائن'],
        ];

        $natureFilter = request('natureAccount');
        $search = trim((string) request('search', ''));
        $isFiltering = in_array($natureFilter, ['debit', 'credit'], true) || $search !== '';

        if ($isFiltering) {
            $matchIds = $allAccounts->filter(function ($a) use ($natureFilter, $search) {
                if (in_array($natureFilter, ['debit', 'credit'], true) && $a->debit_or_credit !== $natureFilter) {
                    return false;
                }
                if (
                    $search !== '' && !str_contains(mb_strtolower($a->name), mb_strtolower($search))
                    && !str_contains((string) $a->code, $search)
                ) {
                    return false;
                }
                return true;
            })->pluck('id');

            // نضيف الحسابات الأب لكل نتيجة حتى تبقى الشجرة واضحة
            $visibleIds = collect();
            foreach ($matchIds as $id) {
                $cur = $id;
                while ($cur && isset($byId[$cur]) && !$visibleIds->contains($cur)) {
                    $visibleIds->push($cur);
                    $cur = $byId[$cur]->parent_id;
                }
            }

            $accounts = $allAccounts->filter(fn($a) => $visibleIds->contains($a->id))->values();
        } else {
            $accounts = $allAccounts;
        }
    @endphp

    <style>
        .staff-action-text-btn {
            height: 34px;
            padding: 0 .7rem;
            display: inline-flex;
            align-items: center;
            vertical-align: top;
            justify-content: center;
            border-radius: .3rem;
            border: 1px solid #dbe6e3;
            background: #fff;
            color: #3a5350;
            font-size: .8rem;
            font-weight: 600;
            text-decoration: none;
            transition: border-color .15s ease, background .15s ease, color .15s ease;
        }

        .staff-action-text-btn:hover {
            border-color: #006559;
            background: #f5f8f7;
            color: #006559;
        }

        .clickable-row {
            cursor: pointer;
        }

        .chevron {
            display: inline-block;
            transition: transform .2s ease;
            font-size: 16px;
            color: #006559;
            vertical-align: middle;
            margin-inline-end: 6px;
        }

        .chevron.rotated {
            transform: rotate(-90deg);
        }

        .account-code {
            color: #6b7f7b;
            font-size: 13px;
            display: inline-block;
        }

        .table th,
        .table td {
            vertical-align: middle;
        }

        :root {
            --ink: #00352e;
            --ink-soft: #3a5350;
            --primary: #006559;
            --cream: #f5f8f7;
            --line: #dbe6e3;
            --burgundy: #7a3540;
            --burgundy-bg: #f6ecec;
        }

        .staff-filter-bar {
            background: var(--cream);
            border-bottom: 1px solid var(--line);
            padding: 1.35rem 1.5rem;
        }
    </style>

    <div class="mb-4">
        <h4 class="fs-3 fw-bold text-body-emphasis d-inline-block pb-2 mb-0">
            <span class="d-block fs-6 fw-medium text-muted">إدارة شجرة الحسابات</span>
            <span class="border-bottom border-2 border-primary">القائمة</span>
        </h4>
    </div>

    <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">قائمة الحسابات</h5>
        </div>

        <div class="staff-filter-bar">
            <div>
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="fw-bold mb-1">طبيعية الحساب</label>
                        <select id="natureAccountFilter" name="natureAccount" class="selectpicker w-100"
                            data-style="btn-default" data-width="100%">
                            <option value="" {{ !in_array($natureFilter, ['debit', 'credit'], true) ? 'selected' : '' }}>
                                الكل</option>
                            <option value="debit" {{ $natureFilter === 'debit' ? 'selected' : '' }}>مدين</option>
                            <option value="credit" {{ $natureFilter === 'credit' ? 'selected' : '' }}>دائن</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <div class="row mx-2 my-3">
                <div class="col-md-4 ms-auto">
                    <label class="d-flex align-items-center mb-0">بحث:
                        <input id="gradesSearchInput" type="search" class="form-control form-control-sm ms-2"
                            placeholder="بحث عن حساب..." value="{{ $search }}"> </label>
                </div>
            </div>

            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 120px;">الكود</th>
                        <th>الاسم</th>
                        <th>طبيعة الحساب</th>
                        <th>النوع</th>
                        <th class="text-end">الرصيد</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0" id="accountsTableBody">
                    @foreach ($accounts as $account)
                        @php
                            $hasChildren = ($childCount[$account->id] ?? 0) > 0;
                            $level = $levelOf($account);
                            $parentCode = $account->parent_id ? ($byId[$account->parent_id]->code ?? '') : '';
                            $nature = $natureMap[$account->debit_or_credit] ?? $natureMap['debit'];
                            $hideRow = $parentCode !== '' && !$isFiltering;
                            $openRow = $isFiltering && $hasChildren;
                        @endphp
                        <tr class="{{ $hideRow ? 'd-none' : '' }} {{ $hasChildren ? 'clickable-row' : '' }}"
                            data-code="{{ $account->code }}" data-parent="{{ $parentCode }}"
                            data-has-children="{{ $hasChildren ? '1' : '0' }}"
                            aria-expanded="{{ $openRow ? 'true' : 'false' }}">
                            <td class="text-center">
                                <span class="account-code">{{ $account->code }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center" style="padding-inline-start: {{ $level * 24 }}px;">
                                    @if ($hasChildren)
                                        <i class="ti ti-chevron-left chevron {{ $openRow ? 'rotated' : '' }}"></i>
                                    @endif
                                    <span class="{{ $hasChildren ? 'fw-bold' : '' }}">{{ $account->name }}</span>
                                </div>
                            </td>
                            <td>
                                {{ $nature['label'] }}
                            </td>
                            <td>
                                @if ($account->is_analytical_account)
                                    تحليلي
                                @elseif ($hasChildren)
                                    تجميعي
                                @else
                                    فرعي
                                @endif
                            </td>
                            <td class="text-end">
                                <span class="fw-medium">{{ $account->balance }} SP</span>
                            </td>
                            <td class="text-center">
                                @if ($account->is_analytical_account || !$hasChildren)
                                    <div class="d-inline-block text-nowrap">
                                        <a href="#" class="staff-action-text-btn">
                                            كشف الحساب
                                        </a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection