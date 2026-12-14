<?php

namespace Tests\Feature;

use App\Catalogue\Category;
use App\Catalogue\Product;
use App\Enquiries\Enquiry;
use App\Mail\ProductEnquiryMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

class EnquiryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeStoreResponds();
    }

    #[Test]
    public function submitting_an_enquiry_emails_the_sales_inbox(): void
    {
        Mail::fake();

        $this->postJson('/api/enquiries', $this->validPayload())
            ->assertAccepted()
            ->assertExactJson(['message' => 'Enquiry received.']);

        Mail::assertSent(ProductEnquiryMail::class, function (ProductEnquiryMail $mail): bool {
            return $mail->hasTo('sales@example.test')
                && $mail->hasReplyTo('jane@example.com', 'Jane Citizen')
                && $mail->hasSubject('Product enquiry: Mens Cotton Jacket')
                && $mail->enquiry->product->id === 3
                && $mail->enquiry->phone === '+61 400 000 000'
                && $mail->enquiry->message === 'Do you have this in large?';
        });
    }

    #[Test]
    public function phone_and_message_are_optional(): void
    {
        Mail::fake();

        $this->postJson('/api/enquiries', $this->validPayload(['phone' => '', 'message' => null]))
            ->assertAccepted();

        Mail::assertSent(ProductEnquiryMail::class, fn (ProductEnquiryMail $mail): bool => $mail->enquiry->phone === null && $mail->enquiry->message === null);
    }

    #[Test]
    #[DataProvider('invalidPayloads')]
    public function invalid_input_is_rejected_and_no_email_is_sent(array $overrides, string $field): void
    {
        Mail::fake();

        $this->postJson('/api/enquiries', $this->validPayload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        Mail::assertNothingSent();
    }

    public static function invalidPayloads(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('a', 101)], 'name'],
            'name with a line break' => [['name' => "Jane\r\nBcc: victim@example.com"], 'name'],
            'missing email' => [['email' => ''], 'email'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'phone with letters' => [['phone' => 'call me maybe'], 'phone'],
            'message too long' => [['message' => str_repeat('a', 2001)], 'message'],
            'missing product' => [['product_id' => null], 'product_id'],
            'non numeric product' => [['product_id' => 'abc'], 'product_id'],
        ];
    }

    #[Test]
    public function an_enquiry_for_a_product_that_does_not_exist_is_rejected(): void
    {
        Mail::fake();

        $this->postJson('/api/enquiries', $this->validPayload(['product_id' => 999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_id' => 'The selected product does not exist.']);

        Mail::assertNothingSent();
    }

    #[Test]
    public function a_mail_transport_failure_returns_503_and_logs_without_customer_details(): void
    {
        Mail::extend('failing', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Connection to smtp:1025 refused');
            }

            public function __toString(): string
            {
                return 'failing://';
            }
        });
        config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
        Log::spy();

        $this->postJson('/api/enquiries', $this->validPayload())
            ->assertStatus(503)
            ->assertJsonPath('message', 'We could not send your enquiry just now. Please try again in a few minutes.');

        Log::shouldHaveReceived('error')->once()->withArgs(function (string $message, array $context): bool {
            $logged = json_encode($context);

            return $message === 'Enquiry email could not be sent'
                && $context['product_id'] === 3
                && ! str_contains($logged, 'jane@example.com')
                && ! str_contains($logged, 'Jane Citizen');
        });
    }

    #[Test]
    public function enquiries_are_rate_limited_per_client(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/enquiries', $this->validPayload())->assertAccepted();
        }

        $this->postJson('/api/enquiries', $this->validPayload())->assertTooManyRequests();
        Mail::assertSentCount(5);
    }

    #[Test]
    public function customer_text_is_escaped_in_the_html_email(): void
    {
        $mail = new ProductEnquiryMail(new Enquiry(
            product: new Product(3, 'Mens Cotton Jacket', '', 5599, 'AUD', new Category('mens-clothing', "Men's clothing"), null, 4.7, 500),
            name: '<b>Jane</b>',
            email: 'jane@example.com',
            phone: null,
            message: '<script>alert(1)</script> [click](https://evil.example)',
        ));

        $html = $mail->render();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<a href', $html);
        $this->assertStringContainsString('&lt;b&gt;Jane&lt;/b&gt;', $html);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'product_id' => 3,
            'name' => 'Jane Citizen',
            'email' => 'jane@example.com',
            'phone' => '+61 400 000 000',
            'message' => 'Do you have this in large?',
        ], $overrides);
    }
}
