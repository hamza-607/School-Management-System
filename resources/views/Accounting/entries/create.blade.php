@extends('layouts/layoutMaster')

@section('title', 'إضافة قيد يومي')

@section('vendor-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css') }}" />
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
@endsection

@section('page-script')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tbody = document.getElementById('journalLinesBody');
            const template = document.getElementById('journalLineTemplate');
            const addBtn = document.getElementById('addLineBtn');
            const linesCountEl = document.getElementById('linesCount');
            const totalFromEl = document.getElementById('totalFrom');
            const totalToEl = document.getElementById('totalTo');

            let nextIndex = tbody.querySelectorAll('.journal-line-row').length;

            function syncRenderedTitle($el) {
                const selectedText = $el.find('option:selected').text().trim();
                const rendered = $el.next('.select2-container').find('.select2-selection__rendered');
                if (rendered.length) {
                    rendered.attr('title', selectedText);
                }
            }

            function initSelect2(container) {
                if (typeof jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') {
                    return;
                }
                const target = container ? jQuery(container).find('select.select2-new, select.select2') : jQuery('select.select2');
                target.each(function () {
                    const $el = jQuery(this);
                    if ($el.hasClass('select2-hidden-accessible')) {
                        $el.select2('destroy');
                    }
                    $el.removeClass('select2-new selectpicker')
                        .addClass('select2')
                        .select2({
                            width: '100%',
                            dropdownParent: $('body'),
                            allowClear: false
                        });
                    syncRenderedTitle($el);
                });
            }

            function formatMoney(num) {
                return Number(num || 0).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function recalculate() {
                const rows = tbody.querySelectorAll('.journal-line-row');
                linesCountEl.textContent = rows.length;

                let sumFrom = 0;
                let sumTo = 0;

                rows.forEach((row, idx) => {
                    const numCell = row.querySelector('.line-number-cell');
                    if (numCell) {
                        numCell.textContent = idx + 1;
                    }

                    const fromAcc = row.querySelector('.line-from-account')?.value || '';
                    const toAcc = row.querySelector('.line-to-account')?.value || '';
                    const amountInput = row.querySelector('.line-amount');
                    const val = parseFloat(amountInput?.value);

                    if (!isNaN(val) && val > 0) {
                        if (fromAcc !== '' && fromAcc !== 'na' && fromAcc !== 'null') {
                            sumFrom += val;
                        }
                        if (toAcc !== '' && toAcc !== 'na' && toAcc !== 'null') {
                            sumTo += val;
                        }
                    }

                    const delBtn = row.querySelector('.btn-delete-line');
                    if (delBtn) {
                        delBtn.disabled = rows.length <= 2;
                    }
                });

                totalFromEl.textContent = formatMoney(sumFrom);
                totalToEl.textContent = formatMoney(sumTo);
            }

            initSelect2(tbody);

            const tableWrap = document.querySelector('.journal-table-wrap');
            if (tableWrap && typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
                tableWrap.addEventListener('scroll', function () {
                    jQuery(tbody).find('select.select2-hidden-accessible').select2('close');
                }, { passive: true });
            }

            addBtn.addEventListener('click', function () {
                const lineNo = tbody.querySelectorAll('.journal-line-row').length + 1;
                const html = template.innerHTML
                    .replaceAll('__INDEX__', nextIndex)
                    .replaceAll('__LINE_NO__', lineNo);

                nextIndex++;
                tbody.insertAdjacentHTML('beforeend', html);

                const addedRow = tbody.lastElementChild;
                initSelect2(addedRow);
                recalculate();
            });

            tbody.addEventListener('click', function (e) {
                const delBtn = e.target.closest('.btn-delete-line');
                if (!delBtn || delBtn.disabled) return;

                const row = delBtn.closest('.journal-line-row');
                if (row) {
                    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
                        jQuery(row).find('select.select2-hidden-accessible').select2('destroy');
                    }
                    row.remove();
                    recalculate();
                }
            });

            tbody.addEventListener('input', function (e) {
                if (e.target.classList.contains('line-amount')) {
                    recalculate();
                }
            });

            if (typeof jQuery !== 'undefined') {
                jQuery(tbody).on('change', 'select', function () {
                    syncRenderedTitle(jQuery(this));
                    if (this.classList.contains('line-from-account') || this.classList.contains('line-to-account')) {
                        recalculate();
                    }
                });
            } else {
                tbody.addEventListener('change', function (e) {
                    if (e.target.classList.contains('line-from-account') || e.target.classList.contains('line-to-account')) {
                        recalculate();
                    }
                });
            }

            recalculate();
        });
    </script>
