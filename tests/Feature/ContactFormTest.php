<?php

namespace Tests\Feature;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function validPayload(): array
    {
        return [
            'name' => 'Jane Doe',
            'email' => 'Jane@Example.com',
            'phone' => '+1 555 000 0000',
            'subject' => 'New Laravel application',
            'budget' => 'PKR 20,000 - 40,000',
            'message' => 'I would like to build a Laravel application with a dashboard and reports.',
        ];
    }

    public function test_contact_page_renders_the_form(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();
        $response->assertSee('<form', false);
        $response->assertSee('name="_token"', false);
        $response->assertSeeText('Send message');
        $response->assertSeeText('Your Budget Range');
        $response->assertSee('placeholder="e.g. PKR 20,000 - 40,000"', false);
        $response->assertDontSee('<select id="budget"', false);
    }

    public function test_home_page_embeds_the_contact_form(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('action="'.route('contact.store').'"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSeeText('Send message');
        $response->assertSee('name="message"', false);
    }

    public function test_a_valid_submission_is_stored_and_confirmed(): void
    {
        $response = $this->post(route('contact.store'), $this->validPayload());

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('contact_status', 'Thanks, Jane Doe. Your message has been received.');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'subject' => 'New Laravel application',
            'budget' => 'PKR 20,000 - 40,000',
            'notified_owner' => false,
        ]);
    }

    public function test_no_email_is_claimed_when_no_recipient_is_configured(): void
    {
        Mail::fake();

        $this->post(route('contact.store'), $this->validPayload())
            ->assertSessionHas('contact_status', 'Thanks, Jane Doe. Your message has been received.');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_the_owner_is_notified_when_a_recipient_is_configured(): void
    {
        Mail::fake();
        config(['portfolio.contact.notify_email' => 'owner@example.com']);

        $this->post(route('contact.store'), $this->validPayload())
            ->assertSessionHas('contact_status', 'Thanks, Jane Doe. Your message has been received and a notification has been sent.');

        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo('owner@example.com'));

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'jane@example.com',
            'notified_owner' => true,
        ]);
    }

    public function test_required_fields_are_validated(): void
    {
        $response = $this->post(route('contact.store'), []);

        $response->assertSessionHasErrors(['name', 'email', 'subject', 'message']);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_the_message_minimum_length_is_enforced(): void
    {
        $response = $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'message' => 'Too short.',
        ]);

        $response->assertSessionHasErrors('message');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_an_invalid_phone_number_is_rejected(): void
    {
        $response = $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'phone' => 'call me maybe',
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_a_free_text_budget_is_stored_and_normalised(): void
    {
        $response = $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'budget' => '  PKR   50,000 -  80,000  ',
        ]);

        $response->assertRedirect(route('contact'));

        $this->assertDatabaseHas('contact_messages', [
            'budget' => 'PKR 50,000 - 80,000',
        ]);

        $message = ContactMessage::query()->firstOrFail();

        $this->assertSame('PKR 50,000 - 80,000', $message->budget);
        $this->assertSame('PKR 50,000 - 80,000', $message->budgetLabel());
    }

    public function test_a_free_text_budget_accepts_any_currency_and_format(): void
    {
        $response = $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'budget' => '$100 - $300',
        ]);

        $response->assertRedirect(route('contact'));

        $this->assertDatabaseHas('contact_messages', [
            'budget' => '$100 - $300',
        ]);
    }

    public function test_a_negotiable_budget_phrase_is_accepted(): void
    {
        $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'budget' => 'Flexible / Negotiable',
        ])->assertRedirect(route('contact'));

        $this->assertDatabaseHas('contact_messages', [
            'budget' => 'Flexible / Negotiable',
        ]);
    }

    public function test_an_empty_optional_budget_is_stored_as_null(): void
    {
        $response = $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'budget' => '   ',
        ]);

        $response->assertRedirect(route('contact'));
        $this->assertDatabaseHas('contact_messages', [
            'email' => 'jane@example.com',
            'budget' => null,
        ]);
    }

    public function test_a_legacy_custom_budget_submission_is_still_supported(): void
    {
        $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'budget' => 'custom',
            'custom_budget' => 'PKR 50,000 - 80,000',
        ])->assertRedirect(route('contact'));

        $this->assertDatabaseHas('contact_messages', [
            'budget' => 'PKR 50,000 - 80,000',
        ]);
    }

    public function test_an_overlong_budget_is_rejected(): void
    {
        $response = $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'budget' => str_repeat('9', 41),
        ]);

        $response->assertSessionHasErrors('budget');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_a_budget_with_markup_is_rejected(): void
    {
        $response = $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'budget' => '<script>alert(1)</script>',
        ]);

        $response->assertSessionHasErrors('budget');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_budget_text_is_preserved_when_another_field_fails(): void
    {
        $response = $this->from(route('contact'))->post(route('contact.store'), [
            ...$this->validPayload(),
            'budget' => 'PKR 50,000 - 80,000',
            'message' => 'Too short.',
        ]);

        $response->assertSessionHasErrors('message');

        $this->assertSame('PKR 50,000 - 80,000', session('_old_input.budget'));
    }

    public function test_custom_budget_is_visible_in_the_admin_message_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $message = ContactMessage::query()->create([
            'name' => 'Custom Budget',
            'email' => 'custom@example.com',
            'subject' => 'A custom range',
            'budget' => 'PKR 50,000 - 80,000',
            'message' => 'A message with a custom budget range.',
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($admin)
            ->get('/admin/messages/'.$message->id)
            ->assertOk()
            ->assertSeeText('PKR 50,000 - 80,000');

        $this->get(route('admin.messages.index'))
            ->assertOk()
            ->assertSeeText('PKR 50,000 - 80,000');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('PKR 50,000 - 80,000');
    }

    public function test_custom_budget_is_rendered_in_the_notification_email(): void
    {
        $message = ContactMessage::query()->create([
            'name' => 'Custom Budget',
            'email' => 'custom@example.com',
            'subject' => 'A custom range',
            'budget' => 'PKR 50,000 - 80,000',
            'message' => 'A message with a custom budget range.',
            'ip_address' => '127.0.0.1',
        ]);

        $html = (new ContactMessageReceived($message))->render();

        $this->assertStringContainsString('PKR 50,000 - 80,000', $html);
    }

    public function test_the_honeypot_blocks_spam_without_storing_it(): void
    {
        $response = $this->post(route('contact.store'), [
            ...$this->validPayload(),
            'website' => 'https://spam.example',
        ]);

        $response->assertSessionHasErrors('website');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_the_contact_form_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post(route('contact.store'), $this->validPayload())->assertRedirect(route('contact'));
        }

        $this->post(route('contact.store'), $this->validPayload())->assertStatus(429);

        $this->assertDatabaseCount('contact_messages', 3);
    }
}
