<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Http\Services\MailService;
use App\Http\Services\MessageService;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MessageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Message::where('created_by', Auth::user()->id);

        if ($request->has('search')) {
            $query->where('objet', 'LIKE', "%" . $request->get('search') . "%");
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
        $message = DB::transaction(fn () => $messageService->createFromCriteres($request->all()));
        $deliverySummary = $mailService->send(
            $message->objet,
            $message->contenu,
            $message->destinataires,
            $message->id
        );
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
        return new MessageResource($message);
    }
}
