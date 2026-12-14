<?php

declare(strict_types=1);

namespace LockForm\FormConcurrency\Presence;

use Psr\Cache\CacheItemPoolInterface;

/**
 * Who has which record open, kept in a cache pool. Each record is one cache item listing its open tabs.
 *
 * Read, change, write: two heartbeats on the same record at the same instant can lose one of the two tabs, until
 * its next heartbeat puts it back. That is good enough for an indicator, and would be worthless for a lock.
 */
final readonly class PresenceStore
{
    /** More tabs on one record than anyone keeps open by hand. */
    public const int MAX_TABS_PER_VIEWER = 20;

    /** Bounds the item even when viewers are cheap to make, as with an identity per session. */
    public const int MAX_TABS_PER_RECORD = 200;

    /**
     * @param int $ttl seconds after its last heartbeat before a tab is considered closed
     */
    public function __construct(
        private CacheItemPoolInterface $pool,
        private int $ttl = 90,
    ) {
    }

    /**
     * Records that this tab still shows the record.
     *
     * @return list<PresenceViewer> the other people who have it open now, one entry per person
     */
    public function heartbeat(string $key, PresenceViewer $viewer, string $tab, ?int $now = null): array
    {
        $now ??= time();
        $item = $this->pool->getItem(self::itemKey($key));
        $tabs = self::alive($item->isHit() ? $item->get() : null, $now);
        $tabs[$tab] = ['viewer' => $viewer->id, 'name' => $viewer->name, 'expires' => $now + $this->ttl];
        $tabs = self::withoutOldest($tabs, $tab, self::MAX_TABS_PER_VIEWER, static fn (array $entry): bool => $entry['viewer'] === $viewer->id);
        $tabs = self::withoutOldest($tabs, $tab, self::MAX_TABS_PER_RECORD, static fn (): bool => true);

        $this->pool->save($item->set($tabs)->expiresAfter($this->ttl));

        $others = [];
        foreach ($tabs as $entry) {
            if ($entry['viewer'] !== $viewer->id) {
                $others[$entry['viewer']] ??= new PresenceViewer($entry['viewer'], $entry['name']);
            }
        }

        return array_values($others);
    }

    /**
     * Records that this tab left the record, so the others stop seeing it without waiting for the TTL.
     */
    public function leave(string $key, string $tab, ?int $now = null): void
    {
        $item = $this->pool->getItem(self::itemKey($key));
        if (!$item->isHit()) {
            return;
        }

        $tabs = self::alive($item->get(), $now ?? time());
        unset($tabs[$tab]);

        if ([] === $tabs) {
            $this->pool->deleteItem(self::itemKey($key));
        } else {
            $this->pool->save($item->set($tabs)->expiresAfter($this->ttl));
        }
    }

    /**
     * Tab ids come from the browser: without a bound, one valid token posting new ids would grow the item until the
     * TTL. Each viewer keeps a few tabs, so that one person cannot push the others out, and the record keeps a few
     * more in all. The oldest go first.
     *
     * @param array<string, array{viewer: string, name: ?string, expires: int}> $tabs
     * @param \Closure(array{viewer: string, name: ?string, expires: int}): bool $counted the tabs the bound applies to
     *
     * @return array<string, array{viewer: string, name: ?string, expires: int}>
     */
    private static function withoutOldest(array $tabs, string $current, int $max, \Closure $counted): array
    {
        // The tab beating now is kept whatever the order: only its siblings can go.
        $siblings = array_filter($tabs, static fn (array $entry, int|string $tab): bool => (string) $tab !== $current && $counted($entry), \ARRAY_FILTER_USE_BOTH);
        $extra = \count($siblings) + 1 - $max;
        if ($extra <= 0) {
            return $tabs;
        }

        uasort($siblings, static fn (array $a, array $b): int => $a['expires'] <=> $b['expires']);

        return array_diff_key($tabs, \array_slice($siblings, 0, $extra, true));
    }

    /**
     * @return array<string, array{viewer: string, name: ?string, expires: int}>
     */
    private static function alive(mixed $tabs, int $now): array
    {
        $alive = [];
        foreach (\is_array($tabs) ? $tabs : [] as $tab => $entry) {
            if (\is_array($entry) && \is_string($entry['viewer'] ?? null) && \is_int($entry['expires'] ?? null) && $entry['expires'] > $now) {
                $name = $entry['name'] ?? null;
                $alive[(string) $tab] = ['viewer' => $entry['viewer'], 'name' => \is_string($name) ? $name : null, 'expires' => $entry['expires']];
            }
        }

        return $alive;
    }

    /**
     * Cache keys cannot hold the characters of a URL ("{}()/\@:").
     */
    private static function itemKey(string $key): string
    {
        return 'form_concurrency.presence.'.hash('xxh128', $key);
    }
}
