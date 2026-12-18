<?php

use App\Http\Controllers\GuestEmailController;
use App\Http\Requests\RegisterRequest;
use App\Jobs\SendConfirmation;
use App\Models\Registration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');
Route::post('/register', function (RegisterRequest $request) {
    try {
        $r = DB::transaction(function () use ($request) {
            $r = Registration::create(['first_name' => trim($request->validated('name')), 'last_name' => '', 'email' => $request->validated('email'), 'phone' => $request->validated('phone'), 'country' => '', 'attendees' => 1, 'note' => $request->validated('prayer_request')] + ['reference' => 'MTW26-'.strtoupper(bin2hex(random_bytes(6)))]);

            return $r;
        });
    } catch (UniqueConstraintViolationException $e) {
        return back()->withErrors(['email' => 'This email is already registered.'])->withInput();
    }
    try {
        $r->forceFill(['email_status' => 'queued'])->save();
        SendConfirmation::dispatch($r->id);
    } catch (Throwable $e) {
        $r->forceFill(['email_status' => 'failed'])->save();
        report($e);
    }
    $request->session()->put('registration_id', $r->id);

    return redirect('/confirmation');
})->middleware('throttle:5,1');
Route::get('/confirmation', function (Request $request) {
    abort_unless($request->session()->has('registration_id'), 403);

    return view('confirmation', ['r' => Registration::findOrFail($request->session()->get('registration_id'))]);
});
Route::view('/login', 'login')->name('login');
Route::post('/login', function (Request $r) {
    $v = $r->validate(['email' => 'required|email', 'password' => 'required']);
    if (! Auth::attempt($v)) {
        return back()->withErrors(['email' => 'Invalid credentials.']);
    }$r->session()->regenerate();

    return redirect()->intended('/admin');
})->middleware('throttle:5,1');
Route::post('/logout', function (Request $r) {
    Auth::logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect('/');
});
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', function (Request $r) {
        abort_unless($r->user()->is_admin, 403);
        $r->validate(['search' => 'nullable|string|max:100', 'checked' => 'nullable|in:yes,no', 'date' => 'nullable|date_format:Y-m-d', 'prayer' => 'nullable|in:yes']);
        $q = Registration::query();
        if ($r->input('prayer') === 'yes') {
            $q->whereNotNull('note')->where('note', '!=', '');
        }
        if ($s = $r->input('search')) {
            $q->where(fn ($q) => $q->where('first_name', 'like', "%$s%")->orWhere('last_name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('reference', 'like', "%$s%"));
        }if (in_array($r->input('checked'), ['yes', 'no'])) {
            $r->checked === 'yes' ? $q->whereNotNull('checked_in_at') : $q->whereNull('checked_in_at');
        }if ($r->filled('date')) {
            $r->validate(['date' => 'date_format:Y-m-d']);
            $q->whereDate('created_at', $r->date);
        }

        return response()->view('admin', ['rows' => $q->latest()->paginate(20)->withQueryString(), 'total' => Registration::count(), 'attendees' => Registration::sum('attendees'), 'checked' => Registration::whereNotNull('checked_in_at')->sum('attendees'), 'prayers' => Registration::whereNotNull('note')->where('note', '!=', '')->count(), 'today' => Registration::whereDate('created_at', today())->count(), 'queued' => Registration::where('email_status', 'queued')->count(), 'failed' => Registration::where('email_status', 'failed')->count()])->header('Cache-Control', 'private, no-store');
    });
    Route::get('/export', function (Request $r) {
        abort_unless($r->user()->is_admin, 403);

        return response()->streamDownload(function () {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['Reference', 'First name', 'Last name', 'Email', 'Phone', 'Country', 'Attendees', 'Checked in']);
            foreach (Registration::cursor() as $r) {
                $row = [$r->reference, $r->first_name, $r->last_name, $r->email, $r->phone, $r->country, $r->attendees, $r->checked_in_at?->toIso8601String()];
                fputcsv($f, array_map(fn ($v) => preg_match('/^[\s]*[=+@-]/u', (string) $v) ? "'".$v : $v, $row));
            }fclose($f);
        }, 'mtw-registrations.csv', ['Content-Type' => 'text/csv', 'Cache-Control' => 'no-store']);
    });
    Route::get('/pass/{registration:reference}', function (Request $r, Registration $registration) {
        abort_unless($r->user()->is_admin, 403);

        return response()->view('detail', ['r' => $registration])->header('Cache-Control', 'private, no-store');
    });
    Route::get('/emails', [GuestEmailController::class, 'index']);
    Route::post('/emails', [GuestEmailController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/emails/{campaign}', [GuestEmailController::class, 'show']);
    Route::post('/emails/{campaign}/send', [GuestEmailController::class, 'send'])->middleware('throttle:3,1');
    Route::get('/{registration}', function (Request $r, Registration $registration) {
        abort_unless($r->user()->is_admin, 403);

        return response()->view('detail', ['r' => $registration])->header('Cache-Control', 'private, no-store');
    });
    Route::post('/{registration}/check-in', function (Request $r, Registration $registration) {
        abort_unless($r->user()->is_admin, 403);
        $r->validate(['undo' => 'nullable|boolean']);
        $registration->forceFill(['checked_in_at' => $r->boolean('undo') ? null : now()])->save();

        return back()->with('success', 'Check-in updated.');
    });
});
