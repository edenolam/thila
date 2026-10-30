<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig');
    }

    #[AdminRoute(path: '/guide', name: 'guide', options: ['methods' => ['GET']])]
    public function guide(): Response
    {
        return $this->render('admin/guide.html.twig');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('THILA · Administration')->setLocales(['fr']);
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-home');
        yield MenuItem::linkTo(ArticleCrudController::class, 'Articles du blog', 'fa fa-file-text');
        yield MenuItem::linkTo(SectionCrudController::class, 'Contenus du site', 'fa fa-pencil');
        yield MenuItem::linkToRoute('Guide de prise en main', 'fa fa-book', 'admin_guide');
        yield MenuItem::linkToRoute('Voir le site', 'fa fa-external-link', 'app_home');
    }
}
