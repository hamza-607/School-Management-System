@extends('layouts/layoutMaster')

@section('title', 'الموردين')

@section('vendor-style')
    <link rel="stylesheet" href="{{asset('assets/vendor/libs/select2/select2.css')}}" />
    <link rel="stylesheet" href="{{asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css')}}" />
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endsection

@section('page-script')
    <script src="{{asset('assets/js/dashboards-analytics.js')}}"></script>

    <script>
        $(document).ready(function () {

            // =========================================
            // البحث مع Refresh للصفحة
            // =========================================

            let timeout = null;

            $('#gradesSearchInput').on('input', function () {

                clearTimeout(timeout);

                timeout = setTimeout(() => {

                    let search = $(this).val();
                    let perPage = $('#gradesPerPage').val();

                    let url = new URL(window.location.href);

                    // search
                    if (search) {
                        url.searchParams.set('search', search);
                    } else {
                        url.searchParams.delete('search');
                    }

                    // per_page
                    if (perPage) {
                        url.searchParams.set('per_page', perPage);
                    }

                    // reset pagination to first page
                    url.searchParams.delete('page');

                    // refresh
                    window.location.href = url.toString();

                }, 500);

            });

            // =========================================
            // تغيير عدد الصفوف
            // =========================================

            $('#gradesPerPage').on('change', function () {

                let perPage = $(this).val();
                let search = $('#gradesSearchInput').val();

                let url = new URL(window.location.href);

                // per_page
                if (perPage) {
                    url.searchParams.set('per_page', perPage);
                } else {
                    url.searchParams.delete('per_page');
                }

                // search
                if (search) {
                    url.searchParams.set('search', search);
                }

                // reset pagination to first page
                url.searchParams.delete('page');

                // refresh
                window.location.href = url.toString();

            });

            $(document).on('click', '.delete-record', function (e) {
                e.preventDefault();

                let $btn = $(this);

                Swal.fire({
                    title: 'تأكيد الحذف',
                    html: `
                                                                                                                                                            <div>
                                                                                                                                                                هل أنت متأكد أنك تريد حذف هذا المورد؟
                                                                                                                                                                <br>
                                                                                                                                                                <strong class="text-danger">هذه العملية لا يمكن التراجع عنها.</strong>
                                                                                                                                                            </div>
                                                                                                                                                        `, icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'نعم، احذف',
                    cancelButtonText: 'إلغاء',
                    reverseButtons: true,
                    focusCancel: true,
                    buttonsStyling: false,
                    customClass: {
                        confirmButton: 'btn-swal-danger',
                        cancelButton: 'btn-swal-cancel',
                        popup: 'swal2-popup-custom'
                    },
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    allowEnterKey: false,
                    backdrop: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $btn.closest('form').submit();
                    }
                });
            });

            $(document).on('click', '.clickable-row', function (e) {

                if (
                    $(e.target).closest('a').length ||
                    $(e.target).closest('button').length ||
                    $(e.target).closest('form').length
                ) {
                    return;
                }

                window.location.href = $(this).data('href');
            });
        });
    </script>
@endsection