@endsection

@section('content')
    @php
        $oldLines = old('lines', []);
        $rowsCount = max(2, is_array($oldLines) ? count($oldLines) : 0);
    @endphp

    <div class="mb-4">
        <h4 class="fs-3 fw-bold text-body-emphasis d-inline-block pb-2 mb-0">
            <span class="d-block fs-6 fw-medium text-muted">إدارة القيود اليومية</span>
            <a href="{{ route('entries.index') }}" class="text-muted">القائمة</a> /
            <span class="border-bottom border-2 border-primary">إضافة قيد جديد</span>
        </h4>
    </div>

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

        .btn-add-line {
            background: #eef6f5;
            border: 1px solid #b8d8d3;
            color: #006559;
            border-radius: .45rem;
            font-weight: 600;
            font-size: .85rem;
            padding: .38rem .85rem;
            transition: background .15s ease, color .15s ease;
        }

        .btn-add-line:hover {
            background: #006559;
            border-color: #006559;
            color: #fff;
        }

        .journal-table-wrap {
            border: 1px solid #e6eae9;
            border-radius: .65rem;
            overflow: visible;
        }

        @media (max-width: 1345px) {
            .journal-table-wrap {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }

        .select2-container--open .select2-dropdown {
            z-index: 99999 !important;
        }

        .journal-table {
            margin-bottom: 0;
            width: 100%;
            min-width: 960px;
        }

        .journal-table thead th {
            background: #f7f9f9;
            color: #5c6672;
            font-weight: 600;
            font-size: .82rem;
            padding: .75rem .65rem;
            border-bottom: 1px solid #e6eae9;
            white-space: nowrap;
        }

        .journal-table tbody td {
            padding: .65rem .65rem;
            vertical-align: middle;
            border-bottom: 1px solid #f0f2f4;
        }

        .journal-table tbody tr:last-child td {
            border-bottom: none;
        }

        .line-number-cell {
            font-weight: 700;
            color: #5c6672;
            text-align: center;
            white-space: nowrap;
        }

        .btn-delete-line {
            background: transparent;
            border: none;
            color: #d9534f;
            padding: .25rem .4rem;
            border-radius: .3rem;
            transition: background .15s ease, color .15s ease;
        }

        .btn-delete-line:hover:not(:disabled) {
            background: #fdf2f2;
            color: #b52b27;
        }

        .btn-delete-line:disabled {
            opacity: .35;
            cursor: not-allowed;
        }

        .journal-total-badge {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            background: #eef6f5;
            color: #006559;
            font-weight: 700;
            font-size: .92rem;
            padding: .5rem 1rem;
            border-radius: .5rem;
        }

        /* ضبط عرض Select2 داخل خلايا الجدول */
        .journal-table .select2-container {
            width: 100% !important;
            min-width: 150px;
            max-width: 240px;
        }

        .journal-table .select2-container--default .select2-selection--single {
            overflow: hidden;
        }

        .journal-table .select2-container--default .select2-selection--single .select2-selection__rendered {
            font-size: 0.78rem !important;
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 100%;
        }

        .select2-dropdown .select2-results__option,
        .select2-dropdown .select2-search__field {
            font-size: 0.78rem !important;
        }
    </style>

    <div class="card mb-4">
        <div class="card-body">
            <form action="{{ route('entries.store') }}" method="POST" id="journalEntryForm">
                @csrf

                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label">وصف القيد</label>
                        <textarea name="description" class="form-control" rows="2"
                            placeholder="مثال: تحويل نقدي من الصندوق إلى البنك أو إثبات رسوم...">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <button type="button" class="btn-add-line" id="addLineBtn">
                        + إضافة سطر
                    </button>

                    <h6 class="fw-bold mb-0">
                        أسطر القيد (<span id="linesCount">{{ $rowsCount }}</span>)
                    </h6>
                </div>

                <div class="journal-table-wrap mb-3">
                    <table class="table journal-table" id="journalLinesTable">
                        <thead>
                            <tr>
                                <th style="width: 75px;" class="text-center">رقم السطر</th>
                                <th>من حساب</th>
                                <th>الى الحساب التحليلي</th>
                                <th>إلى حساب</th>
                                <th>من الحساب التحليلي</th>
                                <th style="width: 135px;">المبلغ</th>
                                <th>وصف السطر</th>
                                <th style="width: 45px;"></th>
                            </tr>
                        </thead>
                        <tbody id="journalLinesBody">
                            @for ($i = 0; $i < $rowsCount; $i++)
                                @php
                                    $oldFromCode = (string) old("lines.$i.from_code", '');
                                    $oldFromAnalytic = (string) old("lines.$i.from_analytical_account_id", '');
                                    $oldToCode = (string) old("lines.$i.to_code", '');
                                    $oldToAnalytic = (string) old("lines.$i.to_analytical_account_id", '');
                                    $oldAmount = old("lines.$i.amount", '');
                                    $oldDesc = old("lines.$i.description", '');
                                @endphp
                                <tr class="journal-line-row" data-index="{{ $i }}">
                                    <td class="line-number-cell">{{ $i + 1 }}</td>

                                    <td>
                                        <select name="lines[{{ $i }}][from_code]"
                                            class="select2-new form-select form-select-sm line-from-account">
                                            <option value="" @selected($oldFromCode === '')>N/A</option>
                                            @foreach($accounts ?? [] as $acc)
                                                @php
                                                    $accCode = is_array($acc) ? ($acc['code'] ?? '') : ($acc->code ?? '');
                                                    $accName = is_array($acc) ? ($acc['name'] ?? '') : ($acc->name ?? '');
                                                @endphp
                                                <option value="{{ $accCode }}" @selected((string) $accCode === $oldFromCode)>{{ $accName }}</option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td>
                                        <select name="lines[{{ $i }}][from_analytical_account_id]"
                                            class="select2-new form-select form-select-sm">
                                            <option value="" @selected($oldFromAnalytic === '')>-- بدون تحليلي --</option>
                                            @foreach($analyticalAccounts ?? [] as $ana)
                                                @php
                                                    $anaId = is_array($ana) ? ($ana['id'] ?? '') : ($ana->id ?? '');
                                                    $anaName = is_array($ana) ? ($ana['name'] ?? '') : ($ana->name ?? '');
                                                @endphp
                                                <option value="{{ $anaId }}" @selected((string) $anaId === $oldFromAnalytic)>{{ $anaName }}</option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td>
                                        <select name="lines[{{ $i }}][to_code]"
                                            class="select2-new form-select form-select-sm line-to-account">
                                            <option value="" @selected($oldToCode === '')>N/A</option>
                                            @foreach($accounts ?? [] as $acc)
                                                @php
                                                    $accCode = is_array($acc) ? ($acc['code'] ?? '') : ($acc->code ?? '');
                                                    $accName = is_array($acc) ? ($acc['name'] ?? '') : ($acc->name ?? '');
                                                @endphp
                                                <option value="{{ $accCode }}" @selected((string) $accCode === $oldToCode)>{{ $accName }}</option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td>
                                        <select name="lines[{{ $i }}][to_analytical_account_id]"
                                            class="select2-new form-select form-select-sm">
                                            <option value="" @selected($oldToAnalytic === '')>-- بدون تحليلي --</option>
                                            @foreach($analyticalAccounts ?? [] as $ana)
                                                @php
                                                    $anaId = is_array($ana) ? ($ana['id'] ?? '') : ($ana->id ?? '');
                                                    $anaName = is_array($ana) ? ($ana['name'] ?? '') : ($ana->name ?? '');
                                                @endphp
                                                <option value="{{ $anaId }}" @selected((string) $anaId === $oldToAnalytic)>{{ $anaName }}</option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td>
                                        <input type="number" step="0.01" min="0" name="lines[{{ $i }}][amount]"
                                            class="form-control form-control-sm line-amount" value="{{ $oldAmount }}" placeholder="0.00"
                                            required>
                                    </td>

                                    <td>
                                        <textarea name="lines[{{ $i }}][description]" class="form-control form-control-sm" rows="1"
                                            placeholder="بيان فرعي...">{{ $oldDesc }}</textarea>
                                    </td>

                                    <td class="text-center">
                                        <button type="button" class="btn-delete-line" title="حذف السطر">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>

                {{-- إجمالي (من) وإجمالي (إلى) بشكل منفصل --}}
                <div class="d-flex flex-wrap gap-2 justify-content-start mb-3">
                    <div class="journal-total-badge">
                        <span>إجمالي (from):</span>
                        <span id="totalFrom">0.00</span>
                    </div>

                    <div class="journal-total-badge">
                        <span>إجمالي (to):</span>
                        <span id="totalTo">0.00</span>
                    </div>
                </div>

                {{-- أزرار الحفظ والرجوع --}}
                <div class="mt-4 text-end">
                    <button type="submit" class="btn-staff-primary">حفظ</button>
                    <a href="{{ url()->previous() }}" class="btn-staff-outline">رجوع</a>
                </div>
            </form>
        </div>
    </div>

    <template id="journalLineTemplate">
        <tr class="journal-line-row" data-index="__INDEX__">
            <td class="line-number-cell">__LINE_NO__</td>

            <td>
                <select name="lines[__INDEX__][from_code]"
                    class="select2-new form-select form-select-sm line-from-account">
                    <option value="">N/A</option>
                    @foreach($accounts ?? [] as $acc)
                        @php
                            $accCode = is_array($acc) ? ($acc['code'] ?? '') : ($acc->code ?? '');
                            $accName = is_array($acc) ? ($acc['name'] ?? '') : ($acc->name ?? '');
                        @endphp
                        <option value="{{ $accCode }}">{{ $accName }}</option>
                    @endforeach
                </select>
            </td>

            <td>
                <select name="lines[__INDEX__][from_analytical_account_id]" class="select2-new form-select form-select-sm">
                    <option value="">-- بدون تحليلي --</option>
                    @foreach($analyticalAccounts ?? [] as $ana)
                        @php
                            $anaId = is_array($ana) ? ($ana['id'] ?? '') : ($ana->id ?? '');
                            $anaName = is_array($ana) ? ($ana['name'] ?? '') : ($ana->name ?? '');
                        @endphp
                        <option value="{{ $anaId }}">{{ $anaName }}</option>
                    @endforeach
                </select>
            </td>

            <td>
                <select name="lines[__INDEX__][to_code]"
                    class="select2-new form-select form-select-sm line-to-account">
                    <option value="">N/A</option>
                    @foreach($accounts ?? [] as $acc)
                        @php
                            $accCode = is_array($acc) ? ($acc['code'] ?? '') : ($acc->code ?? '');
                            $accName = is_array($acc) ? ($acc['name'] ?? '') : ($acc->name ?? '');
                        @endphp
                        <option value="{{ $accCode }}">{{ $accName }}</option>
                    @endforeach
                </select>
            </td>

            <td>
                <select name="lines[__INDEX__][to_analytical_account_id]" class="select2-new form-select form-select-sm">
                    <option value="">-- بدون تحليلي --</option>
                    @foreach($analyticalAccounts ?? [] as $ana)
                        @php
                            $anaId = is_array($ana) ? ($ana['id'] ?? '') : ($ana->id ?? '');
                            $anaName = is_array($ana) ? ($ana['name'] ?? '') : ($ana->name ?? '');
                        @endphp
                        <option value="{{ $anaId }}">{{ $anaName }}</option>
                    @endforeach
                </select>
            </td>

            <td>
                <input type="number" step="0.01" min="0" name="lines[__INDEX__][amount]"
                    class="form-control form-control-sm line-amount" placeholder="0.00" required>
            </td>

            <td>
                <textarea name="lines[__INDEX__][description]" class="form-control form-control-sm" rows="1"
                    placeholder="بيان فرعي..."></textarea>
            </td>

            <td class="text-center">
                <button type="button" class="btn-delete-line" title="حذف السطر">
                    <i class="ti ti-trash"></i>
                </button>
            </td>
        </tr>
    </template>
@endsection