<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Kunci password untuk akses lewat tunnel (link *.trycloudflare.com).
 *
 * - Dibuka dari komputer sendiri (localhost)  -> tidak perlu password.
 * - Dibuka lewat link tunnel                  -> harus masuk dulu di /masuk.
 *
 * Password diambil dari DIMSY_PASSWORD di file .env (tidak ikut ke GitHub).
 * Kalau DIMSY_PASSWORD kosong, akses lewat tunnel ditolak seluruhnya.
 */
class KunciTunnel implements FilterInterface
{
    public static function lewatTunnel(): bool
    {
        return (bool) preg_match('/^[a-z0-9-]+\.trycloudflare\.com$/i', $_SERVER['HTTP_HOST'] ?? '');
    }

    public static function password(): string
    {
        return trim((string) env('DIMSY_PASSWORD', ''));
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! self::lewatTunnel()) {
            return;
        }

        $path = trim($request->getUri()->getPath(), '/');
        if ($path === 'masuk' || session()->get('dimsy_masuk') === true) {
            return;
        }

        if (str_starts_with($path, 'api/')) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['jawaban' => 'Sesi habis. Muat ulang halaman lalu masukkan password.']);
        }

        $ke = '/' . $path;
        $query = $request->getUri()->getQuery();
        if ($query !== '') {
            $ke .= '?' . $query;
        }

        return service('response')->redirect('/masuk?ke=' . rawurlencode($ke));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
