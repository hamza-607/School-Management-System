<?php

namespace App\Http\Controllers;

use App\Models\AnalylicalAccount;
use App\Models\Bank;
use Illuminate\Http\Request;

class BankController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Bank::query();
        $query->with(['analyticalAccount', 'analyticalAccount.mainAccount']);

        if ($request->has('search') && $request->search != null) {
            $query->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('iban', 'like', '%' . $request->search . '%')
                ->orWhere('swift', 'like', '%' . $request->search . '%')
                ->orWhere('notes', 'like', '%' . $request->search . '%');
        }

        $banks = $query->paginate($request->per_page ?? 10);

        return view('boxes&banks.banks.index', [
            'banks' => $banks
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('boxes&banks.banks.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'iban' => 'nullable|string|max:64',
                'swift' => 'nullable|string|max:16',
                'notes' => 'nullable|string|max:1000',
            ]);

            $theBank = Bank::create($validated);

            AnalylicalAccount::create([
                'balance' => 0.00,
                'owner_id' => $theBank->id,
                'account_code' => '1102',
                'owner_type' => Bank::class,
            ]);

            return redirect()->route('banks.index')->with('success', 'تم إضافة البنك بنجاح.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء إضافة البنك: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $theBank = Bank::findOrFail($id);

        return view('boxes&banks.banks.edit', [
            'theBank' => $theBank
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'iban' => 'nullable|string|max:64',
                'swift' => 'nullable|string|max:16',
                'notes' => 'nullable|string|max:1000',
            ]);

            $theBank = Bank::findOrFail($id);
            $theBank->update($validated);

            return redirect()->route('banks.index')->with('success', 'تم تعديل بيانات البنك بنجاح.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء تعديل بيانات البنك: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try{
            $theBank = Bank::findOrFail($id);
            $theBank->delete();
            $theBank->analyticalAccount()->delete();

            return redirect()->route('banks.index')->with('success', 'تم حذف البنك بنجاح.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف البنك: ' . $e->getMessage());
        }
    }
}
