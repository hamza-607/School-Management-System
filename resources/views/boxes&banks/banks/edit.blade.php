@extends('layouts/layoutMaster')

@section('title', 'تعديل بيانات بنك')

@section('vendor-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css') }}" />
@endsection

@section('page-script')
    {{-- السكربتات الأساسية للقالب --}}
    <script src="{{ asset('assets/js/forms-selects.js') }}"></script>
    <script src="{{ asset('assets/js/forms-pickers.js') }}"></script>
@endsection


@section('content')

    <div class="mb-4">
        <h4 class="fs-3 fw-bold text-body-emphasis d-inline-block pb-2 mb-0">
            <span class="d-block fs-6 fw-medium text-muted">إدارة الصناديق والبنوك</span>
            <a href="{{ route('banks.index') }}" class="text-muted">القائمة</a> /
            <span class="border-bottom border-2 border-primary">تعديل بيانات البنك {{ $theBank->name }}</span>
        </h4>
    </div>

    <x-nav :boxOrBank="true"></x-nav>

    <style>
        .btn-staff-outline {
            border: 1px solid #dbe6e3;
            background: #f5f8f7;
            color: #3a5350;
            border-radius: .3rem;
            font-weight: 600;
            font-size: .9rem;
            padding: .55rem 1.4rem;
            transition: border-color .15s ease, color .15s ease;
        }

        .btn-staff-outline:hover {
            border-color: #006559;
            color: #00352e;
        }

        .btn-staff-primary {
            background: #006559;
            border: 1px solid #006559;
            color: #fff;
            border-radius: .3rem;
            font-weight: 600;
            font-size: .9rem;
            padding: .44rem 1.4rem;
            transition: background .15s ease;
        }

        .btn-staff-primary:hover {
            background: #00473f;
            border-color: #00473f;
            color: #fff;
        }
    </style>

    <div class="card mb-4">
        <div class="card-body">
            <form action="{{ route('banks.update', $theBank->id) }}" method="POST" enctype="multipart/form-data" id="studentForm">
                @csrf
                @method('PUT')

                <div class="row g-3 align-items-end"> <!-- أضفنا هذا الكلاس فقط للمحاذاة -->
                    <div class="col-md-6">
                        <label class="form-label">الاسم<span class="text-danger">*</span></label>
                        <input class="form-control @error('name') is-invalid @enderror" type="text" name="name"
                            value="{{ $theBank->name }}" required>
                        @error('name')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">رقم ال iban</label>
                        <input class="form-control @error('iban') is-invalid @enderror" type="text" name="iban"
                            value="{{ $theBank->iban }}" placeholder="مثال: SY2100510000**********90">
                        @error('iban')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">رمز ال swift</label>
                        <input class="form-control @error('swift') is-invalid @enderror" type="text" name="swift"
                            value="{{ $theBank->swift }}" placeholder="مثال: BNP****P أو AB*****H123">
                        @error('swift')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">الملاحظات</label>

                        <textarea name="notes" class="form-control @error('name') is-invalid @enderror"
                            id="">{{ $theBank->notes }}</textarea>
                        @error('name')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mt-4 text-end">
                        <button type="submit" class="btn-staff-primary">حفظ</button>
                        <a href="{{ url()->previous() }}" class="btn-staff-outline">رجوع</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection