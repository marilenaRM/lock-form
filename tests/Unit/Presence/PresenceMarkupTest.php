<?php

declare(strict_types=1);

namespace LockForm\FormConcurrency\Tests\Unit\Presence;

use LockForm\FormConcurrency\Presence\PresenceIdentity;
use LockForm\FormConcurrency\Presence\PresenceMarkup;
use LockForm\FormConcurrency\Presence\PresenceViewer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class PresenceMarkupTest extends TestCase
{
    public function testAMissingRouteSaysWhichFileToImport(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willThrowException(new RouteNotFoundException());
        $identity = $this->createStub(PresenceIdentity::class);
        $identity->method('viewer')->willReturn(new PresenceViewer('alice'));

        $markup = new PresenceMarkup(new RequestStack([new Request()]), $urlGenerator, $identity, 'secret', 15);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('@FormConcurrencyBundle/config/routes.php');

        $markup->attributes('article-42');
    }

    public function testAViewerNeedsAnId(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PresenceViewer('');
    }
}
