<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Models\AcademicYear;
use App\Models\AnalylicalAccount;
use App\Models\File;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\OntParent;
use App\Models\Section;
use App\Models\Student;
use App\Models\Student_parent;
use App\Models\StudentEnrollment;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{

    public function __construct()
    {
        $this->middleware('isCurrentYear')->except(['index', 'show', 'pdfStudentsPage', 'pdfacademicYearPage']);
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // dd($request->all());
        $academicYearID = session('newCurrentYearID') ?? AcademicYear::where('is_current', true)->first()->id;

        $query = Student::query();

        $query->whereHas('student_enrollments', function ($q) use ($academicYearID, $request) {
            $q->where('student_enrollments.academic_year_id', $academicYearID);
        });

        if ($request->has('search') && $request->search !== null) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('e_name', 'like', '%' . $request->search . '%')
                    ->orWhere('address', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->has('status') && $request->status !== null) {
            $query->where('is_active', $request->status);
        }

        if ($request->has('grade_id') && $request->grade_id !== null) {
            $query->whereHas('student_enrollments', function ($q) use ($request) {
                $q->where('grade_id', $request->grade_id);
            });
        }

        if ($request->has('section_id') && $request->section_id !== null) {
            $query->whereHas('student_enrollments', function ($q) use ($request) {
                $q->where('section_id', $request->section_id);
            });
        }

        if ($request->has('gender') && $request->gender !== null) {
            $query->where('gender', $request->gender);
        }

        // if($request->has('financial_status') && $request->financial_status !== null) {
        //     $query->where('financial_status', $request->financial_status);
        // }

        $students = $query->with([
            'student_enrollments' => function ($q) use ($academicYearID) {
                $q->where('student_enrollments.academic_year_id', $academicYearID);
            },
            'student_enrollments.section',
            'student_enrollments.grade'
        ])->latest()->paginate($request->per_page ?? 10)->withQueryString();
        // dd($students);
        // $studentSection = 

        $gradesWithSections = Grade::with([
            'sections' => function ($q) use ($academicYearID) {
                $q->where('academic_year_id', $academicYearID);
            }
        ])->get();

        return view('students.index', [
            'students' => $students,
            'grades' => $gradesWithSections,
            'academicYearID' => $academicYearID,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // dd($request->fromGuardianID);
        $academicYearID = session('newCurrentYearID') ?? AcademicYear::where('is_current', true)->first()->id;

        $grades = Grade::all();
        $sections = Section::where('academic_year_id', $academicYearID)->get();
        // dd($grades, $sections, $academicYearID);

        return view('students.create', [
            'sections' => $sections,
            'grades' => $grades,
            'fromGuardian' => $request->fromGuardianID ? Guardian::findOrFail($request->fromGuardianID) : null,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStudentRequest $request)
    {
        $validate = $request->validated();
        try {
            $section_id = $validate['section'] !== 'NEW' ? $validate['section'] : null;
            $grade_id = $validate['grade'] !== 'NEW' ? $validate['grade'] : null;
            $academicYearID = AcademicYear::where('is_current', true)->first()->id;

            $student = [
                'name' => $validate['name'],
                'e_name' => $validate['e_name'] ?? null,
                'date_of_birth' => $validate['date_of_birth'],
                'gender' => $validate['gender'],
                'address' => $validate['address'],
                'phoneNumber' => $validate['phone'] ?? null,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($validate['grade'] === 'NEW') {
                $lastGrade = Grade::orderByDesc('id')->first();

                $grade = Grade::create([
                    'name' => $validate['new_grade_name'],
                ]);

                if ($lastGrade) {
                    $lastGrade->update([
                        'next_grade_id' => $grade->id,
                    ]);
                }

                $grade_id = $grade->id;
            }

            // dd($student);
            if ($validate['section'] === 'NEW') {
                $section = Section::create([
                    'name' => $validate['new_section_name'],
                    'academic_year_id' => $academicYearID,
                    'capacity' => $validate['new_section_capacity'] ?? 30,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'grade_id' => $grade_id,
                ]);

                $section_id = $section->id;
            }

            $path = null;
            if ($request->hasFile('img')) {
                $path = $request->file('img')->store('studentPhoto', 'public');
            }
            $student['picture'] = $path;

            // dd($student);
            $newStudent = Student::create($student);

            AnalylicalAccount::create([
                'balance' => 0.00,
                'owner_id' => $newStudent->id,
                'account_code' => '1103',
                'owner_type' => Student::class,
            ]);
            AnalylicalAccount::create([
                'balance' => 0.00,
                'owner_id' => $newStudent->id,
                'account_code' => '2200',
                'owner_type' => Student::class,
            ]);

            if ($request->has('old_parent') && is_array($request->old_parent)) {
                Student_parent::create([
                    'student_id' => $newStudent->id,
                    'parent_id' => $request->old_parent['id'],
                    'relationship_to_student' => $request->old_parent['relationship_to_student'],
                ]);
            }

            if ($request->has('new_parent') && is_array($request->new_parent)) {
                // dd($validate['new_parent']);
                foreach ($validate['new_parent'] as $onePar) {
                    // dd($onePar['relationship_to_student']);
                    $newParent = Guardian::create([
                        'name' => $onePar['name'],
                        'e_name' => $onePar['e_name'],
                        'phone' => $onePar['phone'],
                        'email' => $onePar['email'],
                        'address' => $onePar['address'],
                        'date_of_birth' => $onePar['date_of_birth'],
                        'gender' => $onePar['gender'],
                    ]);

                    Student_parent::create([
                        'student_id' => $newStudent->id,
                        'parent_id' => $newParent->id,
                        'relationship_to_student' => $onePar['relationship_to_student'],
                    ]);
                }
            }

            StudentEnrollment::create([
                'student_id' => $newStudent->id,
                'academic_year_id' => $academicYearID,
                'section_id' => $section_id,
                'grade_id' => $grade_id,
                'result' => null,
                'decided_by' => null,
                'decided_at' => null,
                'updated_by' => null,
            ]);

            if ($request->fromGuardianID) {
                return redirect()->route('guardians.index')->with('success', 'تم إضافة الطالب بنجاح');
            } else {
                return redirect()->route('students.index')->with('success', 'تم إضافة الطالب بنجاح');
            }
        } catch (\Exception $e) {
            if ($request->fromGuardianID) {
                return redirect()->route('guardians.index')->with('error', 'حدث خطأ أثناء إضافة الطالب' . $e->getMessage());
            } else {
                return redirect()->route('students.index')->with('error', 'حدث خطأ أثناء إضافة الطالب' . $e->getMessage());
            }
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $theStudent = Student::with([
            'student_enrollments',
            'student_enrollments.section',
            'student_enrollments.grade'
        ])->findOrFail($id);

        return view('students.show', [
            'theStudent' => $theStudent,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        // dd(session('newCurrentYearID'));
        $academicYearID = session('newCurrentYearID') ?? AcademicYear::where('is_current', true)->first()->id;
        $student = Student::findOrFail($id);
        $grades = Grade::all();
        $sections = Section::where('academic_year_id', $academicYearID)->get();

        // dd($academicYearID);
        return view('students.edit', [
            'theStudent' => $student,
            'sections' => $sections,
            'grades' => $grades,
            'academicYearID' => $academicYearID,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StoreStudentRequest $request, string $id)
    {
        $validate = $request->validated();
        // dd(Guardian::whereIn('id', $validate['old_parent_ids'])->pluck('id')->toArray());
        try {
            // dd($validate);
            $academicYearID = AcademicYear::where('is_current', true)->first()->id;
            $section_id = $validate['section'] !== 'NEW' ? $validate['section'] : null;
            $grade_id = $validate['grade'] !== 'NEW' ? $validate['grade'] : null;

            $student = [
                'name' => $validate['name'],
                'e_name' => $validate['e_name'] ?? null,
                'date_of_birth' => $validate['date_of_birth'],
                'gender' => $validate['gender'],
                'address' => $validate['address'],
                'phoneNumber' => $validate['phone'] ?? null,
                'is_active' => $validate['is_active'] ?? 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            // $grade_id = $validate['grade'] !== 'NEW' ? $validate['grade'] : null;

            if ($request->grade === 'NEW') {

                $lastGrade = Grade::orderByDesc('id')->first();

                $grade = Grade::create([
                    'name' => $validate['new_grade_name'],
                ]);

                if ($lastGrade) {
                    $lastGrade->update([
                        'next_grade_id' => $grade->id,
                    ]);
                }

                $grade_id = $grade->id;
            }

            // dd($student);
            if ($request->section === 'NEW') {
                $section = Section::create([
                    'name' => $validate['new_section_name'],
                    'academic_year_id' => $academicYearID,
                    'capacity' => $validate['new_section_capacity'] ?? 30,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'grade_id' => $grade_id,
                ]);

                $section_id = $section->id;
            }

            $path = null;
            if ($request->hasFile('img')) {
                $path = $request->file('img')->store('studentPhoto', 'public');
            }
            $student['picture'] = $path;


            // dd($student);
            $theStudent = Student::findOrFail($id);
            $theStudent->update($student);


            StudentEnrollment::where('student_id', $theStudent->id)->where('academic_year_id', $academicYearID)->update([
                'section_id' => $section_id,
                'grade_id' => $grade_id,
            ]);
            //حذف ولي امر قديم
            if ($request->has('old_parent_ids') && is_array($request->old_parent_ids)) {
                $dataIds = Student_parent::where('student_id', $theStudent->id)->pluck('parent_id')->toArray();
                $requestIds = $validate['old_parent_ids'];
                // dd($dataIds, $requestIds);
                $toDeleteIds = array_diff($dataIds, $requestIds);
                // dd($toDeleteIds);
                Guardian::whereIn('id', $toDeleteIds)->delete();
                Student_parent::whereIn('parent_id', $toDeleteIds)->delete();
            }
            //اضافة او تعديل ولي امر
            if ($request->has('new_parent') && is_array($request->new_parent)) {
                // if($validate['new_parent'][])
                foreach ($validate['new_parent'] as $key => $onePar) {

                    //ولي امر جديد
                    if ($key === 'new') {
                        $newParent = Guardian::create(
                            [
                                'name' => $onePar['name'],
                                'e_name' => $onePar['e_name'],
                                'phone' => $onePar['phone'],
                                'email' => $onePar['email'],
                                'address' => $onePar['address'],
                                'date_of_birth' => $onePar['date_of_birth'],
                                'gender' => $onePar['gender'],
                            ]
                        );

                        Student_parent::create(
                            [
                                'student_id' => $theStudent->id,
                                'parent_id' => $newParent->id,
                                'relationship_to_student' => $onePar['relationship_to_student'],
                            ]
                        );
                    }
                    //ولي امر قديم معدل
                    else {
                        $oldParent = Guardian::findOrFail($onePar['id']);
                        $oldParent->update(
                            [
                                'name' => $onePar['name'],
                                'e_name' => $onePar['e_name'],
                                'relationship_to_student' => $onePar['relationship_to_student'],
                                'phone' => $onePar['phone'],
                                'email' => $onePar['email'],
                                'address' => $onePar['address'],
                                'date_of_birth' => $onePar['date_of_birth'],
                                'gender' => $onePar['gender'],
                            ]
                        );
                        $student_parent = Student_parent::where('student_id', $theStudent->id)
                            ->where('parent_id', $oldParent->id)
                            ->first();

                        $student_parent->update([
                            'relationship_to_student' => $onePar['relationship_to_student'],
                        ]);
                    }
                }
            }

            return redirect()->route('students.index')->with('success', 'تم تعديل بيانات الطالب بنجاح');
        } catch (\Exception $e) {
            return redirect()->route('students.index')->with('error', 'حدث خطأ أثناء تعديل بيانات الطالب' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::transaction(function () use ($id) {
                $student = Student::findOrFail($id);
                $studentFiles = $student->files;
                $studentEnrollments = $student->student_enrollments;

                if ($studentEnrollments) {
                    foreach ($studentEnrollments as $enrollment) {
                        $enrollment->delete();
                    }
                }

                if ($studentFiles) {
                    foreach ($studentFiles as $file) {
                        Storage::disk('public')->delete($file->file_path);
                        $file->delete();
                    }
                }
                if ($student->picture) {
                    Storage::disk('public')->delete($student->picture);
                }

                if ($student->analyticalAccounts) {
                    foreach ($student->analyticalAccounts as $account) {
                        if ($account->balance != 0) {
                            throw new \Exception('لا يمكن حذف الطالب لأن لديه حساب غير مسدد.');
                        }
                        $account->delete();
                    }
                }
                $student->delete();
            });

            return redirect()->route('students.index')->with('success', 'تم حذف الطالب بنجاح');
        } catch (\Exception $e) {
            return redirect()->route('students.index')->with('error', 'حدث خطأ أثناء حذف الطالب' . $e->getMessage());
        }
    }

    public function toggle($studentID)
    {
        // dd('gggwdglwrkfpoeqkfp');
        try {
            $student = Student::findOrFail($studentID);

            $student->update([
                'is_active' => !$student->is_active,
            ]);

            return redirect(url()->previous())->with('success', 'تم تعديل حالة الطالب بنجاح');
        } catch (\Exception $e) {
            return redirect(url()->previous())->with('error', 'حدث خطأ أثناء تعديل حالة الطالب' . $e->getMessage());
        }
    }

    public function addFile($studentID)
    {
        $theStudent = Student::findOrFail($studentID);

        return view('students.files', [
            'theStudent' => $theStudent,
        ]);
    }

    public function saveFile(Request $request, $studentID)
    {
        // dd($request->file('files'));
        $request->validate([
            'files' => 'required|array',
            'files.*' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:20480',
        ]);

        try {

            foreach ($request->file('files') as $file) {
                $path = $file->store('students_files', 'public');

                File::create([
                    'name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'uploaded_by' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                    'owner_type' => Student::class,
                    'owner_id' => $studentID,
                ]);
            }

            return redirect()->route('students.show', $studentID)->with('success', 'تم إضافة الملف بنجاح');
        } catch (\Exception $e) {
            return redirect()->route('students.show', $studentID)->with('error', 'حدث خطأ أثناء إضافة الملف' . $e->getMessage());
        }
    }

    public function pdfStudentsPage(Request $request)
    {
        $academicYearID = $request->yearID ?? session('newCurrentYearID') ?? AcademicYear::where('is_current', true)->first()->id;
        $filters = [];
        $query = Student::query();
        $query->whereHas('student_enrollments', function ($q) use ($academicYearID, $request) {
            $q->where('student_enrollments.academic_year_id', $academicYearID);
        });

        if ($request->has('search') && $request->search !== null) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('e_name', 'like', '%' . $request->search . '%')
                    ->orWhere('address', 'like', '%' . $request->search . '%');
            });
            $filters[] = ['label' => 'بحث', 'value' => $request->search];
        }

        if ($request->has('status') && $request->status !== null) {
            $query->where('is_active', $request->status);
            $filters[] = ['label' => 'الحالة', 'value' => $request->status === '1' ? 'نشط' : 'غير نشط'];
        }
        if ($request->has('grade_id') && $request->grade_id !== null) {
            $query->whereHas('student_enrollments', function ($q) use ($request) {
                $q->where('grade_id', $request->grade_id);
            });
            $filters[] = ['label' => 'الصف', 'value' => Grade::find($request->grade_id)->name];
        }
        if ($request->has('section_id') && $request->section_id !== null) {
            $query->whereHas('student_enrollments', function ($q) use ($request) {
                $q->where('section_id', $request->section_id);
            });
            $filters[] = ['label' => 'الشعبة', 'value' => Section::find($request->section_id)->name];
        }
        if ($request->has('gender') && $request->gender !== null) {
            $query->where('gender', $request->gender);
            $filters[] = ['label' => 'الجنس', 'value' => $request->gender === 'male' ? 'ذكر' : 'أنثى'];
        }
        $students = $query->with([
            'student_enrollments' => function ($q) use ($academicYearID) {
                $q->where('academic_year_id', $academicYearID);
            },
            'student_enrollments.section',
            'student_enrollments.grade'
        ])->latest()->get()
            ->map(function ($student) use ($academicYearID) {
                $enrollment = $student->student_enrollments->first();
                return [
                    'name' => $student->name,
                    'gender' => $student->gender,
                    'grade' => $enrollment ? $enrollment->grade->name : '-',
                    'section' => $enrollment ? ($enrollment->section ? $enrollment->section->name : '-') : '-',
                    'phone' => $student->phoneNumber ?? '-',
                    'date_of_birth' => $student->date_of_birth,
                    'status' => $student->is_active == 1 ? 'نشط' : 'غير نشط',
                    'enrollmentDate' => $enrollment ? $enrollment->created_at->format('Y-m-d') : '-',
                    'financialStatus' => '-',
                ];
            })->toArray();


        return view('students.PDF.students', [
            'filters' => $filters,
            'students' => $students,
            'year' => AcademicYear::findOrFail($academicYearID),
        ]);
    }

    public function pdfacademicYearPage($studentID)
    {
        $student = Student::findOrFail($studentID);

        $studentEnrollments = StudentEnrollment::with([
            'academic_year',
            'grade',
            'section'
        ])
            ->where('student_id', $studentID)
            ->get()
            ->map(function ($studentEnrollments) {
                return [
                    'academicYearName' => $studentEnrollments->academic_year->name,
                    'gradeName' => $studentEnrollments->grade->name,
                    'sectionName' => $studentEnrollments->section ? $studentEnrollments->section->name : '-',
                    'result' => $studentEnrollments->result !== null ? ($studentEnrollments->result === 'passed' ? 'ناجح' : 'راسب') : 'قيد الدراسة'
                ];
            })
            ->toArray();

        // dd($studentEnrollments);

        return view('students.PDF.academicYear', [
            'theStudent' => $student,
            'studentEnrollments' => $studentEnrollments,
        ]);
    }
}
