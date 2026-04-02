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
     * @param array<int, array<string, int|string>> $containers
     * @param array<int, array<string, int|string|bool>> $items
     *
     * @return array<string, mixed>
     */
    public function pack(array $containers, array $items): array
    {
        try {
            $response = $this->primaryClient->pack($containers, $items);
            $response['source'] = 'remote';

            return $response;
        } catch (Throwable $exception) {
            $containerIds = [];
            foreach ($containers as $container) {
                $id = $container['id'] ?? null;
                if (\is_string($id) && $id !== '') {
                    $containerIds[] = $id;
                }
            }

            $this->logger->warning('Primary bin packing client failed, using local fallback.', [
                'containerIds' => $containerIds,
                'itemCount' => \count($items),
                'error' => $exception->getMessage(),
                'exception' => $exception,
            ]);
        }

        $response = $this->fallbackClient->pack($containers, $items);
        $response['source'] = 'fallback';

        return $response;
    }
}
