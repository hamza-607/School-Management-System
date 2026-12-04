<?php

namespace App\Http\Controllers;

use App\Models\AnalylicalAccount;
use App\Models\Box;
use Illuminate\Http\Request;

class BoxController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Box::query();
        $query->with(['analyticalAccount', 'analyticalAccount.mainAccount']);

        if ($request->has('search') && $request->search != null) {
            $query->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('notes', 'like', '%' . $request->search . '%');
        }

        $boxes = $query->paginate($request->per_page ?? 10);

        return view('boxes&banks.boxes.index', [
            'boxes' => $boxes
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('boxes&banks.boxes.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'notes' => 'nullable|string|max:1000',
            ]);

            $theBox = Box::create($validated);

            AnalylicalAccount::create([
                'balance' => 0.00,
                'owner_id' => $theBox->id,
                'account_code' => '1101',
                'owner_type' => Box::class,
            ]);

            return redirect()->route('boxes.index')->with('success', 'تم إضافة الصندوق بنجاح.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حفظ البيانات. يرجى المحاولة مرة أخرى.');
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
        $theBox = Box::findOrFail($id);

        return view('boxes&banks.boxes.edit', [
            'theBox' => $theBox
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
                'notes' => 'nullable|string|max:1000',
            ]);

            $theBox = Box::findOrFail($id);
            $theBox->update($validated);

          
            return redirect()->route('boxes.index')->with('success', 'تم تعديل الصندوق بنجاح.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء تعديل البيانات. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $theBox = Box::findOrFail($id);
            $theBox->delete();
            $theBox->analyticalAccount()->delete();

            return redirect()->route('boxes.index')->with('success', 'تم حذف الصندوق بنجاح.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف الصندوق. يرجى المحاولة مرة أخرى.');
        }
    }
}
