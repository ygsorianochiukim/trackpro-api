<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StorefrontContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_inquiry_mail_uses_the_configured_recipient_and_customer_reply_address(): void
    {
        config(['mail.inquiry_to' => 'sales@example.com']);
        $payload = [
            'subject' => 'Quote request',
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'phone' => '0917',
            'message' => 'Please quote two devices.',
            'to' => 'other@example.com',
        ];

        $this->postJson('/api/inquiries', $payload)->assertOk()->assertJsonPath('success', true);
        $this->postJson('/api/inquiries', $payload + ['botcheck' => 'on'])->assertOk();

        $sent = Mail::getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $message = $sent->first()->getOriginalMessage();
        $this->assertSame('sales@example.com', $message->getTo()[0]->getAddress());
        $this->assertSame('ana@example.com', $message->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString('Please quote two devices.', $message->getTextBody());
    }

    public function test_admin_can_publish_and_remove_a_photo_for_an_existing_review(): void
    {
        $path = '/api/admin/review-photos/jomar-r';
        $photo = 'media/review.jpg';
        $this->putJson($path, ['image' => $photo])->assertUnauthorized();

        $admin = User::factory()->create()->createToken('admin', ['admin'])->plainTextToken;
        $this->withToken($admin)->putJson($path, ['image' => 'media/review.mp4'])->assertUnprocessable();
        $this->withToken($admin)->putJson($path, ['image' => $photo])->assertOk();
        $this->getJson('/api/review-photos')->assertOk()->assertJsonPath('data.jomar-r.image', $photo);
        $this->withToken($admin)->putJson($path, ['image' => null])->assertOk();
        $this->getJson('/api/review-photos')->assertOk()->assertJsonMissingPath('data.jomar-r');
    }
}
