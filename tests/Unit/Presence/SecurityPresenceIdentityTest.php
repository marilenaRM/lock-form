<?php

declare(strict_types=1);

namespace LockForm\FormConcurrency\Tests\Unit\Presence;

use LockForm\FormConcurrency\Presence\SecurityPresenceIdentity;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class SecurityPresenceIdentityTest extends TestCase
{
    public function testTheLoggedInUserIsTrackedUnderTheirIdentifier(): void
    {
        $storage = new TokenStorage();
        $storage->setToken(new UsernamePasswordToken(new InMemoryUser('alice@example.com', null), 'main'));

        $viewer = (new SecurityPresenceIdentity($storage))->viewer(new Request());

        self::assertSame('alice@example.com', $viewer?->id);
        self::assertSame('alice@example.com', $viewer->name);
    }

    public function testNobodyIsTrackedWithoutALoggedInUser(): void
    {
        self::assertNull((new SecurityPresenceIdentity(new TokenStorage()))->viewer(new Request()));
    }

    public function testNobodyIsTrackedWithoutTheSecurityBundle(): void
    {
        self::assertNull((new SecurityPresenceIdentity())->viewer(new Request()));
    }
}
