@extends('layouts/layoutMaster')

@section('title', 'القيود اليومية')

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
        $(function () {
            let searchTimeout = null;

            // بناء الرابط مع جميع الفلاتر الحالية
            function buildUrl() {
                const url = new URL(window.location.href);
                const params = {
                    search: $('#entriesSearchInput').val().trim(),
                    per_page: $('#entriesPerPage').val(),
                    natureAccount: $('#natureAccountFilter').val(),
                };

                Object.entries(params).forEach(([key, value]) => {
                    if (value !== '' && value !== null && value !== undefined) {
                        url.searchParams.set(key, value);
                    } else {
                        url.searchParams.delete(key);
                    }
                });

                // العودة للصفحة الأولى عند تغيير أي فلتر
                url.searchParams.delete('page');
                return url.toString();
            }

            // البحث مع تأخير 500ms
            $('#entriesSearchInput').on('input', function () {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    window.location.href = buildUrl();
                }, 500);
            });

            // تغيير عدد الصفوف وفلتر طبيعة القيد
            $('#entriesPerPage, #natureAccountFilter').on('change', function () {
                window.location.href = buildUrl();
            });

            // الصف القابل للنقر (فتح المودال)
            document.querySelectorAll('.clickable-row').forEach(function (row) {
                row.addEventListener('click', function (e) {
                    if (e.target.closest('a, button')) return;

                    const modalEl = document.querySelector(this.getAttribute('data-bs-target'));
                    if (modalEl) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                });
            });
        });
    </script>
@endsection

