<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Product;
use App\Entity\SaveLog;
use App\Service\DemoReset;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class DemoController extends AbstractController
{
    #[Route('/', name: 'demo', methods: ['GET'])]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        DemoReset $reset,
        #[MapQueryParameter] bool $protection = true,
        #[MapQueryParameter] bool $live = false,
    ): Response
    {
        $product = $entityManager->createQueryBuilder()
            ->select('product')
            ->from(Product::class, 'product')
            ->orderBy('product.id')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$product instanceof Product) {
            return $this->render('demo/empty.html.twig');
        }

        // Until someone saves, the starting product follows the language of the page, so that switching to English
        // does not leave a French product in the forms.
        $locale = $request->getLocale();
        if (!$reset->isStartingProductIn($product, $locale) && 0 === $entityManager->getRepository(SaveLog::class)->count([])) {
            $product = $reset($locale);
        }

        return $this->render('demo/index.html.twig', ['product' => $product, 'protection' => $protection, 'live' => $live]);
    }

    #[Route('/reset', name: 'demo_reset', methods: ['POST'])]
    public function reset(
        Request $request,
        DemoReset $reset,
        #[Autowire(service: 'demo.presence')] CacheItemPoolInterface $presence,
        #[MapQueryParameter] bool $protection = true,
        #[MapQueryParameter] bool $live = false,
    ): RedirectResponse
    {
        if ($this->isCsrfTokenValid('demo_reset', $request->getPayload()->getString('_token'))) {
            $reset($request->getLocale());
            // The open forms are reloaded: forget the tabs that were on them, rather than wait for their TTL.
            $presence->clear();
        }

        return $this->redirectToRoute('demo', ['protection' => $protection ? '1' : '0', 'live' => $live ? '1' : '0']);
    }
}
