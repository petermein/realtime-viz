<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Stream;
use EventSauce\EventSourcing\AggregateRootRepository;
use EventSauce\EventSourcing\UuidAggregateRootId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StreamIngestController extends Controller
{
    public function __construct(
        private AggregateRootRepository $aggregateRootRepository,
    ) {}

    public function ingest(Request $request, string $streamSlug): JsonResponse
    {
        $stream = Stream::where('slug', $streamSlug)->firstOrFail();

        // Validate against stream capabilities
        $validatedData = $this->validateAgainstCapabilities($request->all(), $stream->capabilities);

        // Load aggregate root
        $aggregateRootId = UuidAggregateRootId::fromString($stream->id);
        $aggregateRoot = $this->aggregateRootRepository->retrieve($aggregateRootId);

        // Record data point
        $aggregateRoot->receiveDataPoint(
            data: $validatedData,
            capabilities: $stream->capabilities,
            metadata: $request->input('metadata', []),
            timestamp: new \DateTimeImmutable,
        );

        // Persist events
        $this->aggregateRootRepository->persist($aggregateRoot);

        return response()->json([
            'status' => 'accepted',
            'message' => 'Data point received successfully',
        ], 202);
    }

    private function validateAgainstCapabilities(array $data, array $capabilities): array
    {
        $validatedData = [];

        foreach ($capabilities as $capability => $definition) {
            if ($definition['required'] && ! isset($data[$capability])) {
                throw new \InvalidArgumentException("Required capability '{$capability}' is missing");
            }

            if (isset($data[$capability])) {
                $validatedData[$capability] = $data[$capability];
            }
        }

        return $validatedData;
    }
}
