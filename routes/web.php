<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceRequestController;
use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    try {
        $totalRequests = ServiceRequest::count();
        $resolvedRequests = ServiceRequest::where('status', 'Resolved')->count();
    } catch (\Throwable) {
        $totalRequests = 0;
        $resolvedRequests = 0;
    }

    return view('welcome', compact('totalRequests', 'resolvedRequests'));
});

Route::get('/sitemap.xml', function () {
    $urls = [
        ['loc' => url('/'), 'changefreq' => 'daily', 'priority' => '1.0'],
        ['loc' => route('requests.track'), 'changefreq' => 'daily', 'priority' => '0.8'],
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

    foreach ($urls as $entry) {
        $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml .= "    <url>\n";
        $xml .= "        <loc>{$loc}</loc>\n";
        $xml .= "        <changefreq>{$entry['changefreq']}</changefreq>\n";
        $xml .= "        <priority>{$entry['priority']}</priority>\n";
        $xml .= "    </url>\n";
    }

    $xml .= '</urlset>';

    return response($xml, 200, [
        'Content-Type' => 'application/xml',
    ]);
})->name('sitemap');

Route::get('/track', [ServiceRequestController::class, 'track'])
    ->middleware('throttle:30,1')
    ->name('requests.track');

Route::get('/dashboard', [DashboardController::class, 'redirectByRole'])
    ->middleware(['auth', 'verified', 'active.verified', 'password.changed'])
    ->name('dashboard');

Route::middleware(['auth', 'active.verified', 'password.changed'])->group(function () {

    Route::get('/official/export-csv', [DashboardController::class, 'exportCsv'])
        ->middleware('role:Barangay Official,Administrator')->name('official.exportCsv');

    Route::patch('/admin/users/{user}', [AdminController::class, 'updateUser'])
        ->middleware('role:Administrator')->name('admin.users.update');
    Route::delete('/admin/users/{user}', [AdminController::class, 'destroyUser'])
        ->middleware('role:Administrator')->name('admin.users.destroy');
    Route::post('/admin/users/{id}/restore', [AdminController::class, 'restoreUser'])
        ->whereNumber('id')
        ->middleware('role:Administrator')->name('admin.users.restore');
    Route::delete('/admin/users/{id}/force', [AdminController::class, 'forceDeleteUser'])
        ->whereNumber('id')
        ->middleware('role:Administrator')->name('admin.users.forceDelete');
    Route::patch('/admin/categories/{category}/toggle', [AdminController::class, 'toggleCategory'])
        ->middleware('role:Administrator')->name('admin.categories.toggle');
    Route::post('/admin/maintenance/toggle', [AdminController::class, 'toggleMaintenance'])
        ->middleware('role:Administrator')->name('admin.maintenance.toggle');
    Route::post('/admin/registration/toggle', [AdminController::class, 'toggleRegistration'])
        ->middleware('role:Administrator')->name('admin.registration.toggle');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/phone/send-otp', [ProfileController::class, 'sendPhoneOtp'])
        ->middleware('throttle:6,1')
        ->name('profile.phone.send-otp');
    Route::post('/profile/phone/verify-otp', [ProfileController::class, 'verifyPhoneOtp'])
        ->middleware('throttle:6,1')
        ->name('profile.phone.verify-otp');
    Route::post('/notifications/{notification}/read', [ServiceRequestController::class, 'markNotificationRead'])
    ->name('notifications.read');
    
    Route::get('/resident/dashboard', [DashboardController::class, 'resident'])
        ->middleware('role:Resident')->name('resident.dashboard');
    Route::get('/staff/dashboard', [DashboardController::class, 'staff'])
        ->middleware('role:Barangay Staff,Administrator')->name('staff.dashboard');
    Route::patch('/staff/residents/{user}/approve', [AdminController::class, 'approveResident'])
        ->middleware('role:Barangay Staff,Administrator')->name('staff.residents.approve');
    Route::patch('/staff/residents/{user}/reject', [AdminController::class, 'rejectResident'])
        ->middleware('role:Barangay Staff,Administrator')->name('staff.residents.reject');
    Route::get('/staff/residents/{user}/clearance', [AdminController::class, 'viewResidentClearance'])
        ->middleware('role:Barangay Staff,Administrator')->name('staff.residents.clearance');
    Route::post('/staff/invite-personnel', [ServiceRequestController::class, 'invitePersonnel'])
        ->middleware('role:Barangay Staff,Administrator')->name('staff.invitePersonnel');
    Route::get('/tanod/dashboard', [DashboardController::class, 'tanod'])
        ->middleware('role:Tanod / Crew')->name('tanod.dashboard');
    Route::get('/official/dashboard', [DashboardController::class, 'official'])
        ->middleware('role:Barangay Official,Administrator')->name('official.dashboard');
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->middleware('role:Administrator')->name('admin.dashboard');

        
    Route::get('/requests', [ServiceRequestController::class, 'index'])
        ->middleware('role:Resident,Barangay Staff,Tanod / Crew,Administrator')->name('requests.index');
    Route::post('/requests', [ServiceRequestController::class, 'store'])->name('requests.store');
    Route::post('/requests/{serviceRequest}/assign', [ServiceRequestController::class, 'assign'])
        ->middleware('role:Barangay Staff,Administrator')->name('requests.assign');
    Route::patch('/requests/{serviceRequest}/status', [ServiceRequestController::class, 'updateStatus'])
        ->middleware('role:Administrator,Barangay Staff,Tanod / Crew')->name('requests.updateStatus');
});

require __DIR__.'/auth.php';
