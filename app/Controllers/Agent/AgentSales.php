<?php

namespace App\Controllers\Agent;

use App\Controllers\BaseController;

class AgentSales extends BaseController
{
    public function index()
    {
        return view('agent/agent_sales', [
            'totalTabelDb' => $this->hitungTotalTabelDb(),
        ]);
    }

    private function hitungTotalTabelDb(): int
    {
        try {
            $db     = \Config\Database::connect();
            $dbName = $db->getDatabase();
            $row    = $db->query(
                "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?",
                [$dbName]
            )->getRowArray();

            return (int) ($row['total'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function proxyPythonSales(string $endpoint, ?array $postBody = null, int $timeoutMs = 3500)
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init('http://127.0.0.1:8000' . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER    => true,
            CURLOPT_CONNECTTIMEOUT_MS => 350,
            CURLOPT_TIMEOUT_MS        => $timeoutMs,
            CURLOPT_HTTPHEADER        => ['Content-Type: application/json'],
        ]);
        if ($postBody !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postBody));
        }
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false || $code < 200 || $code >= 300) {
            return null;
        }
        $decoded = json_decode($resp, true);
        return is_array($decoded) ? $decoded : null;
    }

    public function overview()
    {
        $bulan  = trim((string) $this->request->getGet('bulan'));
        $params = $bulan !== '' ? ['bulan' => $bulan] : [];
        $ep     = '/api/sales/overview' . (!empty($params) ? '?' . http_build_query($params) : '');

        if ($py = $this->proxyPythonSales($ep)) {
            return $this->response->setJSON($py);
        }

        try {
            $db    = \Config\Database::connect();
            $where = $bulan !== '' ? " WHERE LOWER(TRIM(bulan)) = LOWER(?)" : "";
            $binds = $bulan !== '' ? [$bulan] : [];

            $cabangRows = $db->query(
                "SELECT TRIM(tempat_penjualan) AS tempat,
                        SUM(COALESCE(total_penjualan, 0)) AS omzet,
                        SUM(COALESCE(jumlah_terjual, 0)) AS paket,
                        COUNT(DISTINCT CONCAT(DATE(tanggal_penjualan), '-', COALESCE(id_transaksi, ''))) AS transaksi,
                        COUNT(DISTINCT DATE(tanggal_penjualan)) AS hari_jual
                 FROM `fix_data_penjualan_produk`{$where}
                 GROUP BY TRIM(tempat_penjualan)
                 ORDER BY omzet DESC",
                $binds
            )->getResultArray();

            $cabang = array_map(function ($r) {
                $hj  = max(1, (int) $r['hari_jual']);
                $trx = max(1, (int) $r['transaksi']);
                return [
                    'tempat'          => $r['tempat'],
                    'omzet'           => (int) round((float) $r['omzet']),
                    'paket'           => (int) round((float) $r['paket']),
                    'transaksi'       => (int) $r['transaksi'],
                    'hari_jual'       => (int) $r['hari_jual'],
                    'omzet_per_hari'  => (int) round((float) $r['omzet'] / $hj),
                    'rata2_transaksi' => (int) round((float) $r['omzet'] / $trx),
                ];
            }, $cabangRows);

            $bulananRows = $db->query(
                "SELECT TRIM(bulan) AS bulan,
                        SUM(COALESCE(total_penjualan, 0)) AS omzet,
                        SUM(COALESCE(jumlah_terjual, 0)) AS paket,
                        COUNT(DISTINCT CONCAT(DATE(tanggal_penjualan), '-', COALESCE(id_transaksi, ''))) AS transaksi,
                        COUNT(DISTINCT DATE(tanggal_penjualan)) AS hari_jual
                 FROM `fix_data_penjualan_produk`
                 WHERE LOWER(TRIM(bulan)) IN ('agustus', 'september')
                 GROUP BY TRIM(bulan)"
            )->getResultArray();

            $bulanan = array_map(fn($r) => [
                'bulan'          => $r['bulan'],
                'omzet'          => (int) round((float) $r['omzet']),
                'paket'          => (int) round((float) $r['paket']),
                'transaksi'      => (int) $r['transaksi'],
                'hari_jual'      => (int) $r['hari_jual'],
                'omzet_per_hari' => (int) round((float) $r['omzet'] / max(1, (int) $r['hari_jual'])),
            ], $bulananRows);

            $harianRows = $db->query(
                "SELECT DATE(tanggal_penjualan) AS tanggal,
                        MAX(TRIM(bulan)) AS bulan,
                        SUM(COALESCE(total_penjualan, 0)) AS omzet,
                        SUM(COALESCE(jumlah_terjual, 0)) AS paket,
                        COUNT(DISTINCT COALESCE(id_transaksi, '')) AS transaksi
                 FROM `fix_data_penjualan_produk`
                 WHERE tanggal_penjualan IS NOT NULL
                 GROUP BY DATE(tanggal_penjualan)
                 ORDER BY tanggal DESC"
            )->getResultArray();

            $produkRows = $db->query(
                "SELECT DISTINCT TRIM(nama_produk) AS produk FROM `fix_data_penjualan_produk` ORDER BY produk ASC"
            )->getResultArray();

            return $this->response->setJSON([
                'status'       => 'ok',
                'engine'       => 'BFS + ANN',
                'bulan_filter' => $bulan,
                'summary'      => [
                    'total_omzet'          => array_sum(array_column($cabang, 'omzet')),
                    'total_paket'          => array_sum(array_column($cabang, 'paket')),
                    'total_transaksi'      => array_sum(array_column($cabang, 'transaksi')),
                    'hari_buka'            => count($harianRows),
                    'cabang_unggul'        => $cabang[0]['tempat'] ?? '-',
                    'rentang_min'          => !empty($harianRows) ? end($harianRows)['tanggal'] : '-',
                    'rentang_max'          => !empty($harianRows) ? $harianRows[0]['tanggal'] : '-',
                    'validasi_semua_cocok' => false,
                ],
                'cabang'         => $cabang,
                'bulanan'        => $bulanan,
                'validasi_omzet' => [],
                'daftar_tanggal' => array_map(fn($r) => [
                    'tanggal'   => $r['tanggal'],
                    'bulan'     => $r['bulan'],
                    'omzet'     => (int) round((float) $r['omzet']),
                    'paket'     => (int) round((float) $r['paket']),
                    'transaksi' => (int) $r['transaksi'],
                ], $harianRows),
                'produk_list' => array_column($produkRows, 'produk'),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function history()
    {
        $params = array_filter([
            'tanggal' => trim((string) $this->request->getGet('tanggal')),
            'produk'  => trim((string) $this->request->getGet('produk')),
        ], fn($v) => $v !== '');

        $ep = '/api/sales/history' . (!empty($params) ? '?' . http_build_query($params) : '');
        if ($py = $this->proxyPythonSales($ep)) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala. Jalankan uvicorn untuk penelusuran graf BFS.',
        ]);
    }

    public function top()
    {
        $params = array_filter([
            'tempat' => trim((string) $this->request->getGet('tempat')),
            'bulan'  => trim((string) $this->request->getGet('bulan')),
            'top'    => (string) ($this->request->getGet('top') ?? '10'),
        ], fn($v) => $v !== '');

        $ep = '/api/sales/top' . (!empty($params) ? '?' . http_build_query($params) : '');
        if ($py = $this->proxyPythonSales($ep)) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }

    public function predict()
    {
        $payload = $this->request->getJSON(true) ?? [];
        if ($py = $this->proxyPythonSales('/api/sales/predict', $payload, 6000)) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala. Jalankan uvicorn untuk model prediksi ANN.',
        ]);
    }
}