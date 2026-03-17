<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Leave;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class LeaveController extends Controller
{
    // Submit leave
    public function store(Request $request)
{
    $userId = Auth::id();
    $totalQuota = 10;

    $leaves = Leave::where('user_id', $userId)
        ->whereIn('status', ['approved', 'pending'])
        ->get();

    $usedDays = 0;
    foreach ($leaves as $leave) {
        $usedDays +=
            \Carbon\Carbon::parse($leave->start_date)
                ->diffInDays(\Carbon\Carbon::parse($leave->end_date)) + 1;
    }

    $requestedDays =
        \Carbon\Carbon::parse($request->start_date)
            ->diffInDays(\Carbon\Carbon::parse($request->end_date)) + 1;

    if (($usedDays + $requestedDays) > $totalQuota) {
        return response()->json([
            'message' => 'Leave quota exceeded'
        ], 422);
    }

    $leave = Leave::create([
        'user_id' => $userId,
        'leave_type' => $request->leave_type,
        'start_date' => $request->start_date,
        'end_date' => $request->end_date,
        'reason' => $request->reason,
        'status' => 'pending',
    ]);

    return response()->json([
        'message' => 'Leave request submitted',
        'data' => $leave
    ]);
}


    // Leave balance
    public function balance($id)
{
    $totalQuota = 10;

    $leaves = Leave::where('user_id', $id)
        ->whereIn('status', ['approved', 'pending'])
        ->get();

    $usedDays = 0;
    foreach ($leaves as $leave) {
        $usedDays +=
            \Carbon\Carbon::parse($leave->start_date)
                ->diffInDays(\Carbon\Carbon::parse($leave->end_date)) + 1;
    }

    return response()->json([
        'user_id' => $id,
        'total_quota' => $totalQuota,
        'used_quota' => $usedDays,
        'annual_leave' => max($totalQuota - $usedDays, 0),
    ]);
}

    // Summary
    public function summary(Request $request)
{
    $userId = Auth::id();

    $totalQuota = 10;

    $approvedLeaves = Leave::where('user_id', $userId)
        ->where('status', 'approved')
        ->get();

    $usedQuota = 0;
    foreach ($approvedLeaves as $leave) {
        $usedQuota +=
            \Carbon\Carbon::parse($leave->start_date)
                ->diffInDays(\Carbon\Carbon::parse($leave->end_date)) + 1;
    }

    return response()->json([
        'pending' => Leave::where('user_id', $userId)->where('status', 'pending')->count(),
        'approved' => Leave::where('user_id', $userId)->where('status', 'approved')->count(),
        'rejected' => Leave::where('user_id', $userId)->where('status', 'rejected')->count(),
        'used_quota' => $usedQuota,
        'total_quota' => $totalQuota,
    ]);
}

    // All leaves
    public function all()
{
    return response()->json(
        Leave::with('user:id,username')->get()->map(function ($leave) {
            return [
                'id' => $leave->id,
                'user_name' => $leave->user->username,
                'user_id' => $leave->user_id,
                'leave_type' => $leave->leave_type,
                'start_date' => $leave->start_date,
                'end_date' => $leave->end_date,
                'status' => $leave->status,
            ];
        })
    );
}

    // Search
    public function search(Request $request)
{
    $userId = Auth::id(); // 🔐 SATU-SATUNYA SUMBER USER

    $query = Leave::where('user_id', $userId);

    // Status
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // Leave type
    if ($request->filled('leave_type')) {
        $query->where('leave_type', $request->leave_type);
    }

    // Reason
    if ($request->filled('reason')) {
        $query->where('reason', 'LIKE', '%' . $request->reason . '%');
    }

    // Date range
    if ($request->filled('start_date')) {
        $query->whereDate('start_date', '>=', Carbon::parse($request->start_date));
    }

    if ($request->filled('end_date')) {
        $query->whereDate('end_date', '<=', Carbon::parse($request->end_date));
    }

    return response()->json([
        'data' => $query->orderBy('start_date', 'desc')->get()
    ]);
}

}
