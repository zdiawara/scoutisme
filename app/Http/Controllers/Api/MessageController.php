<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Http\Services\MailService;
use App\Http\Services\MessageService;
use App\Models\Message;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MessageController extends Controller
{
    private const MAX_ATTACHMENTS = 5;

    private const MAX_ATTACHMENT_SIZE_KB = 10240;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Message::where('created_by', Auth::user()->id);

        if ($request->has('search')) {
            $query->where('objet', 'LIKE', '%'.$request->get('search').'%');
        }

        $result = $this->addPaging($request, $query);

        $data = $result['query']
            ->orderBy('created_at', 'desc')
            ->select([
                'messages.id',
                'messages.objet',
                DB::raw('JSON_LENGTH(messages.destinataires) as nombre_destinataires'),
                'created_at',
            ])
            ->with(['createdBy'])
            ->withCount($this->deliveryCountRelations())
            ->get();

        return [
            'data' => MessageResource::collection($data),
            'meta' => $result['meta'],
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, MessageService $messageService, MailService $mailService)
    {
        $request->validate([
            'objet' => ['required', 'string', 'max:255'],
            'contenu' => ['required', 'string'],
            'critere' => ['required'],
            'attachments' => ['sometimes', 'array', 'max:'.self::MAX_ATTACHMENTS],
            'attachments.*' => ['file', 'max:'.self::MAX_ATTACHMENT_SIZE_KB],
        ]);

        $body = $request->except('attachments');
        $criteria = $body['critere'];

        if (is_string($criteria)) {
            try {
                $criteria = json_decode($criteria, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw ValidationException::withMessages([
                    'critere' => 'Les critères de destinataires sont invalides.',
                ]);
            }
        }

        if (! is_array($criteria)) {
            throw ValidationException::withMessages([
                'critere' => 'Les critères de destinataires sont invalides.',
            ]);
        }

        $body['critere'] = $criteria;
        $storedPaths = [];

        try {
            $attachments = collect($request->file('attachments', []))
                ->map(function (UploadedFile $file) use (&$storedPaths): array {
                    $path = $file->store('message-attachments', 'local');

                    if (! is_string($path)) {
                        throw new \RuntimeException('Impossible d’enregistrer une pièce jointe.');
                    }

                    $storedPaths[] = $path;
                    $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                    $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName);

                    return [
                        'path' => $path,
                        'name' => $name !== '' ? $name : 'piece-jointe',
                        'mime' => $file->getMimeType() ?: 'application/octet-stream',
                    ];
                })
                ->values()
                ->all();

            $message = DB::transaction(function () use ($body, $attachments, $messageService) {
                $message = $messageService->createFromCriteres($body);

                if ($attachments !== []) {
                    DB::table('messages')
                        ->where('id', $message->id)
                        ->update(['attachments' => json_encode($attachments, JSON_THROW_ON_ERROR)]);
                    $message->setAttribute('attachments', $attachments);
                }

                return $message;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }

        $deliverySummary = $mailService->queueCampaign($message);
        $message->setAttribute('delivery_summary', $deliverySummary);

        Log::info('Traitement du message via API terminé', [
            'message_id' => $message->id,
        ]);

        return ['data' => $message];
    }

    /**
     * Display the specified resource.
     */
    public function show(Message $message)
    {
        $message->loadCount($this->deliveryCountRelations());

        return new MessageResource($message);
    }

    private function deliveryCountRelations(): array
    {
        return [
            'deliveries as deliveries_total',
            'deliveries as deliveries_queued' => fn (Builder $query) => $query->whereIn('status', ['queued', 'sending']),
            'deliveries as deliveries_sent' => fn (Builder $query) => $query->where('status', 'sent'),
            'deliveries as deliveries_failed' => fn (Builder $query) => $query->where('status', 'failed'),
        ];
    }
}
