<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\WaitlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WaitlistController extends Controller
{
    public function __construct(
        private readonly WaitlistService $waitlistService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);

        $validated = $request->validate([
            'classId' => ['required', 'string'],
        ]);

        return response()->json(
            $this->waitlistService->join($schoolId, $actor, (string) $validated['classId']),
            201
        );
    }

    public function destroy(Request $request, string $version, string $classId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);

        return response()->json(
            $this->waitlistService->leave($schoolId, $actor, $classId)
        );
    }
}
