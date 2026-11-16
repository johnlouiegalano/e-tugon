<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Category;
use App\Models\ServiceRequest;
use App\Models\StatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServiceRequestController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = $user->role->role_name ?? 'Resident';

        $query = ServiceRequest::with(['category', 'resident'])->latest('submitted_at');

        if ($role === 'Resident') {
            $query->where('resident_id', $user->id);
        }

        $requests = $query->get();
        $categories = Category::where('is_active', true)->get();

        return view('requests.index', compact('requests', 'categories', 'role'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'     => 'required|exists:categories,category_id',
            'title'           => 'required|string|max:150',
            'description'     => 'required|string',
            'location'        => 'required|string|max:255',
            'contact_number'  => 'required|string|max:20',
            'is_offline_sync' => 'nullable|boolean',
        ]);

        $nextNumber = (ServiceRequest::max('request_id') ?? 0) + 1;
        $refNumber = 'ETG-' . date('Y') . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

        ServiceRequest::create([
            'resident_id'      => Auth::id(),
            'category_id'      => $validated['category_id'],
            'reference_number' => $refNumber,
            'title'            => $validated['title'],
            'description'      => $validated['description'],
            'location'         => $validated['location'],
            'contact_number'   => $validated['contact_number'],
            'is_offline_sync'  => $request->boolean('is_offline_sync'),
            'status'           => 'Received',
        ]);

        return back()->with('success', "Request submitted! Reference Number: {$refNumber}");
    }

    public function assign(Request $request, ServiceRequest $serviceRequest)
    {
        $validated = $request->validate([
            'assigned_to'  => 'required|exists:users,id',
            'priority'     => 'required|in:Low,Medium,High',
            'instructions' => 'nullable|string',
        ]);

        Assignment::create([
            'request_id'        => $serviceRequest->request_id,
            'assigned_to'       => $validated['assigned_to'],
            'assigned_by'       => Auth::id(),
            'instructions'      => $validated['instructions'] ?? null,
            'assignment_status' => 'Assigned',
        ]);

        $previousStatus = $serviceRequest->status;
        $serviceRequest->update([
            'priority' => $validated['priority'],
            'status'   => 'Assigned',
        ]);

        StatusHistory::create([
            'request_id'      => $serviceRequest->request_id,
            'updated_by'      => Auth::id(),
            'previous_status' => $previousStatus,
            'new_status'      => 'Assigned',
            'remarks'         => 'Dispatched to field personnel.',
        ]);

        return back()->with('success', "Ticket {$serviceRequest->reference_number} assigned!");
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest)
    {
        $validated = $request->validate([
            'status'  => 'required|in:Received,Assigned,In Progress,Unable to Complete,Resolved,Rejected',
            'remarks' => 'nullable|string',
        ]);

        $previousStatus = $serviceRequest->status;
        $serviceRequest->update(['status' => $validated['status']]);

        StatusHistory::create([
            'request_id'      => $serviceRequest->request_id,
            'updated_by'      => Auth::id(),
            'previous_status' => $previousStatus,
            'new_status'      => $validated['status'],
            'remarks'         => $validated['remarks'] ?? null,
        ]);

        return back()->with('success', "Ticket {$serviceRequest->reference_number} updated to {$validated['status']}.");
    }

    public function track(Request $request)
    {
        $ticket = null;
        if ($request->filled('ref')) {
            $ticket = ServiceRequest::with(['category', 'statusHistory.updatedBy'])
                ->where('reference_number', $request->ref)
                ->first();
        }

        return view('requests.track', compact('ticket'));
    }
}