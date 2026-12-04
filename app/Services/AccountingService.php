<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Account;
use App\Models\AnalylicalAccount;
use App\Models\Entry;
use App\Models\EntryRow;
use Auth;
use Illuminate\Support\Facades\DB;


class AccountingService
{
    public function makeEntry($description, array $rows)
    {
        return DB::transaction(function () use ($description, $rows) {
            if (empty($rows)) {
                throw new \Exception("لا يمكن تحرير قيد محاسبي بدون بيانات");
            }

            if (count($rows) < 2) {
                throw new \Exception("القيد يجب أن يحوي على سطرين على الأقل");
            }

            $year = AcademicYear::where('is_current', 1)->first();

            if (!$year) {
                throw new \Exception("لا يوجد سنة دراسية حالية");
            }

            $hasFrom = false;
            $hasTo = false;
            $totalFrom = 0.00;
            $totalTo = 0.00;
            foreach ($rows as $oneLine) {
                if (empty($oneLine)) {
                    throw new \Exception("لا يمكن تحرير قيد محاسبي على سطر فارغ");
                }

                if ($oneLine['from_code'] && $oneLine['to_code']) {
                    throw new \Exception("لا يمكن أن يحتوي السطر الواحد على حسابين");
                }

                if ($oneLine['from_code'] === null && $oneLine['to_code'] === null) {
                    throw new \Exception("يجب أن يحتوي السطر على حساب");
                }

                if ($oneLine['amount'] <= 0) {
                    throw new \Exception("لا يمكن تحرير قيد على قيمة صفرية أو قيمة سالبة");
                }

                if ($oneLine['from_code'] && $oneLine['to_code'] === null) {
                    $totalFrom += $oneLine['amount'];
                    $hasFrom = true;
                }

                if ($oneLine['from_code'] === null && $oneLine['to_code']) {
                    $totalTo += $oneLine['amount'];
                    $hasTo = true;
                }
            }

            if (!($hasFrom && $hasTo)) {
                throw new \Exception("القيد لازم يحتوي على طرفين مختلفين على الأقل (من وإلى)");
            }

            if ($totalFrom != $totalTo) {
                throw new \Exception("قيمة الطرف الأول يجب أن تساوي قيمة الطرف الثاني");
            }

            $theEntry = Entry::create([
                'created_by' => Auth::id(),
                'description' => $description,
                'academic_year_id' => $year->id,
                'is_reversed' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($rows as $oneLine) {
                if ($oneLine['from_code']) {
                    // dd($oneLine['from_code']);
                    $account = Account::where('code', $oneLine['from_code'])->first();
                    $analitycalAccountID = $oneLine['from_analytical_account_id'] ?? null;

                    if (!$account) {
                        throw new \Exception("الحساب المحدد غير موجود");
                    }

                    if (
                        $account->childrens()->exists()
                        || ($account->analyticalAccounts()->exists() && $analitycalAccountID === null)
                    ) {
                        // dd($account->childrens);
                        throw new \Exception("لا يمكن تحرير قيد محاسبي على حساب له أفرع ( سواء كانت هذه الأفرع تحليلية او لأ )");
                    }

                    if ($analitycalAccountID) {
                        $analitycalAccount = AnalylicalAccount::find($analitycalAccountID);

                        if (!$analitycalAccount) {
                            throw new \Exception("الحساب التحليلي غير موجود أو لا يتبع للحساب المحدد");
                        }
                    }

                    $theEntryRow = EntryRow::create([
                        'entry_id' => $theEntry->id,

                        'from_code' => $oneLine['from_code'],
                        'to_code' => null,

                        'from_analytical_account_id' => $analitycalAccountID,
                        'to_analytical_account_id' => null,

                        'amount' => $oneLine['amount'],
                        'description' => $oneLine['description'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ($analitycalAccountID) {
                        $this->updateBalance($account, $analitycalAccount, $analitycalAccount->account_code, $oneLine['amount'], 'from');
                    } else {
                        $this->updateBalance($account, null, $account->parent?->code, $oneLine['amount'], 'from');
                    }

                } else {
                    if ($oneLine['to_code']) {
                        $account = Account::where('code', $oneLine['to_code'])->first();
                        $analitycalAccountID = $oneLine['to_analytical_account_id'] ?? null;

                        if (!$account) {
                            throw new \Exception("الحساب المحدد غير موجود");
                        }

                        if ($account->childrens()->exists()) {
                            throw new \Exception("لا يمكن تحرير قيد محاسبي على حساب له أفرع");
                        }

                        if ($analitycalAccountID) {
                            $analitycalAccount = AnalylicalAccount::find($analitycalAccountID);

                            if (!$analitycalAccount) {
                                throw new \Exception("الحساب التحليلي غير موجود أو لا يتبع للحساب المحدد");
                            }
                        }

                        if ($analitycalAccountID) {
                            $analitycalAccount = AnalylicalAccount::find($analitycalAccountID);

                            if (!$analitycalAccount) {
                                throw new \Exception("الحساب التحليلي غير موجود أو لا يتبع للحساب المحدد");
                            }
                        }

                        $theEntryRow = EntryRow::create([
                            'entry_id' => $theEntry->id,

                            'from_code' => null,
                            'to_code' => $oneLine['to_code'],

                            'from_analytical_account_id' => null,
                            'to_analytical_account_id' => $analitycalAccountID,

                            'amount' => $oneLine['amount'],
                            'description' => $oneLine['description'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        if ($analitycalAccountID) {
                            $this->updateBalance($account, $analitycalAccount, $analitycalAccount->account_code, $oneLine['amount'], 'to');
                        } else {
                            // dd($account->parent?->code);
                            $this->updateBalance($account, null, $account->parent?->code, $oneLine['amount'], 'to');
                        }
                    }
                }
            }

            return $theEntry;
        });
    }

    public function reverseEntry(Entry $entry)
    {
        if ($entry->is_reversed) {
            throw new \Exception("لا يمكن إنشاء قيد عكسي لهذا القيد لان هذا القيد معكوس.");
        }


        DB::transaction(function () use ($entry) {

            $year = AcademicYear::where('is_current', 1)->first();

            if (!$year) {
                throw new \Exception("لا يوجد سنة دراسية حالية");
            }

            $theReverseEntry = Entry::create([
                'created_by' => Auth::id(),
                'academic_year_id' => $year->id,
                'description' => 'قيد عكسي للقيد رقم ' . $entry->id,
                'is_reversed' => 0,
            ]);

            $entry->update([
                'is_reversed' => 1,
            ]);


            foreach ($entry->entryRows as $oneLine) {
                if ($oneLine->from_code) {
                    $account = Account::where('code', $oneLine->from_code)->first();
                    $analitycalAccountID = $oneLine->from_analytical_account_id ?? null;

                    if (!$account) {
                        throw new \Exception("الحساب المحدد غير موجود");
                    }

                    if ($account->childrens()->exists()) {
                        throw new \Exception("لا يمكن تحرير قيد محاسبي على حساب له أفرع");
                    }

                    $theEntryRow = EntryRow::create([
                        'entry_id' => $theReverseEntry->id,

                        'from_code' => null,
                        'to_code' => $oneLine->from_code,

                        'from_analytical_account_id' => null,
                        'to_analytical_account_id' => $analitycalAccountID,

                        'amount' => $oneLine->amount,
                        'description' => $oneLine->description,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ($analitycalAccountID) {
                        $analitycalAccount = AnalylicalAccount::findOrFail($analitycalAccountID);

                        $this->updateBalance($account, $analitycalAccount, $analitycalAccount->account_code, $oneLine->amount, 'to');
                    } else {
                        $this->updateBalance($account, null, $account->parent?->code, $oneLine->amount, 'to');
                    }


                } else {
                    if ($oneLine->to_code) {
                        $account = Account::where('code', $oneLine->to_code)->first();
                        $analitycalAccountID = $oneLine->to_analytical_account_id ?? null;

                        if (!$account) {
                            throw new \Exception("الحساب المحدد غير موجود");
                        }

                        if ($account->childrens()->exists()) {
                            throw new \Exception("لا يمكن تحرير قيد محاسبي على حساب له أفرع");
                        }

                        $theEntryRow = EntryRow::create([
                            'entry_id' => $theReverseEntry->id,

                            'from_code' => $oneLine->to_code,
                            'to_code' => null,

                            'from_analytical_account_id' => $analitycalAccountID,
                            'to_analytical_account_id' => null,

                            'amount' => $oneLine->amount,
                            'description' => $oneLine->description,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        if ($analitycalAccountID) {
                            $analitycalAccount = AnalylicalAccount::findOrFail($analitycalAccountID);

                            $this->updateBalance($account, $analitycalAccount, $analitycalAccount->account_code, $oneLine->amount, 'from');
                        } else {
                            $this->updateBalance($account, null, $account->parent?->code, $oneLine->amount, 'from');
                        }
                    }
                }
            }
        });
    }

    private function updateBalance($AccountAsModel, $analitycalAccount = null, $fatherAccountCode = null, $amount, $position)
    {
        if (!$AccountAsModel) {
            throw new \Exception("لا يوجد حساب لتحرير القيد عليه");
        }

        if ($analitycalAccount) {
            if (!$AccountAsModel->analyticalAccounts()->exists()) {
                throw new \Exception('هذا الحساب - ' . $AccountAsModel->name . ' - لا يملك فروع تحليلية');
            }

            // $fAccount = $analitycalAccount->mainAccount;
            if ($position === 'from') {
                $analitycalAccount->update([
                    'balance' => ($analitycalAccount->balance += ($AccountAsModel->debit_or_credit == 'debit' ? +$amount : -$amount)),
                ]);
            } else {
                if ($position === 'to') {
                    $analitycalAccount->update([
                        'balance' => ($analitycalAccount->balance += ($AccountAsModel->debit_or_credit == 'credit' ? +$amount : -$amount)),
                    ]);
                }
            }

        } else {
            if ($position === 'from') {
                $AccountAsModel->update([
                    'balance' => ($AccountAsModel->balance += ($AccountAsModel->debit_or_credit == 'debit' ? +$amount : -$amount))
                ]);
            } else {
                if ($position === 'to') {
                    $AccountAsModel->update([
                        'balance' => ($AccountAsModel->balance += ($AccountAsModel->debit_or_credit == 'credit' ? +$amount : -$amount))
                    ]);
                }
            }
        }

        $fatherAccount = Account::where('code', $fatherAccountCode)->first();

        if (!$fatherAccount) {
            return;
        }

        // if (!$fatherAccount) {
        //     dd($fatherAccountCode);
        // }

        $this->updateBalance($fatherAccount, null, $fatherAccount->parent?->code, $amount, $position);
    }
}