<?php

declare(strict_types=1);

namespace LockForm\FormConcurrency\Tests\Unit\Presence;

use LockForm\FormConcurrency\Presence\PresenceStore;
use LockForm\FormConcurrency\Presence\PresenceViewer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class PresenceStoreTest extends TestCase
{
    private const string RECORD = '/products/42/edit';

    private PresenceStore $store;

    private PresenceViewer $alice;

    private PresenceViewer $bob;

    protected function setUp(): void
    {
        $this->store = new PresenceStore(new ArrayAdapter(), ttl: 30);
        $this->alice = new PresenceViewer('alice', 'Alice');
        $this->bob = new PresenceViewer('bob', 'Bob');
    }

    public function testSomeoneAloneOnARecordSeesNobody(): void
    {
        self::assertSame([], $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a', 1000));
    }

    public function testTwoPeopleOnTheSameRecordSeeEachOther(): void
    {
        $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a', 1000);

        self::assertSame(['Alice'], self::names($this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1005)));
        self::assertSame(['Bob'], self::names($this->store->heartbeat(self::RECORD, $this->alice, 'tab-a', 1010)));
    }

    public function testAnotherRecordIsNotMixedUp(): void
    {
        $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a', 1000);

        self::assertSame([], $this->store->heartbeat('/products/43/edit', $this->bob, 'tab-b', 1005));
    }

    public function testYourOwnOtherTabsAreNotShownAndSomeoneWithTwoTabsCountsOnce(): void
    {
        $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a1', 1000);
        $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a2', 1000);

        self::assertSame([], $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a1', 1001));
        self::assertSame(['Alice'], self::names($this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1002)));
    }

    public function testATabWithoutAHeartbeatForLongerThanTheTtlIsGone(): void
    {
        $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a', 1000);

        self::assertSame(['Alice'], self::names($this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1029)));
        self::assertSame([], $this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1031));
    }

    public function testATabThatLeavesIsGoneAtOnce(): void
    {
        $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a1', 1000);
        $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a2', 1000);
        $this->store->leave(self::RECORD, 'tab-a1', 1001);

        self::assertSame(['Alice'], self::names($this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1002)), 'Alice still has another tab open.');

        $this->store->leave(self::RECORD, 'tab-a2', 1003);

        self::assertSame([], $this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1004));
    }

    public function testLeavingARecordNobodyHasOpenDoesNothing(): void
    {
        $this->store->leave(self::RECORD, 'tab-a', 1000);

        self::assertSame([], $this->store->heartbeat(self::RECORD, $this->alice, 'tab-a', 1000));
    }

    public function testAnAnonymousViewerIsReportedWithoutAName(): void
    {
        $this->store->heartbeat(self::RECORD, new PresenceViewer('session-1'), 'tab-a', 1000);

        self::assertSame([null], self::names($this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1001)));
    }

    public function testTheTabsOfOneViewerAreBoundedOldestFirst(): void
    {
        for ($i = 0; $i <= PresenceStore::MAX_TABS_PER_VIEWER; ++$i) {
            // Numeric ids too: the browser may send one, and it becomes an integer key.
            $this->store->heartbeat(self::RECORD, $this->alice, (string) $i, 1000 + $i);
        }
        for ($i = 1; $i <= PresenceStore::MAX_TABS_PER_VIEWER; ++$i) {
            $this->store->leave(self::RECORD, (string) $i, 1021);
        }

        self::assertSame([], $this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1022), 'Her oldest tab was forgotten when she opened one too many.');
    }

    public function testTheTabsOfARecordAreBoundedOldestFirst(): void
    {
        for ($i = 0; $i < PresenceStore::MAX_TABS_PER_RECORD; ++$i) {
            // An identity per session: each request can be a new viewer.
            $this->store->heartbeat(self::RECORD, new PresenceViewer('session-'.$i), 'tab-'.$i, 1000);
        }

        $others = $this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1001);

        self::assertCount(PresenceStore::MAX_TABS_PER_RECORD - 1, $others);
        self::assertNotContains('session-0', array_map(static fn (PresenceViewer $viewer): string => $viewer->id, $others));
    }

    public function testTheTabBeatingNowIsNeverTheOneDropped(): void
    {
        for ($i = 0; $i < PresenceStore::MAX_TABS_PER_VIEWER; ++$i) {
            $this->store->heartbeat(self::RECORD, $this->alice, 'tab-'.$i, 1000);
        }
        $this->store->heartbeat(self::RECORD, $this->alice, 'tab-new', 1000);

        self::assertSame(['Alice'], self::names($this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1001)));
        $this->store->leave(self::RECORD, 'tab-new', 1002);
        self::assertSame(['Alice'], self::names($this->store->heartbeat(self::RECORD, $this->bob, 'tab-b', 1003)), 'Her other kept tabs still count.');
    }

    /**
     * @param list<PresenceViewer> $viewers
     *
     * @return list<?string>
     */
    private static function names(array $viewers): array
    {
        return array_map(static fn (PresenceViewer $viewer): ?string => $viewer->name, $viewers);
    }
}
