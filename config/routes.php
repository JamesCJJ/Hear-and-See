<?php
declare(strict_types=1);

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

return function (RouteBuilder $routes): void {
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope('/', function (RouteBuilder $builder): void {
        // Homepage
        $builder->connect('/', ['controller' => 'Pages', 'action' => 'home']);

        // Movies listing (with filters sidebar)
        $builder->connect('/movies', ['controller' => 'Movies', 'action' => 'index']);

        // Cinemas listing
        $builder->connect('/cinemas', ['controller' => 'Cinemas', 'action' => 'index']);

        // Sessions listing
        $builder->connect('/sessions', ['controller' => 'Sessions', 'action' => 'index']);

        // Single movie details page
        $builder->connect('/movies/{slug}', ['controller' => 'Movies', 'action' => 'view'])
            ->setPass(['slug']);

        // Poster lookup endpoint - read-only, returns JSON
        $builder->connect('/movies/{id}/poster', ['controller' => 'Movies', 'action' => 'poster'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\d+']);

        // Account and auth
        $builder->connect('/account', ['controller' => 'Users', 'action' => 'auth']);
        $builder->connect('/auth', ['controller' => 'Users', 'action' => 'auth']);
        $builder->connect('/login', ['controller' => 'Users', 'action' => 'login']);
        $builder->connect('/admin/login', ['controller' => 'Users', 'action' => 'adminLogin']);
        $builder->connect('/register', ['controller' => 'Users', 'action' => 'register']);
        $builder->connect('/dashboard', ['controller' => 'Users', 'action' => 'dashboard']);
        $builder->connect('/admin/dashboard', ['controller' => 'Users', 'action' => 'adminDashboard']);
        $builder->connect('/admin/content', ['controller' => 'Admin', 'action' => 'content']);
        $builder->connect('/admin/content/add', ['controller' => 'Admin', 'action' => 'addContent']);
        $builder->connect('/admin/content/edit/{id}', ['controller' => 'Admin', 'action' => 'editContent'])->setPass(['id']);
        $builder->connect('/admin/content/delete/{id}', ['controller' => 'Admin', 'action' => 'deleteContent'])->setPass(['id']);
        $builder->connect('/admin/sessions', ['controller' => 'Admin', 'action' => 'sessions']);
        $builder->connect('/admin/sessions/add', ['controller' => 'Admin', 'action' => 'addSession']);
        $builder->connect('/admin/sessions/edit/{id}', ['controller' => 'Admin', 'action' => 'editSession'])->setPass(['id']);
        $builder->connect('/admin/sessions/delete/{id}', ['controller' => 'Admin', 'action' => 'deleteSession'])->setPass(['id']);
        $builder->connect('/admin/sessions-table',         ['controller' => 'Admin', 'action' => 'sessionsTable']);
        $builder->connect('/admin/sessions-table.json',    ['controller' => 'Admin', 'action' => 'sessionsTableData']);
        $builder->connect('/admin/sessions-table/export',  ['controller' => 'Admin', 'action' => 'sessionsTableExport']);
        $builder->connect('/admin/sessions-table/import',  ['controller' => 'Admin', 'action' => 'sessionsTableImport']);
        $builder->connect('/admin/movies-table',         ['controller' => 'Admin', 'action' => 'moviesTable']);
        $builder->connect('/admin/movies-table/export', ['controller' => 'Admin', 'action' => 'moviesTableExport']);
        $builder->connect('/admin/movies-table.json',    ['controller' => 'Admin', 'action' => 'moviesTableData']);
        $builder->connect('/admin/movies-table/import',  ['controller' => 'Admin', 'action' => 'moviesTableImport']);
        $builder->connect('/admin/cinemas-table',        ['controller' => 'Admin', 'action' => 'cinemasTable']);
        $builder->connect('/admin/cinemas-table/export', ['controller' => 'Admin', 'action' => 'cinemasTableExport']);
        $builder->connect('/admin/cinemas-table.json',   ['controller' => 'Admin', 'action' => 'cinemasTableData']);
        $builder->connect('/admin/cinemas-table/import', ['controller' => 'Admin', 'action' => 'cinemasTableImport']);
        $builder->connect('/admin/user-manager', ['controller' => 'Admin', 'action' => 'userManager']);
        $builder->connect('/admin/user-manager.json', ['controller' => 'Admin', 'action' => 'membersTableData']);
        $builder->connect('/admin/user-manager/export', ['controller' => 'Admin', 'action' => 'userManagerExport']);
        $builder->connect('/admin/user-manager/reset-link', ['controller' => 'Admin', 'action' => 'userManagerResetLink']);
        $builder->connect('/admin/user-manager/delete', ['controller' => 'Admin', 'action' => 'userManagerDelete']);
        $builder->connect('/admin/cinema-applications',         ['controller' => 'Admin', 'action' => 'cinemaApplications']);
        $builder->connect('/admin/cinema-applications.json',    ['controller' => 'Admin', 'action' => 'cinemaApplicationsData']);
        $builder->connect('/admin/cinema-applications/approve', ['controller' => 'Admin', 'action' => 'cinemaApplicationsApprove']);
        $builder->connect('/admin/cinema-applications/reject',  ['controller' => 'Admin', 'action' => 'cinemaApplicationsReject']);
        $builder->connect('/admin/change-requests',           ['controller' => 'Admin', 'action' => 'changeRequests']);
        $builder->connect('/admin/change-requests.json',      ['controller' => 'Admin', 'action' => 'changeRequestsData']);
        $builder->connect('/admin/change-requests/approve',   ['controller' => 'Admin', 'action' => 'changeRequestsApprove']);
        $builder->connect('/admin/change-requests/reject',    ['controller' => 'Admin', 'action' => 'changeRequestsReject']);
        $builder->connect('/admin/change-requests/{id}.json', ['controller' => 'Admin', 'action' => 'changeRequestsDetail'])->setPass(['id']);
        $builder->connect('/admin/settings',              ['controller' => 'Admin', 'action' => 'settings']);
        $builder->connect('/admin/settings/cache-clear',  ['controller' => 'Admin', 'action' => 'settingsCacheClear']);
        $builder->connect('/admin/settings/run-scrapers', ['controller' => 'Admin', 'action' => 'settingsRunScrapers']);
        $builder->connect('/admin/settings/send-digest',  ['controller' => 'Admin', 'action' => 'settingsSendDigest']);
        $builder->connect('/admin/settings/send-alerts',  ['controller' => 'Admin', 'action' => 'settingsSendAlerts']);
        $builder->connect('/admin/settings/test-email',   ['controller' => 'Admin', 'action' => 'settingsTestEmail']);
                $builder->connect('/admin/user-manager/create', ['controller' => 'Admin', 'action' => 'userManagerCreate']);
        $builder->connect('/admin/members-table',        ['controller' => 'Admin', 'action' => 'membersTable']);
        $builder->connect('/admin/members-table.json',   ['controller' => 'Admin', 'action' => 'membersTableData']);
        $builder->connect('/dashboard/save-alerts', ['controller' => 'Users', 'action' => 'saveAlerts']);
        $builder->connect('/dashboard/save-preferences', ['controller' => 'Users', 'action' => 'savePreferences']);
        $builder->connect('/dashboard/save-cinema', ['controller' => 'Users', 'action' => 'saveCinema']);
        $builder->connect('/dashboard/remove-cinema', ['controller' => 'Users', 'action' => 'removeCinema']);
        $builder->connect('/dashboard/remove-saved', ['controller' => 'Users', 'action' => 'removeSavedMovie']);
        $builder->connect('/dashboard/save-movie', ['controller' => 'Users', 'action' => 'saveMovie']);
        $builder->connect('/reset-password/*', ['controller' => 'Users', 'action' => 'resetPassword']);

        // One-click HMAC unsubscribe - rides on every digest/broadcast email.
        $builder->connect('/unsubscribe', ['controller' => 'Users', 'action' => 'unsubscribe']);

        // Manual broadcast compose + send (admin only).
        $builder->connect('/admin/digest',      ['controller' => 'Admin', 'action' => 'digestCompose']);
        $builder->connect('/admin/digest/send', ['controller' => 'Admin', 'action' => 'digestSend']);

        // Contact
        $builder->connect('/contact', ['controller' => 'Contact', 'action' => 'index']);

        // JSON auth API consumed by the WP shell. CORS + skip-CSRF
        // are configured in Application::middleware().
        $builder->connect('/api/forgot-password', ['controller' => 'Api', 'action' => 'forgotPassword']);
        $builder->connect('/api/reset-password',  ['controller' => 'Api', 'action' => 'resetPassword']);
        $builder->connect('/api/register', ['controller' => 'Api', 'action' => 'register']);
        $builder->connect('/api/login',  ['controller' => 'Api', 'action' => 'login']);
        $builder->connect('/api/me',     ['controller' => 'Api', 'action' => 'me']);
        $builder->connect('/api/logout', ['controller' => 'Api', 'action' => 'logout']);
        $builder->connect('/api/movies/{slug}', ['controller' => 'Movies', 'action' => 'apiDetail'])->setPass(['slug']);
        $builder->connect('/api/stats/strip', ['controller' => 'Api', 'action' => 'stats']);
        $builder->connect('/api/admin/overview', ['controller' => 'Api', 'action' => 'adminOverview']);
        $builder->connect('/api/customer/dashboard',    ['controller' => 'Api', 'action' => 'customerDashboard']);
        $builder->connect('/api/customer/saved-movies', ['controller' => 'Api', 'action' => 'customerSavedMovies']);
        $builder->connect('/api/customer/save-movie',   ['controller' => 'Api', 'action' => 'customerSaveMovie']);
        $builder->connect('/api/customer/preferences', ['controller' => 'Api', 'action' => 'customerPreferences']);
        $builder->connect('/api/customer/save-cinema',  ['controller' => 'Api', 'action' => 'customerSaveCinema']);
        $builder->connect('/api/customer/my-cinemas',      ['controller' => 'Api', 'action' => 'customerMyCinemas']);
        $builder->connect('/api/customer/alerts',          ['controller' => 'Api', 'action' => 'customerAlerts']);
        $builder->connect('/api/customer/session-history', ['controller' => 'Api', 'action' => 'customerSessionHistory']);
        $builder->connect('/api/cinemas/list', ['controller' => 'Api', 'action' => 'cinemasList']);
        $builder->connect('/api/cinemas/chains', ['controller' => 'Api', 'action' => 'cinemasChains']);
        // B2B portal endpoints. All scoped to the logged-in cinema operator;
        // see ApiController::requireB2b for the auth guard.
        $builder->connect('/api/b2b/overview',      ['controller' => 'Api', 'action' => 'b2bOverview']);
        $builder->connect('/api/b2b/cinemas',       ['controller' => 'Api', 'action' => 'b2bCinemasData']);
        $builder->connect('/api/b2b/cinemas.xlsx',  ['controller' => 'Api', 'action' => 'b2bCinemasExport']);
        $builder->connect('/api/b2b/sessions',      ['controller' => 'Api', 'action' => 'b2bSessionsData']);
        $builder->connect('/api/b2b/sessions.xlsx', ['controller' => 'Api', 'action' => 'b2bSessionsExport']);
        $builder->connect('/api/b2b/sessions/import',  ['controller' => 'Api', 'action' => 'b2bSessionsImport']);
        $builder->connect('/api/b2b/cinemas/import',   ['controller' => 'Api', 'action' => 'b2bCinemasImport']);
        // B2B Cake-rendered HTML views (embedded as iframes in the WP shell).
        // Server-rendered Tabulator tables that mirror the /admin/*-table pattern.
        $builder->connect('/b2b/cinemas-table',  ['controller' => 'B2b', 'action' => 'cinemasTable']);
        $builder->connect('/b2b/sessions-table', ['controller' => 'B2b', 'action' => 'sessionsTable']);
        $builder->connect('/api/b2b/change-requests',  ['controller' => 'Api', 'action' => 'b2bChangeRequests']);

        // Static pages
        $builder->connect('/pages/*', 'Pages::display');

        $builder->fallbacks();
    });
};
