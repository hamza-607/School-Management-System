@extends('layouts/layoutMaster')

@section('title', 'الحسابات التحليلية')

@section('vendor-style')
    <link rel="stylesheet" href="{{asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css')}}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"></script>
@endsection

@section('page-script')
    <script src="{{asset('assets/js/dashboards-analytics.js')}}"></script>
    <script>
        $(document).ready(function () {
            function updateAnalyticalFilters() {
                let perPage = $('#gradesPerPage').val();
                let search = $('#gradesSearchInput').val().trim();
                let url = new URL(window.location.href);

                if (perPage) url.searchParams.set('per_page', perPage);
                else url.searchParams.delete('per_page');

                if (search) url.searchParams.set('search', search);
                else url.searchParams.delete('search');

                url.searchParams.delete('page');
                window.location.href = url.toString();
            }

            $('#gradesPerPage').on('change', function () {
                updateAnalyticalFilters();
            });

            let searchTimer;
            $('#gradesSearchInput').on('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(updateAnalyticalFilters, 400);
            });

            $('#gradesSearchInput').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(searchTimer);
                    updateAnalyticalFilters();
                }
            });
        });
    </script>
@endsection

@section('content')
    <style>
        .theme-badge-neutral {
            display: inline-flex;
            align-items: center;
            padding: .3rem .75rem;
            border-radius: .3rem;
            background: #f5f8f7;
            border: 1px solid #dbe6e3;
            color: #3a5350;
            font-size: .82rem;
            font-weight: 600;
        }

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
    </style>

    <div class="mb-4">
        <h4 class="fs-3 fw-bold text-body-emphasis d-inline-block pb-2 mb-0">
            <span class="d-block fs-6 fw-medium text-muted">إدارة الحسابات التحليلية</span>
            <span class="border-bottom border-2 border-primary">القائمة</span>
        </h4>
    </div>

    <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">قائمة الحسابات التحليلية</h5>
        </div>

        <div class="row mx-2 my-3">
            <div class="col-md-6">
                <div class="me-3">
                    <label class="d-flex align-items-center selectpicker" data-style="btn-default">عرض
                        <select id="gradesPerPage" class="selectpicker ms-2 me-2" data-style="btn-default"
                            data-width="80px">
                            <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                            <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                        </select> مدخلات
                    </label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="row mx-2 my-3 mt-0">
                    <label class="d-flex align-items-center">بحث:
                        <input id="gradesSearchInput" type="search" class="form-control form-control-sm ms-2"
                            placeholder="بحث عن صاحب حساب تحيليلي..." value="{{ request('search') }}"> </label>
                </div>
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <div class="card-body pb-2">
                @php
                    $ownerFilters = [
                        'students' => 'طلاب',
                        'staffs' => 'موظفين',
                        'suppliers' => 'موردين',
                        'boxes' => 'صندوق',
                        'banks' => 'بنك',
                    ];
                    $selectedOwner = $from ?? request('from');
                @endphp
                <div class="row row-cols-auto g-2">
                    @foreach ($ownerFilters as $filterKey => $filterLabel)
                        <div class="col">
                            <a href="{{ request()->fullUrlWithQuery(['from' => $filterKey, 'page' => null]) }}"
                                class="text-decoration-none">
                                <div class="card border {{ $selectedOwner === $filterKey ? 'border-primary bg-label-primary' : '' }} px-3 py-2 text-center"
                                    style="min-width: 90px; border-radius: 0.5rem; transition: all .2s ease;">
                                    <span class="fw-bold {{ $selectedOwner === $filterKey ? 'text-primary' : 'text-dark' }}">
                                        {{ $filterLabel }}
                                    </span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>

            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الجهة المالكة</th>
                        <th>صفة المالك</th>
                        <th>الحساب التجميعي</th>
                        <th>الرصيد الحالي</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($analyticalAccounts as $index => $analyticalAccount)
                                @php
                                    $type = null;
                                    $route = null;
                                    $balanceType = null;
                                    $action = null;

                                    switch ($from) {
                                        case 'boxes':
                                            $type = 'صندوق';
                                            $balanceType = 'رصيد متاح';
                                            break;
                                        case 'banks':
                                            $type = 'بنك';
                                            $balanceType = 'رصيد متاح';
                                            break;
                                        case 'students':
                                            $type = 'طالب';
                                            $route = route('students.show', $analyticalAccount->owner_id);
                                            $balanceType = $analyticalAccount->mainAccount->code === '1103' ? 'يُرد في حال الإنسحاب' : 'لم يُسدد';
                                            $action = $analyticalAccount->mainAccount->code === '1103' ? 'انسحاب' : 'قبض';
                                            break;
                                        case 'staffs':
                                            $type = 'موظف';
                                            $route = route('staff_members.show', [$analyticalAccount->owner_id, 'from' => $analyticalAccount->owner->staff_type === 'teacher' ? 'teacher' : ($analyticalAccount->owner->staff_type === 'admin' ? 'admin' : 'other')]);
                                            $balanceType = 'مستَحَق';
                                            $action = 'صرف';
                                            break;
                                        case 'suppliers':
                                            $type = 'مورد';
                                            $balanceType = 'مستَحَق';
                                            $action = 'صرف';
                                            break;
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>

                                    <td>
                                        <a href="{{ $route ? $route : '#'}}" class="fw-bold"
                                            style="{{ $route ? '' : 'pointer-events: none; border-bottom: none;' }}">
                                            {{ $analyticalAccount->owner->name ?? '-' }}
                                        </a>
                                    </td>

                                    <td>
                                        <span class="theme-badge-neutral">{{ $type ?? '-' }}</span>
                                    </td>

                                    <td>
                                        <a href="{{ route('AccountsIndex', ['search' => $analyticalAccount->mainAccount->code]) }}">{{
                        $analyticalAccount->mainAccount->code ?? '-' }}</a>
                                    </td>

                                    <td>{{ $analyticalAccount->balance }} SP . {{ $balanceType }}</td>

                                    <td>
                                        <div class="d-inline-block text-nowrap">
                                            <a href="#" class="staff-action-text-btn">
                                                كشف الحساب
                                            </a>
                                            @if ($yearCanDo)
                                                @if ($action)
                                                    <a href="#" class="staff-action-text-btn">
                                                        {{ $action }}
                                                    </a>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">لا يوجد حسابات تحليلية بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection