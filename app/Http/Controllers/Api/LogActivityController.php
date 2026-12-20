<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LogResource;
use App\Http\Services\StatAccessService;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class LogActivityController extends Controller
{
    private StatAccessService $statAccessService;

    public function __construct(StatAccessService $statAccessService)
    {
        $this->statAccessService = $statAccessService;
    }

    public function index(Request $request)
    {
        $this->statAccessService->assertAdminOrAbort();

        $query = Activity::with(['causer', 'subject'])
            ->when($request->search, fn($q) => $q->where(function ($q) use ($request) {
                return $q->where('log_name', 'LIKE', "%$request->search%")
                    ->orWhere('description', 'LIKE', "%$request->search%");
            }))
            ->latest();

        $result = $this->addPaging($request, $query);

        $data = $result['query']
            ->get();

        return [
            'data' => LogResource::collection($data),
            "meta" => $result['meta']
        ];
    }

    public function show(Activity $activity)
    {
        $this->statAccessService->assertAdminOrAbort();

        $activity->load('causer');
        return new LogResource($activity);
    }
}
