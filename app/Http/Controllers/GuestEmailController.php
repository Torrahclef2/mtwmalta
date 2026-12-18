<?php

namespace App\Http\Controllers;

use App\Jobs\SendGuestUpdate;
use App\Models\GuestEmail;
use App\Models\GuestEmailRecipient;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuestEmailController extends Controller
{
    private function guard(Request $r): void
    {
        abort_unless($r->user()->is_admin, 403);
    }

    public function index(Request $r)
    {
        $this->guard($r);

        return response()->view('admin-emails', ['count' => Registration::where('status', 'registered')->count(), 'campaigns' => GuestEmail::withCount(['recipients', 'recipients as sent_count' => fn ($q) => $q->where('status', 'sent'), 'recipients as failed_count' => fn ($q) => $q->where('status', 'failed')])->latest()->paginate(10)])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $r)
    {
        $this->guard($r);
        $v = $r->validate(['subject' => ['required', 'string', 'max:150', 'not_regex:/[\r\n]/'], 'message' => 'required|string|max:10000']);
        $campaign = GuestEmail::create($v + ['user_id' => $r->user()->id]);

        return redirect('/admin/emails/'.$campaign->id);
    }

    public function show(Request $r, GuestEmail $campaign)
    {
        $this->guard($r);

        return response()->view('admin-email-preview', ['campaign' => $campaign, 'count' => Registration::where('status', 'registered')->count(), 'statuses' => $campaign->recipients()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')])->header('Cache-Control', 'private, no-store');
    }

    public function send(Request $r, GuestEmail $campaign)
    {
        $this->guard($r);
        $r->validate(['confirm' => 'accepted']);
        $ids = DB::transaction(function () use ($campaign) {
            $locked = GuestEmail::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            if ($locked->queued_at) {
                return [];
            } $ids = [];
            foreach (Registration::where('status', 'registered')->select('id')->cursor() as $registration) {
                $ids[] = $locked->recipients()->create(['registration_id' => $registration->id])->id;
            }abort_if(! $ids, 422, 'There are no registered guests to email.');
            $locked->forceFill(['queued_at' => now()])->save();

            return $ids;
        });
        foreach ($ids as $id) {
            try {
                SendGuestUpdate::dispatch($id);
            } catch (\Throwable $e) {
                GuestEmailRecipient::whereKey($id)->update(['status' => 'failed']);
                report($e);
            }
        }

return redirect('/admin/emails/'.$campaign->id)->with('success',$ids ? 'Email processing started. See recipient statuses below.' : 'This message has already been submitted.');
    }
}
