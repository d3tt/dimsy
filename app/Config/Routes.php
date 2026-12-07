<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ==================== HALAMAN UTAMA & DATA SISTEM ====================
// Password untuk akses lewat link tunnel (lihat app/Filters/KunciTunnel.php)
$routes->get('masuk', 'Masuk::index');
$routes->post('masuk', 'Masuk::cek');

$routes->get('/', 'Dimsy::home');
$routes->get('chat', 'Dimsy::index');
$routes->get('dashboard-view', 'Dimsy::dashboardView');
$routes->get('data-sistem', 'Dimsy::dataSistem');
$routes->get('data-sistem/tabel/(:segment)', 'Dimsy::detailTabel/$1');
$routes->get('api/data-sistem/status', 'DataSistem::status');
$routes->post('data-sistem/upload', 'DataSistem::upload');
$routes->post('upload-data', 'DataSistem::upload');
$routes->post('data-sistem/hapus-upload', 'DataSistem::hapusUpload');
$routes->post('data-sistem/hapus-tabel', 'DataSistem::hapusTabel');
$routes->post('api/chat', 'Dimsy::apiChat');

// ==================== 01. AGENT PRODUK (DFS + EXPERT SYSTEM) ====================
$routes->get('agent/produk', 'Agent\AgentProduk::index');
$routes->get('api/produk/catalog', 'Agent\AgentProduk::catalog');
$routes->post('api/produk/simulate', 'Agent\AgentProduk::simulate');

// ==================== 02. AGENT MARKETING (GENETIC ALGORITHM + RULE-BASED) ====================
$routes->get('agent/marketing', 'Agent\AgentMarketing::index');
$routes->addRedirect('agent/pemasaran', 'agent/marketing');
$routes->get('api/marketing/overview', 'Agent\AgentMarketing::overview');
$routes->post('api/marketing/bundling', 'Agent\AgentMarketing::bundling');
$routes->post('api/marketing/discount', 'Agent\AgentMarketing::discount');
$routes->post('api/marketing/promo', 'Agent\AgentMarketing::promo');
$routes->get('api/marketing/event', 'Agent\AgentMarketing::event');

// ==================== 03. AGENT SALES (BFS + ANN) ====================
$routes->get('agent/sales', 'Agent\AgentSales::index');
$routes->get('api/sales/overview', 'Agent\AgentSales::overview');
$routes->get('api/sales/history', 'Agent\AgentSales::history');
$routes->get('api/sales/top', 'Agent\AgentSales::top');
$routes->post('api/sales/predict', 'Agent\AgentSales::predict');

// ==================== 04. AGENT RESEP (EXPERT SYSTEM) ====================
$routes->get('agent/resep', 'Agent\AgentResep::index');
$routes->get('api/resep/products', 'Agent\AgentResep::products');
$routes->get('api/resep/overview', 'Agent\AgentResep::overview');
$routes->get('api/resep/stock', 'Agent\AgentResep::stock');
$routes->post('api/resep/structured', 'Agent\AgentResep::structured');
$routes->post('api/resep/simulate-manual', 'Agent\AgentResep::simulateManual');

// ==================== 05. AGENT INVENTORI (DFS + EVOLUTIONARY OPTIMIZATION) ====================
$routes->get('agent/inventori', 'Agent\AgentInventori::index');
$routes->addRedirect('agent/inventory', 'agent/inventori');
$routes->get('api/inventori/overview', 'Agent\AgentInventori::overview');
$routes->get('api/inventori/impact', 'Agent\AgentInventori::impact');
$routes->post('api/inventori/allocate', 'Agent\AgentInventori::allocate');

// ==================== 06. AGENT FOOD WASTE (FUZZY LOGIC) ====================
$routes->get('agent/foodwaste', 'Agent\AgentFoodwaste::index');
$routes->addRedirect('agent/food-waste', 'agent/foodwaste');
$routes->get('api/foodwaste/overview', 'Agent\AgentFoodwaste::overview');
$routes->post('api/foodwaste/check-bahan', 'Agent\AgentFoodwaste::checkBahan');
$routes->post('api/foodwaste/check-produk', 'Agent\AgentFoodwaste::checkProduk');
$routes->get('api/foodwaste/recommend', 'Agent\AgentFoodwaste::recommend');

// ==================== 07. AGENT SENTIMEN (TF-IDF + NAIVE BAYES) ====================
$routes->get('agent/sentimen', 'Agent\AgentSentimen::index');
$routes->addRedirect('agent/sentiment', 'agent/sentimen');
$routes->addRedirect('agent/customer-sentiment', 'agent/sentimen');
$routes->get('api/sentimen/overview', 'Agent\AgentSentimen::overview');
$routes->post('api/sentimen/analyze', 'Agent\AgentSentimen::analyze');