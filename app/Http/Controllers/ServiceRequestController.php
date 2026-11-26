<?php

namespace App\Http\Controllers;

use App\Mail\PersonnelInvitationMail;
use App\Models\Assignment;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\StatusHistory;
use App\Models\User;
use App\Services\SmsGatewayService;
use App\Support\PhilippineMobileNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ServiceRequestController extends Controller
{
    public function __construct(
        private readonly SmsGatewayService $smsGateway,
    ) {}

    public function index()
    {
        $user = Auth::user();
        $role = $user->role->role_name ?? 'Resident';
        $query = ServiceRequest::with(['category', 'resident', 'attachments'])->latest('submitted_at');

        if ($role === 'Resident') {
            $query->where('resident_id', $user->id);
        }

        $requests = $query->get();
        $categories = Category::where('is_active', true)->get();

        return view('requests.index', compact('requests', 'categories', 'role'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'contact_number' => PhilippineMobileNumber::sanitize($request->input('contact_number')),
            'other_category' => is_string($request->input('other_category'))
                ? trim($request->input('other_category'))
                : $request->input('other_category'),
        ]);

        $selectedCategory = $request->filled('category_id')
            ? Category::find($request->input('category_id'))
            : null;
        $isOtherCategory = $selectedCategory !== null
            && strtolower(trim((string) $selectedCategory->category_name)) === 'other';

        $validated = $request->validate([
            'category_id'     => 'required|exists:categories,category_id',
            'other_category'  => $isOtherCategory ? 'required|string|max:100' : 'nullable|string|max:100',
            'title'           => 'required|string|max:150',
            'description'     => 'required|string',
            'location'        => 'required|string|max:255',
            'latitude'        => 'required|numeric|between:-90,90',
            'longitude'       => 'required|numeric|between:-180,180',
            'contact_number'  => PhilippineMobileNumber::rules(),
            'is_offline_sync' => 'nullable|boolean',
            'photo'           => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ], [
            'contact_number.regex'    => PhilippineMobileNumber::ERROR_MESSAGE,
            'other_category.required' => 'Please specify your concern under the Other category.',
            'latitude.required'       => 'Please pin the exact location on the map or click "Use My GPS Location".',
            'longitude.required'      => 'Please pin the exact location on the map or click "Use My GPS Location".',
            'photo.required'          => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
            'photo.image'             => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
            'photo.mimes'             => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
            'photo.max'               => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
        ]);

        $description = $validated['description'];
        if ($isOtherCategory && filled($validated['other_category'] ?? null)) {
            $description = "[Other: {$validated['other_category']}] {$description}";
        }

        $duplicate = ServiceRequest::where('category_id', $validated['category_id'])
            ->whereIn('status', ServiceRequest::ACTIVE_STATUSES)
            ->orderBy('submitted_at')
            ->orderBy('request_id')
            ->get(['request_id', 'reference_number', 'location'])
            ->first(fn (ServiceRequest $existing) => ServiceRequest::locationsMatch($existing->location, $validated['location']));

        $nextNumber = (ServiceRequest::max('request_id') ?? 0) + 1;
        $refNumber = 'ETG-' . date('Y') . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        $normalizedContact = PhilippineMobileNumber::normalize($validated['contact_number']);

        $ticket = ServiceRequest::create([
            'resident_id'      => Auth::id(),
            'category_id'      => $validated['category_id'],
            'reference_number' => $refNumber,
            'title'            => $validated['title'],
            'description'      => $description,
            'location'         => $validated['location'],
            'latitude'         => $validated['latitude'],
            'longitude'        => $validated['longitude'],
            'contact_number'   => $normalizedContact,
            'is_offline_sync'  => $request->boolean('is_offline_sync'),
            'status'           => 'Received',
        ]);

        $this->smsGateway->send(
            $normalizedContact,
            "e-Tugon Alert: Your request {$refNumber} has been received by Barangay Dahican.",
            Auth::id(),
            $ticket->request_id
        );

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $path = $file->store('attachments/requests', 'public');
            Attachment::create([
                'request_id'      => $ticket->request_id,
                'attachment_type' => 'Before',
                'file_name'       => $file->getClientOriginalName(),
                'file_path'       => $path,
            ]);
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'TICKET_SUBMIT',
            'details' => "Submitted {$refNumber} ({$validated['title']}).",
        ]);

        $redirect = back()->with('success', "Request submitted! Reference Number: {$refNumber}");

        if ($duplicate !== null) {
            $redirect->with(
                'warning',
                "Note: A similar active ticket ({$duplicate->reference_number}) already exists in this area. Barangay Staff will review for duplicates."
            );
        }

        return $redirect;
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

        $tanod = User::find($validated['assigned_to']);

        Notification::create([
            'user_id'           => $validated['assigned_to'],
            'request_id'        => $serviceRequest->request_id,
            'message'           => "New task assigned: {$serviceRequest->reference_number} ({$serviceRequest->title}).",
            'notification_type' => 'In-App',
        ]);

        $this->smsGateway->send(
            (string) ($tanod?->contact_number ?? ''),
            "e-Tugon Dispatch: New task assigned: {$serviceRequest->reference_number} ({$serviceRequest->title}).",
            (int) $validated['assigned_to'],
            $serviceRequest->request_id
        );

        if ($serviceRequest->resident_id) {
            Notification::create([
                'user_id'           => $serviceRequest->resident_id,
                'request_id'        => $serviceRequest->request_id,
                'recipient_contact' => $serviceRequest->contact_number,
                'message'           => "e-Tugon Alert: Your ticket {$serviceRequest->reference_number} has been Assigned.",
                'notification_type' => 'In-App',
            ]);
        }

        $residentContact = $serviceRequest->contact_number ?: $serviceRequest->resident?->contact_number;
        if (filled($residentContact) || $serviceRequest->resident_id) {
            $this->smsGateway->send(
                (string) ($residentContact ?? ''),
                "e-Tugon Alert: Your ticket {$serviceRequest->reference_number} has been Assigned.",
                $serviceRequest->resident_id,
                $serviceRequest->request_id
            );
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'TICKET_DISPATCH',
            'details' => "Dispatched {$serviceRequest->reference_number} to user_id={$validated['assigned_to']} (Priority: {$validated['priority']}).",
        ]);

        return back()->with('success', "Ticket {$serviceRequest->reference_number} assigned!");
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest)
    {
        $validated = $request->validate([
            'status'      => 'required|in:Received,Assigned,In Progress,Unable to Complete,Resolved,Rejected',
            'remarks'     => 'nullable|string',
            'after_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $previousStatus = $serviceRequest->status;
        $role = Auth::user()->role->role_name ?? '';
        if ($role === 'Tanod / Crew' && in_array($previousStatus, ['Resolved', 'Unable to Complete', 'Rejected'])) {
            return back()->withErrors(['status' => "Ticket {$serviceRequest->reference_number} is already locked ({$previousStatus}) and cannot be modified."]);
        }

        if ($validated['status'] === 'Resolved') {
            $hasExistingAfterPhoto = $serviceRequest->attachments()
                ->where('attachment_type', 'After')
                ->exists();

            if (! $hasExistingAfterPhoto && ! $request->hasFile('after_photo')) {
                throw ValidationException::withMessages([
                    'after_photo' => 'An "After" completion photo is required before marking a ticket as Resolved (BR-03).',
                ]);
            }
        }

        $serviceRequest->update(['status' => $validated['status']]);

        if ($request->hasFile('after_photo')) {
            $file = $request->file('after_photo');
            $path = $file->store('attachments/completions', 'public');
            Attachment::create([
                'request_id'      => $serviceRequest->request_id,
                'attachment_type' => 'After',
                'file_name'       => $file->getClientOriginalName(),
                'file_path'       => $path,
            ]);
        }

        StatusHistory::create([
            'request_id'      => $serviceRequest->request_id,
            'updated_by'      => Auth::id(),
            'previous_status' => $previousStatus,
            'new_status'      => $validated['status'],
            'remarks'         => $validated['remarks'] ?? null,
        ]);

        $statusAlertMessage = "e-Tugon Alert: Your ticket {$serviceRequest->reference_number} is now {$validated['status']}.";

        if ($serviceRequest->resident_id) {
            Notification::create([
                'user_id'           => $serviceRequest->resident_id,
                'request_id'        => $serviceRequest->request_id,
                'recipient_contact' => $serviceRequest->contact_number,
                'message'           => $statusAlertMessage,
                'notification_type' => 'In-App',
            ]);
        }

        $residentContact = $serviceRequest->contact_number ?: $serviceRequest->resident?->contact_number;
        if (filled($residentContact) || $serviceRequest->resident_id) {
            $this->smsGateway->send(
                (string) ($residentContact ?? ''),
                $statusAlertMessage,
                $serviceRequest->resident_id,
                $serviceRequest->request_id
            );
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'TICKET_STATUS_UPDATE',
            'details' => "Changed {$serviceRequest->reference_number} from {$previousStatus} to {$validated['status']}.",
        ]);

        return back()->with('success', "Ticket {$serviceRequest->reference_number} updated to {$validated['status']}.");
    }

    public function markNotificationRead(Notification $notification)
    {
        if ($notification->user_id === Auth::id()) {
            $notification->update(['is_read' => true]);
        }
        return back();
    }

    public function track(Request $request)
    {
        $ticket = null;
        if ($request->filled('ref')) {
            $ticket = ServiceRequest::with([
                'category',
                'attachments',
                'statusHistory.updatedBy.role',
                'notifications' => fn ($query) => $query
                    ->orderByDesc('created_at')
                    ->orderByDesc('notification_id'),
            ])
                ->where('reference_number', $request->ref)
                ->first();
        }

        return view('requests.track', compact('ticket'));
    }

    /**
     * Create a barangay personnel account and email default login credentials.
     */
    public function invitePersonnel(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => strtolower(trim($request->input('email'))),
            ]);
        }

        $validated = $request->validate([
            'name'           => 'required|string|max:150',
            'email'          => 'required|email|unique:users,email',
            'role_id'        => 'required|exists:roles,role_id',
            'contact_number' => 'nullable|string|max:20',
        ]);

        $role = Role::find($validated['role_id']);
        $allowedRoles = ['Tanod / Crew', 'Barangay Official', 'Barangay Staff'];

        if (! $role || ! in_array($role->role_name, $allowedRoles, true)) {
            throw ValidationException::withMessages([
                'role_id' => 'Selected role must be Tanod / Crew, Barangay Official, or Barangay Staff.',
            ]);
        }

        $defaultPassword = '123456';
        $contactNumber = isset($validated['contact_number']) && trim($validated['contact_number']) !== ''
            ? trim($validated['contact_number'])
            : null;

        $user = DB::transaction(function () use ($validated, $role, $contactNumber, $defaultPassword) {
            $user = User::create([
                'role_id'        => $role->role_id,
                'name'           => trim($validated['name']),
                'email'          => $validated['email'],
                'password'       => Hash::make($defaultPassword),
                'contact_number' => $contactNumber,
                'account_status' => 'Active',
            ]);

            // Mark pre-provisioned personnel accounts as verified so they bypass OTP.
            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            AuditLog::create([
                'user_id' => Auth::id(),
                'action'  => 'PERSONNEL_INVITED',
                'details' => "Invited {$user->email} as {$role->role_name}.",
            ]);

            Mail::to($user->email)->send(
                new PersonnelInvitationMail($user->name, $user->email, $role->role_name, $defaultPassword)
            );

            return $user;
        });

        return back()->with('success', "Invitation sent to {$user->email} as {$role->role_name}.");
    }
}