<?php

namespace App\Http\Services;

use App\Jobs\SendMessageEmail;
use App\Models\Message;
use App\Models\MessageDelivery;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MailService
{
    public function queueCampaign(Message $message): array
    {
        DB::transaction(function () use ($message) {
            $seen = [];

            foreach ($message->destinataires ?? [] as $recipient) {
                $email = is_array($recipient) && is_string($recipient['email'] ?? null)
                    ? trim($recipient['email'])
                    : '';
                $nom = is_array($recipient) && is_string($recipient['nom'] ?? null)
                    ? $recipient['nom']
                    : '';
                $prenom = is_array($recipient) && is_string($recipient['prenom'] ?? null)
                    ? $recipient['prenom']
                    : '';
                $name = trim($nom.' '.$prenom);
                $valid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
                $key = strtolower($email);

                if ($valid && isset($seen[$key])) {
                    continue;
                }

                if ($valid) {
                    $seen[$key] = true;
                }

                $delivery = MessageDelivery::create([
                    'message_id' => $message->id,
                    'recipient_email' => $valid ? $email : null,
                    'recipient_name' => $name !== '' ? $name : null,
                    'status' => $valid ? 'queued' : 'failed',
                    'last_error' => $valid ? null : 'Adresse destinataire invalide.',
                ]);

                if (! $valid) {
                    Log::warning('Courriel ignoré : adresse destinataire invalide', [
                        'message_id' => $message->id,
                        'delivery_id' => $delivery->id,
                    ]);

                    continue;
                }

                SendMessageEmail::dispatch($delivery->id)->afterCommit();
            }
        });

        $counts = MessageDelivery::query()
            ->where('message_id', $message->id)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status IN ('queued', 'sending') THEN 1 ELSE 0 END) as queued")
            ->selectRaw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->first();

        $summary = [
            'total' => (int) $counts->total,
            'queued' => (int) $counts->queued,
            'sent' => (int) $counts->sent,
            'failed' => (int) $counts->failed,
        ];

        Log::info('Campagne de courriels mise en traitement', [
            'message_id' => $message->id,
            'total_destinataires' => $summary['total'],
            'en_attente' => $summary['queued'],
            'envoyes' => $summary['sent'],
            'echecs' => $summary['failed'],
        ]);

        return $summary;
    }

    public function send(MessageDelivery $delivery): void
    {
        $message = $delivery->message;
        $attachments = $message->attachments ?? [];

        Mail::html($message->contenu, function (\Illuminate\Mail\Message $mail) use ($delivery, $message, $attachments) {
            $disk = Storage::disk('local');

            $mail
                ->from(config('mail.from.address'), config('mail.from.name'))
                ->to($delivery->recipient_email, $delivery->recipient_name)
                ->subject($message->objet);

            foreach ($attachments as $attachment) {
                $path = $attachment['path'] ?? null;

                if (! is_string($path) || ! $disk->exists($path)) {
                    throw new RuntimeException('Une pièce jointe du courriel est introuvable.');
                }

                if (! $disk instanceof FilesystemAdapter) {
                    throw new RuntimeException('Le disque de stockage des pièces jointes doit être local.');
                }

                $mail->attach($disk->path($path), [
                    'as' => $attachment['name'] ?? 'piece-jointe',
                    'mime' => $attachment['mime'] ?? 'application/octet-stream',
                ]);
            }
        });
    }
}
