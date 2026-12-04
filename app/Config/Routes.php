<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Dimsy::home');
$routes->get('chat', 'Dimsy::index');$routes->get('dashboard-view', 'Dimsy::dashboardView');