@section('content')

    <style>
        .btn-reverse-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            border: 1px solid #e3c8cd;
            background: var(--burgundy-bg);
            color: var(--burgundy);
            border-radius: .3rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            vertical-align: middle;
            text-decoration: none;
            transition: border-color .15s ease, background .15s ease, color .15s ease;
        }

        .btn-reverse-icon:hover {
            border-color: var(--burgundy);
            background: var(--burgundy);
            color: #fff;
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

        .btn-staff-outline {
            border: 1px solid var(--line);
            background: var(--cream);
            color: var(--ink-soft);
            border-radius: .3rem;
            font-weight: 600;
            font-size: .9rem;
            padding: .44rem 1.1rem;
            transition: border-color .15s ease, color .15s ease;
        }

        .btn-staff-outline:hover {
            border-color: var(--primary);
            color: var(--ink);
        }
    </style>

    <div class="mb-4">
        <h4 class="fs-3 fw-bold text-body-emphasis d-inline-block pb-2 mb-0">
            <span class="d-block fs-6 fw-medium text-muted">إدارة القيود اليومية</span>
            <span class="border-bottom border-2 border-primary">القائمة</span>
        </h4>
    </div>

    <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">قائمة القيود اليومية</h5>
            <div class="d-flex">
                @if ($yearCanDo)
                    <a href="{{ route('entries.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-1"></i> إضافة قيد يومي جديد
                    </a>
                @endif
            </div>
        </div>

        <div class="staff-filter-bar">
            <div>
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="fw-bold mb-1">طبيعية القيد</label>
                        <select id="natureAccountFilter" name="natureAccount" class="selectpicker w-100"
                            data-style="btn-default" data-width="100%">
                            <option value="" {{ request('natureAccount') === null ? 'selected' : '' }}>الكل</option>
                            <option value="0" {{ request('natureAccount') === '0' ? 'selected' : '' }}>فعال</option>
                            <option value="1" {{ request('natureAccount') === '1' ? 'selected' : '' }}>معكوس</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <div class="row mx-2 my-3">
                <div class="col-md-6">
                    <div class="me-3">
                        <label class="d-flex align-items-center selectpicker" data-style="btn-default">عرض
                            <select id="entriesPerPage" class="selectpicker ms-2 me-2" data-style="btn-default"
                                data-width="80px">
                                <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                                <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                            </select> مدخلات
                        </label>
                    </div>
                </div>
                <div class="col-md-4 ms-auto">
                    <label class="d-flex align-items-center mb-0">بحث:
                        <input id="entriesSearchInput" type="search" class="form-control form-control-sm ms-2"
                            placeholder="وصف القيد\ رقم القيد من دون E#..." value="{{ request('search') }}"> </label>
                </div>
            </div>

            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th style="width: 120px; margin-left: 2px;">رقم القيد</th>
                        <th>التاريخ</th>
                        <th>الوصف</th>
                        <th>عدد الأسطر</th>
                        <th>إجمالي المبلغ</th>
                        <th>حرر بواسطة</th>
                        <th>الحالة</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0" id="accountsTableBody">
                    @foreach ($entries as $entry)
                        <tr class="clickable-row" data-bs-target="#entryDetailsModal-{{ $entry->id }}" style="cursor:pointer;">
                            <td>E#{{ $entry->id }}</td>
                            <td>{{ $entry->created_at->format('Y-m-d / H:i') }}</td>
                            <td class="text-truncate" style="max-width: 200px;" title="{{ $entry->description ?? '-' }}">
                                {{ $entry->description ?? '-' }}
                            </td>
                            <td>{{ count($entry->entryRows) }}</td>
                            <td style="{{ $entry->is_reversed ? 'text-decoration: line-through;' : '' }}">
                                {{ $entry->entryRows->sum('amount') / 2}} SP
                            </td>
                            <td>
                                <a
                                    href="{{ route('staff_members.show', [$entry->created_by, 'from' => $entry->createdBy->staff->staff_type === 'teacher' ? 'teacher' : ($entry->createdBy->staff->staff_type === 'admin' ? 'admin' : 'other')]) }}">
                                    {{ $entry->createdBy->name }}
                                </a>
                            </td>
                            <td>{{ $entry->is_reversed ? 'معكوس' : 'فعال' }}</td>

                            <td class="text-center">
                                <div class="d-inline-block text-nowrap">

                                    <a href="#" class="btn-staff-outline">
                                        <i class="ti ti-printer me-1"></i> طباعة
                                    </a>
                                    @if ($yearCanDo)
                                        @if (!$entry->is_reversed)
                                            <a href="{{ route('entries.reverse', $entry->id) }}" class="btn-reverse-icon ms-1"
                                                title="عكس القيد" aria-label="عكس القيد">
                                                <i class="ti ti-arrow-back-up fs-5"></i>
                                            </a>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="d-flex justify-content-end px-3 pb-3 mt-3">
                {{ $entries->links() }}
            </div>
        </div>
    </div>

    {{-- وضع المودالات خارج الجدول تماماً مع id فريد لكل قيد --}}
    @foreach ($entries as $entry)
        <div class="modal fade" id="entryDetailsModal-{{ $entry->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title mb-0">
                                تفاصيل القيد اليومي <span class="text-primary fw-bold">E#{{ $entry->id }}</span>
                            </h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>

                    <div class="modal-body">
                        <div class="entry-meta-box mb-3">
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <small class="text-muted d-block">التاريخ والوقت</small>
                                    <span class="fw-semibold">{{ $entry->created_at->format('Y-m-d / H:i') }}</span>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted d-block">حرر بواسطة</small>
                                    <span class="fw-semibold">{{ $entry->createdBy->name }}</span>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted d-block">الوصف العام للقيد</small>
                                    <span class="fw-semibold">{{ $entry->description ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive border rounded">
                            <table class="table table-hover table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>من حساب (from)</th>
                                        <th>من حساب تحليلي (from)</th>
                                        <th>إلى حساب (to)</th>
                                        <th>الى حساب تحليلي (to)</th>
                                        <th>المبلغ</th>
                                        <th>الوصف</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($entry->entryRows as $row)
                                        <tr>
                                            <td>
                                                {{ $row->fromMainAccount ? $row->fromMainAccount->name . ' (' . $row->fromMainAccount->code . ')' : '-' }}
                                            </td>
                                            <td>
                                                {{ $row->fromAnalyticalAccount ? $row->fromAnalyticalAccount->owner->name : '-' }}
                                            </td>
                                            <td>
                                                {{ $row->toMainAccount ? $row->toMainAccount->name . ' (' . $row->toMainAccount->code . ')' : '-' }}
                                            </td>
                                            <td>
                                                {{ $row->toAnalyticalAccount ? $row->toAnalyticalAccount->owner->name : '-' }}
                                            </td>
                                            <td>{{ $row->amount ?? '0.00' }} SP</td>
                                            <td>{{ $row->description ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">لا توجد بيانات</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal-footer border-top">
                        <button type="button" class="btn-staff-outline" data-bs-dismiss="modal">إغلاق</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection