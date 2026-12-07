<?php

namespace App\Controllers\Agent;

use App\Controllers\BaseController;

class AgentMarketing extends BaseController
{
    public function index()
    {
        return view('agent/agent_marketing', [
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

    private function proxyPythonMarketing(string $endpoint, ?array $postBody = null, int $timeoutMs = 10000)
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
        if ($py = $this->proxyPythonMarketing('/api/marketing/overview', null, 12000)) {
            return $this->response->setJSON($py);
        }
        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala. Jalankan uvicorn untuk mengaktifkan Agent Marketing.',
        ]);
    }

    public function bundling()
    {
        $payload = $this->request->getJSON(true) ?? [];
        if ($py = $this->proxyPythonMarketing('/api/marketing/bundling', $payload, 12000)) {
            return $this->response->setJSON($py);
        }
        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }

    public function discount()
    {
        $payload = $this->request->getJSON(true) ?? [];
        if ($py = $this->proxyPythonMarketing('/api/marketing/discount', $payload, 6000)) {
            return $this->response->setJSON($py);
        }
        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }

    public function promo()
    {
        $payload = $this->request->getJSON(true) ?? [];
        if ($py = $this->proxyPythonMarketing('/api/marketing/promo', $payload, 8000)) {
            return $this->response->setJSON($py);
        }
        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }

    public function event()
    {
        $ev = trim((string) $this->request->getGet('event'));
        $ep = '/api/marketing/event' . ($ev !== '' ? '?event=' . urlencode($ev) : '');
        if ($py = $this->proxyPythonMarketing($ep, null, 8000)) {
            return $this->response->setJSON($py);
        }
        return $this->response->setStatusCode(503)->setJSON([
            'status'  => 'error',
            'message' => 'Server AI Python (port 8000) belum menyala.',
        ]);
    }
}