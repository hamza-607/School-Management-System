@php
  $configData = Helper::appClasses();
@endphp


<style>
  .session-dot {
    font-size: 20px;
    margin-right: 8px;
    line-height: 1;
    color: #006559;
    transition: opacity 0.2s;
  }

  li>a {
    border-bottom: none;
  }
</style>

<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme rounded-4 shadow-lg">
  <!-- ! Hide app brand if navbar-full -->
  @if(!isset($navbarFull))
    <div class="app-brand demo" style="margin: 5px;">
      <a href="{{ route('dashboard') }}" class="app-brand-link">
        <img src="{{ Storage::url('schoolLogo/logo.png') }}" alt="logo" width="65">
        <span class="app-brand-text demo menu-text fw-bold">مدرسة أُفق</span>
      </a>

      <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
        <i class="ti menu-toggle-icon d-none d-xl-block ti-sm align-middle"></i>
        <i class="ti ti-x d-block d-xl-none ti-sm align-middle"></i>
      </a>
    </div>
  @endif

  <div class="menu-inner-shadow"></div>

  <ul class="menu-inner py-1 h">
    {{-- الرئيسية --}}
    <li class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
      <a href="{{ route('dashboard') }}"
        class="menu-link {{ request()->routeIs('dashboard') ? 'menu-active-text-white' : '' }}">
        <i class="ti ti-home"></i>
        <div class="m-1">الرئيسية</div>
      </a>
    </li>

    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">المواعيد والجلسات</span>
    </li>

    @php
      $currentYear = App\Models\AcademicYear::where('is_current', true)->first();
      $academicYearID = session('newCurrentYearID') ? ($currentYear ? $currentYear->id : null) : null;


      $isActiveSession = App\Models\SectionSubjectTeacher::whereHas('section', function ($q) use ($academicYearID) {
        $q->where('academic_year_id', $academicYearID);
      })
        ->whereHas('appointment', function ($q) {
          $q->where('status', 'active');
        })->get()->isEmpty();

      // dd(!$isActiveSession);

    @endphp
    @if (!$isActiveSession && $yearCanDo)
      <li
        class="menu-item {{ request()->routeIs('activeSessions') || request()->routeIs('controlSession') ? 'active' : '' }}">
        <a href="{{ route('activeSessions') }}"
          class="menu-link d-flex flex-row-reverse justify-content-between {{ request()->routeIs('activeSessions') || request()->routeIs('controlSession') ? 'menu-active-text-white' : '' }}">
          <span id="dot" class="session-dot text-success">●</span>
          <div>
            <i class="fas fa-chalkboard-teacher me-2"></i>
            <span>الجلسات الفعالة</span>
          </div>
        </a>
      </li>
    @endif

    <li class="menu-item {{ request()->routeIs('studySchedules.*') ? 'active' : '' }}">
      <a href="{{ route('studySchedules.superIndex') }}" style="height: 40px;"
        class="menu-link {{ request()->routeIs('studySchedules.*') ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-list-ul me-2"></i>
        <div class="m-1">البرامج الدراسية</div>
      </a>
    </li>

    <li
      class="menu-item {{ request()->routeIs('finishedSessions.index') || request()->routeIs('finishedSessions.show') ? 'active' : '' }}">
      <a href="{{  route('finishedSessions.index') }}" style="height: 40px;"
        class="menu-link {{ request()->routeIs('finishedSessions.index') || request()->routeIs('finishedSessions.show') ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-check-circle me-2"></i>
        <div class="m-1">سجل الجلسات</div>
      </a>
    </li>

    <script>
      const dot = document.getElementById('dot');

      setInterval(() => {
        dot.style.opacity = dot.style.opacity === '0' ? '1' : '0';
      }, 700);
    </script>


    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">الإدارة</span>
    </li>

    <li class="menu-item {{ request()->routeIs('academicYears.index') ? 'active' : '' }}">
      <a href="{{ route('academicYears.index') }}" style="height: 40px;"
        class="menu-link {{ request()->routeIs('academicYears.index') ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-calendar-alt me-2"></i>
        <div class="m-1">السنوات الدراسية</div>
      </a>
    </li>

    <li class="menu-item {{ request()->routeIs('sectionScores.*') ? 'active' : '' }}">
      <a href="{{ route('sectionScores.index') }}" style="height: 40px;"
        class="menu-link {{ request()->routeIs('sectionScores.*') ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-clipboard-list me-2"></i>
        <div class="m-1">رصد العلامات</div>
      </a>
    </li>

    <li class="menu-item {{ request()->routeIs('passFailLists.*') ? 'active' : '' }}">
      <a href="{{ route('passFailLists.index') }}" style="height: 40px;"
        class="menu-link {{ request()->routeIs('passFailLists.*') ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-chart-line me-2"></i>
        <div class="m-1">قوائم الترفع والرسوب</div>
      </a>
    </li>

    {{-- ادارة الصفوف والشعب --}}
    <li
      class="menu-item {{ request()->routeIs('grades.*') || request()->routeIs('sections.*') ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-door-open"></i>
        <div class="m-1">الصفوف والشعب</div>
      </a>

      <ul class="menu-sub">
        <li class="menu-item {{ request()->routeIs('grades.*') ? 'active' : '' }}">
          <a href="{{ route('grades.index') }}" class="menu-link">قائمة الصفوف</a>
        </li>
        <li class="menu-item {{ request()->routeIs('sections.*') ? 'active' : '' }}">
          <a href="{{ route('sections.index') }}" class="menu-link">قائمة الشعب</a>
        </li>
      </ul>
    </li>

    {{-- ادارة الطلاب --}}
    <li
      class="menu-item {{ request()->routeIs('students.*') || request()->routeIs('student.*') || request()->routeIs('penalties.*') || request()->routeIs('scores.*') ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-user-graduate"></i>
        <div class="m-1">الطلاب</div>
      </a>

      <ul class="menu-sub">
        <li
          class="menu-item {{ request()->routeIs('students.*') || request()->routeIs('student.*') || request()->routeIs('penalties.*') || request()->routeIs('scores.*') ? 'active' : '' }}">
          <a href="{{ route('students.index') }}" class="menu-link">قائمة الطلاب</a>
        </li>
      </ul>
    </li>

    {{-- ادارة اولياء الامور --}}
    <li
      class="menu-item {{ request()->routeIs('guardians.*') || request()->routeIs('guardian.addFile') ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-house-user"></i>
        <div class="m-1">أولياء الأمور</div>
      </a>

      <ul class="menu-sub">
        <li
          class="menu-item {{ request()->routeIs('guardians.*') || request()->routeIs('guardian.addFile') ? 'active' : '' }}">
          <a href="{{ route('guardians.index') }}" class="menu-link">قائمة أولياء الأمور</a>
        </li>
      </ul>
    </li>

    {{-- ادارة الموظفين --}}
    <li
      class="menu-item {{ request()->routeIs('staff_members.*') || request()->routeIs('employee_salary_adjustments.*') ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-user-tie"></i>
        {{-- <i class="fas fa-users-cog"></i> --}}

        <div class="m-1">الموظفين</div>
      </a>

      @php
        $from = request()->query('from');
      @endphp

      <ul class="menu-sub">
        <li
          class="menu-item {{ (request()->routeIs('staff_members.*') || request()->routeIs('employee_salary_adjustments.*')) && $from === 'teacher' ? 'active' : '' }}">
          <a href="{{ route('staff_members.index', ['from' => 'teacher']) }}" class="menu-link">قائمة المعلمين</a>
        </li>
        <li
          class="menu-item {{ (request()->routeIs('staff_members.*') || request()->routeIs('employee_salary_adjustments.*')) && $from === 'admin' ? 'active' : '' }}">
          <a href="{{ route('staff_members.index', ['from' => 'admin']) }}" class="menu-link">قائمة الإداريين</a>
        </li>
        <li
          class="menu-item {{ (request()->routeIs('staff_members.*') || request()->routeIs('employee_salary_adjustments.*')) && $from === 'other' ? 'active' : '' }}">
          <a href="{{ route('staff_members.index', ['from' => 'other']) }}" class="menu-link">قائمة الكادر العام</a>
        </li>
      </ul>
    </li>

    {{-- ادارة المواد --}}
    <li
      class="menu-item {{ request()->routeIs('subjects.*') || request()->routeIs('subject.addFile') ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-book"></i>
        <div class="m-1">المواد</div>
      </a>

      <ul class="menu-sub">
        <li
          class="menu-item {{ request()->routeIs('subjects.*') || request()->routeIs('subject.addFile') ? 'active' : '' }}">
          <a href="{{ route('subjects.index') }}" class="menu-link">قائمة المواد</a>
        </li>
      </ul>
    </li>

    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">الإدارة المالية</span>
    </li>

    <li class="menu-item {{ 
      request()->routeIs('suppliers.*')
  || request()->routeIs('banks.*')
  || request()->routeIs('boxes.*')
  || request()->routeIs('AccountsIndex')
  || request()->routeIs('analyticalAccountsIndex') ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-sitemap"></i>
        <div class="m-1">الدليل والحسابات</div>
      </a>

      <ul class="menu-sub">
        <li class="menu-item {{ request()->routeIs('AccountsIndex') ? 'active' : '' }}">
          <a href="{{ route('AccountsIndex') }}" class="menu-link">شجرة الحسابات</a>
        </li>
        <li class="menu-item {{ request()->routeIs('analyticalAccountsIndex') ? 'active' : '' }}">
          <a href="{{ route('analyticalAccountsIndex', ['from' => 'students']) }}" class="menu-link">الحسابات
            التحليلية</a>
        </li>
        <li class="menu-item {{ request()->routeIs('banks.*') || request()->routeIs('boxes.*') ? 'active' : '' }}">
          <a href="{{ route('banks.index') }}" class="menu-link">الصناديق والبنوك</a>
        </li>
        <li class="menu-item {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
          <a href="{{ route('suppliers.index') }}" class="menu-link">الموردين</a>
        </li>
      </ul>
    </li>

    <li class="menu-item {{  request()->routeIs('entries.*') ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-exchange-alt"></i>
        <div class="m-1">العمليات والقيود</div>
      </a>

      <ul class="menu-sub">
        <li class="menu-item {{ request()->routeIs('entries.*') ? 'active' : '' }}">
          <a href="{{ route('entries.index') }}" class="menu-link">القيود اليومية</a>
        </li>
        <li class="menu-item {{ false ? 'active' : '' }}">
          <a href="#" class="menu-link">سندات القبض والصرف</a>
        </li>
      </ul>
    </li>

    <li class="menu-item {{ false ? 'active' : '' }}">
      <a href="#" style="height: 40px;" class="menu-link {{ false ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-coins"></i>
        <div class="m-1">مالية الطلاب والموظفين</div>
      </a>
    </li>

    <li class="menu-item {{ false ? 'active' : '' }}">
      <a href="#" style="height: 40px;" class="menu-link {{ false ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-file-invoice"></i>
        <div class="m-1">التقارير والسنوات المالية</div>
      </a>
    </li>

    {{--
    <li class="menu-item {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
      <a href="{{ route('suppliers.index') }}" style="height: 40px;"
        class="menu-link {{ request()->routeIs('suppliers.*') ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-sitemap"></i>
        <div class="m-1">الموردين</div>
      </a>
    </li>

    <li class="menu-item {{ false ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-sitemap"></i>
        <div class="m-1">الحسابات</div>
      </a>

      <ul class="menu-sub">
        <li class="menu-item {{ false ? 'active' : '' }}">
          <a href="#" class="menu-link">شجرة الحسابات</a>
        </li>
        <li class="menu-item {{ false ? 'active' : '' }}">
          <a href="#" class="menu-link">الحسابات التحليلية</a>
        </li>
      </ul>
    </li>

    <li class="menu-item {{ false ? 'active' : '' }}">
      <a href="#" style="height: 40px;" class="menu-link {{ false ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-exchange-alt"></i>
        <div class="m-1">القيود اليومية</div>
      </a>
    </li>

    <li class="menu-item {{ false ? 'active' : '' }}">
      <a href="#" style="height: 40px;" class="menu-link {{ false ? 'menu-active-text-white' : '' }}">
        <i class="fas fa-sitemap"></i>
        <div class="m-1">الصندوق والبنوك</div>
      </a>
    </li>


    <li class="menu-item {{ false ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-hand-holding-usd"></i>
        <div class="m-1">التقارير</div>
      </a>

      <ul class="menu-sub">
        <li class="menu-item {{ false ? 'active' : '' }}">
          <a href="#" class="menu-link">ميزانية المراجعة</a>
        </li>
        <li class="menu-item {{ false ? 'active' : '' }}">
          <a href="#" class="menu-link">المصروفات والإيرادات</a>
        </li>
      </ul>
    </li>

    <li class="menu-item {{ false ? 'active open' : '' }} ">
      <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="fas fa-money-check-alt"></i>
        <div class="m-1">الرواتب</div>
      </a>

      <ul class="menu-sub">
        <li class="menu-item {{ false ? 'active' : '' }}">
          <a href="#" class="menu-link">استحقاق الرواتب الشهرية</a>
        </li>
        <li class="menu-item {{ false ? 'active' : '' }}">
          <a href="#" class="menu-link">صرف الرواتب</a>
        </li>
      </ul>
    </li> --}}

    <li class="menu-item {{ false ? 'active' : '' }}">
      <a href="{{ route('gg') }}" class="menu-link">test</a>
    </li>
  </ul>
</aside>