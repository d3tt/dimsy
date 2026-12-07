<?php

namespace App\Controllers\Agent;

use App\Controllers\BaseController;

class AgentProduk extends BaseController
{
    public function index()
    {
        return view('agent/agent_produk', [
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

    private function proxyPythonProduk(string $endpoint, ?array $postBody = null)
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init('http://127.0.0.1:8000' . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER    => true,
            CURLOPT_CONNECTTIMEOUT_MS => 250,
            CURLOPT_TIMEOUT_MS        => 1800,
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

    public function catalog()
    {
        $kat      = trim((string) $this->request->getGet('kategori'));
        $q        = trim((string) $this->request->getGet('q'));
        $maxRaw   = $this->request->getGet('max_harga');
        $maxHarga = ($maxRaw !== null && $maxRaw !== '' && is_numeric($maxRaw)) ? (int) $maxRaw : null;

        $params = [];
        if ($kat !== '') {
            $params['kategori'] = $kat;
        }
        if ($q !== '') {
            $params['q']          = $q;
            $params['kata_kunci'] = $q;
        }
        if ($maxHarga !== null && $maxHarga > 0) {
            $params['max_harga'] = $maxHarga;
        }

        $endpoint = '/api/produk/catalog' . (!empty($params) ? '?' . http_build_query($params) : '');
        if ($py = $this->proxyPythonProduk($endpoint)) {
            return $this->response->setJSON($py);
        }

        // Fallback langsung dari MySQL (sesuai 5 kelas expert_system.py) jika Uvicorn sedang mati
        try {
            $db       = \Config\Database::connect();
            $prodRows = $db->query("SELECT * FROM `fix_data_produk` ORDER BY id_produk ASC")->getResultArray();
            $hppRows  = $db->query("SELECT * FROM `hpp_produk_aktual`")->getResultArray();

            $hargaPcsMap = [];
            foreach ($prodRows as $p) {
                $hargaPcsMap[trim((string) $p['id_produk'])] = (int) round((float) ($p['harga_produk_per_pcs'] ?? 0));
            }

            $katFilter = strtolower($kat);
            $qFilter   = strtolower($q);

            $all = [];
            foreach ($hppRows as $r) {
                $pid      = trim((string) ($r['id_produk'] ?? ''));
                $nama     = trim((string) ($r['nama_produk'] ?? ''));
                $kategori = trim((string) ($r['kategori_produk'] ?? ''));
                $paket    = trim((string) ($r['paket_produk'] ?? '-'));
                $isi      = max(1, (int) round((float) ($r['isi_produk'] ?? 1)));
                $harga    = (int) round((float) ($r['harga_produk'] ?? 0));
                $hpp      = (int) round((float) ($r['total_hpp_aktual'] ?? 0));
                $hppPcs   = (int) round((float) ($r['hpp_aktual_per_pcs'] ?? ($hpp / $isi)));
                $gmRaw    = (float) ($r['gross_margin_aktual'] ?? 0);
                $gmFrac   = $gmRaw <= 1.0 ? $gmRaw : ($gmRaw / 100.0);
                $gmPct    = round($gmFrac * 100, 1);
                $volAgs   = (int) round((float) ($r['terjual_agustus'] ?? 0));
                $volSep   = (int) round((float) ($r['terjual_september'] ?? 0));
                $totalVol = $volAgs + $volSep;

                if ($totalVol >= 50 && $gmFrac >= 0.50) {
                    $kelas = 'Menu Unggulan';
                    $tone  = 'ok';
                    $rekom = 'Pertahankan sebagai andalan katalog dan jaga konsistensi kualitasnya.';
                } elseif ($totalVol >= 50 && $gmFrac < 0.50) {
                    $kelas = 'Laris tapi Margin Tipis';
                    $tone  = 'warn';
                    $rekom = 'Sangat diminati, namun margin kotor di bawah 50%; pertimbangkan penyesuaian harga tipis atau efisiensi kemasan.';
                } elseif ($totalVol < 20 && $gmFrac >= 0.50) {
                    $kelas = 'Menu Potensial';
                    $tone  = 'ok';
                    $rekom = 'Keuntungan per porsi tinggi (>=50%) tapi penjualan masih sedikit; tonjolkan di posisi utama daftar menu.';
                } elseif ($totalVol < 20 && $gmFrac < 0.50) {
                    $kelas = 'Perlu Evaluasi';
                    $tone  = 'bad';
                    $rekom = 'Penjualan rendah dan margin tipis (<50%); evaluasi ulang harga jual atau pertimbangkan penyederhanaan varian.';
                } else {
                    $kelas = 'Menu Stabil';
                    $tone  = 'info';
                    $rekom = 'Performa menengah dan stabil; pantau berkala tanpa perlu perubahan mendesak.';
                }

                $findings = [
                    ['severity' => $tone === 'bad' ? 'KRITIS' : ($tone === 'warn' ? 'PERINGATAN' : 'INFO'), 'title' => 'Rekomendasi Pakar', 'message' => $rekom],
                ];
                if ($totalVol === 0) {
                    $findings[] = ['severity' => 'KRITIS', 'title' => 'Status Penjualan', 'message' => 'Belum ada transaksi (0 paket) pada Agustus–September 2026; cocok diuji dalam paket bundling.'];
                } elseif ($volAgs > 0 && $volSep !== $volAgs) {
                    $naik = $volSep > $volAgs;
                    $diff = number_format(abs($volSep - $volAgs) / $volAgs * 100, 1, ',', '.');
                    $findings[] = ['severity' => $naik ? 'INFO' : 'PERINGATAN', 'title' => 'Tren Bulanan', 'message' => ($naik ? "Naik +{$diff}%" : "Turun -{$diff}%") . " ({$volAgs} ke {$volSep} paket dari Agustus ke September)."];
                }

                $all[] = [
                    'product_id'    => $pid,
                    'name'          => $nama,
                    'series'        => $kategori,
                    'package'       => $paket,
                    'yield_pcs'     => $isi,
                    'harga_produk'  => $harga,
                    'harga_per_pcs' => $hargaPcsMap[$pid] ?? (int) round($harga / $isi),
                    'total_hpp'     => $hpp,
                    'hpp_per_pcs'   => $hppPcs,
                    'laba_kotor'    => $harga - $hpp,
                    'gross_margin'  => $gmPct,
                    'terjual_agt'   => $volAgs,
                    'terjual_sep'   => $volSep,
                    'total_terjual' => $totalVol,
                    'total_omzet'   => $totalVol * $harga,
                    'kelas'         => $kelas,
                    'status_tone'   => $tone,
                    'rekomendasi'   => $rekom,
                    'biaya_adonan'  => round((float) ($r['biaya_adonan_per_paket'] ?? 0), 2),
                    'biaya_kulit'   => round((float) ($r['biaya_kulit'] ?? 0), 2),
                    'biaya_saus'    => round((float) ($r['biaya_saus_topping'] ?? 0), 2),
                    'biaya_kemasan' => round((float) ($r['biaya_kemasan_pelengkap'] ?? 0), 2),
                    'biaya_5pct'    => round((float) ($r['biaya_tambahan_5pct'] ?? 0), 2),
                    'findings'      => $findings,
                ];
            }

            usort($all, fn($a, $b) => ($b['total_terjual'] <=> $a['total_terjual']) ?: ($b['gross_margin'] <=> $a['gross_margin']));
            foreach ($all as $i => &$x) {
                $x['peringkat'] = $i + 1;
            }
            unset($x);

            $urutan = ['Menu Unggulan', 'Laris tapi Margin Tipis', 'Menu Potensial', 'Menu Stabil', 'Perlu Evaluasi'];
            $ringkasanKelas = [];
            foreach ($urutan as $k) {
                $ringkasanKelas[$k] = count(array_filter($all, fn($x) => $x['kelas'] === $k));
            }

            $filtered = array_values(array_filter($all, function ($x) use ($katFilter, $qFilter, $maxHarga) {
                if ($katFilter !== '' && strtolower($x['series']) !== $katFilter) {
                    return false;
                }
                if ($qFilter !== '' && stripos($x['series'] . ' ' . $x['name'] . ' ' . $x['product_id'], $qFilter) === false) {
                    return false;
                }
                if ($maxHarga !== null && $maxHarga > 0 && $x['harga_produk'] > $maxHarga) {
                    return false;
                }
                return true;
            }));

            return $this->response->setJSON([
                'status'  => 'ok',
                'engine'  => 'DFS + Expert System',
                'summary' => [
                    'total_menu'      => count($all),
                    'total_terjual'   => array_sum(array_column($all, 'total_terjual')),
                    'total_omzet'     => array_sum(array_column($all, 'total_omzet')),
                    'avg_margin'      => count($all) ? round(array_sum(array_column($all, 'gross_margin')) / count($all), 1) : 0,
                    'ringkasan_kelas' => $ringkasanKelas,
                    'belum_terjual'   => count(array_filter($all, fn($x) => $x['total_terjual'] === 0)),
                    'top_product'     => $all[0] ?? null,
                ],
                'items' => $filtered,
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function simulate()
    {
        $payload = $this->request->getJSON(true) ?? [];

        if ($py = $this->proxyPythonProduk('/api/produk/simulate', $payload)) {
            return $this->response->setJSON($py);
        }

        try {
            $refId        = trim((string) ($payload['reference_id'] ?? ''));
            $isiBaru      = max(1, min(100, (int) ($payload['new_isi'] ?? 8)));
            $targetPct    = max(15.0, min(80.0, (float) ($payload['target_margin'] ?? 50.0)));
            $targetMargin = $targetPct / 100.0;

            $db   = \Config\Database::connect();
            $rows = $db->query(
                "SELECT p.*, h.hpp_aktual_per_pcs, h.total_hpp_aktual, h.gross_margin_aktual
                 FROM `fix_data_produk` p
                 LEFT JOIN `hpp_produk_aktual` h ON p.id_produk = h.id_produk"
            )->getResultArray();

            $targetRow = null;
            foreach ($rows as $r) {
                if (trim((string) $r['id_produk']) === $refId) {
                    $targetRow = $r;
                    break;
                }
            }
            if (!$targetRow) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Menu acuan tidak ditemukan.']);
            }

            $nama = trim((string) $targetRow['nama_produk']);
            $kat  = trim((string) $targetRow['kategori_produk']);

            $sameName = array_values(array_filter($rows, fn($r) =>
                strtolower(trim((string) $r['nama_produk'])) === strtolower($nama) &&
                strtolower(trim((string) $r['kategori_produk'])) === strtolower($kat)
            ));
            usort($sameName, fn($a, $b) => abs((int) $a['isi_produk'] - $isiBaru) <=> abs((int) $b['isi_produk'] - $isiBaru));
            $ref = $sameName[0] ?? $targetRow;

            $refIsi      = max(1, (int) round((float) $ref['isi_produk']));
            $refHppPcs   = (float) ($ref['hpp_aktual_per_pcs'] ?? 0);
            $refHargaPcs = (float) ($ref['harga_produk_per_pcs'] ?? 0);

            if ($isiBaru > $refIsi) {
                $faktor = 0.97;
                $aturan = 'Ukuran lebih besar dari referensi, sehingga diterapkan efisiensi 3% per pcs agar harga per pcs lebih hemat.';
            } elseif ($isiBaru < $refIsi) {
                $faktor = 1.04;
                $aturan = 'Ukuran lebih kecil dari referensi, sehingga diterapkan penyesuaian 4% per pcs untuk menutup porsi biaya kemasan.';
            } else {
                $faktor = 1.00;
                $aturan = 'Ukuran sama dengan varian referensi.';
            }

            $estHppPaket  = $refHppPcs * $isiBaru;
            $estHppBulat  = (int) round($estHppPaket);
            $hargaMin     = (int) (ceil(($estHppPaket / (1.0 - $targetMargin)) / 1000.0) * 1000);
            $hargaKonsist = (int) (round(($refHargaPcs * $faktor * $isiBaru) / 1000.0) * 1000);
            $hargaRekom   = max($hargaMin, $hargaKonsist);
            $labaPaket    = $hargaRekom - $estHppBulat;
            $marginPct    = $hargaRekom > 0 ? round(($labaPaket / $hargaRekom) * 100, 1) : 0.0;

            $tInt   = (int) round($targetPct);
            $pemicu = ($hargaMin > $hargaKonsist)
                ? 'Harga diangkat ke Rp' . number_format($hargaMin, 0, ',', '.') . " untuk menjaga margin tetap aman di atas target minimal {$tInt}%."
                : 'Harga mengikuti tangga harga katalog (Rp' . number_format($hargaKonsist, 0, ',', '.') . ") karena proyeksi marginnya sudah aman di atas target minimal {$tInt}%.";

            usort($sameName, fn($a, $b) => (int) $a['isi_produk'] <=> (int) $b['isi_produk']);
            $existing = array_map(fn($x) => [
                'product_id'    => trim((string) $x['id_produk']),
                'yield_pcs'     => (int) round((float) $x['isi_produk']),
                'package'       => trim((string) ($x['paket_produk'] ?? '-')),
                'harga_produk'  => (int) round((float) $x['harga_produk']),
                'harga_per_pcs' => (int) round((float) $x['harga_produk_per_pcs']),
                'total_hpp'     => (int) round((float) ($x['total_hpp_aktual'] ?? 0)),
                'gross_margin'  => round(((float) ($x['gross_margin_aktual'] ?? 0)) * 100, 1),
            ], $sameName);

            return $this->response->setJSON([
                'status' => 'ok',
                'engine' => 'DFS + Expert System',
                'data'   => [
                    'nama_produk'                 => $nama,
                    'kategori'                    => $kat,
                    'isi_baru'                    => $isiBaru,
                    'sumber_referensi'            => "varian eksisting {$nama} isi {$refIsi} pcs ({$kat})",
                    'estimasi_hpp_per_pcs'        => (int) round($refHppPcs),
                    'estimasi_hpp_paket'          => $estHppBulat,
                    'harga_min_margin'            => $hargaMin,
                    'harga_konsisten_katalog'     => $hargaKonsist,
                    'harga_rekomendasi'           => $hargaRekom,
                    'harga_per_pcs'               => (int) round($hargaRekom / $isiBaru),
                    'estimasi_laba_kotor_paket'   => $labaPaket,
                    'estimasi_laba_kotor_per_pcs' => (int) round($labaPaket / $isiBaru),
                    'estimasi_margin_pct'         => $marginPct,
                    'aturan_diterapkan'           => $aturan,
                    'pemicu_harga'                => $pemicu,
                    'target_margin_pct'           => round($targetPct, 1),
                    'already_exist'               => in_array($isiBaru, array_column($existing, 'yield_pcs'), true),
                    'existing_variants'           => $existing,
                    'notes'                       => [
                        ['severity' => 'INFO', 'title' => 'Aturan Tangga Harga', 'message' => $aturan],
                        ['severity' => $hargaRekom === $hargaKonsist ? 'INFO' : 'PERINGATAN', 'title' => 'Penentu Harga Akhir', 'message' => $pemicu],
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}