<?php

declare(strict_types = 1);

namespace App\Controller;

use App\Service\Packaging\PackagingCalculationService;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PackagingCalculationController
{
    public function __construct(private PackagingCalculationService $packagingCalculationService)
    {
    }

    #[Route('/api/packaging/calculate', name: 'api_packaging_calculate', methods: ['POST'])]
    public function calculate(Request $request): JsonResponse
    {
        try {
            /** @var array<string, mixed> $payload */
            $payload = \json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse(
                ['status' => 'error', 'error' => 'Invalid JSON payload.'],
                Response::HTTP_BAD_REQUEST,
            );
        }

        try {
            $result = $this->packagingCalculationService->calculateSmallestSingleBox($payload);
        } catch (InvalidArgumentException $exception) {
            return new JsonResponse(
                ['status' => 'error', 'error' => $exception->getMessage()],
                Response::HTTP_BAD_REQUEST,
            );
        } catch (RuntimeException $exception) {
            return new JsonResponse(
                ['status' => 'error', 'error' => $exception->getMessage()],
                Response::HTTP_BAD_GATEWAY,
            );
        }

        return new JsonResponse($result, Response::HTTP_OK);
    }
}
