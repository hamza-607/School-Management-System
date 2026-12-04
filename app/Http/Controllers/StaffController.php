<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\AnalylicalAccount;
use App\Models\Contract;
use App\Models\File;
use App\Models\SpatieModelHasRole;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function __construct()
    {
        $this->middleware('isCurrentYear')->except(['index', 'show']);
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // dd($request->all());

        $staffType = $request->from;
        $query = Staff::query()->with(['subject', 'user', 'contract']);
        // dd($staffType);

        if ($staffType === 'teacher') {
            $query->where('staff_type', 'teacher');
        }

        if ($staffType === 'admin') {
            $query->where('staff_type', 'admin');
        }

        if ($staffType === 'other') {
            $query->whereNotIn('staff_type', ['teacher', 'admin', 'Super Admin']);
        }

        if ($request->has('status') && $request->status !== null) {
            $query->where('is_active', $request->status);
        }

        if ($request->has('gender') && $request->gender !== null) {
            $query->where('gender', $request->gender);
        }

        if ($request->has('subject') && $request->subject !== null) {
            $query->whereHas('subject', function ($q) use ($request) {
                $q->where('id', $request->subject);
            });
        }

        if ($request->has(('search')) && $request->search !== null) {
            // dd('hi');
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('e_name', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $staffMembers = $query->latest()->paginate($request->per_page ?? 10)->withQueryString();

        // dd($staffMembers);

        return view('staff_members.index', [
            'staffMembers' => $staffMembers,
            'from' => $staffType,
            'subjects' => Subject::all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        return view('staff_members.create', [
            'subjects' => Subject::all(),
            'from' => $request->from ? $request->from : null,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StaffRequest $request)
    {
        // dd($request->validated());

        $validated = $request->validated();
        // dd($validated);
        try {
            $staff = [
                'name' => $validated['name'],
                'e_name' => $validated['e_name'] ?? null,
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'user_id' => null,
                'is_active' => 1,
                'staff_type' => $validated['staff_type'] === 'other' ? $validated['new_staff_type'] : $validated['staff_type'],
            ];
            // dd($staff);

            //اضافة صورة
            if ($request->hasFile('img')) {
                $path = $request->file('img')->store('staff_pictures', 'public');
            }
            $staff['picture'] = $path ?? null;

            //مادة جديدة
            $valSubject = $validated['subject'] ?? null;
            if ($valSubject !== null && $valSubject === 'NEW') {
                $subject = [
                    'name' => $validated['new_subject_name'],
                    'e_name' => $validated['new_subject_e_name'] ?? null,
                    'description' => $validated['new_subject_description'] ?? null,
                    'is_active' => 1,
                ];

                $newSubject = Subject::create($subject);
                $staff['subject_id'] = $newSubject->id;
            } else {
                $staff['subject_id'] = $validated['subject'] ?? null;
            }

            $newStaff = Staff::create($staff);

            AnalylicalAccount::create([
                'balance' => 0.00,
                'owner_id' => $newStaff->id,
                'account_code' => '2100',
                'owner_type' => Staff::class,
            ]);

            //انشاء حساب
            $acc = $validated['create_account'] ?? null;
            if ($acc !== null && $acc === 'on') {
                $AccountUrl = URL::temporarySignedRoute(
                    'account.create',
                    now()->addHour(),
                    ['staffID' => $newStaff->id]
                );

                Mail::raw("رابط إنشاء الحساب: \n{$AccountUrl}\n هذا الرابط صالح لساعة واحدة فقط", function ($message) use ($newStaff) {
                    $message->to($newStaff->email)->subject('إنشاء حساب في مدرسةأفق النموذجية');
                });

                $successMessage[] = 'تم إرسال رابط إنشاء الحساب إلى البريد الإلكتروني للموظف.';
            }

            //اضافة عقد
            $contractPath = null;
            if ($validated['contract_file']) {
                $contractPath = $validated['contract_file']->store('contracts', 'public');

                Contract::create([
                    'staff_id' => $newStaff->id,
                    'salary' => $validated['salary'] ?? 0,
                    'contract_file' => $contractPath,
                    'is_active' => 1,
                ]);
            }

            $successMessage[] = 'تم إضافة الموظف بنجاح';

            return redirect()->route('staff_members.index', ['from' => $validated['staff_type']])->with('success', $successMessage);
        } catch (\Exception $e) {
            return redirect()->route('staff_members.index', ['from' => $validated['staff_type']])->with('error', 'حدث خطأ أثناء إضافة الموظف: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id, Request $request)
    {
        $theStaff = Staff::findOrFail($id);

        return view('staff_members.show', [
            'theStaff' => $theStaff,
            'from' => $request->from ? $request->from : null,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id, Request $request)
    {
        $theStaff = Staff::findOrFail($id);

        return view('staff_members.edit', [
            'theStaff' => $theStaff,
            'from' => $request->from,
            'subjects' => Subject::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StaffRequest $request, string $id)
    {
        // dd($request->all());
        try {
            $validated = $request->validated();

            $theStaff = Staff::find($id);

            $staff = [
                'name' => $validated['name'],
                'e_name' => $validated['e_name'] ?? null,
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'is_active' => 1,
                'staff_type' => $validated['staff_type'] === 'other' ? $validated['new_staff_type'] : $validated['staff_type'],
            ];
            // dd($staff);

            //صورة
            if ($request->hasFile('img')) {
                $path = $validated['img']->store('staff_pictures', 'public');
                $staff['picture'] = $path;
            }

            //مادة جديدة
            $valSubject = $validated['subject'] ?? null;
            if ($valSubject !== null && $valSubject === 'NEW') {
                $subject = [
                    'name' => $validated['new_subject_name'],
                    'e_name' => $validated['new_subject_e_name'] ?? null,
                    'description' => $validated['new_subject_description'] ?? null,
                    'is_active' => 1,
                ];

                $newSubject = Subject::create($subject);
                $staff['subject_id'] = $newSubject->id;
            } else {
                $staff['subject_id'] = $validated['subject'] ?? null;
            }

            //تعديل العقد
            $theContract = Contract::findOrFail($theStaff->contract->id);
            if ($request->hasFile('contract_file')) {
                $path = $validated['contract_file']->store('contracts', 'public');

                $theContract->update([
                    'contract_file' => $path,
                ]);
            }
            $theContract->update([
                'salary' => $validated['salary'],
            ]);

            // تعديلات الحساب
            $acc = $validated['create_account'] ?? null;
            if ($acc !== null && $acc === 'on') {
                $AccountUrl = URL::temporarySignedRoute(
                    'account.create',
                    now()->addHour(),
                    ['staffID' => $theStaff->id]
                );

                Mail::raw("رابط إنشاء الحساب: \n{$AccountUrl}\n هذا الرابط صالح لساعة واحدة فقط", function ($message) use ($theStaff) {
                    $message->to($theStaff->email)->subject('إنشاء حساب في مدرسةأفق النموذجية');
                });

                $successMessage[] = 'تم إرسال رابط إنشاء الحساب إلى البريد الإلكتروني للموظف.';
            } else {
                $theAccount = $theStaff->user ?? null;
                // dd($theAccount);
                if ($theAccount === null) {
                    $staff['user_id'] = null;
                } else {
                    // dd($theAccount);

                    $thePermissions = $theAccount->spatieModelHasRole;
                    // dd($thePermissions);
                    $theAccount->update([
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                    ]);
                    $thePermissions->where(
                        [
                            'model_type' => User::class,
                            'model_id' => $theAccount->id
                        ]
                    )->update([
                                'role_id' => $validated['staff_type'] === 'teacher' ? 3 : 2,
                            ]);
                    // dd('.');
                }
            }

            // dd($staff);
            $theStaff->update($staff);

            $successMessage[] = 'تم تعديل معلومات الموظف بنجاح.';
            return redirect()->route('staff_members.index', ['from' => $validated['staff_type']])->with('success', $successMessage);
        } catch (\Exception $e) {
            // dd($e->getMessage());
            return redirect()->route('staff_members.index', ['from' => $validated['staff_type']])->with('error', 'حدث خطأ أثناء تعديل معلومات الموظف: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        try {
            $staff = Staff::findOrFail($id);
            $staffFiles = $staff->files;
            $user = $staff->user;
            if ($user) {
                $user->delete();
            }

            if ($staffFiles) {
                foreach ($staffFiles as $file) {
                    Storage::disk('public')->delete($file->file_path);
                    $file->delete();
                }
            }

            if ($staff->picture) {
                Storage::disk('public')->delete($staff->picture);
            }

            if ($staff->contract) {
                Storage::disk('public')->delete($staff->contract->contract_file);
            }

            $staff->delete();

            return redirect()->route('staff_members.index', ['from' => $request->from])->with('success', 'تم حذف الموظف بنجاح');
        } catch (\Exception $e) {
            return redirect()->route('staff_members.index', ['from' => $request->from])->with('error', 'حدث خطأ أثناء حذف الموظف: ' . $e->getMessage());
        }
    }

    public function makeAnAccount($staffID)
    {
        $staff = Staff::findOrFail($staffID);
        $user = $staff->user;
        if ($user) {
            return redirect()->route('login')->with('error', 'هذا الحساب مفعّل مسبقاً أو أن الرابط المستخدم غير صالح.');
        }

        return view('logIn.makeAnAccount', [
            'staffID' => $staffID,
        ]);
    }

    public function accountStore(Request $request, $staffID)
    {

        try {
            $validated = $request->validate([
                "new_password" => [
                    'required',
                    'confirmed',
                    Password::min(6),
                ],
            ]);

            $staff = Staff::findOrFail($staffID);
            $user = $staff->user;
            if ($user) {
                return redirect()->route('login')->with('error', 'هذا الحساب مفعّل مسبقاً أو أن الرابط المستخدم غير صالح.');
            }

            $theUser = [
                'name' => $staff->name,
                'email' => $staff->email,
                'password' => $validated['new_password'],
            ];

            $newUser = User::create($theUser);

            SpatieModelHasRole::create([
                'role_id' => $staff->staff_type === 'teacher' ? 3 : 2,
                'model_type' => User::class,
                'model_id' => $newUser->id,
            ]);

            $staff->update([
                'user_id' => $newUser->id
            ]);

            return redirect()->route('login')->with('success', 'تم إنشاء الحساب بنجاح. يمكنك الآن تسجيل الدخول باستخدام البريد الإلكتروني وكلمة المرور الخاصة بك.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'حدث خطأ أثناء إنشاء الحساب: ' . $e->getMessage());
        }
    }

    public function addFile(Request $request, $staffID)
    {
        $theStaff = Staff::findOrFail($staffID);

        return view('staff_members.files', [
            'theStaff' => $theStaff,
            'from' => $request->from,
        ]);
    }

    public function saveFile(Request $request, $staffID)
    {
        // dd($request->all());

        $val = $request->validate([
            'files' => 'required|array',
            'files.*' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:20480',
        ]);

        // dd($val['files']);

        try {
            if ($val['files']) {
                foreach ($val['files'] as $file) {
                    $path = $file->store('staff_files', 'public');

                    File::create([
                        'name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'uploaded_by' => Auth::id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                        'owner_type' => Staff::class,
                        'owner_id' => $staffID,
                    ]);
                }
            }

            return redirect()->route('staff_members.show', [$staffID, 'from' => $request->from ?? null])->with('success', 'تم رفع الملفات بنجاح');
        } catch (Exception $e) {
            return redirect()->route('staff_members.show', [$staffID, 'from' => $request->from ?? null])->with('error', 'حدث خطأ أثناء رفع الملفات: ' . $e->getMessage());
        }
    }

    public function toggle($staffID)
    {
        try {
            $staff = Staff::findOrFail($staffID);
            $staff->update(['is_active' => !$staff->is_active]);

            if (!$staff->is_active && $staff->user) {
                $staff->user->update(['is_active' => 0]);
            }

            return redirect(url()->previous())->with('success', 'تم تغيير حالة الموظف بنجاح');
        } catch (\Exception $e) {
            return redirect(url()->previous())->with('error', 'حدث خطأ أثناء تغيير حالة الموظف: ' . $e->getMessage());
        }
    }

    public function userToggle($staffID)
    {
        try {
            $staff = Staff::findOrFail($staffID);
            $user = $staff->user;
            if (!$user) {
                return redirect(url()->previous())->with('error', 'لم يتم العثور على حساب لهذا الموظف.');
            }
            if ($staff->is_active === 0) {
                return redirect(url()->previous())->with('error', 'الموظف غير نشط. يرجى تفعيل الموظف أولًا.');
            }
            // dd(!$user->is_active);
            $user->update(['is_active' => !$user->is_active]);

            return redirect(url()->previous())->with('success', 'تم تغيير حالة حساب الموظف بنجاح');
        } catch (\Exception $e) {
            return redirect(url()->previous())->with('error', 'حدث خطأ أثناء تغيير حالة حساب الموظف: ' . $e->getMessage());
        }
    }

    public function pdfStaffMemberPage(Request $request)
    {
        // dd($request->all());

        $staffType = $request->from;
        $query = Staff::query()->with(['subject', 'user', 'contract']);
        $filters = [];

        if ($staffType === 'teacher') {
            $query->where('staff_type', 'teacher');
            $filters[] = [
                'label' => 'نوع العمل',
                'value' => 'معلم',
            ];
        }

        if ($staffType === 'admin') {
            $query->where('staff_type', 'admin');
            $filters[] = [
                'label' => 'نوع العمل',
                'value' => 'إداري',
            ];
        }

        if ($staffType === 'other') {
            $query->whereNotIn('staff_type', ['teacher', 'admin', 'Super Admin']);
            $filters[] = [
                'label' => 'نوع العمل',
                'value' => 'كادر عام',
            ];
        }

        if ($request->has('status') && $request->status !== null) {
            $query->where('is_active', $request->status);
            $filters[] = [
                'label' => 'الحالة',
                'value' => $request->status == 1 ? 'نشط' : 'غير نشط',
            ];
        }

        if ($request->has('gender') && $request->gender !== null) {
            $query->where('gender', $request->gender);
            $filters[] = [
                'label' => 'الجنس',
                'value' => $request->gender == 'male' ? 'ذكر' : 'انثى',
            ];
        }

        if ($request->has('subject') && $request->subject !== null) {
            $query->whereHas('subject', function ($q) use ($request) {
                $q->where('id', $request->subject);
            });
            $filters[] = [
                'label' => 'المادة',
                'value' => Subject::findOrFail($request->subject)->name,
            ];
        }

        if ($request->has(('search')) && $request->search !== null) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('e_name', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            });
            $filters[] = ['label' => 'بحث', 'value' => $request->search];
        }
        // dd($staffType);

        $staffMembers = $query->latest()->get()->map(function ($staffMember) use ($staffType) {
            $data = [
                'name' => $staffMember->name,
                'phone' => $staffMember->phone,
                'email' => $staffMember->email,
                'created_at' => $staffMember->created_at->format('Y-m-d'),
                'staff_type' => $staffMember->staff_type,
                'subject_id' => $staffMember->subject_id ? $staffMember->subject->name : null,
                'salary' => $staffMember->contract ? $staffMember->contract->salary . 'SP' : null,
                'is_active' => $staffMember->is_active ? 'نشط' : 'غير نشط',
                'user_is_active' => $staffMember->user ? ($staffMember->user->is_active ? 'نشط' : 'غير نشط') : 'لا يوجد حساب',
            ];

            if ($staffType === 'teacher') {
                unset($data['staff_type']);
            }

            if ($staffType === 'admin') {
                unset($data['staff_type']);
                unset($data['subject_id']);
            }

            if ($staffType === 'other') {
                unset($data['subject_id']);
                unset($data['user_is_active']);
            }

            return $data;
        });

        // dd($staffMembers);

        return view('staff_members.PDF.staff_members', [
            'staffMembers' => $staffMembers,
            'from' => $staffType,
            'filters' => $filters,
        ]);
    }
}
