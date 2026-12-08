<?php

namespace App\Http\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MailService
{
    private const MAX_ATTEMPTS = 3;

    public function send($titre, $content, array $destinataires, ?string $messageId = null): array
    {
        $destinataires = $this->uniqueRecipients($destinataires);
        $result = [
            'total' => count($destinataires),
            'sent' => 0,
            'failed' => 0,
        ];

        foreach ($destinataires as $index => $destinataire) {
            $email = is_array($destinataire) ? ($destinataire['email'] ?? null) : null;

            if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $result['failed']++;

                Log::warning('Courriel ignoré : adresse destinataire invalide', [
                    'message_id' => $messageId,
                    'destinataire_index' => $index,
                    'destinataire_type' => get_debug_type($destinataire),
                ]);

                continue;
            }

            $destinataireMasque = $this->maskEmail($email);
            $attempt = 0;

            try {
                retry(self::MAX_ATTEMPTS, function () use (
                    &$attempt,
                    $destinataire,
                    $index,
                    $email,
                    $titre,
                    $content,
                    $messageId,
                    $destinataireMasque
                ) {
                    $attempt++;

                    try {
                        Mail::html($content, function (\Illuminate\Mail\Message $messageBuilder) use ($destinataire, $email, $titre) {
                            $nom = trim(($destinataire['nom'] ?? '').' '.($destinataire['prenom'] ?? ''));

                            $messageBuilder
                                ->from(config('mail.from.address'), config('mail.from.name'))
                                ->to($email, $nom !== '' ? $nom : null)
                                ->subject($titre);
                        });
                    } catch (Exception $exception) {
                        if ($attempt < self::MAX_ATTEMPTS) {
                            Log::warning('Échec temporaire d’envoi du courriel ; nouvelle tentative', [
                                'message_id' => $messageId,
                                'destinataire_index' => $index,
                                'destinataire' => $destinataireMasque,
                                'tentative' => $attempt,
                                'nombre_tentatives' => self::MAX_ATTEMPTS,
                                'erreur' => $this->safeExceptionMessage($exception, $email),
                            ]);
                        }

                        throw $exception;
                    }
                }, 100);

                $result['sent']++;

                Log::info('Courriel accepté par le transport', [
                    'message_id' => $messageId,
                    'destinataire_index' => $index,
                    'destinataire' => $destinataireMasque,
                    'tentatives' => $attempt,
                ]);
            } catch (Exception $exception) {
                $result['failed']++;

                Log::error('Échec définitif d’envoi du courriel', [
                    'message_id' => $messageId,
                    'destinataire_index' => $index,
                    'destinataire' => $destinataireMasque,
                    'tentatives' => $attempt,
                    'erreur' => $this->safeExceptionMessage($exception, $email),
                ]);
            }
        }

        Log::info('Envoi de campagne terminé', [
            'message_id' => $messageId,
            'total_destinataires' => $result['total'],
            'envoyes' => $result['sent'],
            'echecs' => $result['failed'],
        ]);

        return $result;
    }

    private function maskEmail(string $email): string
    {
        [$localPart, $domain] = explode('@', $email, 2);

        return substr($localPart, 0, 1).'***@'.$domain;
    }

    private function uniqueRecipients(array $destinataires): array
    {
        $seen = [];
        $unique = [];

        foreach ($destinataires as $destinataire) {
            $email = is_array($destinataire) ? ($destinataire['email'] ?? null) : null;

            if (! is_string($email)) {
                $unique[] = $destinataire;

                continue;
            }

            $key = 'email:'.$email;
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $destinataire;
        }

        return $unique;
    }

    private function safeExceptionMessage(Exception $exception, string $email): string
    {
        return str_ireplace($email, $this->maskEmail($email), $exception->getMessage());
    }
}
