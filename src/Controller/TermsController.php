<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Handles the Terms and Conditions page.
 */
final class TermsController extends AbstractController
{
    /**
     * Displays the Terms and Conditions.
     */
    #[Route('/terms-and-conditions', name: 'app_terms_and_conditions')]
    public function index(): Response
    {
        return $this->render('terms/index.html.twig');
    }
}
