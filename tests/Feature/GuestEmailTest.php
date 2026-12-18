<?php

namespace Tests\Feature;

use App\Jobs\SendGuestUpdate;
use App\Mail\GuestUpdate;
use App\Models\GuestEmail;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GuestEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function admin()
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function guest()
    {
        return Registration::create(['reference' => 'MTW26-TEST123', 'first_name' => 'Ada', 'last_name' => '', 'email' => 'ada@example.com', 'phone' => '123', 'country' => '', 'attendees' => 1, 'note' => 'Private prayer']);
    }

    public function test_composer_is_admin_only(): void
    {
        $this->get('/admin/emails')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/emails')->assertForbidden();
        $this->post('/admin/emails', ['subject' => 'Hello', 'message' => 'Update'])->assertForbidden();
    }

    public function test_draft_preview_confirmation_and_duplicate_submission(): void
    {
        Queue::fake();
        $this->guest();
        $this->actingAs($this->admin())->get('/admin/emails')->assertOk();
        $this->post('/admin/emails', ['subject' => 'Venue update', 'message' => 'See you soon <script>alert(1)</script>'])->assertRedirect();
        $c = GuestEmail::first();
        Queue::assertNothingPushed();
        $this->get('/admin/emails/'.$c->id)->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('Private prayer');
        $this->post('/admin/emails/'.$c->id.'/send')->assertSessionHasErrors('confirm');
        $this->post('/admin/emails/'.$c->id.'/send', ['confirm' => 1])->assertRedirect();
        Queue::assertPushed(SendGuestUpdate::class, 1);
        $this->assertSame(1, $c->recipients()->count());
        $this->post('/admin/emails/'.$c->id.'/send', ['confirm' => 1]);
        Queue::assertPushed(SendGuestUpdate::class, 1);
        $this->get('/admin/emails/'.$c->id)->assertSee('Delivery progress');
    }

    public function test_delivery_tracks_recipient_and_does_not_repeat_sent_email(): void
    {
        Mail::fake();
        $r = $this->guest();
        $c = GuestEmail::create(['user_id' => $this->admin()->id, 'subject' => 'Event update', 'message' => 'Welcome']);
        $recipient = $c->recipients()->create(['registration_id' => $r->id]);
        $job = new SendGuestUpdate($recipient->id);
        $job->handle();
        $job->handle();
        Mail::assertSent(GuestUpdate::class, 1);
        $this->assertSame('sent', $recipient->fresh()->status);
        $recipient->update(['status' => 'queued']);
        $job->failed(new \RuntimeException('Failure'));
        $this->assertSame('failed', $recipient->fresh()->status);
    }

    public function test_message_validation_and_empty_audience(): void
    {
        Queue::fake();
        $this->actingAs($this->admin())->post('/admin/emails', ['subject' => "bad\r\nheader", 'message' => 'hi'])->assertSessionHasErrors('subject');
        $this->post('/admin/emails', ['subject' => 'Hi', 'message' => ''])->assertSessionHasErrors('message');
        $this->post('/admin/emails', ['subject' => 'Hi', 'message' => 'Welcome']);
        $this->post('/admin/emails/'.GuestEmail::first()->id.'/send', ['confirm' => 1])->assertStatus(422);
        Queue::assertNothingPushed();
    }

    public function test_branded_message_renders_without_private_details(): void
    {
        $r = $this->guest();
        $c = GuestEmail::create(['user_id' => $this->admin()->id, 'subject' => 'Event update', 'message' => 'See you soon']);
        $html = (new GuestUpdate($c, $r))->render();
        $this->assertStringContainsString('See you soon', $html);
        $this->assertStringContainsString('Hello Ada', $html);
        $this->assertStringNotContainsString('Private prayer',$html);
    }
}
