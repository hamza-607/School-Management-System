<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Account;
use App\Models\AnalylicalAccount;
use App\Models\Bank;
use App\Models\Box;
use App\Models\Entry;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Supplier;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Log;

class AccountingController extends Controller
{
    public function __construct(private AccountingService $accountingService)
    {

    }

    public function mainAccountsIndex(Request $request)
    {
        $query = Account::with('childrens');

        if ($request->has('natureAccount')) {
            $query->where('debit_or_credit', $request->natureAccount);
        }

        if ($request->has('search') && $request->search != null) {
            $query->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('code', 'like', '%' . $request->search . '%');
        }

        $accounts = $query->get();

        return view('Accounting.AccountsIndex', [
            'accounts' => $accounts,
        ]);
    }

    public function analyticalAccountsIndex(Request $request)
    {
        // dd($request->all());
        $query = AnalylicalAccount::query();
        $query->with(['mainAccount', 'owner']);

        if ($request->has('search') && $request->search != null) {
            $query->whereHasMorph(
                'owner',
                [
                    Box::class,
                    Bank::class,
                    Student::class,
                    Staff::class,
                    Supplier::class
                ],
                function ($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->search . '%');
                }
            )->orWhere('account_code', 'like', '%' . $request->search . '%');
        }

        if ($request->has('from')) {
            $type = null;
            switch ($request->from) {
                case 'boxes':
                    $type = Box::class;
                    break;
                case 'banks':
                    $type = Bank::class;
                    break;
                case 'students':
                    $type = Student::class;
                    break;
                case 'staffs':
                    $type = Staff::class;
                    break;
                case 'suppliers':
                    $type = Supplier::class;
                    break;
                default:
                    break;
            }

            $query->where('owner_type', $type);
        }

        $analyticalAccounts = $query->paginate($request->per_page ?? 10);

        return view('Accounting.analyticalAccountsIndex', [
            'analyticalAccounts' => $analyticalAccounts,
            'from' => $request->from ?? null,
        ]);
    }

    public function EntriesIndex(Request $request)
    {
        $academicYearID = session('newCurrentYearID') ?? AcademicYear::where('is_current', true)->first()->id;

        if (!$academicYearID) {
            return redirect()->back()->with('error', 'لا يوجد سنة أكاديمية حالية');
        }

        $query = Entry::query()->
            where('academic_year_id', $academicYearID)->with([
                    'entryRows',
                    'entryRows.toAnalyticalAccount',
                    'entryRows.fromAnalyticalAccount',
                    'entryRows.toMainAccount',
                    'entryRows.fromMainAccount',
                ]);

        if ($request->has('search')) {
            $query->where('id', 'like', '%' . $request->search . '%')
                ->orWhere('description', 'like', '%' . $request->search . '%');
        }

        if ($request->has('natureAccount')) {
            $query->where('is_reversed', $request->natureAccount);
        }

        $entries = $query->latest()->paginate($request->per_page ?? 10);

        return view('Accounting.entries.index', [
            'entries' => $entries,
        ]);
    }

    public function reverseEntry(Request $request, $entryID)
    {
        try {
            $entry = Entry::findOrFail($entryID);
            $this->accountingService->reverseEntry($entry);

            return redirect()->back()->with('success', 'تم عكس القيد بنجاح');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء عكس القيد' . $e->getMessage());
        }
    }

    public function EntriesCreate(Request $request)
    {
        $accounts = Account::whereDoesntHave('childrens')->get(['id', 'name', 'code'])->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => '(' . $item->code . ') - ' . $item->name,
                'code' => $item->code,
            ];
        });

        $analyticalAccounts = AnalylicalAccount::get(['id', 'owner_type', 'owner_id', 'account_code'])->map(function ($item) {
            $name = null;

            switch ($item->owner_type) {
                case Box::class:
                    $name = Box::findOrFail($item->owner_id)->name;
                    break;
                case Bank::class:
                    $name = Bank::findOrFail($item->owner_id)->name;
                    break;
                case Student::class:
                    $name = Student::findOrFail($item->owner_id)->name;
                    break;
                case Staff::class:
                    $name = Staff::findOrFail($item->owner_id)->name;
                    break;
                case Supplier::class:
                    $name = Supplier::findOrFail($item->owner_id)->name;
                    break;
            }

            return [
                'id' => $item->id,
                'name' => '(' . $name . ') - ' . $item->account_code,
            ];
        });

        // dd($analyticalAccounts, $accounts);
        return view('Accounting.entries.create', [
            'accounts' => $accounts,
            'analyticalAccounts' => $analyticalAccounts,
        ]);
    }

    public function EntriesStore(Request $request)
    {
        try {
            $validated = $request->validate([
                'description' => 'nullable|string|max:1000',
                'lines' => 'required|array|min:2',
                'lines.*.from_code' => 'nullable|exists:accounts,code',
                'lines.*.to_code' => 'nullable|exists:accounts,code',
                'lines.*.from_analytical_account_id' => 'nullable|exists:analytical_accounts,id',
                'lines.*.to_analytical_account_id' => 'nullable|exists:analytical_accounts,id',
                'lines.*.amount' => 'required|numeric|min:0',
                'lines.*.description' => 'nullable|string|max:255',
            ]);

            $this->accountingService->makeEntry($validated['description'], $validated['lines']);

            return redirect()->route('entries.index')->with('success', 'تم تحرير القيد بنجاح');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'حدث خطأ أثناء إضافة القيد : ' . $e->getMessage());
        }
    }
}
