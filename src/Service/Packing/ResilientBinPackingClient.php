<?php

declare(strict_types = 1);

namespace App\Service\Packing;

use Psr\Log\LoggerInterface;
use Throwable;

final class ResilientBinPackingClient implements BinPackingClientInterface
{
    public function __construct(
        private BinPackingClientInterface $primaryClient,
        private BinPackingClientInterface $fallbackClient,
        private LoggerInterface $logger,
    ) {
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
            $response = $this->primaryClient->pack($container, $items);
            $response['source'] = 'remote';

            return $response;
        } catch (Throwable $exception) {
            $this->logger->warning('Primary bin packing client failed, using local fallback.', [
                'containerId' => $container['id'] ?? null,
                'itemCount' => \count($items),
                'error' => $exception->getMessage(),
                'exception' => $exception,
            ]);
        }

        $response = $this->fallbackClient->pack($container, $items);
        $response['source'] = 'fallback';

        return $response;
    }
}
