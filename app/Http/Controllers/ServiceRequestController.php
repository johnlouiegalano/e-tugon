<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CheckRole;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServiceRequestController extends Controller
{
    private const TANOD_ALLOWED_STATUSES = ['In Progress', 'Unable to Complete', 'Resolved'];
    private const LOCKED_STATUSES = ['Resolved', 'Unable to Complete', 'Rejected'];

    public function __construct(
        private readonly SmsGatewayService $smsGateway,
    ) {}

    public function index(Request $request)
    {
        if ($gateResponse = $this->enforceActiveVerifiedAccount($request)) {
            return $gateResponse;
        }

        $user = Auth::user();
        $role = $user->role->role_name ?? 'Resident';

        if ($role === 'Administrator' && ! $user->isPrimaryAdmin()) {
            abort(403, 'Restricted to the primary System Administrator account.');
        }

        $query = ServiceRequest::with(['category', 'resident', 'attachments'])->latest('submitted_at');

        if ($role === 'Resident') {
            $query->where('resident_id', $user->id);
        } elseif ($role === 'Tanod / Crew') {
            $query->whereHas('assignments', fn ($q) => $q->where('assigned_to', $user->id));
        }

        $requests = $query->get();
        $categories = Category::where('is_active', true)->get();

        return view('requests.index', compact('requests', 'categories', 'role'));
    }

    public function store(Request $request)
    {
        if ($gateResponse = $this->enforceActiveVerifiedAccount($request)) {
            return $gateResponse;
        }

        $user = Auth::user();
        $role = $user->role->role_name ?? 'Resident';

        if ($role === 'Administrator' && ! $user->isPrimaryAdmin()) {
            abort(403, 'Restricted to the primary System Administrator account.');
        }

        if (! in_array($role, ['Resident', 'Barangay Staff', 'Administrator'], true)) {
            abort(403, 'Unauthorized access.');
        }

        $request->merge([
            'contact_number' => PhilippineMobileNumber::sanitize($request->input('contact_number')),
            'other_category' => is_string($request->input('other_category'))
                ? trim($request->input('other_category'))
                : $request->input('other_category'),
        ]);

        $selectedCategory = $request->filled('category_id') && is_scalar($request->input('category_id'))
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
            'photo'           => 'required|file|image|mimes:jpeg,png,jpg|mimetypes:image/jpeg,image/png|max:2048',
        ], [
            'contact_number.regex'    => PhilippineMobileNumber::ERROR_MESSAGE,
            'other_category.required' => 'Please specify your concern under the Other category.',
            'latitude.required'       => 'Please pin the exact location on the map or click "Use My GPS Location".',
            'longitude.required'      => 'Please pin the exact location on the map or click "Use My GPS Location".',
            'photo.required'          => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
            'photo.file'              => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
            'photo.image'             => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
            'photo.mimes'             => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
            'photo.mimetypes'         => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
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

        do {
            $randomDigits = random_int(10000, 99999);
            $refNumber = 'ETG-' . date('Y') . '-' . $randomDigits;
        } while (ServiceRequest::where('reference_number', $refNumber)->exists());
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
                'file_name'       => $this->sanitizeUploadedFileName($file->getClientOriginalName()),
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
            'instructions' => 'nullable|string|max:1000',
        ]);

        $tanod = User::with('role')->find($validated['assigned_to']);
        if (! $tanod || $tanod->account_status !== 'Active' || $tanod->role?->role_name !== 'Tanod / Crew') {
            throw ValidationException::withMessages([
                'assigned_to' => 'Selected assignee must be an active Tanod / Crew member.',
            ]);
        }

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

        Notification::create([
            'user_id'           => $validated['assigned_to'],
            'request_id'        => $serviceRequest->request_id,
            'message'           => "New task assigned: {$serviceRequest->reference_number} ({$serviceRequest->title}).",
            'notification_type' => 'In-App',
        ]);

        $this->smsGateway->send(
            (string) ($tanod->contact_number ?? ''),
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
            'remarks'     => 'required_if:status,Unable to Complete|nullable|string|max:1000',
            'after_photo' => 'nullable|file|image|mimes:jpeg,png,jpg|mimetypes:image/jpeg,image/png|max:2048',
        ], [
            'remarks.required_if' => 'Please provide field assessment remarks explaining why this task is Unable to Complete (BR-09).',
        ]);

        $previousStatus = $serviceRequest->status;
        $role = Auth::user()->role->role_name ?? '';
        if ($role === 'Tanod / Crew') {
            $latestAssignment = $serviceRequest->assignments()
                ->orderByDesc('assigned_at')
                ->orderByDesc('assignment_id')
                ->first();

            if (! $latestAssignment || (int) $latestAssignment->assigned_to !== (int) Auth::id()) {
                abort(403, 'You can only update field tasks assigned to you.');
            }

            if (in_array($previousStatus, self::LOCKED_STATUSES, true)) {
                return back()->withErrors(['status' => "Ticket {$serviceRequest->reference_number} is already locked ({$previousStatus}) and cannot be modified."]);
            }

            if (! in_array($validated['status'], self::TANOD_ALLOWED_STATUSES, true)) {
                abort(403, 'Field responders can only mark tasks as In Progress, Unable to Complete, or Resolved.');
            }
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
                'file_name'       => $this->sanitizeUploadedFileName($file->getClientOriginalName()),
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

        if ($validated['status'] === 'Unable to Complete') {
            $escalationMessage = "Escalation Alert (BR-09): {$serviceRequest->reference_number} was marked Unable to Complete. Please review and reassign.";
            $assignedById = $serviceRequest->assignments()
                ->latest('assignment_id')
                ->first()?->assigned_by;

            $recipientStaffIds = $assignedById !== null
                ? collect([(int) $assignedById])
                : User::whereHas('role', fn ($q) => $q->where('role_name', 'Barangay Staff'))
                    ->where('account_status', 'Active')
                    ->pluck('id');

            foreach ($recipientStaffIds as $staffId) {
                Notification::create([
                    'user_id'           => $staffId,
                    'request_id'        => $serviceRequest->request_id,
                    'message'           => $escalationMessage,
                    'notification_type' => 'In-App',
                ]);
            }
        }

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
        if ((int) $notification->user_id !== (int) Auth::id()) {
            abort(403, 'Unauthorized access.');
        }

        $notification->update(['is_read' => true]);

        return back();
    }

    public function track(Request $request)
    {
        $rawRef = $request->query('ref');
        if ($rawRef !== null && ! is_string($rawRef)) {
            $request->query->remove('ref');
            $rawRef = null;
        }

        $ticket = null;
        $ref = is_string($rawRef) ? trim($rawRef) : '';
        if ($ref !== '' && mb_strlen($ref) <= 50) {
            $ticket = ServiceRequest::with([
                'category',
                'attachments',
                'statusHistory.updatedBy.role',
                'notifications' => fn ($query) => $query
                    ->orderByDesc('created_at')
                    ->orderByDesc('notification_id'),
            ])
                ->where('reference_number', $ref)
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

        $defaultPassword = Str::password(16);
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

            // Mark pre-provisioned personnel accounts as verified and require password rotation on first sign-in.
            $user->forceFill([
                'email_verified_at'    => now(),
                'must_change_password' => true,
            ])->save();

            AuditLog::create([
                'user_id' => Auth::id(),
                'action'  => 'PERSONNEL_INVITED',
                'details' => "Invited {$user->email} as {$role->role_name}.",
            ]);

            return $user;
        });

        try {
            Mail::to($user->email)->send(
                new PersonnelInvitationMail($user->name, $user->email, $role->role_name, $defaultPassword)
            );
        } catch (\Throwable $e) {
            Log::warning('Personnel invitation email delivery failed.', [
                'invited_user_id' => $user->id,
                'invited_email'   => $user->email,
                'role'            => $role->role_name,
                'error'           => $e->getMessage(),
            ]);

            return back()->with(
                'warning',
                "Account created for {$user->email} as {$role->role_name}, but the invitation email could not be delivered. Please check mail settings or have them use Forgot Password once email service is available."
            );
        }

        return back()->with('success', "Invitation sent to {$user->email} as {$role->role_name}.");
    }

    /**
     * Enforce OTP verification and Active account status on routes without role middleware.
     */
    private function enforceActiveVerifiedAccount(Request $request): ?RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized access.');
        }

        if ($user->email_verified_at === null && $user->otp_code !== null) {
            return redirect()->route('otp.notice');
        }

        if ($user->account_status !== 'Active' && $user->account_status !== 'Pending Approval') {
            return CheckRole::logoutInactiveUser($request);
        }

        if ($user->account_status === 'Pending Approval') {
            return redirect()->route('account.pending');
        }

        return null;
    }

    /**
     * Strip path components and control characters from client-reported filenames.
     */
    private function sanitizeUploadedFileName(string $originalName): string
    {
        $base = basename(str_replace('\\', '/', $originalName));
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', '', $base) ?? 'attachment';
        $trimmed = trim($cleaned);

        return $trimmed !== '' ? mb_substr($trimmed, 0, 255) : 'attachment';
    }
}
