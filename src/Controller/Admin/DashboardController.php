<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\VisitorStatisticsService;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig');
    }

    #[AdminRoute(path: '/activity', name: 'activity')]
    public function activity(
        VisitorStatisticsService $visitorStatisticsService,
    ): Response {
        return $this->render('admin/activity.html.twig', [
            'statistics' => $visitorStatisticsService->getStatistics(),
            'dailyStatistics' => $visitorStatisticsService->getDailyStatistics(),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('FoxFire Administration');
    }

    public function configureAssets(): Assets
    {
        return parent::configureAssets()
            ->addCssFile('styles/admin/activity.css');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');

        yield MenuItem::linkToRoute(
            'Activity',
            'fas fa-chart-line',
            'admin_activity'
        );

        yield MenuItem::section('User Management');

        yield MenuItem::linkTo(
            UserCrudController::class,
            'Users',
            'fas fa-users'
        );

        yield MenuItem::linkToRoute(
            'Back to Website',
            'fas fa-arrow-left',
            'app_mainMenu'
        );
    }
}
