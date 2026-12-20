<?php

namespace App\Jobs;

use App\Http\Services\MailService;
use App\Models\MessageDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class SendMessageEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public int $timeout = 60;

    public function __construct(public string $deliveryId) {}

    public function handle(MailService $mailService): void
    {
        $delivery = MessageDelivery::with('message')->findOrFail($this->deliveryId);

        if (in_array($delivery->status, ['sent', 'failed'], true)) {
            return;
        }

        $attempt = $this->attempts();
        $delivery->update([
            'status' => 'sending',
            'attempts' => $attempt,
            'last_error' => null,
        ]);

        try {
            $mailService->send($delivery);
        } catch (Throwable $exception) {
            $error = $this->safeError($exception, $delivery->recipient_email);
            $shouldRetry = $this->isRetryable($exception) && $attempt < $this->tries;

            $delivery->update([
                'status' => $shouldRetry ? 'queued' : 'failed',
                'last_error' => $error,
            ]);

            Log::log($shouldRetry ? 'warning' : 'error', 'Échec d’envoi du courriel', [
                'message_id' => $delivery->message_id,
                'delivery_id' => $delivery->id,
                'destinataire' => $this->maskEmail($delivery->recipient_email),
                'tentative' => $attempt,
                'nombre_tentatives' => $this->tries,
                'nouvelle_tentative' => $shouldRetry,
                'erreur' => $error,
            ]);

            if ($shouldRetry) {
                throw $exception;
            }

            return;
        }

        $delivery->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        Log::info('Courriel accepté par le transport', [
            'message_id' => $delivery->message_id,
            'delivery_id' => $delivery->id,
            'destinataire' => $this->maskEmail($delivery->recipient_email),
            'tentative' => $attempt,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $delivery = MessageDelivery::find($this->deliveryId);

        if (! $delivery || $delivery->status === 'sent') {
            return;
        }

        $error = $exception
            ? $this->safeError($exception, $delivery->recipient_email)
            : 'Le traitement de la tâche a échoué.';

        $delivery->update([
            'status' => 'failed',
            'last_error' => $error,
        ]);

        Log::error('Échec définitif du traitement du courriel', [
            'message_id' => $delivery->message_id,
            'delivery_id' => $delivery->id,
            'destinataire' => $this->maskEmail($delivery->recipient_email),
            'erreur' => $error,
        ]);
    }

    private function isRetryable(Throwable $exception): bool
    {
        if (! $exception instanceof TransportExceptionInterface) {
            return false;
        }

        $code = (int) $exception->getCode();

        return $code === 0 || ($code >= 400 && $code < 500);
    }

    private function safeError(Throwable $exception, ?string $email): string
    {
        return $email
            ? str_ireplace($email, $this->maskEmail($email), $exception->getMessage())
            : $exception->getMessage();
    }

    private function maskEmail(?string $email): ?string
    {
        if (! $email || ! str_contains($email, '@')) {
            return $email;
        }

        [$localPart, $domain] = explode('@', $email, 2);

        return substr($localPart, 0, 1).'***@'.$domain;
    }
}
