<?php

namespace App\Http\Controllers\API;

use App\Events\LiveLocationUpdated;
use App\Events\LiveLocationStopped;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Models\Customer;
use App\Models\Report;
use App\Models\User;
use App\Models\UserLocationHistory;
use App\Models\UserWorkSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class LiveLocationController extends Controller
{
    /**
     * Check In and start live tracking.
     */
    public function start(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy'  => ['nullable', 'numeric', 'min:0'],
        ]);

        if (!$user || (int) $user->status !== 1) {
            return response()->json([
                'message' => 'Your account is inactive.',
            ], 403);
        }

        $result = DB::transaction(function () use ($user, $data) {

            // Lock user row to prevent duplicate sessions.
            User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $session = UserWorkSession::where('user_id', $user->id)
                ->whereNull('ended_at')
                ->latest('id')
                ->first();

            // Reuse active session or create new one.
            if (!$session) {
                $session = UserWorkSession::create([
                    'user_id' => $user->id,
                    'started_at' => now(),
                    'start_latitude' => $data['latitude'],
                    'start_longitude' => $data['longitude'],
                ]);
            }

            $location = $this->saveLocation(
                $session,
                $user->id,
                $data
            );

            return [
                'session' => $session,
                'location' => $location,
            ];
        });

        // Broadcast after database transaction.
        $this->broadcastLocation(
            $result['session'],
            $result['location']
        );

        return response()->json([
            'success' => true,
            'message' => 'Check In successful. Live tracking started.',
            'user_id' => $user->id,
            'session_id' => $result['session']->id,
            'tracking' => true,
            'location' => $result['location'],
        ], 201);
    }

    /**
     * Receive GPS updates every 15 seconds.
     */
    public function updateLocation(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'speed' => ['nullable', 'numeric', 'min:0'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $result = DB::transaction(function () use ($user, $data) {

            $session = UserWorkSession::where('user_id', $user->id)
                ->whereNull('ended_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$session) {
                return null;
            }

            $location = $this->saveLocation(
                $session,
                $user->id,
                $data
            );

            return [
                'session' => $session,
                'location' => $location,
            ];
        });

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'No active work session. Please Check In first.',
            ], 409);
        }

        $this->broadcastLocation(
            $result['session'],
            $result['location']
        );

        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully.',
            'user_id' => $user->id,
            'session_id' => $result['session']->id,
            'location' => $result['location'],
        ]);
    }

    /**
     * Check Out and stop tracking.
     */
    public function stop(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $session = DB::transaction(function () use ($user, $data) {

            $session = UserWorkSession::where('user_id', $user->id)
                ->whereNull('ended_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$session) {
                return null;
            }

            $session->update([
                'ended_at' => now(),
                'end_latitude' => $data['latitude'] ?? null,
                'end_longitude' => $data['longitude'] ?? null,
            ]);

            return $session;
        });

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'No active work session.',
            ], 409);
        }

        // Broadcast Check Out status to Web Dashboard.
        event(new LiveLocationStopped(
            (int) $session->user_id,
            (int) $session->id,
            $session->ended_at->toIso8601String()
        ));

        return response()->json([
            'success' => true,
            'message' => 'Check Out successful. Tracking stopped.',
            'user_id' => $user->id,
            'session_id' => $session->id,
            'tracking' => false,
            'status' => 'offline',
            'ended_at' => $session->ended_at,
        ]);
    }

    /**
     * Get current tracking status.
     */
    public function status(Request $request)
    {
        $user = $request->user();

        $session = UserWorkSession::where('user_id', $user->id)
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        $location = $session
            ? $session->locations()->latest('id')->first()
            : null;

        return response()->json([
            'success' => true,
            'user_id' => $user->id,
            'tracking' => (bool) $session,
            'session_id' => $session?->id,
            'started_at' => $session?->started_at,
            'last_location' => $location,
        ]);
    }
    //display map last location when working
    public function displayMap()
    {
        $users = AppHelper::getUserUnderManagement()
            ->where('status', 1)
            ->select([
                'id',
                'name',
                'family_name',
                'photo',
                'role_id',
                'type',
                'status',
            ])
            ->get();

        $userIds = $users->pluck('id');

        $sessions = UserWorkSession::query()
            ->with([
                'user:id,name,family_name,role_id,type,photo',
                'latestLocation',
            ])
            ->whereIn('user_id', $userIds)
            ->whereNull('ended_at')
            ->whereHas('latestLocation')
            ->latest('id')
            ->get();

        // If duplicate active sessions exist, show only the newest per user.
        $activeSessions = $sessions
            ->unique('user_id')
            ->values();

        $locations = $activeSessions
            ->map(function ($session) {
                $location = $session->latestLocation;

                return [
                    'location_id' => $location->id,
                    'session_id' => $session->id,
                    'user_id' => $session->user_id,

                    'user_name' => $session->user
                        ? trim(
                            ($session->user->family_name ?? '') . ' ' .
                            ($session->user->name ?? '')
                        )
                        : null,
                    'photo' => $session->user 
                            ? asset('storage/' . $session->user->photo)
                            : null,
                    
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                    'accuracy' => $location->accuracy,
                    'speed' => $location->speed,
                    'heading' => $location->heading,
                    'recorded_at' => $location->recorded_at,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'tracking_users' => $locations->count(),
            'locations' => $locations,
        ]);
    }
    //User list
    // public function historyUsers()
    // {
    //     $users = AppHelper::getUserUnderManagement()
    //         ->select([
    //             'id',
    //             'name',
    //             'family_name',
    //             'role_id',
    //             'type',
    //             'status',
    //         ])
    //         ->whereHas('workSessions.locations')
    //         ->orderBy('name')
    //         ->get();

    //     return response()->json([
    //         'success' => true,
    //         'total' => $users->count(),
    //         'users' => $users->map(function ($user) {
    //             return [
    //                 'id' => $user->id,
    //                 'name' => trim(
    //                     ($user->family_name ?? '') . ' ' .
    //                     ($user->name ?? '')
    //                 ),
    //                 'role_id' => $user->role_id,
    //                 'type' => $user->type,
    //                 // 'status' => $user->status,
    //             ];
    //         })->values(),
    //     ]);
    // }

    public function historyUsers()
    {
        $authUser = Auth::user();

        if (!$authUser) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $roleId = (int) $authUser->role_id;

        $managementRoles = [
            AppHelper::USER_SUPER_ADMIN,
            AppHelper::USER_ADMINISTRATOR,
            AppHelper::USER_ADMIN,
            AppHelper::USER_DIRECTOR,
            AppHelper::USER_MANAGER,
        ];

        // Management: Show SUP who has employees with GPS history
        if (in_array($roleId, $managementRoles, true)) {

            // Find SUP IDs whose employees have GPS locations
            $supIds = User::query()
                ->where('role_id', AppHelper::USER_EMPLOYEE)
                ->where('status', 1)
                ->whereNotNull('sup_id')
                // ->whereHas('workSessions.locations')
                ->select('sup_id')
                ->distinct();

            $users = AppHelper::getUserUnderManagement()
                ->where('role_id', AppHelper::USER_SUP)
                ->where('status', 1)
                ->whereIn('id', $supIds)
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                    'family_name',
                    'photo',
                    'role_id',
                    'type',
                    'status',
                ]);

        }

        // SUP: Show employees under logged-in SUP
        elseif ($roleId === AppHelper::USER_SUP) {

            $users = User::query()
                ->where('role_id', AppHelper::USER_EMPLOYEE)
                ->where('sup_id', $authUser->id)
                ->where('status', 1)
                // ->whereHas('workSessions.locations')
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                    'family_name',
                    'role_id',
                    'photo',
                    'type',
                    'status',
                ]);

        } else {
            $users = collect();
        }

        return response()->json([
            'success' => true,
            'total' => $users->count(),
            'users' => $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => trim(
                        ($user->family_name ?? '') . ' ' .
                        ($user->name ?? '')
                    ),
                    'photo' => $user->photo 
                            ? asset('storage/' . $user->photo)
                            : null,
                    'role_id' => $user->role_id,
                    'type' => $user->type,
                ];
            })->values(),
        ]);
    }


    public function offLineUser(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|integer',
            'date'    => 'nullable|date',
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        $isToday = $date === now()->toDateString();

        // Get users under management
        $users = AppHelper::getUserUnderManagement()
            ->where('status', 1)
            ->select([
                'id',
                'staff_id_card',
                'name',
                'family_name',
                'photo',
                'area',
                'role_id',
                'type',
                'status',
            ])
            ->when($validated['user_id'] ?? null, function ($query, $userId) {
                $query->where('id', $userId);
            })
            ->get();

        if ($isToday) {

            // Get today's latest work session for each user
            $latestSessions = UserWorkSession::query()
                ->whereIn('user_id', $users->pluck('id'))
                ->whereDate('started_at', $date)
                ->orderByDesc('started_at')
                ->get()
                ->unique('user_id')
                ->keyBy('user_id');

            // Today: Show only users who are offline
            $offlineUsers = $users->filter(function ($user) use ($latestSessions) {

                $session = $latestSessions->get($user->id);

                // Never checked in today
                if (!$session) {
                    return true;
                }

                // Checked out
                return !is_null($session->ended_at);

            })->values();

        } else {

            // Past date: Get users who checked in on that date
            $checkedInUserIds = UserWorkSession::query()
                ->whereIn('user_id', $users->pluck('id'))
                ->whereDate('started_at', $date)
                ->distinct()
                ->pluck('user_id');

            // Show only users who did NOT check in
            $offlineUsers = $users
                ->whereNotIn('id', $checkedInUserIds)
                ->values();
        }

        return response()->json([
            'success' => true,
            'date' => $date,
            'user_id' => $validated['user_id'] ?? null,
            'offline_users' => $offlineUsers->count(),

            'users' => $offlineUsers->map(function ($user) {
                return [
                    'user_id' => $user->id,
                    'staff_id_card' => $user->staff_id_card,
                    'user_name' => trim(
                        ($user->family_name ?? '') . ' ' .
                        ($user->name ?? '')
                    ),
                    'role_id' => $user->role_id,
                    'photo' => $user->photo
                        ? asset('storage/' . $user->photo)
                        : null,
                    'type' => $user->type,
                    'area' => $user->area,
                    'status' => 'offline',
                ];
            })->values(),
        ]);
    }



    //Get Sessions by User and Date
       
    public function historySessions(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | VALIDATION
        |--------------------------------------------------------------------------
        */
        $validated = $request->validate([
            'user_id' => 'nullable|integer',
            'date'    => 'required|date',
        ]);

        /*
        |--------------------------------------------------------------------------
        | AUTHENTICATION
        |--------------------------------------------------------------------------
        */
        $authUser = Auth::user();

        if (!$authUser) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $roleId = (int) $authUser->role_id;

        /*
        |--------------------------------------------------------------------------
        | MANAGEMENT ROLES
        |--------------------------------------------------------------------------
        */
        $managementRoles = [
            AppHelper::USER_SUPER_ADMIN,
            AppHelper::USER_ADMINISTRATOR,
            AppHelper::USER_ADMIN,
            AppHelper::USER_DIRECTOR,
            AppHelper::USER_MANAGER,
        ];

        $selectedUser = null;

        /*
        |--------------------------------------------------------------------------
        | BASE EMPLOYEE QUERY
        |--------------------------------------------------------------------------
        */
        $employeeQuery = AppHelper::getUserUnderManagement()
            ->where('role_id', AppHelper::USER_EMPLOYEE)
            ->where('status', 1);

        /*
        |--------------------------------------------------------------------------
        | MANAGEMENT LOGIN
        | user_id = SUP ID (optional)
        |--------------------------------------------------------------------------
        */
        if (in_array($roleId, $managementRoles, true)) {

            if ($request->filled('user_id')) {

                $selectedUser = AppHelper::getUserUnderManagement()
                    ->where('id', $request->user_id)
                    ->where('role_id', AppHelper::USER_SUP)
                    ->first();

                if (!$selectedUser) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You are not authorized to view this SUP.',
                    ], 403);
                }

                // Only employees under selected SUP.
                $employeeQuery->where('sup_id', $selectedUser->id);
            }

            // Empty user_id = all accessible employees.
        }

        /*
        |--------------------------------------------------------------------------
        | SUP LOGIN
        | user_id = Employee ID (optional)
        |--------------------------------------------------------------------------
        */
        elseif ($roleId === AppHelper::USER_SUP) {

            if ($request->filled('user_id')) {

                $selectedUser = AppHelper::getUserUnderManagement()
                    ->where('id', $request->user_id)
                    ->where('role_id', AppHelper::USER_EMPLOYEE)
                    ->where('sup_id', $authUser->id)
                    ->where('status', 1)
                    ->first();

                if (!$selectedUser) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You can only view your own employees.',
                    ], 403);
                }

                // Only selected employee.
                $employeeQuery->where('id', $selectedUser->id);

            } else {

                // All employees under logged-in SUP.
                $employeeQuery->where('sup_id', $authUser->id);
            }

        } else {

            return response()->json([
                'success' => false,
                'message' => 'You are not authorized.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | GET EMPLOYEE IDS
        |--------------------------------------------------------------------------
        */
        $employeeIds = $employeeQuery->pluck('id');

        /*
        |--------------------------------------------------------------------------
        | GET COMPLETED WORK SESSIONS
        |--------------------------------------------------------------------------
        */
        $sessions = UserWorkSession::query()
            ->select([
                'id',
                'user_id',
                'started_at',
                'ended_at',
            ])
            ->with([
                'user' => function ($query) {
                    $query->select([
                        'id',
                        'family_name',
                        'name',
                        'photo',
                        'area'
                    ]);
                },
            ])
            ->whereIn('user_id', $employeeIds)

            // Only checked-out sessions.
            ->whereNotNull('ended_at')

            // Session must have GPS history on selected date.
            ->whereHas('locations', function ($query) use ($validated) {
                $query->whereDate('recorded_at', $validated['date']);
            })

            // Include sessions started before selected date.
            ->whereDate('started_at', '<=', $validated['date'])

            ->orderBy('started_at', 'desc')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */
        return response()->json([
            'success' => true,

            'selected_user' => $selectedUser ? [
                'id' => $selectedUser->id,
                'name' => trim(
                    ($selectedUser->family_name ?? '') . ' ' .
                    ($selectedUser->name ?? '')
                ),
                'role_id' => $selectedUser->role_id,
            ] : null,

            'date' => $validated['date'],

            'total_sessions' => $sessions->count(),

            'sessions' => $sessions->map(function ($session) {
                return [
                    'id' => $session->id,
                    'user_id' => $session->user_id,

                    'user' => $session->user ? [
                        'id' => $session->user->id,
                        'family_name' => $session->user->family_name,
                        'name' => $session->user->name,
                        'area' => $session->user->area,
                        'photo' => $session->user 
                            ? asset('storage/' . $session->user->photo)
                            : null,
                    ] : null,

                    'started_at' => $session->started_at,
                    'ended_at' => $session->ended_at,
                ];
            })->values(),
        ]);
    }



    
    // Draw GPS route on Map
    public function historyRoute(Request $request, $sessionId)
    {
        $validated = $request->validate([
            'date' => 'required|date',
        ]);

        $authUser = Auth::user();

        // Find GPS session
        $session = UserWorkSession::query()
            ->with('user:id,name,family_name,role_id,type,sup_id,photo')
            ->findOrFail($sessionId);

        // Verify session owner is under logged-in user's management
        $selectedUser = AppHelper::getUserUnderManagement()
            ->where('id', $session->user_id)
            ->first();

        if (!$selectedUser) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to view this session.',
            ], 403);
        }

        // SUP can only view their own employees
        if ((int) $authUser->role_id === AppHelper::USER_SUP) {

            if (
                (int) $selectedUser->role_id !== AppHelper::USER_EMPLOYEE ||
                (int) $selectedUser->sup_id !== (int) $authUser->id
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only view routes of your own employees.',
                ], 403);
            }
        }

        // Get GPS locations for selected session and date
        $locations = UserLocationHistory::query()
            ->where('user_work_session_id', $session->id)
            ->where('user_id', $session->user_id)
            ->whereDate('recorded_at', $validated['date'])
            ->orderBy('recorded_at', 'asc')
            ->get([
                'id',
                'user_work_session_id',
                'user_id',
                'latitude',
                'longitude',
                'accuracy',
                'speed',
                'heading',
                'recorded_at',
            ]);

        return response()->json([
            'success' => true,

            'session' => [
                'session_id' => $session->id,
                'user_id' => $session->user_id,

                'user_name' => $session->user
                    ? trim(
                        ($session->user->family_name ?? '') . ' ' .
                        ($session->user->name ?? '')
                    )
                    : null,
                'photo' => $session->user
                        ? asset('storage/'. $session->user->photo)
                        : null,

                'role_id' => $session->user->role_id ?? null,
                'type' => $session->user->type ?? null,

                'started_at' => $session->started_at,
                'ended_at' => $session->ended_at,

                'start_latitude' => $session->start_latitude,
                'start_longitude' => $session->start_longitude,

                'end_latitude' => $session->end_latitude,
                'end_longitude' => $session->end_longitude,
            ],

            'date' => $validated['date'],

            'total_locations' => $locations->count(),

            'locations' => $locations,
        ]);
    }

    
    public function getDetailUser(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'date'    => 'nullable|date',
        ]);

        $authUser = Auth::user();

        if (!$authUser) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $userId = $validated['user_id'];
        $date = Carbon::parse(
            $validated['date'] ?? now()->toDateString()
        )->toDateString();

        /*
        |--------------------------------------------------------------------------
        | CHECK USER ACCESS
        |--------------------------------------------------------------------------
        */

        $managedUserIds = AppHelper::getUserUnderManagement($authUser)
            ->pluck('id')
            ->push($authUser->id)
            ->unique();

        if (!$managedUserIds->contains((int) $userId)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to view this user.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | USER INFORMATION
        |--------------------------------------------------------------------------
        */

        $user = User::with([
            'role',
            'manager',
            'supervisor',
            'rsm',
            'asm',
        ])
            ->where('id', $userId)
            ->where('status', 1)
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found or inactive.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | NEW CUSTOMERS CREATED BY USER
        |--------------------------------------------------------------------------
        */

        $newCustomers = Customer::where('user_id', $userId)
            ->whereDate('created_at', $date)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | CUSTOMERS SOLD TO
        |--------------------------------------------------------------------------
        */

        $salesQuery = Report::where('user_id', $userId)
            ->whereDate('date', $date);

        // Number of unique customers who purchased products
        $customersSold = (clone $salesQuery)
            ->whereNotNull('customer_id')
            ->distinct('customer_id')
            ->count('customer_id');

        /*
        |--------------------------------------------------------------------------
        | TOTAL SALES BY PRODUCT SIZE
        |--------------------------------------------------------------------------
        */

        $sales = (clone $salesQuery)
            ->selectRaw("
                COALESCE(SUM(`250_ml`), 0) as total_250_ml,
                COALESCE(SUM(`350_ml`), 0) as total_350_ml,
                COALESCE(SUM(`600_ml`), 0) as total_600_ml,
                COALESCE(SUM(`1500_ml`), 0) as total_1500_ml
            ")
            ->first();

        $totalCases =
            $sales->total_250_ml +
            $sales->total_350_ml +
            $sales->total_600_ml +
            $sales->total_1500_ml;

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,
            'message' => 'User details retrieved successfully.',

            'date' => $date,

            'user' => [
                'id'              => $user->id,
                'name'            => $user->full_name,
                'name_latin'      => $user->full_name_latin,
                'username'        => $user->username,
                'staff_id_card'   => $user->staff_id_card,
                'phone_no'        => $user->phone_no,
                'photo'           => $user->photo ? asset('storage/'. $user->photo) : null,
                'gender'          => $user->gender,
                'position'        => $user->position,
                'area'            => $user->area,
                // 'type'            => $user->type,
                // 'status'          => $user->status,

                // 'role'            => $user->role?->name,

                // 'manager'         => $user->manager?->full_name,
                // 'supervisor'      => $user->supervisor?->full_name,
                // 'rsm'             => $user->rsm?->full_name,
                // 'asm'             => $user->asm?->full_name,
            ],

            'statistics' => [
                'new_customers' => $newCustomers,
                'customers_sold' => $customersSold,
                'total_cases' => (float) $totalCases,
            ],
        ]);
    }





    /**
     * Save GPS history.
     */
    private function saveLocation(
        UserWorkSession $session,
        int $userId,
        array $data
    ): UserLocationHistory {

        return $session->locations()->create([
            'user_id' => $userId,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy' => $data['accuracy'] ?? null,
            'speed' => $data['speed'] ?? null,
            'heading' => $data['heading'] ?? null,
            'recorded_at' => !empty($data['recorded_at'])
                ? Carbon::parse($data['recorded_at'])
                : now(),
        ]);
    }

    /**
     * Broadcast location to CRM dashboard.
     */
    private function broadcastLocation(
        UserWorkSession $session,
        UserLocationHistory $location
    ): void {

        $user = User::find($session->user_id);

        event(new LiveLocationUpdated(
            (int) $session->user_id,
            (int) $session->id,
            (int) $location->id,
            (float) $location->latitude,
            (float) $location->longitude,
            $location->accuracy !== null
                ? (float) $location->accuracy
                : null,
            $location->recorded_at->toIso8601String(),
            $user?->full_name
                ?? $user?->name
                ?? 'User'
        ));
    }
}


