<?php

namespace App\Http\Controllers;

use App\Http\Requests\SessionRequest;
use App\Models\AcademicYear;
use App\Models\AnalylicalAccount;
use App\Models\Appointment;
use App\Models\Contract;
use App\Models\File;
use App\Models\FinishedSession;
use App\Models\Grade;
use App\Models\ScoreComponent;
use App\Models\Section;
use App\Models\SectionSubjectTeacher;
use App\Models\Semester;
use App\Models\SpatieModelHasRole;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SectionSubjectTeacherController extends Controller
{
    public function __construct()
    {
        $this->middleware('isCurrentYear')->except(['superIndex', 'index', 'show']);
    }

    public function controlSession($sessionID, $sectionID)
    {
        $theSession = SectionSubjectTeacher::with(['subject', 'staff', 'appointment'])->findOrFail($sessionID);
        $student_enrollments = $theSession->section->student_enrollments()->with('student')->get();

        return view('study_schedules.activeSessions.controlSession', [
            'theSession' => $theSession,
            'theSection' => Section::findOrFail($sectionID),
            'student_enrollments' => $student_enrollments,
        ]);
    }

    public function activeSessions(Request $request)
    {
        // dd($request->all());
        $academicYearID = session('newCurrentYearID') ?? AcademicYear::where('is_current', true)->first()->id;

        $query = SectionSubjectTeacher::query()->whereHas('section', function ($q) use ($academicYearID) {
            $q->where('academic_year_id', $academicYearID);
        });

        $query->with(['subject', 'staff', 'appointment'])->whereHas('appointment', function ($q) {
            $q->where('status', 'active');
        });

        if ($request->has('grade_id') && $request->grade_id !== null) {
            $query->where('grade_id', $request->grade_id);
        }

        if ($request->has('section_id') && $request->section_id !== null) {
            $query->where('section_id', $request->section_id);
        }

        if ($request->has('teacher_id') && $request->teacher_id !== null) {
            if ($request->has('teacher_id') && $request->teacher_id !== null) {
                $query->where('teacher_id', $request->teacher_id);
            }
        }

        $activeSessions = $query->paginate($request->per_page ?? 10)->withQueryString();

        $grades = Grade::with('sections')->get();
        $teachers = Staff::where('staff_type', 'teacher')->get();

        return view('study_schedules.activeSessions.acitveSession', [
            'activeSessions' => $activeSessions,
            'grades' => $grades,
            'teachers' => $teachers,
        ]);
    }

    public function superIndex(Request $request)
    {
        // dd($request->all());
        // dd(strtolower(now()->dayName));
        $academicYearID = session('newCurrentYearID') ?? AcademicYear::where('is_current', true)->first()->id;

        if (Auth::check()) {
            $teacher_id = Auth::user()->staff->id;
        } else {
            return back()->with('error', 'أنت لم تقم ب عملية تسجيل الدخول');
        }

        // dd($teacher_id);
        $sectionSubjectTeachers = SectionSubjectTeacher::whereHas('section', function ($q) use ($academicYearID) {
            $q->where('academic_year_id', $academicYearID);
        })
            ->where('teacher_id', $teacher_id)
            ->whereHas('appointment', function ($q) use ($request) {
                $q->where('day', $request->day ?? strtolower(now()->locale('en')->dayName));
            })->with(['grade', 'section', 'staff', 'appointment'])
            ->get();
        // dd($sectionSubjectTeachers);

        $sections = Section::where('academic_year_id', $academicYearID)->with('grade')->get();
        // dd($sectionSubjectTeacher);

        return view('study_schedules.superIndex', [
            'sectionSubjectTeachers' => $sectionSubjectTeachers ?? null,
            'sections' => $sections,
        ]);
    }
    /**
     * Display a listing of the resource.
     */
    public function index($sectionID, Request $request)
    {
        $section = Section::findOrFail($sectionID);
        $gredeID = $section->grade->id;
        $query = SectionSubjectTeacher::query();
        $query->with(['subject', 'staff', 'appointment']);
        $query->where('section_id', $sectionID)->where('grade_id', $gredeID);
        if ($request->has('day') && $request->day !== null) {
            $query->whereHas('appointment', function ($q) use ($request) {
                $q->where('day', $request->day);
            });
        }

        if ($request->has('status') && $request->status) {
            $query->whereHas('appointment', function ($q) use ($request) {
                $q->where('status', $request->status);
            });
        }

        if ($request->has('subject') && $request->subject) {
            $query->where('subject_id', $request->subject);
        }

        $sectionSubjectTeachers = $query->whereHas('appointment', function ($q) use ($request) {
            $q->where('day', $request->day ?? strtolower(now()->dayName));
        })->get();

        return view('study_schedules.index', [
            'sectionSubjectTeachers' => $sectionSubjectTeachers,
            'section' => $section,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create($sectionID)
    {
        $theSection = Section::findOrFail($sectionID);
        $subjects = Subject::with('teachers')->get();

        return view('study_schedules.create', [
            'subjects' => $subjects,
            'theSection' => $theSection,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SessionRequest $request, $sectionID)
    {
        // dd($request->all());
        // dd($request->validated()['day']);
        try {
            $validated = $request->validated();
            // dd($validated);
            if ($request->staff && $request->staff !== 'NEW') {
                $staff = Staff::findOrFail($request->staff);
                if (!$staff->is_active) {
                    return redirect()->back()->withInput()->with('error', 'لا يمكن اختيار هذا المدرس لأنه غير نشط.');
                }
            }

            $newAppointment = Appointment::create([
                'Day' => $validated['day'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'status' => 'scheduled',
            ]);

            $session = [
                'section_id' => $sectionID,
                'grade_id' => Section::findOrFail($sectionID)->grade->id,
                'appointment_id' => $newAppointment->id,
                'type' => $validated['type'],
            ];

            // مادة جديدة
            $subjectID = $request->subject;
            if ($subjectID === 'NEW') {
                $subject = [
                    "name" => $validated['new_subject_name'],
                    "e_name" => $validated['new_subject_e_name'] ?? null,
                    "description" => $validated['new_subject_description'] ?? null,
                ];

                $newSubject = Subject::create($subject);
                $subjectID = $newSubject->id;
            }
            $session['subject_id'] = $subjectID;

            //مدرس جديد
            $staffID = $request->staff;
            if ($staffID === 'NEW') {
                $staff = [
                    'name' => $validated['new_staff_name'],
                    'e_name' => $validated['new_staff_e_name'],
                    'phone' => $validated['new_staff_phone'],
                    'email' => $validated['new_staff_email'],
                    'date_of_birth' => $validated['new_staff_date_of_birth'],
                    'gender' => $validated['new_staff_gender'],
                    'is_active' => true,
                    'user_id' => null,
                    'subject_id' => $subjectID,
                    'staff_type' => 'teacher',
                ];

                $staffPhoto = null;
                if ($request->hasFile('new_staff_img')) {
                    $path = $request->file('new_staff_img')->store('staff_pictures', 'public');
                    $staffPhoto = $path;
                }
                $staff['picture'] = $staffPhoto;


                //  "new_staff_contract_file" => Illuminate\Http\UploadedFile{#1435 ▶}
                //   "" => "321312"


                $newStaff = Staff::create($staff);

                AnalylicalAccount::create([
                    'balance' => 0.00,
                    'owner_id' => $newStaff->id,
                    'account_code' => '2100',
                    'owner_type' => Staff::class,
                ]);

                $staffID = $newStaff->id;

                //انشاء حساب
                if ($request->has('new_staff_create_account') && $validated['new_staff_create_account'] === 'on') {
                    $AccountUrl = URL::temporarySignedRoute(
                        'account.create',
                        now()->addHour(),
                        ['staffID' => $newStaff->id]
                    );

                    Mail::raw("رابط إنشاء الحساب: \n{$AccountUrl}\n هذا الرابط صالح لساعة واحدة فقط", function ($message) use ($newStaff) {
                        $message->to($newStaff->email)->subject('إنشاء حساب في مدرسةأفق النموذجية');
                    });

                    $successMessage = 'تم إرسال رابط إنشاء الحساب إلى البريد الإلكتروني للموظف.';
                }

                $contractPath = null;
                if ($request->hasFile('new_staff_contract_file')) {
                    $contractPath = $request->file('new_staff_contract_file')->store('contracts', 'public');

                    Contract::create([
                        'staff_id' => $staffID,
                        'salary' => $validated['new_staff_salary'],
                        'contract_file' => $contractPath,
                        'is_active' => true,
                    ]);
                }
            }
            $session['teacher_id'] = $staffID;

            // dd($session);
            $newSession = SectionSubjectTeacher::create($session);

            if ($newSession->type === 'final') {
                $semesterID = session('newCurrentSemesterID') ?? Semester::where('is_current', 1)->first()->id;
                ScoreComponent::create([
                    'name' => 'امتحان نهائي',
                    'finished_session_id' => null,
                    'section_subject_teacher_id' => $newSession->id,
                    'semester_id' => $semesterID,
                    'type' => 'final_exam',
                    'max_score' => $validated['max_score'],
                ]);
            }
            return redirect()->route('studySchedules.index', $sectionID)->with('success', 'تم أضافة الحصة الدرسية بنجاح');
        } catch (\Exception $e) {
            return redirect()->route('studySchedules.index', $sectionID)->with('error', 'حدث خطأ أثناء أضافة الحصة الدرسية: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id, $sectionID)
    {
        $theSession = SectionSubjectTeacher::with(['subject', 'staff', 'appointment'])->findOrFail($id);

        // dd($request->from);

        return view('study_schedules.show', [
            'theSession' => $theSession,
            'theSection' => Section::findOrFail($sectionID),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id, $sectionID)
    {
        $theSession = SectionSubjectTeacher::findOrFail($id);
        $theSection = Section::findOrFail($sectionID);
        $subjects = Subject::with('teachers')->get();
        // dd($theSession->appointment->day);
        return view('study_schedules.edit', [
            'subjects' => $subjects,
            'theSection' => $theSection,
            'theSession' => $theSession,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SessionRequest $request, string $id, $sectionID)
    {
        // dd($request->all());
        try {
            $validated = $request->validated();

            $theSession = SectionSubjectTeacher::findOrFail($id);

            $newAppointment = Appointment::create([
                'Day' => $validated['day'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'status' => 'scheduled',
            ]);

            $session = [
                'section_id' => $sectionID,
                'grade_id' => Section::findOrFail($sectionID)->grade->id,
                'appointment_id' => $newAppointment->id,
            ];

            // مادة جديدة
            $subjectID = $validated['subject'];
            if ($subjectID === 'NEW') {
                $subject = [
                    "new_subject_name" => $validated['new_subject_name'],
                    "new_subject_e_name" => $validated['new_subject_e_name'] ?? null,
                    "new_subject_description" => $validated['new_subject_description'] ?? null,
                ];

                $newSubject = Subject::create($subject);
                $subjectID = $newSubject->id;
            }
            $session['subject_id'] = $subjectID;

            //مدرس جديد
            $staffID = $validated['staff'];
            if ($staffID === 'NEW') {
                $staff = [
                    'name' => $validated['new_staff_name'],
                    'e_name' => $validated['new_staff_e_name'],
                    'phone' => $validated['new_staff_phone'],
                    'email' => $validated['new_staff_email'],
                    'date_of_birth' => $validated['new_staff_date_of_birth'],
                    'gender' => $validated['new_staff_gender'],
                    'is_active' => true,
                    'subject_id' => $subjectID,
                    'staff_type' => 'teacher',
                ];

                $staffPhoto = null;
                if ($request->hasFile('new_staff_img')) {
                    $path = $request->file('new_staff_img')->store('staff_pictures', 'public');
                    $staffPhoto = $path;
                }
                $staff['picture'] = $staffPhoto;

                //  "new_staff_contract_file" => Illuminate\Http\UploadedFile{#1435 ▶}
                //   "" => "321312"


                $newStaff = Staff::create($staff);
                $staffID = $newStaff->id;

                //انشاء حساب
                if ($request->has('new_staff_create_account') && $validated['new_staff_create_account'] === 'on') {
                    $AccountUrl = URL::temporarySignedRoute(
                        'account.create',
                        now()->addHour(),
                        ['staffID' => $newStaff->id]
                    );

                    Mail::raw("رابط إنشاء الحساب: \n{$AccountUrl}\n هذا الرابط صالح لساعة واحدة فقط", function ($message) use ($newStaff) {
                        $message->to($newStaff->email)->subject('إنشاء حساب في مدرسةأفق النموذجية');
                    });

                    $successMessage = 'تم إرسال رابط إنشاء الحساب إلى البريد الإلكتروني للموظف.';
                }

                $contractPath = null;
                if ($request->hasFile('new_staff_contract_file')) {
                    $contractPath = $request->file('new_staff_contract_file')->store('contracts', 'public');

                    Contract::create([
                        'staff_id' => $staffID,
                        'salary' => $validated['new_staff_salary'],
                        'contract_file' => $contractPath,
                        'is_active' => true,
                    ]);
                }
            }
            $session['teacher_id'] = $staffID;

            // dd($session);
            $theSession->update($session);

            return redirect()->route('studySchedules.index', $sectionID)->with('success', 'تم تعديل الحصة الدرسية بنجاح');
        } catch (\Exception $e) {
            return redirect()->route('studySchedules.index', $sectionID)->with('error', 'حدث خطأ أثناء تعديل الحصة الدرسية: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $session = SectionSubjectTeacher::findOrFail($id);

            $sectionID = $session->section_id;
            $session->delete();
            $session->appointment->delete();

            return redirect()->route('studySchedules.index', $sectionID)->with('success', 'تم حذف هذه الجلسة بنجاح');
        } catch (\Exception $e) {
            return redirect(url()->previous())->with('error', 'حدث خطأ أثناء تحديث حالة الجلسة: ' . $e->getMessage());
        }
    }

    public function sessionStatusToggel($sessionID, Request $request)
    {
        try {
            $theSession = SectionSubjectTeacher::findOrFail($sessionID);
            $sessionAppontment = $theSession->appointment;
            $newStatus = $request->sessionStatus === 'ملغية' ? 'canceled' : ($request->sessionStatus === 'نشطة' ? 'active' : 'scheduled');
            // dd($newStatus);

            $sessionAppontment->update([
                'status' => $newStatus
            ]);

            if ($newStatus === 'active') {
                FinishedSession::create([
                    'actual_start_time' => now()->format('H:i:s'),
                    'actual_end_time' => null,
                    'teacher_id' => $theSession->teacher_id,
                    'subject_id' => $theSession->subject_id,
                    'section_id' => $theSession->section_id,
                    'grade_id' => $theSession->grade_id,
                    'session_type' => $theSession->type,
                    'appointment_id' => $theSession->appointment_id,
                    'status' => 'active',
                    'created_at' => now(),
                ]);
                return redirect()->route('controlSession', [$sessionID, $theSession->section_id])->with('success', 'تم تفعيل الجلسة بنجاح.');
            } elseif ($newStatus === 'canceled') {
                FinishedSession::create([
                    'actual_start_time' => null,
                    'actual_end_time' => null,
                    'teacher_id' => $theSession->teacher_id,
                    'subject_id' => $theSession->subject_id,
                    'section_id' => $theSession->section_id,
                    'grade_id' => $theSession->grade_id,
                    'session_type' => $theSession->type,
                    'appointment_id' => $theSession->appointment_id,
                    'status' => 'canceled',
                    'created_at' => now(),
                ]);
                if ($theSession->type === 'makeup' || $theSession->type === 'final') {
                    $theSession->delete();
                }
                return redirect(url()->previous())->with('success', 'تم إلغاء الجلسة بنجاح.');
            } else {
                return redirect(url()->previous())->with('success', 'تم جدولة الجلسة بنجاح.');
            }
        } catch (\Exception $e) {
            return redirect(url()->previous())->with('error', 'حدث خطأ أثناء تحديث حالة الجلسة: ' . $e->getMessage());
        }
    }
}
