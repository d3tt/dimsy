<?php

namespace App\Controllers;

use App\Filters\KunciTunnel;

/**
 * Halaman password untuk akses lewat tunnel. Lihat App\Filters\KunciTunnel.
 */
class Masuk extends BaseController
{
    public function index()
    {
        return $this->halaman('');
    }

    public function cek()
    {
        $benar = KunciTunnel::password();
        $isian = (string) $this->request->getPost('password');

        if ($benar === '') {
            return $this->halaman('Akses lewat link belum dibuka: pemilik belum mengisi DIMSY_PASSWORD di file .env.');
        }

        if (! hash_equals($benar, $isian)) {
            sleep(1); // memperlambat tebak-tebakan password
            return $this->halaman('Password salah.');
        }

        session()->regenerate();
        session()->set('dimsy_masuk', true);

        $ke = (string) $this->request->getGet('ke');
        // Hanya izinkan alamat di situs ini sendiri (diawali satu "/").
        if (! preg_match('#^/(?!/)#', $ke)) {
            $ke = '/';
        }

        return redirect()->to($ke);
    }

    private function halaman(string $pesan)
    {
        $ke   = esc((string) $this->request->getGet('ke'), 'url');
        $info = $pesan !== '' ? '<p class="err">' . esc($pesan) . '</p>' : '';

        return <<<HTML
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Masuk · Dimsy</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f6f3ee;color:#2b2420}
  form{width:min(360px,90vw);background:#fff;padding:32px 28px;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,.08)}
  h1{margin:0 0 4px;font-size:22px}
  p{margin:0 0 20px;color:#6b625c;font-size:14px}
  input{width:100%;padding:12px 14px;border:1px solid #d9d2cb;border-radius:10px;font-size:15px}
  input:focus{outline:2px solid #ea580c;border-color:transparent}
  button{margin-top:14px;width:100%;padding:12px;border:0;border-radius:10px;background:#ea580c;color:#fff;font-size:15px;font-weight:600;cursor:pointer}
  .err{margin:12px 0 0;color:#b91c1c;font-size:14px}
</style>
</head>
<body>
<form method="post" action="/masuk?ke={$ke}">
  <h1>Dimsy</h1>
  <p>Masukkan password untuk membuka dashboard.</p>
  <input type="password" name="password" placeholder="Password" autofocus required autocomplete="current-password">
  <button type="submit">Masuk</button>
  {$info}
</form>
</body>
</html>
HTML;
    }
}
