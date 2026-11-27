<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Elasticsearch;

use App\Search\Infrastructure\Catalog\ProductSnapshot;
use App\Shared\Infrastructure\Elasticsearch\Index\BulkResponse;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Response\Elasticsearch;
use LogicException;
use RuntimeException;

/**
 * Bulk-writes product documents.
 *
 * Every write carries an external version, products.updated_at in microseconds, with
 * version_type=external_gte. That makes writes order-independent: if a rebuild reads a
 * product, a sync job then indexes a newer copy, and only afterwards the rebuild flushes its
 * batch, Elasticsearch rejects the stale copy with a 409 instead of overwriting the newer one.
 */
final readonly class ProductDocumentWriter
{
    public function __construct(private Client $client) {}

    /**
     * @param list<ProductSnapshot> $snapshots documents to index
     * @param list<string> $targets index names or aliases to write to
     * @param list<int> $deletedIds documents to delete
     */
    public function write(array $snapshots, array $targets, array $deletedIds = []): BulkResponse
    {
        $body = [];

        foreach ($targets as $target) {
            foreach ($snapshots as $snapshot) {
                $body[] = ['index' => ['_index' => $target, '_id' => (string) $snapshot->id, 'version' => $snapshot->version, 'version_type' => 'external_gte']];
                $body[] = ProductDocument::from($snapshot);
            }

            foreach ($deletedIds as $id) {
                // "Now" is newer than any updated_at, so a stale copy arriving later is rejected for
                // as long as Elasticsearch keeps the tombstone (index.gc_deletes, 60 s by default).
                $body[] = ['delete' => ['_index' => $target, '_id' => (string) $id, 'version' => (int) (microtime(true) * 1_000_000), 'version_type' => 'external']];
            }
        }

        if ($body === []) {
            return BulkResponse::empty();
        }

        $response = $this->client->bulk(['body' => $body]);

        if (! $response instanceof Elasticsearch) {
            throw new LogicException('Expected a synchronous Elasticsearch response.');
        }

        $result = BulkResponse::fromArray($response->asArray());

        if ($result->failed()) {
            throw new RuntimeException('Bulk indexing failed: '.implode('; ', array_slice($result->failures, 0, 5)));
        }

        return $result;
    }
}
