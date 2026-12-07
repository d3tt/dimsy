<?php

namespace App\Controllers\Agent;

use App\Controllers\BaseController;

class AgentSentimen extends BaseController
{
    public function index()
    {
        return view('agent/agent_sentimen', [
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

    private function proxyPythonSentimen(string $endpoint, ?array $postBody = null, int $timeoutMs = 5000)
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init('http://127.0.0.1:8000' . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER    => true,
            CURLOPT_CONNECTTIMEOUT_MS => 400,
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
        if ($py = $this->proxyPythonSentimen('/api/sentimen/overview')) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala. Jalankan uvicorn untuk mengaktifkan Agent Sentimen.',
        ]);
    }

    public function analyze()
    {
        $payload = $this->request->getJSON(true) ?? [];
        if ($py = $this->proxyPythonSentimen('/api/sentimen/analyze', $payload, 8000)) {
            return $this->response->setJSON($py);
        }

        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }
}