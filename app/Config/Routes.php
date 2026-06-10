<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ─── Web Routes ───────────────────────────────────────────────────────────────
$routes->get('/', 'MapController::resident');
$routes->get('/map', 'MapController::resident');
$routes->get('/schedule', 'MapController::schedule');

// Auth
$routes->get('/login', 'Auth::loginPage');
$routes->post('/login', 'Auth::login');
$routes->get('/logout', 'Auth::logout');

// Driver
$routes->group('driver', ['filter' => 'role:driver'], function ($routes) {
    $routes->get('/', 'DriverController::index');
    $routes->get('map', 'DriverController::map');
});

// Admin
$routes->group('admin', ['filter' => 'role:admin'], function ($routes) {
    $routes->get('/', 'AdminController::dashboard');
    $routes->get('dashboard', 'AdminController::dashboard');
    $routes->get('schedule', 'AdminController::schedule');
    $routes->get('map', 'AdminController::map');
    $routes->get('users', 'AdminController::users');
    $routes->get('history', 'AdminController::history');
    $routes->post('users/create', 'AdminController::createUser');
    $routes->post('users/delete/(:num)', 'AdminController::deleteUser/$1');
    $routes->get('routes', 'AdminController::routes');
});

// ─── API Routes ───────────────────────────────────────────────────────────────
$routes->group('api', function ($routes) {
    $routes->post('auth/login', 'ApiController::login');
    $routes->post('auth/logout', 'ApiController::logout');

    $routes->get('map/today', 'ApiController::mapToday');
    $routes->get('schedule', 'ApiController::schedule');
    $routes->get('schedule/today', 'ApiController::scheduleToday');

    $routes->post('truck/position', 'ApiController::truckPosition');
    $routes->post('truck/start', 'ApiController::startRoute');
    $routes->post('truck/end', 'ApiController::endRoute');

    $routes->post('bin/collect', 'ApiController::binCollect');

    $routes->post('resident/update-location', 'ApiController::updateResidentLocation');

    $routes->post('admin/bin', 'ApiController::addBin');
    $routes->delete('admin/bin/(:num)', 'ApiController::deleteBin/$1');
    $routes->post('admin/route', 'ApiController::createRoute');
    $routes->post('admin/zone', 'ApiController::createZone');
    $routes->post('admin/schedule', 'ApiController::createSchedule');

    $routes->post('notifications/subscribe', 'ApiController::subscribe');
    $routes->post('notifications/send-nearby', 'ApiController::sendNearby');
});
