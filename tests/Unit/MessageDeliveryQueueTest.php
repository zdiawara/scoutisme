<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\MessageController;
use App\Http\Services\MailService;
use App\Jobs\SendMessageEmail;
use App\Models\Message;
use App\Models\MessageDelivery;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class MessageDeliveryQueueTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);
        DB::purge('sqlite');

        Schema::create('messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('objet');
            $table->longText('contenu');
            $table->json('destinataires')->nullable();
            $table->json('critere')->nullable();
            $table->timestamps();
            $table->uuid('created_by')->nullable();
        });

        $migration = require base_path('database/migrations/2026_12_15_000001_create_message_deliveries_table.php');
        $migration->up();
    }

    public function test_it_queues_unique_valid_recipients_and_tracks_invalid_addresses(): void
    {
        Queue::fake();
        $message = $this->createMessage([
            ['email' => 'one@example.test', 'nom' => 'Nom', 'prenom' => 'Un'],
            ['email' => 'ONE@example.test', 'nom' => 'Nom', 'prenom' => 'Un'],
            ['email' => 'bad-address'],
        ]);

        $summary = (new MailService)->queueCampaign($message);

        $this->assertSame(['total' => 2, 'queued' => 1, 'sent' => 0, 'failed' => 1], $summary);
        $this->assertDatabaseCount('message_deliveries', 2);
        $this->assertDatabaseHas('message_deliveries', [
            'message_id' => $message->id,
            'recipient_email' => 'one@example.test',
            'status' => 'queued',
        ]);
        $this->assertDatabaseHas('message_deliveries', [
            'message_id' => $message->id,
            'recipient_email' => null,
            'status' => 'failed',
        ]);
        Queue::assertPushed(SendMessageEmail::class, 1);
    }

    public function test_it_marks_a_delivery_sent_after_successful_transport_acceptance(): void
    {
        $delivery = $this->createDelivery('recipient@example.test');
        $mailService = Mockery::mock(MailService::class);
        $mailService->shouldReceive('send')->once()->with(Mockery::on(
            fn (MessageDelivery $argument) => $argument->is($delivery)
        ));

        (new SendMessageEmail($delivery->id))->handle($mailService);

        $this->assertDatabaseHas('message_deliveries', [
            'id' => $delivery->id,
            'status' => 'sent',
            'attempts' => 1,
        ]);
    }

    public function test_it_retries_temporary_smtp_errors_and_records_the_attempt(): void
    {
        $delivery = $this->createDelivery('recipient@example.test');
        $mailService = Mockery::mock(MailService::class);
        $mailService->shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('Temporary SMTP failure', 451));

        try {
            (new SendMessageEmail($delivery->id))->handle($mailService);
            $this->fail('A temporary SMTP error must be returned to the queue for retry.');
        } catch (TransportException $exception) {
            $this->assertSame(451, $exception->getCode());
        }

        $this->assertDatabaseHas('message_deliveries', [
            'id' => $delivery->id,
            'status' => 'queued',
            'attempts' => 1,
        ]);
    }

    public function test_it_does_not_retry_permanent_smtp_rejections(): void
    {
        $delivery = $this->createDelivery('recipient@example.test');
        $mailService = Mockery::mock(MailService::class);
        $mailService->shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('Permanent SMTP rejection', 550));

        (new SendMessageEmail($delivery->id))->handle($mailService);

        $this->assertDatabaseHas('message_deliveries', [
            'id' => $delivery->id,
            'status' => 'failed',
            'attempts' => 1,
        ]);
    }

    public function test_message_details_include_delivery_counts(): void
    {
        $message = $this->createMessage([]);
        MessageDelivery::create(['message_id' => $message->id, 'recipient_email' => 'queued@example.test']);
        MessageDelivery::create([
            'message_id' => $message->id,
            'recipient_email' => 'sent@example.test',
            'status' => 'sent',
        ]);
        MessageDelivery::create([
            'message_id' => $message->id,
            'recipient_email' => 'failed@example.test',
            'status' => 'failed',
        ]);

        $resource = (new MessageController)->show($message);
        $data = $resource->toArray(Request::create('/'));

        $this->assertSame([
            'total' => 3,
            'queued' => 1,
            'sent' => 1,
            'failed' => 1,
        ], $data['delivery_summary']);
    }

    private function createMessage(array $recipients): Message
    {
        $message = new Message([
            'objet' => 'Test',
            'contenu' => '<p>Message</p>',
            'destinataires' => $recipients,
        ]);
        $message->id = (string) Str::uuid();

        Message::withoutEvents(fn () => $message->save());

        return $message;
    }

    private function createDelivery(string $email): MessageDelivery
    {
        $message = $this->createMessage([]);

        return MessageDelivery::create([
            'message_id' => $message->id,
            'recipient_email' => $email,
            'recipient_name' => 'Test Recipient',
            'status' => 'queued',
        ]);
    }
}