@section('content')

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

        .supplier-summary-icon {
            width: 56px;
            height: 56px;
            min-width: 56px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e6f1ef;
            color: #006559;
        }

        .swal2-popup-custom {
            border-radius: .4rem;
            font-family: 'Cairo', sans-serif;
        }

        .swal2-container {
            z-index: 20000 !important;
        }

        .btn-swal-danger {
            background: #7a3540 !important;
            border: none !important;
            color: #fff !important;
            border-radius: .3rem !important;
            padding: .5rem 1.3rem !important;
            font-weight: 600 !important;
            margin-inline-start: .5rem;
        }

        .btn-swal-cancel {
            background: #f5f8f7 !important;
            border: 1px solid #dbe6e3 !important;
            color: #3a5350 !important;
            border-radius: .3rem !important;
            padding: .5rem 1.3rem !important;
            font-weight: 600 !important;
        }

        .staff-action-btn {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: .3rem;
            border: 1px solid #dbe6e3;
            background: #fff;
            transition: border-color .15s ease, background .15s ease;
        }

        .staff-action-btn:hover {
            border-color: #006559;
            background: #f5f8f7;
        }

        .badge-hover-primary {
            transition: all 0.3s ease;
        }

        .badge-hover-primary:hover {
            background-color: #006559 !important;
            color: #fff !important;
            transform: scale(1.1);
            cursor: pointer;
        }

        /* محاذاة النص في الجدول */
        .table th,
        .table td {
            vertical-align: middle;
        }
    </style>

    <div class="mb-4">
        <h4 class="fs-3 fw-bold text-body-emphasis d-inline-block pb-2 mb-0">
            <span class="d-block fs-6 fw-medium text-muted">إدارة الموردين والمشتريات</span>
            <span class="border-bottom border-2 border-primary">القائمة</span>
        </h4>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="supplier-summary-icon">
                        <i class="ti ti-truck fs-2"></i>
                    </div>
                    <div>
                        <div class="text-muted small">
                            {{ request('search') ? 'نتائج البحث' : 'إجمالي الموردين' }}
                        </div>
                        <div class="fs-3 fw-bold">{{ number_format($suppliers->total()) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">قائمة الموردين</h5>
            <div class="d-flex">
                @if ($yearCanDo)
                    <a href="{{ route('suppliers.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-1"></i> إضافة مورد جديد
                    </a>
                @endif
            </div>
        </div>

        <div class="card-datatable table-responsive">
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
                    <div class="d-flex align-items-center justify-content-md-end justify-content-start">
                        <label class="d-flex align-items-center">بحث:
                            <input id="gradesSearchInput" type="search" class="form-control form-control-sm ms-2"
                                placeholder="بحث عن مورد..." value="{{ request('search') }}"> </label>
                    </div>
                </div>
            </div>

            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 50px;">#</th>
                        <th>الاسم</th>
                        <th>رقم الهاتف</th>
                        <th>العنوان</th>
                        <th>الرصيد المستحق</th>
                        <th>الملاحظات</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0" id="studentTableBody">
                    @forelse ($suppliers as $index => $supplier)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="truncate text-center">
                                <div class="d-flex justify-content-start align-items-center">
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold">{{ $supplier->name }}</span>
                                        <div style="color: #6E6B7B;" class="text-xs">
                                            {{ $supplier->e_name ?? '-' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $supplier->phone) }}" target="_blank"
                                    class="text-decoration-none me-3">
                                    {{ $supplier->phone }}
                                </a>
                            </td>
                            <td>{{ $supplier->address ?? '-' }}</td>
                            <td>{{ $supplier->analyticalAccount->balance ?? '0.00' }} SP</td>
                            <td class="text-truncate" style="max-width: 200px;" title="{{ $supplier->notes }}">
                                {{ $supplier->notes ?? '-' }}
                            </td>
                            <td class="text-center">
                                <div class="d-inline-block text-nowrap">

                                    <a href="#" class="staff-action-text-btn">
                                        كشف الحساب
                                    </a>
                                    @if ($yearCanDo)
                                        <a href="#" class="staff-action-text-btn">
                                            صرف
                                        </a>

                                        <a href="{{ route('suppliers.edit', $supplier->id) }}" class="staff-action-btn">
                                            <svg xmlns="http://www.w3.org/2000/svg" height="18px" viewBox="0 -960 960 960"
                                                width="18px" fill="#ab8347">
                                                <path
                                                    d="M216-216h51l375-375-51-51-375 375v51Zm-72 72v-153l498-498q11-11 23.84-16 12.83-5 27-5 14.16 0 27.16 5t24 16l51 51q11 11 16 24t5 26.54q0 14.45-5.02 27.54T795-642L297-144H144Zm600-549-51-51 51 51Zm-127.95 76.95L591-642l51 51-25.95-25.05Z" />
                                            </svg>
                                        </a>

                                        <form action="{{ route('suppliers.destroy', $supplier->id) }}" method="POST"
                                            style="display:inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="staff-action-btn delete-record action-btn-hover">
                                                <svg xmlns="http://www.w3.org/2000/svg" height="18px" viewBox="0 -960 960 960"
                                                    width="18px" fill="#7a3540">
                                                    <path
                                                        d="M312-144q-29.7 0-50.85-21.15Q240-186.3 240-216v-480h-48v-72h192v-48h192v48h192v72h-48v479.57Q720-186 698.85-165T648-144H312Zm336-552H312v480h336v-480ZM384-288h72v-336h-72v336Zm120 0h72v-336h-72v336ZM312-696v480-480Z" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">لا يوجد موردين للعرض</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="d-flex justify-content-end px-3 pb-3 mt-3">
                {{ $suppliers->links() }}
            </div>
        </div>
    </div>

@endsection