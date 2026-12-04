<?php

namespace App\Http\Controllers;

use App\Models\AnalylicalAccount;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Supplier::query();
        $query->with('analyticalAccount');

        if ($request->has('search') && $request->search != null) {
            $query->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('phone', 'like', '%' . $request->search . '%')
                ->orWhere('address', 'like', '%' . $request->search . '%')
                ->orWhere('notes', 'like', '%' . $request->search . '%');
        }

        $suppliers = $query->paginate($request->per_page ?? 10);

        return view('suppliers.index', [
            'suppliers' => $suppliers
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('suppliers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'e_name' => 'nullable|string|max:255',
                'phone' => 'required|string|max:50',
                'address' => 'nullable|string|max:255',
                'notes' => 'nullable|string|max:1000',
            ]);

            $theSupplier = Supplier::create($validated);

            AnalylicalAccount::create([
                'balance' => 0.00,
                'owner_id' => $theSupplier->id,
                'account_code' => '2300',
                'owner_type' => Supplier::class,
            ]);

            return redirect()->route('suppliers.index')->with('success', 'تم إضافة المورد بنجاح');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء إضافة المورد: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $theSupplier = Supplier::findOrFail($id);

        $balance = $theSupplier->analyticalAccount->balance;

        return view('suppliers.show', [
            'theSupplier' => $theSupplier,
            'balance' => $balance,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $theSupplier = Supplier::findOrFail($id);

        return view('suppliers.edit', [
            'theSupplier' => $theSupplier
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
                'e_name' => 'nullable|string|max:255',
                'phone' => 'required|string|max:50',
                'address' => 'nullable|string|max:255',
                'notes' => 'nullable|string|max:1000',
            ]);

            $theSupplier = Supplier::findOrFail($id);
            $theSupplier->update($validated);

            return redirect()->route('suppliers.index')->with('success', 'تم تعديل بيانات المورد بنجاح');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء تعديل المورد: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $theSupplier = Supplier::findOrFail($id);
            $theSupplier->delete();

            return redirect()->route('suppliers.index')->with('success', 'تم حذف المورد بنجاح');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف المورد: ' . $e->getMessage());
        }
    }
}
