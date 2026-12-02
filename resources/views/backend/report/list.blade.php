<!-- Master page -->
@extends('backend.layouts.master')

<!-- Page title -->
@section('pageTitle')
    Reports
@endsection
<!-- End block -->

@section('extraStyle')
    <!-- Same styles as provided, no changes needed -->
    <style>
        .chat-container {
            flex-grow: 1;
            overflow-y: auto;
        }

        .chat-input-container {
            position: sticky;
            bottom: 0;
            width: 100%;
            background: white;
            padding: 10px;
        }

        .photo-card {
            height: 100%;
            padding: 12px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            transition: box-shadow 0.2s ease;
        }

        .photo-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .photo-container {
            width: 100%;
            height: 350px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #f8f9fa;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }

        .photo-detail {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .photo-title {
            padding-top: 12px;
            text-align: center;
            font-size: 15px;
            font-weight: 600;
            color: #374151;
        }

        .location-comparison-card {
            padding: 15px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }

        .location-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            font-size: 17px;
            font-weight: 700;
            color: #252525;
        }

        .location-heading i {
            font-size: 20px;
        }

        .location-result {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            border: 2px solid;
            border-radius: 15px;
            transition: all 0.2s ease;
        }

        .location-result.within-range {
            background: #eaf5ee;
            border-color: #b9dfc5;
        }

        .location-result.mismatch {
            background: #fff0f0;
            border-color: #f1b8b8;
        }

        .location-result.unavailable {
            background: #f5f5f5;
            border-color: #ddd;
        }

        .location-icon {
            width: 75px;
            height: 75px;
            min-width: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 20px;
            font-size: 30px;
        }

        .within-range .location-icon {
            background: #d4e9da;
            color: #399c4b;
        }

        .mismatch .location-icon {
            background: #f9dada;
            color: #dc3545;
        }

        .unavailable .location-icon {
            background: #e5e5e5;
            color: #777;
        }

        .location-info {
            flex: 1;
            min-width: 0;
        }

        .location-label {
            font-size: 15px;
            color: #777;
            margin-bottom: 5px;
        }

        .location-distance {
            font-size: 32px;
            font-weight: 800;
            line-height: 1.2;
        }

        .within-range .location-distance {
            color: #399c4b;
        }

        .mismatch .location-distance {
            color: #dc3545;
        }

        .unavailable .location-distance {
            color: #777;
        }

        .location-status {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 10px 15px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 700;
            white-space: nowrap;
        }

        .within-range .location-status {
            background: #d4e9da;
            color: #399c4b;
        }

        .mismatch .location-status {
            background: #f9dada;
            color: #dc3545;
        }

        .unavailable .location-status {
            background: #e5e5e5;
            color: #777;
        }

        .location-footer {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 15px;
            font-size: 12px;
            color: #777;
        }
        /* Same Location */
        .location-result.same-location {
            background: #e4f5e9;
            border-color: #81c995;
        }

        .same-location .location-icon {
            background: #ccebd5;
            color: #219653;
        }

        .same-location .location-distance {
            color: #219653;
        }

        .same-location .location-status {
            background: #ccebd5;
            color: #219653;
        }

        .infinity {
            width: 120px;
            height: 60px;
            position: relative;

            div,
            span {
                position: absolute;
            }

            div {
                top: 0;
                left: 50%;
                width: 60px;
                height: 60px;
                animation: rotate 6.9s linear infinite;

                span {
                    left: -8px;
                    top: 50%;
                    margin: -8px 0 0 0;
                    width: 16px;
                    height: 16px;
                    display: block;
                    background: #8C6FF0;
                    box-shadow: 2px 2px 8px rgba(#8C6FF0, .09);
                    border-radius: 50%;
                    transform: rotate(90deg);
                    animation: move 6.9s linear infinite;

                    &:before,
                    &:after {
                        content: '';
                        position: absolute;
                        display: block;
                        border-radius: 50%;
                        width: 14px;
                        height: 14px;
                        background: inherit;
                        top: 50%;
                        left: 50%;
                        margin: -7px 0 0 -7px;
                        box-shadow: inherit;
                    }

                    &:before {
                        animation: drop1 .8s linear infinite;
                    }

                    &:after {
                        animation: drop2 .8s linear infinite .4s;
                    }
                }

                &:nth-child(2) {
                    animation-delay: -2.3s;

                    span {
                        animation-delay: -2.3s;
                    }
                }

                &:nth-child(3) {
                    animation-delay: -4.6s;

                    span {
                        animation-delay: -4.6s;
                    }
                }
            }
        }

        .infinityChrome {
            width: 128px;
            height: 60px;

            div {
                position: absolute;
                width: 17px;
                height: 17px;
                background: $color;
                box-shadow: 2px 2px 8px rgba($color, .09);
                border-radius: 50%;
                animation: moveSvg 6.9s linear infinite;
                -webkit-filter: url(#goo);
                filter: url(#goo);
                transform: scaleX(-1);
                offset-path: path("M64.3636364,29.4064278 C77.8909091,43.5203348 84.4363636,56 98.5454545,56 C112.654545,56 124,44.4117395 124,30.0006975 C124,15.5896556 112.654545,3.85282763 98.5454545,4.00139508 C84.4363636,4.14996252 79.2,14.6982509 66.4,29.4064278 C53.4545455,42.4803627 43.5636364,56 29.4545455,56 C15.3454545,56 4,44.4117395 4,30.0006975 C4,15.5896556 15.3454545,4.00139508 29.4545455,4.00139508 C43.5636364,4.00139508 53.1636364,17.8181672 64.3636364,29.4064278 Z");

                &:before,
                &:after {
                    content: '';
                    position: absolute;
                    display: block;
                    border-radius: 50%;
                    width: 14px;
                    height: 14px;
                    background: inherit;
                    top: 50%;
                    left: 50%;
                    margin: -7px 0 0 -7px;
                    box-shadow: inherit;
                }

                &:before {
                    animation: drop1 .8s linear infinite;
                }

                &:after {
                    animation: drop2 .8s linear infinite .4s;
                }

                &:nth-child(2) {
                    animation-delay: -2.3s;
                }

                &:nth-child(3) {
                    animation-delay: -4.6s;
                }
            }
        }

        @keyframes moveSvg {
            0% {
                offset-distance: 0%;
            }

            25% {
                background: #5628EE;
            }

            75% {
                background: #23C4F8;
            }

            100% {
                offset-distance: 100%;
            }
        }

        @keyframes rotate {
            50% {
                transform: rotate(360deg);
                margin-left: 0;
            }

            50.0001%,
            100% {
                margin-left: -60px;
            }
        }

        @keyframes move {

            0%,
            50% {
                left: -8px;
            }

            25% {
                background: #5628EE;
            }

            75% {
                background: #23C4F8;
            }

            50.0001%,
            100% {
                left: auto;
                right: -8px;
            }
        }

        @keyframes drop1 {
            100% {
                transform: translate(32px, 8px) scale(0);
            }
        }

        @keyframes drop2 {
            0% {
                transform: translate(0, 0) scale(.9);
            }

            100% {
                transform: translate(32px, -8px) scale(0);
            }
        }


        .infinity {
            display: none;
        }

        html {
            -webkit-font-smoothing: antialiased;
        }

        * {
            box-sizing: border-box;

            &:before,
            &:after {
                box-sizing: border-box;
            }
        }

        .infinity-wrapper {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .infinityChrome,
        .infinity {
            margin: auto;
        }

        .infinity-wrapper.fade-out {
            animation: fadeOut 1s ease-out forwards;
        }

        @keyframes fadeOut {
            0% {
                opacity: 1;
            }

            100% {
                opacity: 0;
                display: none;
            }
        }

        /* .table-responsive {
                                display: block;
                                width: 100%;
                                overflow-x: auto;
                                -webkit-overflow-scrolling: touch;
                            }

                            .table {
                                width: 100%;
                                table-layout: fixed;
                            }

                            .table td,
                            .table th {
                                white-space: nowrap;
                                overflow: hidden;
                                text-overflow: ellipsis;
                            }

                            .table th,
                            .table td {
                                min-width: 0;
                                max-width: none;
                            } */
        .list-group-unbordered .list-group-item {
            padding: 10px 0;
            font-size: 0.95rem;
        }

        .list-group-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .col-lg-8 {
            flex: 1;
        }

        @media (max-width: 576px) {
            .photo-container {
                height: 260px;
            }
            .location-result {
                flex-wrap: wrap;
                padding: 12px;
                gap: 10px;
            }

            .location-icon {
                width: 55px;
                height: 55px;
                min-width: 55px;
                font-size: 23px;
            }

            .location-distance {
                font-size: 26px;
            }

            .location-status {
                margin-left: auto;
                font-size: 12px;
                padding: 8px 10px;
            }
        }
    </style>
@endsection
<!-- Page body extra class -->
@section('bodyCssClass')
@endsection
<!-- End block -->
@php
    use App\Http\Helpers\AppHelper;
@endphp
<!-- BEGIN PAGE CONTENT-->
@section('pageContent')
    <!-- Section header -->
    <section class="content-header">
        <ol class="breadcrumb">
            <li><a href="{{ URL::route('dashboard.index') }}"><i class="fa fa-dashboard"></i> {{ __('Dashboard') }} </a></li>
            <li class="active"> {{ __('Reports') }} </li>
        </ol>
    </section>
    <!-- ./Section header -->
    <!-- Main content -->
    <section class="content">
        <div class="row">
            @if (session('show_popup'))
                <div class="infinity-wrapper">
                    <!-- Google Chrome -->
                    <div class="infinityChrome" style="display: none;">
                        <div></div>
                        <div></div>
                        <div></div>
                    </div>
                    <!-- Safari and others -->
                    <div class="infinity" style="display: none;">
                        <div><span></span></div>
                        <div><span></span></div>
                        <div><span></span></div>
                    </div>
                </div>
                <!-- Stuff -->
                <svg xmlns="http://www.w3.org/2000/svg" version="1.1" style="display: none;">
                    <defs>
                        <filter id="goo">
                            <feGaussianBlur in="SourceGraphic" stdDeviation="6" result="blur" />
                            <feColorMatrix in="blur" mode="matrix"
                                values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 18 -7" result="goo" />
                            <feBlend in="SourceGraphic" in2="goo" />
                        </filter>
                    </defs>
                </svg>
                <!-- dribbble -->
                <a class="dribbble" href="https://dribbble.com/shots/5557955-Infinity-Loader" target="_blank">
                    <img src="https://cdn.dribbble.com/assets/dribbble-ball-mark-2bd45f09c2fb58dbbfb44766d5d1d07c5a12972d602ef8b32204d28fa3dda554.svg"
                        alt="">
                </a>
            @endif
            <div class="col-md-12">
                <div class="wrap-outter-header-title">
                    <h1>{{ __('Reports List') }}</h1>
                    <div class="box-tools pull-right">
                        <button id="filters" class="btn btn-outline-secondary" data-bs-toggle="collapse"
                            data-bs-target="#filterContainer">
                            <i class="fa-solid fa-filter"></i> {{ __('Filter') }}
                        </button>
                        @if (auth()->user()->role_id == AppHelper::USER_SUPER_ADMIN)
                            @hasTypePermission('create report')
                                {{-- @if($showModal)
                                    <button type="button" class="btn btn-info text-white" id="openModalBtn">
                                        <i class="fa fa-plus-circle idPopup"></i> {{ __('Add New') }}
                                    </button>
                                @else
                                    <a class="btn btn-info text-white" href="{{ URL::route('report.create') }}">
                                        <i class="fa fa-plus-circle idPopup"></i> {{ __('Add New') }}
                                    </a>
                                @endif --}}
                                <a class="btn btn-info text-white" href="{{ URL::route('report.create') }}">
                                    <i class="fa fa-plus-circle idPopup"></i> {{ __('Add New') }}
                                </a>
                            @endHasTypePermission
                        @endif
                    </div>
                </div>
                <div class="wrap-outter-box">
                    <div class="box box-info">
                        <div class="box-header">
                            <div class="row">
                                <div class="col-12 mb-2">
                                    <form action="{{ route('report.index') }}" method="GET" id="filterForm">
                                        <div class="wrap_filter_form @if (!$is_filter) collapse @endif"
                                            id="filterContainer">
                                            <a id="close_filter" class="btn btn-outline-secondary btn-sm">
                                                <i class="fa-solid fa-xmark"></i>
                                            </a>
                                            <div class="row">
                                                <div class="col-xl-4">
                                                    <div class="form-group">
                                                        <label for="date1">{{ __('From Date') }}</label>
                                                        <input type="date" name="date1" id="date1"
                                                            class="form-control" value="{{ request('date1') }}">
                                                    </div>
                                                </div>
                                                <div class="col-xl-4">
                                                    <div class="form-group">
                                                        <label for="date2">{{ __('To Date') }}</label>
                                                        <input type="date" name="date2" id="date2"
                                                            class="form-control" value="{{ request('date2') }}">
                                                    </div>
                                                </div>
                                                {{-- @if (in_array(auth()->user()->role_id, [AppHelper::USER_SUPER_ADMIN, AppHelper::USER_ADMIN]))
                                                    <div class="col-xl-4">
                                                        <div class="form-group">
                                                            <label for="full_name">{{ __('Employee Name') }}</label>
                                                            {!! Form::select('full_name', $full_name, request('full_name'), [
                                                                'placeholder' => __('Select employee'),
                                                                'id' => 'full_name',
                                                                'class' => 'form-control select2',
                                                            ]) !!}
                                                        </div>
                                                    </div>
                                                @endif --}}
                                                <div class="col-xl-4">
                                                    <div class="form-group">
                                                        @if (auth()->user()->role_id != AppHelper::USER_SUP)
                                                            <label for="user_id">{{ __('Filter By Supervisor') }}</label>
                                                        @else
                                                            <label for="user_id">{{ __('Filter By SSP') }}</label>
                                                        @endif
                                                        {!! Form::select('user_id', $employees, request('user_id'), [
                                                            'placeholder' => __('Select employee'),
                                                            'id' => 'user_id',
                                                            'class' => 'form-control select2',
                                                        ]) !!}
                                                    </div>
                                                </div>
                                                @if (auth()->user()->role_id == AppHelper::USER_SUPER_ADMIN)
                                                    <div class="col-xl-3">
                                                        <div class="form-group">
                                                            <label for="area_id">{{ __('Area') }}</label>
                                                            {!! Form::select('area_id', $area_id, request('area_id'), [
                                                                'placeholder' => __('Select area'),
                                                                'id' => 'area_id',
                                                                'class' => 'form-control select2',
                                                            ]) !!}
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="row">
                                                <div class="col-12 mt-2">
                                                    <button id="apply_filter"
                                                        class="btn btn-outline-secondary btn-sm float-end" type="submit">
                                                        <i class="fa-solid fa-magnifying-glass"></i> {{ __('Apply') }}
                                                    </button>
                                                    <a href="{{ route('report.index') }}"
                                                        class="btn btn-outline-secondary btn-sm float-end me-1">
                                                        <i class="fa-solid fa-xmark"></i> {{ __('Cancel') }}
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <!-- /.box-header -->
                        <div class="box-body">
                           <div class="row">
                                <div class="col-6">
                                    {{-- @hasTypePermission('view import') --}}
                                    @if (auth()->user()->role_id == AppHelper::USER_SUPER_ADMIN)
                                        <a class="btn btn-primary btn-sm" 
                                            href="{{route('import.form')}}">
                                            <i class="fa-solid fa-download"></i> {{__('Import')}}
                                        </a>
                                    @endif
                                        
                                    {{-- @endHasTypePermission --}}
                                    
                                    <a class="btn btn-success btn-sm" 
                                    href="{{ route('report.export') . '?' . http_build_query(request()->only(['date1', 'date2', 'user_id', 'area_id'])) }}">
                                        <i class="fa fa-upload"></i> {{ __('Export') }}
                                    </a>
                                </div>
                                @if (auth()->user()->role_id != AppHelper::USER_EMPLOYEE)
                                    @hasTypePermission('create report')
                                        <div class="col-6 text-end">
                                            <button type="button" class="btn btn-info text-white" data-bs-toggle="modal" data-bs-target="#addModal">
                                                <i class="fa fa-plus-circle"></i> {{ __('Add Report') }}
                                            </button>
                                        </div>
                                    @endHasTypePermission
                                @endif
                            </div>
                            <div class="table-responsive mt-4">
                                <table id="datatable"
                                    class="table table-bordered table-striped list_view_table display responsive no-wrap datatable-server"
                                    width="100%">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Area') }}</th>
                                            <th>{{ __('Employee Name') }}</th>
                                            <th>{{ __("Depo's Name") }}</th>
                                            <th>{{ __('Customer Name') }}</th>
                                            <th>{{ __('Customer Code') }}</th>
                                            <th>{{ __('250ml') }}</th>
                                            <th>{{ __('350ml') }}</th>
                                            <th>{{ __('600ml') }}</th>
                                            <th>{{ __('1500ml') }}</th>
                                            <th>{{ __('Default') }}</th>
                                            <th style="min-width: 80px;">{{ __('Date & Time') }}</th>
                                            <th>{{ __('Status') }}</th>
                                            <th class="notexport" style="max-width: 82px">{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                        <!-- /.box-body -->
                        <div class="btn-group">
                            <form id="myAction" method="POST">
                                @csrf
                                <input name="_method" type="hidden" value="DELETE">
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Modal photo -->
    <div class="modal modal-xl fade" id="viewModal" tabindex="-1" role="dialog" aria-labelledby="viewModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel">{{ __('Report Details') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" id="btnClose"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body img-popup">
                    <div class="row">
                        <div class="col-md-12 col-sm-12 col-lg-12 col-xl-12">
                            <div class="report-details">
                                <div class="row">
                                    <div class="col-md-12 col-sm-12 col-lg-12 col-xl-6">
                                        <ul class="list-group list-group-unbordered profile-log">
                                            <li class="list-group-item"><i class="fa fa-user"></i>
                                                <strong>{{ __('Employee Name') }}:</strong> <span
                                                    id="modalEmployeeName"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-id-card"></i>
                                                <strong>{{ __('Staff ID') }}:</strong> <span id="modalIdCard"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-chart-area"></i>
                                                <strong>{{ __('Area') }}:</strong> <span id="modalArea"></span></li>
                                            <li class="list-group-item"><i class="fa fa-user"></i>
                                                <strong>{{ __('Customer Name') }}:</strong> <span
                                                    id="modalCustomerName"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-home"></i>
                                                <strong>{{ __('Outlet') }}:</strong> <span id="modalOutlet"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-calendar-days"></i>
                                                <strong>{{ __('Date') }}:</strong> <span id="modalDate"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-location-dot"></i>
                                                <strong>{{ __('Address') }}:</strong> <span id="modalCity"></span></li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6 col-sm-6 col-lg-6 col-xl-6">
                                        <ul class="list-group list-group-unbordered profile-log">
                                            <li class="list-group-item"><i class="fa-solid fa-bottle-water"></i>
                                                <strong>{{ __('250ml') }}:</strong> <span id="modal250ml"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-bottle-water"></i>
                                                <strong>{{ __('350ml') }}:</strong> <span id="modal350ml"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-bottle-water"></i>
                                                <strong>{{ __('600ml') }}:</strong> <span id="modal600ml"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-bottle-water"></i>
                                                <strong>{{ __('1500ml') }}:</strong> <span id="modal1500ml"></span></li>
                                            <li class="list-group-item"><i class="fa-solid fa-bottle-water"></i>
                                                <strong>{{ __('Other') }}:</strong> <span id="modalOther"></span></li>
                                            <li class="list-group-item"><i class="fa-brands fa-square-letterboxd"></i>
                                                <strong>{{ __('POSM1') }}:</strong> <span id="modalPosm"></span>, &nbsp;
                                                <strong>{{ __('POSM2') }}:</strong> <span id="modalPosm2"></span>, &nbsp;
                                                <strong>{{ __('POSM3') }}:</strong> <span id="modalPosm3"></span>
                                            </li>
                                            <li class="list-group-item"><i class="fa-brands fa-elementor"></i>
                                                <strong>{{ __('Quantity') }}1:</strong> <span id="modalQty"></span>, &nbsp;
                                                <strong>{{ __('Quantity') }}2:</strong> <span id="modalQty2"></span>, &nbsp;
                                                <strong>{{ __('Quantity') }}3:</strong> <span id="modalQty3"></span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 mt-3">
                            <div class="location-comparison-card">

                                <div class="location-heading">
                                    <i class="fas fa-map-marked-alt"></i>
                                    <span>{{ __('Location Comparison') }}</span>
                                </div>

                                <div id="locationComparison"
                                    class="location-result unavailable">

                                    <div class="location-icon">
                                        <i class="fas fa-arrows-alt-h"></i>
                                    </div>

                                    <div class="location-info">
                                        <div class="location-label">
                                            {{ __('Distance from Customer Location') }}
                                        </div>

                                        <div id="locationDistance" class="location-distance">
                                            N/A
                                        </div>
                                    </div>

                                    <div id="locationStatus" class="location-status">
                                        <i class="fas fa-question-circle"></i>
                                        <span>{{ __('Location Unavailable') }}</span>
                                    </div>

                                </div>

                                <div class="location-footer">
                                    <span>
                                        <i class="fas fa-map-pin"></i>
                                        {{ __('Customer Location') }}
                                    </span>

                                    <span>
                                        <i class="fas fa-location-arrow"></i>
                                        {{ __('Report Location') }}
                                    </span>
                                </div>

                            </div>
                        </div>

                        <div class="row g-3">
                            <!-- Outlet Photo -->
                            <div class="col-12 col-xl-6">
                                <div class="photo-card">
                                    <div class="photo-container">
                                        <img
                                            loading="lazy"
                                            id="modalPhotoOutlet"
                                            src=""
                                            class="photo-detail"
                                            alt="Outlet Photo"
                                        >
                                    </div>
                                    <div class="photo-title">
                                        <i class="fas fa-store me-1"></i>
                                        {{ __('Outlet Photo') }}
                                    </div>
                                </div>
                            </div>
                            <!-- Stock Photo -->
                            <div class="col-12 col-xl-6">
                                <div class="photo-card">
                                    <div class="photo-container">
                                        <img
                                            loading="lazy"
                                            id="modalPhotoStock"
                                            src=""
                                            class="photo-detail"
                                            alt="Stock Photo"
                                        >
                                    </div>
                                    <div class="photo-title">
                                        <i class="fas fa-boxes me-1"></i>
                                        {{ __('Photo Stock') }}
                                    </div>
                                </div>
                            </div>
                            <!-- POSM Photo -->
                            <div class="col-12 col-xl-6">
                                <div class="photo-card">
                                    <div class="photo-container">
                                        <img
                                            loading="lazy"
                                            id="modalPhoto"
                                            src=""
                                            class="photo-detail"
                                            alt="POSM Photo"
                                        >
                                    </div>
                                    <div class="photo-title">
                                        <i class="fas fa-camera me-1"></i>
                                        {{ __('POSM Photo') }}
                                    </div>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btnClose"
                        data-bs-dismiss="modal">{{ __('Close') }}</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal form select id pru-->
    <!-- Add Modal -->
    <div class="modal fade"
     id="addModal"
     tabindex="-1"
     aria-labelledby="addModalLabel"
     aria-hidden="true"
     data-bs-backdrop="static"
     data-bs-keyboard="false">

    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="addModalLabel">
                    <i class="fa fa-regular fa-folder-open"></i>
                    {{ __('Add Report') }}
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>
            </div>

            <form action="{{ route('consumer.store') }}" method="POST">
                @csrf

                <div class="modal-body">
                    <div class="row">

                        {{-- Customer Name --}}
                        {{-- <div class="col-12">
                            <div class="form-group">
                                <label for="customer_name">
                                    {{ __('Customer Name') }}
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="customer_name"
                                    id="customer_name"
                                    class="form-control @error('customer_name') is-invalid @enderror"
                                    value="{{ old('customer_name') }}"
                                    placeholder="{{ __('Enter customer name') }}"
                                    autocomplete="name"
                                >

                                @error('customer_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div> --}}

                        {{-- Employee Name --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="employee_id">
                                    {{ __('Employee Name') }}
                                    <span class="text-danger">*</span>
                                </label>

                                {!! Form::select('employee_id', $userEmployees, old('employee_id'), [
                                    'placeholder' => __('Select employee'),
                                    'id' => 'employee_id',
                                    'class' => 'form-control select2' . ($errors->has('employee_id') ? ' is-invalid' : ''),
                                    'required' => true,
                                ]) !!}

                                @error('employee_id')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Date --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="date">
                                    {{ __('Date') }}
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="date"
                                    name="date"
                                    id="date"
                                    class="form-control @error('date') is-invalid @enderror"
                                    value=""
                                    required
                                >

                                @error('date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Product Cases --}}
                        @foreach ([
                            '250_ml'  => '250ml',
                            '350_ml'  => '350ml',
                            '600_ml'  => '600ml',
                            '1500_ml' => '1500ml',
                        ] as $field => $label)
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="{{ $field }}">
                                        {{ __($label) }}
                                        <small class="text-muted">({{ __('Cases') }})</small>
                                    </label>

                                    <input
                                        type="number"
                                        name="{{ $field }}"
                                        id="{{ $field }}"
                                        class="form-control @error($field) is-invalid @enderror"
                                        value="{{ old($field) }}"
                                        min="0"
                                        step="1"
                                    >

                                    @error($field)
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @endforeach

                        {{-- Other --}}
                        <div class="col-12">
                            <div class="form-group">
                                <label for="other">{{ __('Other') }}</label>

                                <textarea
                                    name="other"
                                    id="other"
                                    class="form-control @error('other') is-invalid @enderror"
                                    rows="3"
                                    placeholder="{{ __('Enter additional information...') }}"
                                >{{ old('other') }}</textarea>

                                @error('other')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="modal-footer">
                    <button type="submit" class="btn btn-info text-white">
                        <i class="fa fa-save mr-1"></i>
                        {{ __('Save') }}
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
{{-- new modal edit report --}}
<div class="modal fade" id="editReportModal" 
    tabindex="-1"
    aria-labelledby="editModalLabel"
    aria-hidden="true"
    data-bs-backdrop="static"
    data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">
                    {{ __('Update Report') }}
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                </button>
            </div>

            <form id="editReportForm">

                @csrf
                @method('PUT')

                <input type="hidden" id="edit_report_id" name="id">

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">
                            {{ __('250ml') }}
                            <span>{{ __('(Cases)') }}</span>
                        </label>

                        <input type="number"
                               class="form-control"
                               id="edit_250_ml"
                               name="250_ml"
                               min="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            {{ __('350ml') }}
                            <span>{{ __('(Cases)') }}</span>
                        </label>

                        <input type="number"
                               class="form-control"
                               id="edit_350_ml"
                               name="350_ml"
                               min="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            {{ __('600ml') }}
                            <span>{{ __('(Cases)') }}</span>
                        </label>

                        <input type="number"
                               class="form-control"
                               id="edit_600_ml"
                               name="600_ml"
                               min="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            {{ __('1500ml') }}
                            <span>{{ __('(Cases)') }}</span>
                        </label>

                        <input type="number"
                               class="form-control"
                               id="edit_1500_ml"
                               name="1500_ml"
                               min="0">
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        {{ __('Cancel') }}
                    </button>

                    <button type="submit"
                            class="btn btn-primary">
                        <i class="fa fa-save"></i>
                        {{ __('Update') }}
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>
{{-- <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true" data-bs-backdrop="static"
     data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content shadow rounded-4">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="confirmModalLabel">
                    <i class="fas fa-id-card me-2"></i> {{ __('Driver info') }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="redirectForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Do you have a Driver ?') }}</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="hasDriver" id="radioYes" value="yes">
                                <label class="form-check-label" for="radioYes">{{ __('Yes') }}</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="hasDriver" id="radioNo" value="no">
                                <label class="form-check-label" for="radioNo">{{ __('No') }}</label>
                            </div>
                        </div>
                         <div id="radioError" class="text-danger mt-1" style="display: none;">
                            {{ __('Please select Yes or No.') }}
                        </div>
                    </div>
                    <div class="mb-3" id="driverIdGroup" style="display: none;">
                        <label for="driverName" class="form-label fw-semibold">
                            {{ __('Driver Name') }} <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="driverName" name="driver_name" autocomplete="off">
                        
                        <label for="driverId" class="form-label fw-semibold">
                            {{ __('Driver ID') }} <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" id="driverId" name="driverId" autocomplete="off">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-arrow-right"></i> {{ __('Continue') }}</button>
                    
                </div>
            </form>
        </div>
    </div>
</div> --}}

    <!-- /.content -->
@endsection
<!-- END PAGE CONTENT-->

<!-- BEGIN PAGE JS-->
@section('extraScript')
    <script type="text/javascript">
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            $('#addModal .select2').select2({
                dropdownParent: $('#addModal'),
            });

            @if (session('show_popup'))
                var isChrome = /Chrome/.test(navigator.userAgent) && /Google Inc/.test(navigator.vendor);
                if (isChrome) {
                    $('.infinityChrome').show();
                    $('.infinity').hide();
                } else {
                    $('.infinityChrome').hide();
                    $('.infinity').show();
                }
                setTimeout(function() {
                    $('.infinity-wrapper').addClass('fade-out');
                    setTimeout(function() {
                        $('.infinityChrome').hide();
                        $('.infinity').hide();
                        $('.infinity-wrapper').removeClass('fade-out').hide();
                    }, 1000);
                }, 3000);
            @endif

            var table = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                // pageLength: 10,
                ajax: {
                    url: "{{ route('report.index') }}",
                    type: "GET",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: function(d) {
                        d.search_value = d.search.value;
                        d.date1 = "{{ request('date1') }}";
                        d.date2 = "{{ request('date2') }}";
                        d.area_id = "{{ request('area_id') }}";
                        d.areaText = $('#area_id option:selected').text();
                        d.user_id = "{{ request('user_id') }}";
                    },
                    error: function(xhr, error, thrown) {
                        console.log('AJAX Error:', xhr.responseText);
                    }
                },
                pageLength: 10,     // 10 per page
                lengthMenu: [10, 25, 50, 100],
                
                columns: [
                    { data: 'area', name: 'area' },
                    { data: 'employee_name', name: 'employee_name' },
                    { data: 'outlet_id', name: 'outlet_id' },
                    { data: 'customer', name: 'customer' },
                    { data: 'customer_code', name: 'customer_code' },
                    { data: '250ml', name: '250ml' },
                    { data: '350ml', name: '350ml' },
                    { data: '600ml', name: '600ml' },
                    { data: '1500ml', name: '1500ml' },
                    { data: 'default', name: 'default' },
                    { data: 'date_time', name: 'date_time' },
                    { data: 'status', name: 'status' },
                    { 
                        data: 'action', 
                        name: 'action',
                        orderable: false,
                        searchable: false 
                    }
                ]
            });

            // Trigger table redraw when search input changes
            $('#datatable_filter input').on('keyup', function() {
                table.search(this.value).draw();
            });

            // Handle filter form submission
            $('#filterForm').on('submit', function(e) {
                e.preventDefault();
                window.location = "{{ route('report.index') }}?" + $(this).serialize();
            });

            // Close filter panel
            $('#close_filter').click(function() {
                $("#filters").trigger('click');
            });

            // location comparison report and customer
            function updateLocationComparison(comparison) {

                const container = $('#locationComparison');
                const distanceElement = $('#locationDistance');
                const statusElement = $('#locationStatus');

                container.removeClass(
                    'within-range mismatch unavailable same-location'
                );

                if (
                    !comparison ||
                    comparison.distance_meters === null ||
                    comparison.distance_meters === undefined
                ) {
                    container.addClass('unavailable');

                    distanceElement.text('N/A');

                    statusElement.html(`
                        <i class="fas fa-question-circle"></i>
                        <span>Location Unavailable</span>
                    `);

                    return;
                }

                const distance = Number(comparison.distance_meters);

                if (!Number.isFinite(distance)) {
                    container.addClass('unavailable');
                    distanceElement.text('N/A');

                    statusElement.html(`
                        <i class="fas fa-question-circle"></i>
                        <span>Location Unavailable</span>
                    `);

                    return;
                }

                distanceElement.text(`${Math.round(distance)} m`);

                // Same location (within 1 meter)
                if (comparison.status === 'same_location') {

                    container.addClass('same-location');

                    statusElement.html(`
                        <i class="fas fa-map-pin"></i>
                        <span>Same Location</span>
                    `);

                } else if (comparison.status === 'within_range') {

                    container.addClass('within-range');

                    statusElement.html(`
                        <i class="fas fa-check-circle"></i>
                        <span>{{__('Within 50m Range')}}</span>
                    `);

                } else if (comparison.status === 'mismatch') {

                    container.addClass('mismatch');

                    statusElement.html(`
                        <i class="fas fa-exclamation-circle"></i>
                        <span>{{__('Location Mismatch')}}</span>
                    `);

                } else {

                    container.addClass('unavailable');
                    distanceElement.text('N/A');

                    statusElement.html(`
                        <i class="fas fa-question-circle"></i>
                        <span>{{__('Location Unavailable')}}</span>
                    `);
                }
            }


            // Handle view details
            $(document).on('click', '.img-detail', function() {

                var reportId = $(this).data('id');

                $.ajax({
                    url: '/report/' + reportId,
                    method: 'GET',

                    success: function(response) {

                        var report = response.report;

                        // =====================================
                        // 1. REPORT PHOTOS
                        // =====================================

                        $('#modalPhoto').attr('src', report.photo);
                        $('#modalPhotoStock').attr('src', report.photo_stock);
                        $('#modalPhotoOutlet').attr('src', report.outlet_photo);

                        // =====================================
                        // 2. EMPLOYEE INFORMATION
                        // =====================================

                        $('#modalEmployeeName').text(report.employee_name);
                        $('#modalIdCard').text(report.staff_id_card);
                        $('#modalDriverName').text(report.driver_name);
                        $('#modalDriverId').text(report.driver_id);

                        // =====================================
                        // 3. CUSTOMER INFORMATION
                        // =====================================

                        $('#modalArea').text(report.area);
                        $('#modalCustomerName').text(report.customer);
                        $('#modalOutlet').text(report.outlet);
                        $('#modalDate').text(report.date);
                        $('#modalCity').text(report.city);

                        // =====================================
                        // 4. REPORT DETAILS
                        // =====================================

                        $('#modalOther').text(report.other);

                        $('#modal250ml').text(report['250_ml']);
                        $('#modal350ml').text(report['350_ml']);
                        $('#modal600ml').text(report['600_ml']);
                        $('#modal1500ml').text(report['1500_ml']);

                        // =====================================
                        // 5. POSM INFORMATION
                        // =====================================

                        $('#modalPosm').text(report.posm);
                        $('#modalQty').text(report.qty);

                        $('#modalPosm2').text(report.posm2);
                        $('#modalQty2').text(report.qty2);

                        $('#modalPosm3').text(report.posm3);
                        $('#modalQty3').text(report.qty3);

                        // =====================================
                        // 6. LOCATION COMPARISON
                        // =====================================

                        updateLocationComparison(response.location_comparison);

                        // =====================================
                        // 7. SHOW MODAL
                        // =====================================

                        $('#viewModal').modal('show');
                    },

                    error: function(xhr) {

                        console.log('Error:', xhr);

                        alert('Failed to load report details.');
                    }
                });
            });


            // Handle modal close
            $(document).on('click', '.btnClose', function() {
                $('#viewModal').modal('hide');
                $('.img-popup').val('');
            });

            $(document).on('click', '.edit-report', function () {

                let id = $(this).data('id');

                $.ajax({
                    url: '/edit-reports/' + id + '/edit',
                    type: 'GET',

                    beforeSend: function () {
                        // Optionally, you can show a loading spinner or disable the button here
                    },

                    success: function (response) {

                        if (response.status) {

                            $('#edit_report_id').val(response.data.id);

                            $('#edit_250_ml').val(response.data['250_ml'] ?? 0);
                            $('#edit_350_ml').val(response.data['350_ml'] ?? 0);
                            $('#edit_600_ml').val(response.data['600_ml'] ?? 0);
                            $('#edit_1500_ml').val(response.data['1500_ml'] ?? 0);

                            $('#editReportModal').modal('show');
                        }
                    },

                    error: function (xhr) {
                        toastr.error('Unable to load report.');
                    }
                });
            });

            $('#editReportForm').on('submit', function (e) {

                e.preventDefault();

                let id = $('#edit_report_id').val();

                $.ajax({
                    url: '/update-reports/' + id,
                    type: 'PUT',
                    data: $(this).serialize(),

                    beforeSend: function () {
                        $('#editReportForm button[type="submit"]')
                            .prop('disabled', true)
                            .html('<i class="fa fa-spinner fa-spin"></i> Updating...');
                    },

                    success: function (response) {

                        if (response.status) {

                            $('#editReportModal').modal('hide');

                            toastr.success(response.message || 'Report updated successfully.');

                            // Reload DataTable
                            $('#datatable').DataTable().ajax.reload(null, false);
                        }
                    },

                    error: function (xhr) {

                        if (xhr.status === 422) {
                            $.each(xhr.responseJSON.errors, function (field, messages) {
                                toastr.error(messages[0]);
                            });
                        } else {
                            toastr.error('Something went wrong.');
                        }
                    },

                    complete: function () {
                        $('#editReportForm button[type="submit"]')
                            .prop('disabled', false)
                            .html('<i class="fa fa-save"></i> Update');
                    }
                });
            });

            /*$('#openModalBtn').on('click', function () {
                $('#confirmModal').modal('show');
            });
            */


            // Show/hide Customer ID input and clear radio error on selection
            // Show/hide Driver ID input and clear radio error on selection
            // $('input[name="hasDriver"]').on('change', function () {
            //     $('#radioError').hide();

            //     if ($(this).val() === 'yes') {
            //         $('#driverIdGroup').show();
            //         $('#driverId').prop('required', true);
            //     } else {
            //         $('#driverIdGroup').hide();
            //         $('#driverId').prop('required', false).val('');
            //         $('#driverId').removeClass('is-invalid');
            //     }
            // });

            // Handle form submission
            // $('#redirectForm').on('submit', function (e) {
            //     e.preventDefault();

            //     const hasDriver = $('input[name="hasDriver"]:checked').val();
            //     const driverId = $('#driverId').val().trim();
            //     const driverName = $('#driverName').val().trim(); // Get Driver Name

            //     let isValid = true;

            //     // Validate radio selection
            //     if (!hasDriver) {
            //         $('#radioError').show();
            //         isValid = false;
            //     } else {
            //         $('#radioError').hide();
            //     }

            //     // Validate Driver ID AND Driver Name if "Yes" is selected
            //     if (hasDriver === 'yes') {
            //         if (driverId === '') {
            //             $('#driverId').addClass('is-invalid');
            //             isValid = false;
            //         }
            //         if (driverName === '') {
            //             $('#driverName').addClass('is-invalid'); // Add is-invalid if empty
            //             isValid = false;
            //         }
            //     }
            //     if (!isValid) {
            //         return;
            //     }

            //     // Build URL with query parameters
            //     let url = "{{ route('report.create') }}" + "?has_driver=" + hasDriver;

            //    if (hasDriver === 'yes') {
            //         url += "&driver_id=" + encodeURIComponent(driverId);
            //         url += "&driver_name=" + encodeURIComponent(driverName); // Append Driver Name
            //     }

            //     window.location.href = url;
            // });

            // // Reset form when modal is closed
            // $('#confirmModal').on('hidden.bs.modal', function () {
            //     // Clear radio selection
            //     $('input[name="hasDriver"]').prop('checked', false);
            //     // Hide radio error
            //     $('#radioError').hide();
            //     // Hide driver ID input and clear its value
            //     $('#driverIdGroup').hide();
            //     $('#driverId').prop('required', false).val('');
            //     $('#driverId').removeClass('is-invalid');
            // });

            // Handle delete
            $('#datatable').on('click', '.delete', function(e) {
                e.preventDefault();
                let action = $(this).attr('href');
                $('#myAction').attr('action', action);
                swal({
                    title: 'Are you sure?',
                    text: 'You will not be able to recover this record!',
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dd4848',
                    cancelButtonColor: '#8f8f8f',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'No, keep it'
                }).then((result) => {
                    if (result.value) {
                        $('#myAction').submit();
                    }
                });
            });
        });
    </script>
@endsection
<!-- END PAGE JS-->
