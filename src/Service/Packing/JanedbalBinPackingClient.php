<?php

declare(strict_types = 1);

namespace App\Service\Packing;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use RuntimeException;

final class JanedbalBinPackingClient implements BinPackingClientInterface
{
    public function __construct(private ClientInterface $client)
    {
    }

    /**
     * @param array<string, int|string> $container
     * @param array<int, array<string, int|string|bool>> $items
     *
     * @return array<string, mixed>
     */
    public function pack(array $container, array $items): array
    {
        try {
            $response = $this->client->request('POST', '/api/v1/pack', [
                'json' => [
                    'containers' => [$container],
                    'items' => $items,
                ],
                'headers' => ['Content-Type' => 'application/json'],
            ]);
        } catch (GuzzleException $exception) {
            throw new RuntimeException(
                \sprintf('Janedbal API request failed: %s', $exception->getMessage()),
                previous: $exception,
            );
        }

        $statusCode = $response->getStatusCode();
        $rawBody = (string) $response->getBody();
        $decoded = \json_decode($rawBody, true);

        if (!\is_array($decoded)) {
            throw new RuntimeException('Janedbal API returned invalid JSON.');
        }
        /** @var array<string, mixed> $decoded */

        if ($statusCode >= 400) {
            $message = \is_string($decoded['message'] ?? null)
                ? $decoded['message']
                : 'Unexpected API error.';

            throw new RuntimeException(\sprintf('Janedbal API returned %d: %s', $statusCode, $message));
        }

        return $decoded;
    }
}
