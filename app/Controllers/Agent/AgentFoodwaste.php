<?php

namespace App\Controllers\Agent;

use App\Controllers\BaseController;

class AgentFoodwaste extends BaseController
{
    public function index()
    {
        return view('agent/agent_foodwaste', [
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

    private function proxyPythonWaste(string $endpoint, ?array $postBody = null, int $timeoutMs = 3000)
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init('http://127.0.0.1:8000' . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER    => true,
            CURLOPT_CONNECTTIMEOUT_MS => 300,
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
        if ($py = $this->proxyPythonWaste('/api/foodwaste/overview')) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala. Jalankan uvicorn untuk mengaktifkan engine Fuzzy Logic.',
        ]);
    }

    public function checkBahan()
    {
        $payload = $this->request->getJSON(true) ?? [];
        if ($py = $this->proxyPythonWaste('/api/foodwaste/check-bahan', $payload)) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }

    public function checkProduk()
    {
        $payload = $this->request->getJSON(true) ?? [];
        if ($py = $this->proxyPythonWaste('/api/foodwaste/check-produk', $payload)) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }

    public function recommend()
    {
        $params = array_filter([
            'focus_type'  => trim((string) $this->request->getGet('focus_type')),
            'focus_value' => trim((string) $this->request->getGet('focus_value')),
        ], fn($v) => $v !== '');

        $ep = '/api/foodwaste/recommend' . (!empty($params) ? '?' . http_build_query($params) : '');
        if ($py = $this->proxyPythonWaste($ep)) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }
}