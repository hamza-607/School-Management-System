@php
  $containerNav = $containerNav ?? 'container-fluid';
  $navbarDetached = ($navbarDetached ?? '');
@endphp


<style>
  /* شكل "طايفة" بالصفحة: مسافة متساوية من كل الجهات + راديوس + ظل خفيف */
  .floating-navbar {
    margin: 16px !important;
    /* width: calc(100% - 32px) !important; */
    border-radius: 6px !important;
    box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
  }

  .icon-actions-group {
    gap: 4px;
    min-width: 0;
    max-width: 100%;
  }


  .navbar-nav-right>.navbar-nav:last-child {
    min-width: 0;
    flex-shrink: 1;
  }


  .icon-action {
    display: flex;
    align-items: center;
    height: 34px;
    padding: 0 8px;
    border-radius: 30px;
    overflow: hidden;
    cursor: pointer;
    color: inherit;
    text-decoration: none;
    white-space: nowrap;
    transition: background-color .2s ease, padding-inline-end .3s ease;
  }

  .icon-action2 {
    background-color: rgba(0, 0, 0, .06);
    padding-inline-end: 12px;
    padding: 0 8px;
    display: flex;
    align-items: center;
    height: 34px;
    border-radius: 30px;
    overflow: hidden;
    cursor: pointer;
    color: inherit;
    text-decoration: none;
    white-space: nowrap;
  }

  .icon-action:hover {
    background-color: rgba(0, 0, 0, .06);
    padding-inline-end: 12px;
  }

  .icon-action-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 20px;
  }

  .icon-action-label {
    max-width: 0;
    opacity: 0;
    margin-inline-start: 0;
    overflow: hidden;
    font-size: .8125rem;
    transition: max-width .5s ease, opacity .25s ease, margin-inline-start .3s ease;
  }

  .icon-action-label2 {
    max-width: 160px;
    opacity: 1;
    overflow: hidden;
    font-size: .8125rem;
    transition: max-width .5s ease, opacity .25s ease, margin-inline-start .3s ease;
  }

  .icon-action:hover .icon-action-label {
    max-width: 160px;
    opacity: 1;
    margin-inline-start: 6px;
  }

  .alert-success {
    background-color: #e6f1ef !important;
    border-color: #cfe3df !important;
    color: #006559 !important;
  }

  .alert-danger {
    background-color: #f6ecec !important;
    border-color: #e6d4d4 !important;
    color: #7a3540 !important;
  }

  .alert-warning {
    background-color: #f3ead6 !important;
    border-color: #e6dab8 !important;
    color: #8a6530 !important;
  }


  @media (max-width: 575.98px) {
    .floating-navbar {
      margin: 8px !important;
      overflow: hidden;
    }

    #navbar-collapse {
      flex-wrap: nowrap;
      min-width: 0;
    }

    #academicYearLabel {
      max-width: 80px;
      overflow: hidden;
      text-overflow: ellipsis;
    }
  }

  .alert .btn-close {
    filter: none;
  }

  #navInformationID {
    display: flex;
  }

  .avatar {
    width: 40px;
    height: 40px;
    display: inline-block;
  }

  .avatar img,
  .avatar .avatar-initial {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
  }

  .avatar .avatar-initial {
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #006559;
    color: #fff;
    font-weight: 600;
    font-size: 1rem;
    user-select: none;
  }

  @media (width < 1200px) {
    #navInformationID {
      display: none;
    }
  }
</style>

@if(isset($navbarDetached) && $navbarDetached == 'navbar-detached')
  <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme floating-navbar"
    id="layout-navbar">
    <div class="{{$containerNav}}">
