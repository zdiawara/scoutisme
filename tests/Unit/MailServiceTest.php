<?php

namespace Tests\Unit;

use App\Http\Services\MailService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailServiceTest extends TestCase
{
    public function test_it_sends_each_recipient_separately_and_returns_totals(): void
    {
        Mail::shouldReceive('html')->twice();
        Log::shouldReceive('info')->times(3);

        $result = (new MailService)->send('Objet', '<p>Contenu</p>', [
            ['email' => 'premier@example.test', 'nom' => 'Nom', 'prenom' => 'Un'],
            ['email' => 'second@example.test', 'nom' => 'Nom', 'prenom' => 'Deux'],
        ], 'message-id');

        $this->assertSame(['total' => 2, 'sent' => 2, 'failed' => 0], $result);
    }

    public function test_it_retries_a_failed_recipient_and_continues_the_campaign(): void
    {
        $attempts = 0;
        Mail::shouldReceive('html')
            ->times(4)
            ->andReturnUsing(function ($content, $callback) use (&$attempts) {
                if ($attempts++ < 3) {
                    throw new \RuntimeException('SMTP rejection');
                }
            });
        Log::shouldReceive('warning')->twice();
        Log::shouldReceive('error')->once();
        Log::shouldReceive('info')->twice();

        $result = (new MailService)->send('Objet', '<p>Contenu</p>', [
            ['email' => 'first@example.test'],
            ['email' => 'second@example.test'],
        ]);

        $this->assertSame(['total' => 2, 'sent' => 1, 'failed' => 1], $result);
    }

    public function test_it_counts_invalid_addresses_as_failures_without_sending(): void
    {
        Mail::shouldReceive('html')->never();
        Log::shouldReceive('warning')->once();
        Log::shouldReceive('info')->once();

        $result = (new MailService)->send('Objet', '<p>Contenu</p>', [
            ['email' => 'not-an-email'],
        ]);

        $this->assertSame(['total' => 1, 'sent' => 0, 'failed' => 1], $result);
    }

    public function test_it_sends_a_duplicate_address_only_once(): void
    {
        Mail::shouldReceive('html')->once();
        Log::shouldReceive('info')->twice();

        $result = (new MailService)->send('Objet', '<p>Contenu</p>', [
            ['email' => 'same@example.test', 'nom' => 'Nom', 'prenom' => 'Un'],
            ['email' => 'same@example.test', 'nom' => 'Nom', 'prenom' => 'Un'],
        ]);

        $this->assertSame(['total' => 1, 'sent' => 1, 'failed' => 0], $result);
    }
}
