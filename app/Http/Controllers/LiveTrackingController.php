<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Models\User;
use App\Models\UserLocationHistory;
use App\Models\UserWorkSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LiveTrackingController extends Controller
{
    public function index()
    {
        $authUser = Auth::user();

        abort_unless($authUser, 401);

        $managedUsers = AppHelper::getUserUnderManagement($authUser);

        $userSup = (clone $managedUsers)
            ->where('users.role_id', AppHelper::USER_SUP)
            ->select(
                'users.id',
                'users.family_name',
                'users.name',
                'users.username',
                'users.area'
            )
            ->orderByRaw("
                CASE
                    WHEN area LIKE 'R1-%' THEN 1
                    WHEN area LIKE 'R2-%' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('users.area')
            ->get();

        return view(
            'backend.location-tracking.live_tracking',
            compact('userSup')
        );
    }

    public function activeUsers(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'sup_id' => ['nullable', 'integer'],
        ]);

        $authUser = Auth::user();

        abort_unless($authUser, 401);

        $date = $validated['date'] ?? now()->toDateString();

        $supId = $validated['sup_id'] ?? null;

        $timeout = (int) config(
            'tracking.heartbeat_timeout_seconds',
            60
        );

        /*
        |--------------------------------------------------------------------------
        | Get Users Under Logged-in User
        |--------------------------------------------------------------------------
        */

        $managedUsers = AppHelper::getUserUnderManagement($authUser);

        $managedUserIds = (clone $managedUsers)
            ->pluck('users.id');

        /*
        |--------------------------------------------------------------------------
        | Validate Selected SUP
        |--------------------------------------------------------------------------
        */

        if ($supId) {

            $allowedSup = (clone $managedUsers)
                ->where('users.role_id', AppHelper::USER_SUP)
                ->where('users.id', $supId)
                ->exists();

            abort_unless($allowedSup, 403);

        }

        /*
        |--------------------------------------------------------------------------
        | Get Employees
        |--------------------------------------------------------------------------
        */

        $employeesQuery = User::query()
            ->whereIn('id', $managedUserIds)
            ->where('role_id', AppHelper::USER_EMPLOYEE);

        if ($supId) {
            $employeesQuery->where('sup_id', $supId);
        }

        $employeeIds = $employeesQuery
            ->pluck('id');

        if ($employeeIds->isEmpty()) {
            return response()->json([]);
        }

        /*
        |--------------------------------------------------------------------------
        | Get GPS History For Selected Date
        |--------------------------------------------------------------------------
        */

        $histories = UserLocationHistory::query()
            ->with([
                'user:id,family_name,name,username,position,area,sup_id,photo',
                'workSession:id,user_id,started_at,ended_at',
            ])
            ->whereIn('user_id', $employeeIds)
            ->whereDate('recorded_at', $date)
            ->orderBy('recorded_at')
            ->get([
                'id',
                'user_work_session_id',
                'user_id',
                'latitude',
                'longitude',
                'accuracy',
                'recorded_at',
                'created_at',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Get Latest GPS Location Per Employee
        |--------------------------------------------------------------------------
        */

        $latestHistories = $histories
            ->groupBy('user_id')
            ->map(function ($records) {
                return $records->last();
            });

        $now = now();

        $isToday = $date === now()->toDateString();

        /*
        |--------------------------------------------------------------------------
        | Prepare Response
        |--------------------------------------------------------------------------
        */

        $data = $latestHistories->map(function ($location) use (
            $timeout,
            $now,
            $isToday
        ) {

            $user = $location->user;

            $session = $location->workSession;

            $lastHeartbeat = $location->created_at;

            $heartbeatAge = $lastHeartbeat
                ? $now->diffInSeconds($lastHeartbeat)
                : null;

            $isHeartbeatAlive = $isToday
                && $lastHeartbeat
                && $lastHeartbeat->greaterThanOrEqualTo(
                    $now->copy()->subSeconds($timeout)
                );

            $isWorking = $isToday
                && $session
                && is_null($session->ended_at)
                && $isHeartbeatAlive;

            return [
                'user_id' => $location->user_id,

                'session_id' => $location->user_work_session_id,

                'name' => $user?->full_name
                    ?? trim(
                        ($user?->family_name ?? '') . ' ' .
                        ($user?->name ?? '')
                    )
                    ?: 'Unknown',

                'username' => $user?->username,
                'photo' => $user?->photo ? asset('storage/' . $user->photo) : null,
                'position' => $user?->position,

                'area' => $user?->area,

                'sup_id' => $user?->sup_id,

                'latitude' => (float) $location->latitude,

                'longitude' => (float) $location->longitude,

                'accuracy' => $location->accuracy,

                'status' => $isWorking ? 'working' : 'offline',

                'recorded_at' => $location->recorded_at,

                'last_seen_at' => $lastHeartbeat,

                'heartbeat_age_seconds' => $heartbeatAge,

                'heartbeat_timeout_seconds' => $timeout,

                'started_at' => $session?->started_at,

                'ended_at' => $session?->ended_at,
            ];
        })->values();

        return response()->json($data);
    }

    public function history(Request $request, int $userId)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'sup_id' => ['nullable', 'integer'],
        ]);

        $authUser = Auth::user();

        abort_unless($authUser, 401);

        $date = $validated['date'] ?? now()->toDateString();

        $supId = $validated['sup_id'] ?? null;

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        $managedUsers = AppHelper::getUserUnderManagement($authUser);

        $managedUserIds = (clone $managedUsers)
            ->pluck('users.id');

        $employee = User::query()
            ->whereIn('id', $managedUserIds)
            ->where('id', $userId)
            ->where('role_id', AppHelper::USER_EMPLOYEE)
            ->first();

        abort_unless($employee, 403);

        if ($supId) {

            $allowedSup = (clone $managedUsers)
                ->where('users.role_id', AppHelper::USER_SUP)
                ->where('users.id', $supId)
                ->exists();

            abort_unless($allowedSup, 403);

            abort_unless(
                (int) $employee->sup_id === (int) $supId,
                403
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Get Tracking History
        |--------------------------------------------------------------------------
        */

        $history = UserLocationHistory::query()
            ->where('user_id', $userId)
            ->whereDate('recorded_at', $date)
            ->orderBy('recorded_at','asc')
            ->get([
                'id',
                'user_work_session_id',
                'latitude',
                'longitude',
                'accuracy',
                'speed',
                'heading',
                'recorded_at',
            ]);

        return response()->json($history);
    }
}