@endif

    <!--  Brand demo (display only for navbar-full and hide on below xl) -->
    @if(isset($navbarFull))
      <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4">
        <a href="{{url('/')}}" class="app-brand-link gap-2">
          <span class="app-brand-logo demo">
            @include('_partials.macros', ["height" => 20])
          </span>
          <span class="app-brand-text demo menu-text fw-bold">{{config('variables.templateName')}}</span>
        </a>
      </div>
    @endif

    @if(!isset($navbarHideToggle))
      <div
        class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ? ' d-xl-none ' : '' }}">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
          <i class="ti ti-menu-2 ti-sm"></i>
        </a>
      </div>
    @endif

    <!-- الحاوي الرئيسي: توزيع متساوي بين 3 مجموعات -->
    <div class="navbar-nav-right d-flex align-items-center justify-content-between w-100" id="navbar-collapse">

      <ul class="navbar-nav flex-row align-items-center m-0">
        <li id="navInformationID">
          <div class="avatar avatar-online">
            @if (Auth::user()->staff->picture)
              <img src="{{ Storage::url(Auth::user()->staff->picture ?? null) }}" alt="gf" class="h-auto rounded-circle">
            @else
        <div class="avatar-initial rounded-circle">{{ mb_substr(Auth::user()->staff->name, 0, 1) }}</div>
            @endif
          </div>
          <div class="ms-2 d-sm-flex flex-column">
            @if (Auth::check())
              <span class="fw-semibold" style="line-height:1;">{{ Auth::user()->name }}</span>
              <small class="text-muted">{{ Auth::user()->staff->staff_type === 'teacher' ? 'أستاذ' : (Auth::user()->staff->staff_type === 'admin' ? 'إداري' : 'مدير') }}</small>
            @else
              <span class="fw-semibold" style="line-height:1;">-</span>
              <small class="text-muted">-</small>
            @endif
          </div>
        </li>
      </ul>

      <ul class="navbar-nav flex-row align-items-center m-0">
        <li class="nav-item">
          <div class="icon-actions-group d-flex align-items-center">

            <a href="{{ route('ServicesGuide') }}" class="icon-action">
              <span class="icon-action-icon">
                <i class='ti ti-compass ti-md'></i>
              </span>
              <span class="icon-action-label">دليل الخدمات</span>
            </a>

            <!-- تغيير كلمة السر -->
            <a href="{{ route('editPasswordPage') }}" class="icon-action">
              <span class="icon-action-icon">
                <i class='ti ti-key ti-md'></i>
              </span>
              <span class="icon-action-label">تغيير كلمة السر</span>
            </a>

            <!-- تسجيل الخروج / الدخول -->
            @if (Auth::check())
              <a href="{{ route('logout') }}" class="icon-action"
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <span class="icon-action-icon">
                  <i class='ti ti-logout ti-md'></i>
                </span>
                <span class="icon-action-label">تسجيل خروج</span>
              </a>
              <form method="POST" id="logout-form" action="{{ route('logout') }}">
                @csrf
              </form>
            @else
              <a href="{{ Route::has('login') ? route('login') : url('auth/login-basic') }}" class="icon-action">
                <span class="icon-action-icon">
                  <i class='ti ti-login ti-md'></i>
                </span>
                <span class="icon-action-label">تسجيل دخول</span>
              </a>
            @endif

            @php
              // $realeYear = \App\Models\AcademicYear::where('start_date', '<=', now())->where('end_date', '>=', now())->first();
              $yearID = session('newCurrentYearID') ?? null;
              if ($yearID) {
                $academicYear = \App\Models\AcademicYear::findOrFail($yearID);
              } else {
                $academicYear = \App\Models\AcademicYear::where('is_current', true)->first();
              }
              $allYears = \App\Models\AcademicYear::orderByDesc('name')->get();
            @endphp

            <div class="dropdown">
              <a href="" class="icon-action2 dropdown-toggle hide-arrow" id="academicYearDropdown"
                data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ti ti-calendar-event ti-sm me-1 text-primary"></i>
                <span class="icon-action-label2" id="academicYearLabel">{{ $academicYear->name ?? 'اختر السنة' }}</span>
                <i class="ti ti-chevron-down ti-xs ms-1"></i>
              </a>

              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="academicYearDropdown"
                style="max-height: 280px; overflow-y: auto;">
                @foreach ($allYears as $year)
                  <li>
                    <a href="{{ route('setYearCurrent', $year->id) }}"
                      class="dropdown-item academic-year-item d-flex justify-content-between align-items-center {{ $academicYear && $academicYear->id === $year->id ? 'active' : '' }}"
                      data-year-id="{{ $year->id }}">
                      <span>{{ $year->name }}</span>
                      {{-- @if ($year->id === $realeYear->id)
                      <span class="badge ms-3" style="background-color: #f5f8f7; color: #00352e;">الحالية</span>
                      @endif --}}
                    </a>
                  </li>
                @endforeach
              </ul>
            </div>
          </div>
        </li>
      </ul>

    </div>
</nav>
<div class="{{ $containerNav }} mt-3">
  @if(session('success'))
    @foreach(\Illuminate\Support\Arr::wrap(session('success')) as $message)
      <div class="alert alert-success alert-dismissible" role="alert">
        {{ $message }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endforeach
  @endif

  @if(session('error'))
    @foreach(\Illuminate\Support\Arr::wrap(session('error')) as $message)
      <div class="alert alert-danger alert-dismissible" role="alert">
        {{ $message }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endforeach
  @endif

  @if(session('alert'))
    @foreach(\Illuminate\Support\Arr::wrap(session('alert')) as $message)
      @if ($message !== null)
        <div class="alert alert-warning alert-dismissible" role="alert">
          {{ $message }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif
    @endforeach
  @endif
</div>
<!-- / Navbar -->