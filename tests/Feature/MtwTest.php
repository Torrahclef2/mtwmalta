<?php

namespace Tests\Feature;

use App\Jobs\SendConfirmation;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationPass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MtwTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return ['name' => 'Ada', 'email' => 'ADA@example.com', 'phone' => '+35612345678'];
    }

    public function test_registration_and_confirmation(): void
    {
        Queue::fake();
        $this->get('/')->assertOk();
        $this->get('/confirmation')->assertForbidden();
        $this->post('/register', $this->data())->assertRedirect('/confirmation');
        $r = Registration::first();
        $this->assertSame('ada@example.com', $r->email);
        $this->assertSame('Ada', $r->first_name);
        $this->assertSame(1, (int) $r->attendees);
        $this->assertNull($r->note);
        $this->assertStringStartsWith('MTW26-', $r->reference);
        Queue::assertPushed(SendConfirmation::class);
        $this->get('/confirmation')->assertOk()->assertSee($r->reference);
        $this->post('/register', $this->data())->assertSessionHasErrors('email');
        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_validation_and_honeypot(): void
    {
        $this->post('/register', [])->assertSessionHasErrors(['email', 'name', 'phone']);
        $this->post('/register', $this->data() + ['website' => 'spam'])->assertSessionHasErrors('website');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_optional_prayer_request_is_saved_and_limited(): void
    {
        Queue::fake();
        $this->post('/register', $this->data() + ['prayer_request' => 'Please pray for peace.'])->assertRedirect('/confirmation');
        $this->assertSame('Please pray for peace.', Registration::first()->note);
        $data = $this->data();
        $data['email'] = 'another@example.com';
        $this->post('/register', $data + ['prayer_request' => str_repeat('a', 2001)])->assertSessionHasErrors('prayer_request');
    }

    public function test_reference_uniqueness(): void
    {
        Queue::fake();
        $this->post('/register', $this->data());
        $d = $this->data();
        $d['email'] = 'second@example.com';
        $this->post('/register', $d);
        $this->assertSame(2, Registration::distinct()->count('reference'));
    }

    public function test_email_contains_embedded_qr_and_plain_text_and_updates_status(): void
    {
        Queue::fake();
        $this->post('/register', $this->data());
        $r = Registration::first();
        config(['mail.default' => 'array']);
        $mailer = app('mailer');
        (new SendConfirmation($r->id))->handle();
        $this->assertSame('sent', $r->fresh()->email_status);
        $sent = $mailer->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertStringContainsString('YOUR EVENT PASS', $sent->getHtmlBody());
        $this->assertStringContainsString($r->reference, $sent->getTextBody());
        $this->assertStringContainsString(config('mtw.venue'), $sent->getHtmlBody());
        $this->assertStringNotContainsString('prayer_request', $sent->getHtmlBody());
        $images = collect($sent->getAttachments());
        $qr = $images->first(fn ($part) => $part->getFilename() === 'mtw-event-pass.png');
        $this->assertNotNull($qr);
        $this->assertSame('inline', $qr->getDisposition());
        $this->assertStringStartsWith("\x89PNG", base64_decode($qr->bodyToString()));
    }

    public function test_qr_pass_requires_an_authorised_admin(): void
    {
        Queue::fake();
        $this->post('/register', $this->data());
        $r = Registration::first();
        $url = app(RegistrationPass::class)->url($r);
        $this->assertStringNotContainsString($r->email, $url);
        $this->get($url)->assertRedirect('/login');
        $u = User::factory()->create();
        $this->actingAs($u)->get($url)->assertForbidden();
        $u->forceFill(['is_admin' => true])->save();
        $this->get($url)->assertOk()->assertSee($r->reference);
        $this->assertNull($r->fresh()->checked_in_at);
    }

    public function test_admin_authorization(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $u = User::factory()->create();
        $this->actingAs($u)->get('/admin')->assertForbidden();
        $this->get('/admin/export')->assertForbidden();
    }

    public function test_dashboard_search_filters_checkin_export(): void
    {
        Queue::fake();
        $this->post('/register', $this->data());
        $r = Registration::first();
        $u = User::factory()->create();
        $u->forceFill(['is_admin' => true])->save();
        $this->actingAs($u)->get('/admin')->assertOk()->assertSee('Ada');
        $this->get('/admin?search=missing')->assertDontSee('ADA@example.com')->assertSee('No registrations found');
        $this->get('/admin?checked=yes')->assertSee('No registrations found');
        $this->get('/admin?date='.now()->toDateString())->assertSee('Ada');
        $this->get('/admin/'.$r->id)->assertOk();
        $this->post('/admin/'.$r->id.'/check-in')->assertRedirect();
        $this->assertNotNull($r->fresh()->checked_in_at);
        $this->post('/admin/'.$r->id.'/check-in', ['undo' => 1]);
        $this->assertNull($r->fresh()->checked_in_at);
        $this->get('/admin/export')->assertOk()->assertDownload('mtw-registrations.csv');
        Registration::insert(array_map(fn ($i) => ['reference' => 'MTW26-'.$i, 'first_name' => 'Guest', 'last_name' => 'Test', 'email' => "guest$i@example.com", 'phone' => '123', 'country' => 'Malta', 'attendees' => 1, 'created_at' => now(), 'updated_at' => now()], range(1, 21)));
        $this->get('/admin?page=2')->assertOk()->assertSee('page=1', false);
    }
}
