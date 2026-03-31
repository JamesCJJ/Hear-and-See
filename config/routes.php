<?php
declare(strict_types=1);

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

return function (RouteBuilder $routes): void {
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope('/', function (RouteBuilder $builder): void {
        // Full version homepage
        $builder->connect('/', ['controller' => 'Pages', 'action' => 'home']);

        // Allow /movies to show the same full version page as home.php
        $builder->connect('/movies', ['controller' => 'Pages', 'action' => 'home']);

        // Single movie details page
        $builder->connect('/movies/{slug}', ['controller' => 'Movies', 'action' => 'view'])
            ->setPass(['slug']);

        // Account and auth
        $builder->connect('/account', ['controller' => 'Users', 'action' => 'auth']);
        $builder->connect('/auth', ['controller' => 'Users', 'action' => 'auth']);
        $builder->connect('/login', ['controller' => 'Users', 'action' => 'login']);
        $builder->connect('/admin/login', ['controller' => 'Users', 'action' => 'adminLogin']);
        $builder->connect('/register', ['controller' => 'Users', 'action' => 'register']);
        $builder->connect('/dashboard', ['controller' => 'Users', 'action' => 'dashboard']);
        $builder->connect('/admin/dashboard', ['controller' => 'Users', 'action' => 'adminDashboard']);
        $builder->connect('/dashboard/save-alerts', ['controller' => 'Users', 'action' => 'saveAlerts']);
        $builder->connect('/dashboard/remove-saved', ['controller' => 'Users', 'action' => 'removeSavedMovie']);
        $builder->connect('/dashboard/save-movie', ['controller' => 'Users', 'action' => 'saveMovie']);
        $builder->connect('/reset-password/*', ['controller' => 'Users', 'action' => 'resetPassword']);

        // Contact
        $builder->connect('/contact', ['controller' => 'Contact', 'action' => 'index']);

        // Static pages
        $builder->connect('/pages/*', 'Pages::display');

        $builder->fallbacks();
    });
};
