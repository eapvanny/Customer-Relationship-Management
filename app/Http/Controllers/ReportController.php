<?php

namespace App\Http\Controllers;

use App\Events\ReportRequest;
use App\Http\Helpers\AppHelper;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Exports\ReportsExport;
use App\Imports\ReportsImport;
use App\Models\Customer;
use App\Models\Depo;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel as ExcelExcel;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use function Laravel\Prompts\error;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('type.permission:view report', ['only' => ['index']]);
        $this->middleware('type.permission:create report', ['only' => ['create', 'store']]);
        $this->middleware('type.permission:update report', ['only' => ['update', 'edit']]);
        $this->middleware('type.permission:delete report', ['only' => ['destroy']]);
    }
    public $indexof = 1;

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Report::with(['user', 'customer', 'customer.depo']);

        // $hasNoReports = !Report::where('user_id', $user->id)
        //     ->whereDate('created_at', Carbon::today())
        //     ->exists();

        // $hasUnassignedReportToday = Report::where('user_id', $user->id)
        //     ->whereNull('driver_id')
        //     ->whereNull('driver_status')
        //     ->whereDate('created_at', Carbon::today())
        //     ->exists();

        // $showModal = $hasNoReports || $hasUnassignedReportToday;

        if ($user) {
            $userRole = $user->role_id;
            $userId = $user->id;
            $userType = $user->type;

            $userIds = [$userId]; // Always include own reports

            $staffIdCards = User::whereIn('id', $userIds)
                    ->pluck('staff_id_card')
                    ->filter()
                    ->toArray();

            $allowedTypes = [AppHelper::SALE, AppHelper::SE];

            if ($userType == AppHelper::ALL || in_array($userRole, [
                AppHelper::USER_SUPER_ADMIN,
                AppHelper::USER_ADMIN,
                AppHelper::USER_DIRECTOR
            ])) {
                // No additional filtering needed
            } elseif ($userRole == AppHelper::USER_MANAGER) {

                $managerIds = User::query()
                            ->where('role_id', AppHelper::USER_MANAGER)
                            ->where(function ($q) use ($user) {
                                $q->where('id', $user->id)
                                ->orWhere('manager_id', $user->manager_id);
                            })
                            ->pluck('id')
                            ->toArray();

                $managedUserIds = User::query()
                    ->whereIn('type', $allowedTypes)
                    ->where(function ($q) use ($managerIds) {

                        $q->whereIn('manager_id', $managerIds)
                            ->orWhereIn('rsm_id', $managerIds)
                            ->orWhereIn('asm_id', $managerIds)
                            ->orWhereIn('sup_id', $managerIds);
                    })
                    ->pluck('id')
                    ->toArray();
                $userIds = array_unique(
                    array_merge(
                        $userIds,
                        $managedUserIds
                    )
                );
            } elseif ($userRole == AppHelper::USER_RSM) {
                $managedUserIds = User::where(function ($q) use ($userId) {
                    $q->where('rsm_id', $userId)
                        ->orWhere('sup_id', $userId)
                        ->orWhere('asm_id', $userId);
                })->whereIn('type', $allowedTypes)
                    ->pluck('id')
                    ->toArray();
                $userIds = array_merge($userIds, $managedUserIds);
            } elseif ($userRole == AppHelper::USER_SUP) {
                $managedUserIds = User::where(function ($q) use ($userId) {
                    $q->where('sup_id', $userId)
                        ->orWhere('asm_id', $userId);
                })->whereIn('type', $allowedTypes)
                    ->pluck('id')
                    ->toArray();
                $userIds = array_merge($userIds, $managedUserIds);
            } elseif ($userRole == AppHelper::USER_ASM) {
                // FIX: Handle JSON array format for asm_id
                $managedUserIds = User::where(function ($q) use ($userId) {
                    $q->whereJsonContains('asm_id', (string)$userId) // Handle JSON array format
                        ->orWhere('asm_id', $userId); // Also check for integer format for backward compatibility
                })->whereIn('type', $allowedTypes)
                    ->pluck('id')
                    ->toArray();
                $userIds = array_merge($userIds, $managedUserIds);
            }

            if (!($userType == AppHelper::ALL || in_array($userRole, [
                AppHelper::USER_SUPER_ADMIN,
                AppHelper::USER_ADMIN,
                AppHelper::USER_DIRECTOR
            ]))) {
                // $query->whereIn('reports.user_id', array_unique($userIds));
                // $query->whereHas('user', function ($q) use ($allowedTypes) {
                //     $q->whereIn('type', $allowedTypes);
                // });
                $query->where(function ($q) use ($userIds, $staffIdCards, $allowedTypes) {

                    // Case 1: Normal reports (has user_id)
                    $q->where(function ($q1) use ($userIds, $allowedTypes) {
                        $q1->whereIn('reports.user_id', $userIds)
                            ->whereHas('user', function ($q2) use ($allowedTypes) {
                                $q2->whereIn('type', $allowedTypes);
                            });
                    });

                    // Case 2: Imported reports (NO user_id, match by ssp_id)
                    if (!empty($staffIdCards)) {
                        $q->orWhereIn('reports.ssp_id', $staffIdCards);
                    }

                    // Case 3: Imported reports (match by sup_id)
                    if (!empty($staffIdCards)) {
                        $q->orWhereIn('reports.sup_id', $staffIdCards);
                    }
                });
            }
        } else {
            $query->where('reports.id', 0);
        }

        // Load employee list for filtering - FIX THE SAME ISSUE HERE
        $employeeQuery = User::query();
        if ($user && !($userType == AppHelper::ALL || in_array($userRole, [
            AppHelper::USER_SUPER_ADMIN,
            AppHelper::USER_ADMIN,
            AppHelper::USER_DIRECTOR
        ]))) {
            if ($userRole == AppHelper::USER_MANAGER) {
                // ============================================================
                // Get managers in the same manager group
                // ============================================================
                $managerIds = User::query()
                            ->where('role_id', AppHelper::USER_MANAGER)
                            ->where(function ($q) use ($user) {
                                $q->where('id', $user->id)
                                ->orWhere('manager_id', $user->manager_id);
                            })
                            ->pluck('id')
                            ->toArray();
                // ============================================================
                // Get employees belonging to any manager in the group
                // ============================================================
                $employeeQuery
                    ->whereIn('type', $allowedTypes)
                    ->where(function ($q) use ($managerIds) {

                        $q->whereIn('manager_id', $managerIds)
                            ->orWhereIn('rsm_id', $managerIds)
                            ->orWhereIn('sup_id', $managerIds)
                            ->orWhereIn('asm_id', $managerIds);
                    });
            } elseif ($userRole == AppHelper::USER_RSM) {
                $employeeQuery->where(function ($q) use ($userId) {
                    $q->where('rsm_id', $userId)
                        ->orWhere('sup_id', $userId)
                        ->orWhere('asm_id', $userId);
                })->whereIn('type', $allowedTypes);
            } elseif ($userRole == AppHelper::USER_SUP) {
                $employeeQuery->where(function ($q) use ($userId) {
                    $q->where('sup_id', $userId)
                        ->orWhere('asm_id', $userId);
                })->whereIn('type', $allowedTypes);
            } elseif ($userRole == AppHelper::USER_ASM) {
                // FIX: Handle JSON array format for asm_id in employee query too
                $employeeQuery->where(function ($q) use ($userId) {
                    $q->whereJsonContains('asm_id', (string)$userId) // Handle JSON array format
                        ->orWhere('asm_id', $userId); // Also check for integer format
                })->whereIn('type', $allowedTypes);
            } else {
                $employeeQuery->where('id', $userId);
            }
        }
        // Get employees for dropdown
        $loginRole = auth()->user()->role_id;

        $employeeQuery
            ->where('status', 1)
            ->when(in_array($loginRole, [
                AppHelper::USER_SUPER_ADMIN,
                AppHelper::USER_ADMINISTRATOR,
                AppHelper::USER_ADMIN,
                AppHelper::USER_DIRECTOR,
                AppHelper::USER_MANAGER,
                AppHelper::USER_RSM,
                AppHelper::USER_ASM,
            ]), function ($q) {
                // High-level users → see Supervisors
                $q->where('role_id', AppHelper::USER_SUP);
            })
            ->when($loginRole == AppHelper::USER_SUP, function ($q) {
                // Supervisor → see Employees
                $q->where('role_id', AppHelper::USER_EMPLOYEE);
            });

        $employees = $employeeQuery
            ->get(['id', 'username', 'family_name', 'name'])
            ->mapWithKeys(function ($user) {
                return [$user->id => $user->username . ' (' . $user->full_name . ')'];
            })
            ->toArray();
        $userEmployees = User::query()
            ->where('status', 1)
            ->where('role_id', AppHelper::USER_EMPLOYEE)
            ->get(['id', 'username', 'family_name', 'name'])
            ->mapWithKeys(fn ($user) => [
                $user->id => "{$user->username} ({$user->full_name})",
            ])
            ->toArray();

        $area_id = AppHelper::AREAS;

        $is_filter = false;

        // Custom filters
        if ($request->filled(['date1', 'date2'])) {
            $is_filter = true;
            $startDate = Carbon::parse($request->date1)->startOfDay();
            $endDate = Carbon::parse($request->date2)->endOfDay();
            $query->whereBetween('reports.date', [$startDate, $endDate]);
        }

        if ($request->filled('area_id')) {
            $is_filter = true;
            $areaValue = AppHelper::getAreaValue($request->area_id);
            $query->where('reports.area_id', $request->area_id)
                    ->orWhere('reports.area', 'like', '%' . $areaValue . '%');
        }

        // Filter by selected employee
        // if ($request->filled('user_id')) {
        //     $is_filter = true;
        //     $query->where('reports.user_id', $request->user_id);
        // }
        
        // filter by supervisor (sup_id in users table)
        if ($request->filled('user_id')) {
            $is_filter = true;

            $selectedUserId = $request->user_id;

            // Get selected user's staff_id_card
            $staffIdCard = User::where('id', $selectedUserId)->value('staff_id_card');

            $query->where(function ($q) use ($selectedUserId, $staffIdCard) {

                //  Case 1: Normal reports (linked by user_id)
                $q->where('reports.user_id', $selectedUserId);

                //  Case 2: Imported reports (ssp_id = staff_id_card)
                if ($staffIdCard) {
                    $q->orWhere('reports.ssp_id', $staffIdCard);
                }

                //  Case 3: Imported reports (sup_id = staff_id_card)
                if ($staffIdCard) {
                    $q->orWhere('reports.sup_id', $staffIdCard);
                }

                //  Case 4: Reports under this supervisor (team members)
                $q->orWhereHas('user', function ($q2) use ($selectedUserId) {
                    $q2->where('sup_id', $selectedUserId);
                });
            });
        }
        // Handle DataTables AJAX
        if ($request->ajax()) {
            try {
                $reports = $query->orderBy('id', 'desc');

                return DataTables::of($reports)
                    ->filter(function ($query) use ($request) {

                        if ($search = $request->input('search.value')) {

                            $areaIds = AppHelper::getAreaIdsBySearch($search);

                            $query->where(function ($q) use ($search, $areaIds) {
                                $q->orWhereHas('user', function ($userQuery) use ($search) {
                                    $userQuery->where(function ($q) use ($search) {
                                        $q->where('family_name', 'LIKE', "%{$search}%")
                                        ->orWhere('name', 'LIKE', "%{$search}%")
                                        ->orWhere('family_name_latin', 'LIKE', "%{$search}%")
                                        ->orWhere('name_latin', 'LIKE', "%{$search}%")
                                        // Search Khmer full name
                                            ->orWhereRaw(
                                                "CONCAT(family_name, ' ', name) LIKE ?",
                                                ["%{$search}%"]
                                            )

                                            // Search Latin full name
                                            ->orWhereRaw(
                                                "CONCAT(family_name_latin, ' ', name_latin) LIKE ?",
                                                ["%{$search}%"]
                                            );
                                    });
                                });
                                if (!empty($areaIds)) {
                                    $q->orWhereIn('area_id', $areaIds);
                                }
                            });
                        }
                    })
                    ->addColumn('area', function ($data) {
                        if (!empty($data->area_id)) {
                            return AppHelper::getAreaNameById($data->area_id);
                        }

                        return $data->user?->area ?? 'N/A';
                    })
                    ->addColumn('employee_name', function ($data) {
                        $user = $data->user;

                        // If relation exists
                        if (!empty($user)) {
                            return auth()->user()->user_lang == 'en'
                                ? $user->getFullNameLatinAttribute()
                                : $user->getFullNameAttribute();
                        }

                        // Fallback to ssp_name column
                        if (!empty($data->ssp_name)) {
                            return $data->ssp_name;
                        }

                        return 'N/A';
                    })
                    ->addColumn('outlet_id', function ($data) {
                        // If depo relation exists
                        if (!empty($data->depo) && !empty($data->depo)) {
                            return $data->depo->name ?? 'N/A';
                        }

                        // Fallback to outlet_name column
                        if (!empty($data->outlet_name)) {
                            return $data->outlet_name;
                        }

                        return 'N/A';
                    })
                    ->addColumn('customer', function ($data) {
                        // If relation exists
                        if (!empty($data->customer)) {
                            return $data->customer->name ?? 'N/A';
                        }

                        // Fallback to customer_name column
                        if (!empty($data->customer_name)) {
                            return $data->customer_name;
                        }

                        return 'N/A';
                    })
                    ->addColumn('customer_code', function ($data) {
                        return $data->customer ? $data->customer->code ?? 'N/A' : 'N/A';
                    })
                    ->addColumn('250ml', fn($data) => $data->{'250_ml'} ?? 'N/A')
                    ->addColumn('350ml', fn($data) => $data->{'350_ml'} ?? 'N/A')
                    ->addColumn('600ml', fn($data) => $data->{'600_ml'} ?? 'N/A')
                    ->addColumn('1500ml', fn($data) => $data->{'1500_ml'} ?? 'N/A')
                    ->addColumn('default', function ($data) {
                        $val_250ml = intval($data->{'250_ml'} ?? 0);
                        $val_350ml = intval($data->{'350_ml'} ?? 0);
                        $val_600ml = intval($data->{'600_ml'} ?? 0);
                        $val_1500ml = intval($data->{'1500_ml'} ?? 0);
                        return $val_250ml + $val_350ml + $val_600ml + $val_1500ml;
                    })
                    ->addColumn('date_time', function ($data) {
                        return Carbon::parse($data->date)->format('d-M-Y h:i A');
                    })
                    ->addColumn('status', function ($data) {
                        $color = '';
                        if ($data->status === 'import') {
                            $color = '#206797'; // Orange for imported
                        } 
                        return '<span style="color: ' . $color . ';">' . ($data->status ?? '-') . '</span>';

                    })
                    ->addColumn('action', function ($data) {

                        $show = '<span class="change-action-item">
                                    <a href="javascript:void(0);"
                                    class="btn btn-primary btn-sm img-detail"
                                    data-id="' . $data->id . '"
                                    title="Show">
                                        <i class="fa fa-fw fa-eye"></i>
                                    </a>
                                </span>';

                        $edit = 
                                auth()->user()->role_id == AppHelper::USER_SUPER_ADMIN ||
                                (
                                    auth()->user()->role_id == AppHelper::USER_ADMIN ||
                                    auth()->user()->position == 'Sale.Admin.Sup'
                                )
                            
                            ? '<span class="change-action-item">
                                    <a title="Edit"
                                    href="javascript:void(0);"
                                    class="btn btn-primary btn-sm edit-report"
                                    data-id="' . $data->id . '">
                                        <i class="fa fa-edit"></i>
                                    </a>
                            </span>'
                            : '';

                        $delete =
                                auth()->user()->role_id == AppHelper::USER_SUPER_ADMIN ||
                                (
                                    auth()->user()->role_id == AppHelper::USER_ADMIN &&
                                    auth()->user()->position == 'Sale.Admin.Sup'
                                )
                            
                            ? '<span class="change-action-item">
                                    <a title="Delete"
                                    href="' . route('report.destroy', $data->id) . '"
                                    class="btn btn-danger btn-sm delete">
                                        <i class="fa fa-trash"></i>
                                    </a>
                            </span>'
                            : '';

                        return $show . ' ' . $edit . ' ' . $delete;
                    })
                    ->rawColumns(['action','status']) // Allow HTML in action and status columns
                    ->make(true);
            } catch (\Exception $e) {
                Log::error('DataTables error in ReportController@index: ' . $e->getMessage(), [
                    'stack' => $e->getTraceAsString()
                ]);
                return response()->json(['error' => 'Server error. Check logs.'], 500);
            }
        }

        return view('backend.report.list', compact('is_filter', 'area_id', 'employees','userEmployees'));
    }



    public function create()
    {
        $customer = null;
        $customers = [];
        $report = null;
        $customerType = [];
        $depos = [];
        $user = auth()->user();
        $userAreaCode = $user->area ?? null;
        $userRoleId = $user->role_id ?? null;

        // Define which roles can see ALL areas (no filtering)
        $fullAccessRoles = [
            AppHelper::USER_SUPER_ADMIN,      // 1
            AppHelper::USER_ADMINISTRATOR,    // 2
            AppHelper::USER_ADMIN,            // 3
            AppHelper::USER_DIRECTOR,         // 4
            AppHelper::USER_MANAGER,          // 5
            // Add more if needed in the future
        ];

        $areas = AppHelper::getAreas();

        if ($userAreaCode && !in_array($userRoleId, $fullAccessRoles)) {
            $areas = collect($areas)
                ->filter(function ($subItems, $areaName) use ($userAreaCode) {

                    // === RSM LEVEL (ex: "R1", "R2") ===
                    if (preg_match('/^R\d$/', $userAreaCode)) {
                        // Keep all sub-areas under same region (e.g. R1-01, R1-02)
                        return str_contains($areaName, $userAreaCode . '-');
                    }

                    // === ASM LEVEL (ex: "R1-01") ===
                    if (preg_match('/^R\d-\d{2}$/', $userAreaCode)) {
                        // Keep only that specific ASM area
                        return str_contains($areaName, $userAreaCode);
                    }

                    // === SALE LEVEL (ex: "S-04") ===
                    if (preg_match('/^S-\d+$/', $userAreaCode)) {
                        // Keep only areas containing this sales code
                        foreach ($subItems as $code) {
                            if ($code === $userAreaCode) {
                                return true;
                            }
                        }
                        return false;
                    }

                    return false;
                })
                ->map(function ($subItems, $areaName) use ($userAreaCode) {
                    // If Sales (S-xx), keep only their own code in sublist
                    if (preg_match('/^S-\d+$/', $userAreaCode)) {
                        return collect($subItems)
                            ->filter(fn($code) => $code === $userAreaCode)
                            ->toArray();
                    }
                    return $subItems;
                })
                ->toArray();
        }
        // Otherwise: $areas remains full list (for Super Admin, Admin, Director, Manager, etc.)

        // Handle old input or pre-selected area for customer dropdown
        $areaId = old('area', $customer->area_id ?? '');
        if ($areaId) {
            $customers = Customer::where('area_id', $areaId)->get(['id', 'name', 'depo_id']);
        }

        return view('backend.report.add', compact(
            'customer',
            'customers',
            'report',
            'customerType',
            'areas',
            'depos'
        ));
    }

    public function show($id)
    {
        $report = Report::with(['user', 'customer', 'depo'])->find($id);

        if (!$report) {
            return response()->json(['error' => 'Report not found'], 404);
        }

        $user = $report->user;

        //  Employee Name (with fallback ssp_name)
        $employee_name = $user
            ? (auth()->user()->user_lang == 'en'
                ? ($user->getFullNameLatinAttribute() ?? $report->ssp_name ?? 'N/A')
                : ($user->getFullNameAttribute() ?? $report->ssp_name ?? 'N/A'))
            : ($report->ssp_name ?? 'N/A');

        //  POSM with fallback
        $posm = isset(AppHelper::MATERIAL[$report->posm])
            ? __(AppHelper::MATERIAL[$report->posm])
            : ($report->posm_name1 ?? 'N/A');

        $posm2 = isset(AppHelper::MATERIAL[$report->posm2])
            ? __(AppHelper::MATERIAL[$report->posm2])
            : ($report->posm_name2 ?? 'N/A');

        $posm3 = isset(AppHelper::MATERIAL[$report->posm3])
            ? __(AppHelper::MATERIAL[$report->posm3])
            : ($report->posm_name3 ?? 'N/A');

        $customer = $report->customer;

        // Customer GPS coordinates
        $customerLat = $customer->latitude ?? null;
        $customerLng = $customer->longitude ?? null;

        // Report GPS coordinates
        $reportLat = $report->latitude ?? null;
        $reportLng = $report->longitude ?? null;

        $distance = null;
        $isWithin50m = null;
        $locationStatus = 'unavailable';

        // Check that both locations have valid coordinates
        if (
            is_numeric($customerLat) &&
            is_numeric($customerLng) &&
            is_numeric($reportLat) &&
            is_numeric($reportLng) &&
            abs((float) $customerLat) <= 90 &&
            abs((float) $reportLat) <= 90 &&
            abs((float) $customerLng) <= 180 &&
            abs((float) $reportLng) <= 180
        ) {
            // Convert degrees to radians
            $lat1 = deg2rad((float) $customerLat);
            $lng1 = deg2rad((float) $customerLng);

            $lat2 = deg2rad((float) $reportLat);
            $lng2 = deg2rad((float) $reportLng);

            // Haversine Formula
            $earthRadius = 6371000; // Earth radius in meters

            $latDifference = $lat2 - $lat1;
            $lngDifference = $lng2 - $lng1;

            $a = sin($latDifference / 2) ** 2
                + cos($lat1) * cos($lat2)
                * sin($lngDifference / 2) ** 2;

            $a = min(1, max(0, $a));

            // Calculate distance
            $distance = 2 * $earthRadius * asin(sqrt($a));

            // Location status
            if ($distance <= 1) {
                $locationStatus = 'same_location';
                $isWithin50m = true;
            } elseif ($distance < 50) {
                $locationStatus = 'within_range';
                $isWithin50m = true;
            } else {
                $locationStatus = 'mismatch';
                $isWithin50m = false;
            }
        }

        return response()->json([
            'report' => [
                'photo' => $report->photo
                    ? asset('storage/' . $report->photo)
                    : asset('images/avatar.png'),

                'outlet_photo' => $report->outlet_photo
                    ? asset('storage/' . $report->outlet_photo)
                    : asset('images/avatar.png'),

                'photo_stock' => $report->photo_stock
                    ? asset('storage/' . $report->photo_stock)
                    : asset('images/avatar.png'),

                'employee_name' => $employee_name,

                'staff_id_card' => $user->staff_id_card ?? $report->ssp_id ?? 'N/A',
                'driver_name' => $report->driver_name ?? 'N/A',
                'driver_id' => $report->driver_id ?? 'N/A',

                //  Area fallback
                'area' => $report->area_id
                    ? (AppHelper::getAreaNameById($report->area_id) ?? 'N/A')
                    : ($report->status === 'import'
                        ? ($report->area ?? 'N/A')
                        : ($report->user->area ?? 'N/A')
                    ),

                //  Outlet fallback
                'outlet' => optional($report->depo)->name
                    ?? $report->outlet_name
                    ?? 'N/A',

                //  Customer fallback
                'customer' => optional($report->customer)->name
                    ?? $report->customer_name
                    ?? 'N/A',

                'customer_type' => $report->customer_type,

                // 'date' => Carbon::parse($report->date)->format('d-m-Y h:i A'),
                'date' => Carbon::parse($report->date)->format('d-M-Y h:i A'),

                'other' => $report->other ?? 'N/A',

                '250_ml' => $report->{'250_ml'},
                '350_ml' => $report->{'350_ml'},
                '600_ml' => $report->{'600_ml'},
                '1500_ml' => $report->{'1500_ml'},

                //  Phone safe
                'phone' => optional($report->customer)->phone ?? 'N/A',

                'city' => trim(($report->address ?? '') . ' ' . ($report->city ?? '')) ?: 'N/A',
                'posm' => $posm,
                'qty' => $report->qty,

                'posm2' => $posm2,
                'qty2' => $report->qty2,

                'posm3' => $posm3,
                'qty3' => $report->qty3,
            ],
            'location_comparison' => [
                'customer_latitude'  => $customerLat,
                'customer_longitude' => $customerLng,

                'report_latitude'    => $reportLat,
                'report_longitude'   => $reportLng,

                'distance_meters' => $distance !== null
                    ? round($distance, 1)
                    : null,

                'distance_display' => $distance !== null
                    ? round($distance) . ' m'
                    : 'N/A',

                'is_within_50m' => $isWithin50m,

                'status' => $locationStatus,

                'threshold_meters' => 50,
            ],
        ]);
    }

    public function getOutlets(Request $request)
    {
        $areaId = $request->query('area_id');
        $authUser = auth()->user();

        if (!$areaId) {
            return response()->json([], 400);
        }
        $areaIds = AppHelper::getAreaGroupIds($areaId);

        $query = Depo::where('area_id', $areaId);

        // $queryCustomer = Customer::whereIn('area_id', $areaIds);
        $queryCustomer = Customer::where('user_id', $authUser->id); // Only customers assigned to this user
        if (in_array($authUser->type, [AppHelper::SALE, AppHelper::SE])) {
            // Filter outlets accessible by SALE or SE users
            $query->where('user_type', $authUser->type);
            // ->where(function ($q) use ($authUser) {
            //     $q->where('user_id', $authUser->id); // Include depos without specific user
            // });
        }

        $outlets = $query->pluck('name', 'id')->toArray();
        $customers = $queryCustomer->pluck('name', 'id');

        return response()->json([
            'outlets' => $outlets,
            'customers' => $customers
        ]);
    }


    // AJAX endpoint to fetch customers by area_id and outlet_id
    public function getCustomers(Request $request)
    {
        $areaId = $request->query('area_id');
        $outletId = $request->query('outlet_id');
        $authUser = auth()->user();

        if (!$areaId || !$outletId) {
            return response()->json(['success' => false, 'error' => 'Area ID and Outlet ID are required'], 400);
        }

        $query = Customer::where('area_id', $areaId)
            ->where('depo_id', $outletId)
            ->where('user_id', $authUser->id); // Only customers assigned to this user

        if (in_array($authUser->type, [AppHelper::SALE, AppHelper::SE])) {
            // Further filter if needed (e.g., customers assigned to this user)
            $query->where('user_type', $authUser->type); // adjust field if different
        }

        $customers = $query->select('id', 'name')->get();

        return response()->json(['success' => true, 'customers' => $customers]);
    }


    // AJAX endpoint to fetch customer types by customer_id
    public function getCustomerType(Request $request)
    {
        $customerId = $request->query('customer_id');
        $authUser = auth()->user();

        if (!$customerId) {
            return response()->json(['customer_types' => []], 400);
        }

        $customer = Customer::find($customerId, ['customer_type', 'user_type']);

        if (!$customer || !$customer->customer_type) {
            return response()->json(['customer_types' => []]);
        }

        // Check user access if SALE or SE
        if (in_array($authUser->type, [AppHelper::SALE, AppHelper::SE]) && $customer->user_type != $authUser->type) {
            return response()->json(['customer_types' => []]);
        }

        $customerTypes = collect(AppHelper::CUSTOMER_TYPE)
            ->map(function ($name, $id) {
                return ['id' => $id, 'name' => $name];
            })
            ->filter(function ($type) use ($customer) {
                return $type['id'] == $customer->customer_type;
            })
            ->values();

        return response()->json(['customer_types' => $customerTypes]);
    }


    public function store(Request $request)
    {
        /* ------------------------------------
        | 1. Cache area IDs (once)
        |------------------------------------*/
        $areaIds = Cache::rememberForever('area_ids', function () {
            return collect(AppHelper::getAreas())
                ->flatMap(fn($group) => array_keys($group))
                ->toArray();
        });

        /* ------------------------------------
        | 2. Validation (optimized)
        |------------------------------------*/
        $rules = [
            'area' => ['required', Rule::in($areaIds)],
            'outlet_id' => 'required',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',

            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'photo_base64' => 'nullable|string',

            'outlet_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'outlet_photo_base64' => 'nullable|string',

            'customer_id' => 'required|exists:customers,id',
            'customer_type' => 'required',
        ];

        if (!$request->hasFile('outlet_photo') && !$request->filled('outlet_photo_base64')) {
            $rules['outlet_photo'] = 'required';
        }

        $request->validate($rules);

        /* ------------------------------------
        | 3. Prepare data (single insert)
        |------------------------------------*/
        $prefix = AppHelper::getAreaNameById($request->area);

        $data = [
            'user_id'        => auth()->id(),
            'area_id'        => $request->area,
            'outlet_id'      => $request->outlet_id,
            'customer_id'    => $request->customer_id,
            'customer_type'  => $request->customer_type,
            'date'           => now('Asia/Phnom_Penh'),

            '250_ml'  => $request['250_ml'],
            '350_ml'  => $request['350_ml'],
            '600_ml'  => $request['600_ml'],
            '1500_ml' => $request['1500_ml'],
            'other'   => $request->other,

            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
            'city'      => $request->city,
            'country'   => $request->country,

            'qty'   => $request->qty,
            'posm'  => $request->posm,
            'qty2'  => $request->qty2,
            'posm2' => $request->posm2,
            'qty3'  => $request->qty3,
            'posm3' => $request->posm3,
        ];

        /* ------------------------------------
        | 4. Handle images BEFORE insert (reduce update queries)
        |------------------------------------*/
        try {
            // PHOTO
            if ($request->hasFile('photo')) {
                $fileName = 'uploads/photo_' . time() . '_' . Str::random(8) . '.jpg';
                $image = AppHelper::resizeToSpecificSize($request->file('photo'), 1024, 1024, 70);
                Storage::put($fileName, $image);
                $data['photo'] = $fileName;
            } elseif ($request->filled('photo_base64')) {
                $fileName = 'uploads/photo_' . time() . '_' . Str::random(8) . '.jpg';
                $image = AppHelper::resizeAndCompressBase64Image($request->photo_base64, 1024, 70);
                Storage::put($fileName, $image);
                $data['photo'] = $fileName;
            }

            // OUTLET PHOTO
            if ($request->hasFile('outlet_photo')) {
                $fileName = 'uploads/outlet_' . time() . '_' . Str::random(8) . '.jpg';
                $image = AppHelper::resizeToSpecificSize($request->file('outlet_photo'), 1024, 1024, 70);
                Storage::put($fileName, $image);
                $data['outlet_photo'] = $fileName;
            } elseif ($request->filled('outlet_photo_base64')) {
                $fileName = 'uploads/outlet_' . time() . '_' . Str::random(8) . '.jpg';
                $image = AppHelper::resizeAndCompressBase64Image($request->outlet_photo_base64, 1024, 70);
                Storage::put($fileName, $image);
                $data['outlet_photo'] = $fileName;
            }

        } catch (\Exception $e) {
            return back()->with('error', 'Image upload failed: ' . $e->getMessage());
        }

        /* ------------------------------------
        | 5. Insert ONCE (fast)
        |------------------------------------*/
        $report = Report::create($data);

        /* ------------------------------------
        | 6. SO Number (only 1 update left)
        |------------------------------------*/
        $report->update([
            'so_number' => $prefix . '-' . str_pad($report->id, 7, '0', STR_PAD_LEFT),
        ]);

        return redirect()
            ->route('report.index')
            ->with('success', 'Report has been created!');
    }

    public function storeConsumer(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:255'],
            'employee_id' => ['nullable', 'exists:users,id'],
            'date' => ['required', 'date'],
            '250_ml' => ['nullable', 'integer', 'min:0'],
            '350_ml' => ['nullable', 'integer', 'min:0'],
            '600_ml' => ['nullable', 'integer', 'min:0'],
            '1500_ml' => ['nullable', 'integer', 'min:0'],

            'other' => ['nullable', 'string'],
        ]);

        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | Create Report
            |--------------------------------------------------------------------------
            */

            $report = new Report();

            // $report->user_id = auth()->id();
            $report->customer_name = 'អតិថិជនចុងក្រោយ';
            $report->customer_type = AppHelper::អ្នកប្រើប្រាស់ចុងក្រោយ​;
            $report->user_id = $validated['employee_id'] ?? auth()->id();
            $report->date = Carbon::parse($validated['date'], 'Asia/Phnom_Penh')
                ->setTimeFrom(Carbon::now('Asia/Phnom_Penh'));
            // $report->date = Carbon::now('Asia/Phnom_Penh');

            $report->{'250_ml'} = $validated['250_ml'] ?? 0;
            $report->{'350_ml'} = $validated['350_ml'] ?? 0;
            $report->{'600_ml'} = $validated['600_ml'] ?? 0;
            $report->{'1500_ml'} = $validated['1500_ml'] ?? 0;

            $report->other = $validated['other'] ?? null;

            /*
            |--------------------------------------------------------------------------
            | Save first
            |--------------------------------------------------------------------------
            */

            $report->save();

            /*
            |--------------------------------------------------------------------------
            | Generate Global SO Number
            |--------------------------------------------------------------------------
            |
            | Example:
            | S-111-0000001
            | S-45-0000002
            | S-111-0000003
            |
            */

            $prefix = auth()->user()->area;

            // Get latest SO number from ALL areas
            $lastSoNumber = Report::whereNotNull('so_number')
                ->orderByDesc('id')
                ->value('so_number');

            if ($lastSoNumber) {

                // Get last 7 digits
                $lastNumber = (int) substr($lastSoNumber, -7);

                $nextNumber = $lastNumber + 1;

            } else {

                // First SO number
                $nextNumber = 1;
            }

            $soNumber = $prefix . '-' . str_pad(
                $nextNumber,
                7,
                '0',
                STR_PAD_LEFT
            );

            /*
            |--------------------------------------------------------------------------
            | Update SO Number
            |--------------------------------------------------------------------------
            */

            $report->update([
                'so_number' => $soNumber,
            ]);

            DB::commit();

            return redirect()
                ->back()
                ->with('success', __('Consumer report added successfully.'));

        } catch (\Throwable $e) {

            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    __('Failed to add consumer report: ') . $e->getMessage()
                );
        }
    }

    public function editReport($id)
    {
        $report = Report::findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => [
                'id'      => $report->id,
                '250_ml'  => $report->{'250_ml'} ?? 0,
                '350_ml'  => $report->{'350_ml'} ?? 0,
                '600_ml'  => $report->{'600_ml'} ?? 0,
                '1500_ml' => $report->{'1500_ml'} ?? 0,
            ],
        ]);
    }

    public function updateReport(Request $request, $id)
    {
        $request->validate([
            '250_ml'  => ['required', 'numeric', 'min:0'],
            '350_ml'  => ['required', 'numeric', 'min:0'],
            '600_ml'  => ['required', 'numeric', 'min:0'],
            '1500_ml' => ['required', 'numeric', 'min:0'],
        ]);

        $report = Report::findOrFail($id);

        $report->{'250_ml'}  = $request->{'250_ml'};
        $report->{'350_ml'}  = $request->{'350_ml'};
        $report->{'600_ml'}  = $request->{'600_ml'};
        $report->{'1500_ml'} = $request->{'1500_ml'};

        $report->save();

        return response()->json([
            'status' => true,
            'message' => 'Report updated successfully.',
        ]);
    }

    public function edit($id)
    {
        $report = Report::with('customer')->findOrFail($id);

        // Fetch all areas
        $areas = AppHelper::getAreas();

        // Fetch depos (outlets) for the report's area_id
        $depos = Depo::where('area_id', $report->area_id)
            ->pluck('name', 'id')
            ->toArray();

        // Fetch customers for the report's area_id and outlet_id (depo_id)
        $customers = Customer::where('area_id', $report->area_id)
            ->where('depo_id', $report->outlet_id)
            ->pluck('name', 'id')
            ->toArray();

        // Fetch customer types (assuming AppHelper::CUSTOMER_TYPE is an array)
        $customerType = AppHelper::CUSTOMER_TYPE;

        return view('backend.report.add', compact('report', 'areas', 'depos', 'customers', 'customerType'));
    }


    public function update(Request $request, $id)
    {
        $report = Report::find($id);
        if (!$report) {
            return redirect()->route('report.index')->with('error', 'Report not found!');
        }

        // Get all valid area IDs (numeric keys)
        $areaIds = [];
        foreach (AppHelper::getAreas() as $group) {
            $areaIds = array_merge($areaIds, array_keys($group));
        }

        // Validation rules
        $rules = [
            'area' => 'required|in:' . implode(',', $areaIds),
            'outlet_id' => 'required',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'city' => 'required|string',
            'country' => 'required|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,svg,webp,gif,bmp|max:10000|dimensions:min_width=50,min_height=50',
            'photo_base64' => 'nullable|string',
            'outlet_photo' => 'nullable|image|mimes:jpg,jpeg,png,svg,webp,gif,bmp|max:10000|dimensions:min_width=50,min_height=50',
            'outlet_photo_base64' => 'nullable|string',
            'customer_id' => 'required|exists:customers,id',
            'customer_type' => 'required',
        ];

        // Conditionally make outlet_photo required only if it's missing in the request AND in the existing record
        if (
            !$request->hasFile('outlet_photo') &&
            !$request->outlet_photo_base64 &&
            empty($report->outlet_photo)
        ) {
            $rules['outlet_photo'] = 'required|mimes:jpeg,jpg,png|max:10000|dimensions:min_width=50,min_height=50';
        }

        $this->validate($request, $rules);

        $data = [
            'area_id' => $request->area,
            'outlet_id' => $request->outlet_id,
            'customer_id' => $request->customer_id,
            'customer_type' => $request->customer_type,
            'date' => Carbon::now('Asia/Phnom_Penh'),
            '250_ml' => $request->input('250_ml'),
            '350_ml' => $request->input('350_ml'),
            '600_ml' => $request->input('600_ml'),
            '1500_ml' => $request->input('1500_ml'),
            'other' => $request->other,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'city' => $request->city,
            'country' => $request->country,
            'qty' => $request->qty,
            'posm' => $request->posm,
            'qty2' => $request->qty2,
            'posm2' => $request->posm2,
            'qty3' => $request->qty3,
            'posm3' => $request->posm3,
            'photo' => $report->photo, // Preserve existing photo by default
            'outlet_photo' => $report->outlet_photo,
        ];

        if (!$report->so_number) {
            $authUser = auth()->user();
            $areaName = $request->area;
            $prefix = AppHelper::getAreaNameById($areaName);
            // Get the last report that starts with the current prefix
            $lastNumberReport = Report::where('so_number', 'like', $prefix . '-%')
                ->orderBy('id', 'desc')
                ->first();
            $lastSequenceNumber = 0;
            if ($lastNumberReport && $lastNumberReport->so_number) {
                // Extract the numeric part after the dash
                $parts = explode('-', $lastNumberReport->so_number);
                if (isset($parts[1])) {
                    $lastSequenceNumber = (int) ltrim($parts[1], '0'); // Remove leading zeros
                }
            }
            $newSequenceNumber = $lastSequenceNumber + 1;
            $soNumber = $prefix . '-' . str_pad($newSequenceNumber, 7, '0', STR_PAD_LEFT);

            $data['so_number'] = $soNumber;
        }

        // Handle new photo upload via file input
        if ($request->hasFile('photo')) {
            try {
                // Delete existing photo if exists
                if ($report->photo && Storage::exists($report->photo)) {
                    Storage::delete($report->photo);
                }

                $file = $request->file('photo');
                $fileName = time() . '_' . md5($file->getClientOriginalName()) . '.' . $file->extension();
                $filePath = 'Uploads/' . $fileName;

                // Resize and compress the image using AppHelper
                $resizedImage = AppHelper::resizeAndCompressImage($file);

                Storage::put($filePath, $resizedImage);
                $data['photo'] = $filePath;
            } catch (Exception $e) {
                return redirect()->back()->with('error', 'Failed to process main photo: ' . $e->getMessage())->withInput();
            }
        }
        // Handle base64 image if provided
        elseif ($request->filled('photo_base64')) {
            try {
                // Delete existing photo if exists
                if ($report->photo && Storage::exists($report->photo)) {
                    Storage::delete($report->photo);
                }

                // Resize and compress base64 image using AppHelper
                $resizedImage = AppHelper::resizeAndCompressBase64Image($request->photo_base64);

                $fileName = time() . '_' . md5(uniqid()) . '.jpg';
                $filePath = 'Uploads/' . $fileName;
                Storage::put($filePath, $resizedImage);
                $data['photo'] = $filePath;
            } catch (Exception $e) {
                return redirect()->back()->with('error', 'Failed to process main photo: ' . $e->getMessage())->withInput();
            }
        }
        // Handle existing photo if no new photo is provided
        elseif ($request->filled('oldphoto') && Storage::exists($request->oldphoto)) {
            $data['photo'] = $request->oldphoto;
        }

        // Handle new outlet photo upload via file input
        if ($request->hasFile('outlet_photo')) {
            try {
                // Delete existing outlet photo if exists
                if ($report->outlet_photo && Storage::exists($report->outlet_photo)) {
                    Storage::delete($report->outlet_photo);
                }

                $file = $request->file('outlet_photo');
                $fileName = 'outlet_' . time() . '_' . md5($file->getClientOriginalName()) . '.' . $file->extension();
                $filePath = 'Uploads/' . $fileName;

                // Resize and compress the image using AppHelper
                $resizedImage = AppHelper::resizeAndCompressImage($file);

                Storage::put($filePath, $resizedImage);
                $data['outlet_photo'] = $filePath;
            } catch (Exception $e) {
                return redirect()->back()->with('error', 'Failed to process outlet photo: ' . $e->getMessage())->withInput();
            }
        }
        // Handle base64 image if provided
        elseif ($request->filled('outlet_photo_base64')) {
            try {
                // Delete existing outlet photo if exists
                if ($report->outlet_photo && Storage::exists($report->outlet_photo)) {
                    Storage::delete($report->outlet_photo);
                }

                // Resize and compress base64 image using AppHelper
                $resizedImage = AppHelper::resizeAndCompressBase64Image($request->outlet_photo_base64);

                $fileName = 'outlet_' . time() . '_' . md5(uniqid()) . '.jpg';
                $filePath = 'Uploads/' . $fileName;
                Storage::put($filePath, $resizedImage);
                $data['outlet_photo'] = $filePath;
            } catch (Exception $e) {
                return redirect()->back()->with('error', 'Failed to process outlet photo: ' . $e->getMessage())->withInput();
            }
        }
        // Handle existing outlet photo if no new photo is provided
        elseif ($request->filled('old_outlet_photo') && Storage::exists($request->old_outlet_photo)) {
            $data['outlet_photo'] = $request->old_outlet_photo;
        }

        try {
            // Update report
            $report->update($data);
            return redirect()->route('report.index')->with('success', 'Report has been updated!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Failed to update report: ' . $e->getMessage())->withInput();
        }
    }





    public function destroy($id)
    {
        $report = Report::find($id);
        if ($report) {
            $report->delete();
            return redirect()->back()->with('success', "Report has been deleted!");
        }
        return redirect()->back()->with('error', "Report not found!");
    }

    public function getReports()
    {
        $user = Auth::user();

        $isAdmin = in_array($user->role_id, [AppHelper::USER_SUPER_ADMIN, AppHelper::USER_ADMIN]);
        $isManager = $user->role_id == AppHelper::USER_MANAGER;

        $query = Report::with('user')->whereNull('deleted_at')->where('is_seen', false);

        if ($isManager) {
            // Managers can only see reports from their employees
            $query->whereIn('user_id', User::where('manager_id', $user->id)->pluck('id'));
        } elseif (!$isAdmin) {
            // Other users should not receive reports
            return response()->json([]);
        }

        $reports = $query->latest()->limit(5)->get()->map(function ($report) {
            return [
                'family_name' => $report->user->family_name ?? 'N/A',
                'name' => $report->user->name ?? 'N/A',
                'area' => AppHelper::getAreaName($report->area_id) ?? 'Unknown',
                'photo' => $report->user->photo ? asset('storage/' . $report->user->photo) : asset('images/avatar.png')
            ];
        });

        return response()->json($reports);
    }

    public function formImport()
    {
        return view('backend.report.import');
    }

    public function saveImport(Request $request)
    {
        // Validate the request
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:4096', // max 4MB
            'date' => 'required|date',
        ]);
        $date = Carbon::parse($request->date)
            ->timezone('Asia/Phnom_Penh');
        try {
            // Import the file
            Excel::import(new ReportsImport($date), $request->file('file'));
            
            // Redirect with success message
            return redirect()->route('report.index')
                ->with('success', 'Reports imported successfully!');
                
        } catch (\Exception $e) {
            // Handle any errors
            return redirect()->back()
                ->with('error', 'Error importing file: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function export(Request $request)
    {
        $date1 = $request->input('date1');
        $date2 = $request->input('date2');
        $user_id = $request->input('user_id');
        $area_id = $request->input('area_id');

        $staffIdCard = null;

        if ($user_id) {
            $staffIdCard = User::where('id', $user_id)
                ->value('staff_id_card');
        }

        return Excel::download(
            new ReportsExport(
                $date1,
                $date2,
                $user_id,
                $area_id,
                $staffIdCard
            ),
            'reports_' . now()->format('Y_m_d_His') . '.xlsx'
        );
    }

    public function markAsSeen()
    {
        $user = auth()->user();

        if (in_array($user->role_id, [AppHelper::USER_SUPER_ADMIN, AppHelper::USER_ADMIN])) {
            Report::whereNull('deleted_at')->update(['is_seen' => true]);
        } elseif ($user->role_id == AppHelper::USER_MANAGER) {
            Report::whereNull('deleted_at')
                ->whereIn('user_id', User::where('manager_id', $user->id)->pluck('id'))
                ->update(['is_seen' => true]);
        }

        return response()->json(['success' => true]);
    }

    // public function getCustomerByOutlet(Request $request)
    // {
    //     $outlet = $request->query('outlet');

    //     $report = Report::where('outlet', $outlet)->orderBy('created_at', 'desc')->first();

    //     if ($report) {
    //         return response()->json([
    //             'success' => true,
    //             'area' => $report->area ?? '',
    //             'customer' => $report->customer ?? '',
    //             'customer_type' => $report->customer_type ?? '',
    //             '250_ml' => $report->getAttribute('250_ml') ?? '',
    //             '350_ml' => $report->getAttribute('350_ml') ?? '',
    //             '600_ml' => $report->getAttribute('600_ml') ?? '',
    //             '1500_ml' => $report->getAttribute('1500_ml') ?? '',
    //             'phone' => $report->phone ?? '',
    //             'other' => $report->other ?? '',
    //         ]);
    //     }

    //     return response()->json([
    //         'success' => false,
    //         'message' => 'No matching outlet found.',
    //     ]);
    // }

}
