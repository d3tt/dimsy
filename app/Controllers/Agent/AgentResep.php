<?php

namespace App\Controllers\Agent;

use App\Controllers\BaseController;

class AgentResep extends BaseController
{
    /**
     * Halaman utama Agent Resep (/agent/resep)
     */
    public function index()
    {
        return view('agent/agent_resep', [
            'totalTabelDb' => $this->hitungTotalTabelDb(),
        ]);
    }

    /**
     * Hitung jumlah tabel di database 'dimsy' untuk badge topbar Data Sistem
     */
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

    /**
     * Proxy opsional ke backend Python (port 8000) jika uvicorn sedang aktif
     */
    private function proxyPythonResep(string $endpoint, ?array $postBody = null)
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init('http://127.0.0.1:8000' . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER    => true,
            CURLOPT_CONNECTTIMEOUT_MS => 300,
            CURLOPT_TIMEOUT_MS        => 2500,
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

    private function fmtIdNum(?float $val, int $nd = 2): string
    {
        if ($val === null) {
            return '-';
        }
        $s = number_format($val, $nd, ',', '.');
        if (strpos($s, ',') !== false) {
            $s = rtrim(rtrim($s, '0'), ',');
        }
        return $s;
    }

    private function muatBasisResepMysql(): array
    {
        $db = \Config\Database::connect();

        $stokRows = $db->query("SELECT * FROM `stok_gudang_dummy`")->getResultArray();
        $stock    = [];
        foreach ($stokRows as $r) {
            $bid = trim((string) ($r['id_bahan'] ?? ''));
            if ($bid === '') {
                continue;
            }
            $stock[$bid] = [
                'ingredient_id' => $bid,
                'name'          => trim((string) ($r['nama_bahan_baku'] ?? '')),
                'category'      => trim((string) ($r['kategori'] ?? '')),
                'stock'         => isset($r['stok_aktual']) && $r['stok_aktual'] !== '' ? (float) $r['stok_aktual'] : null,
                'unit'          => trim((string) ($r['satuan'] ?? '')),
                'minimum'       => isset($r['stok_minimum']) && $r['stok_minimum'] !== '' ? (float) $r['stok_minimum'] : 0.0,
            ];
        }

        $kompRows = $db->query("SELECT * FROM `komposisi_produk`")->getResultArray();
        $recipes  = [];
        foreach ($kompRows as $r) {
            $pid = trim((string) ($r['id_produk'] ?? ''));
            if ($pid === '') {
                continue;
            }
            if (!isset($recipes[$pid])) {
                $pkg      = trim((string) ($r['paket_produk'] ?? '-'));
                $yieldPcs = (int) round((float) ($r['isi_produk'] ?? 1));
                $pkTxt    = ($pkg !== '' && $pkg !== '-') ? " paket {$pkg}" : '';
                $name     = trim((string) ($r['nama_produk'] ?? ''));
                $series   = trim((string) ($r['kategori_produk'] ?? ''));

                $recipes[$pid] = [
                    'product_id' => $pid,
                    'name'       => $name,
                    'series'     => $series,
                    'package'    => $pkg,
                    'yield_pcs'  => max(1, $yieldPcs),
                    'label'      => "{$name} [{$series}{$pkTxt}, isi {$yieldPcs} pcs]",
                    'lines'      => [],
                ];
            }
            if (!isset($r['jumlah_pemakaian']) || $r['jumlah_pemakaian'] === '' || $r['jumlah_pemakaian'] === null) {
                continue;
            }
            $recipes[$pid]['lines'][] = [
                'ingredient_id' => trim((string) ($r['id_bahan'] ?? '')),
                'ingredient'    => trim((string) ($r['nama_bahan'] ?? '')),
                'group'         => trim((string) ($r['kelompok_hpp'] ?? '')),
                'qty'           => (float) $r['jumlah_pemakaian'],
                'unit'          => trim((string) ($r['satuan_pemakaian'] ?? '')),
                'note'          => trim((string) ($r['keterangan'] ?? '')),
            ];
        }

        return ['recipes' => $recipes, 'stock' => $stock];
    }

    private function hitungMaxBatches(array $rec, array $stock, bool $useSafety): array
    {
        $rows   = [];
        $ratios = [];

        foreach ($rec['lines'] as $ln) {
            $st = $stock[$ln['ingredient_id']] ?? null;
            if ($st === null || $st['stock'] === null) {
                $avail = null;
                $ratio = 0.0;
            } else {
                $avail = $useSafety ? max($st['stock'] - $st['minimum'], 0.0) : $st['stock'];
                $ratio = $ln['qty'] > 0 ? ($avail / $ln['qty']) : INF;
            }
            $ratios[] = $ratio;
            $rows[]   = ['ln' => $ln, 'avail' => $avail, 'ratio' => $ratio];
        }

        $finite   = array_values(array_filter($ratios, fn($v) => is_finite($v)));
        $minRatio = !empty($finite) ? min($finite) : 0.0;
        $maxPaket = (int) floor($minRatio + 1e-9);

        $limiting = [];
        foreach ($rows as $row) {
            if (is_finite($row['ratio']) && abs($row['ratio'] - $minRatio) < 1e-9) {
                $limiting[] = $row['ln'];
            }
        }

        return [
            'rows'      => $rows,
            'max_paket' => $maxPaket,
            'min_ratio' => $minRatio,
            'limiting'  => $limiting,
        ];
    }

    /* ==================== API ENDPOINTS AGENT RESEP ==================== */

    public function products()
    {
        if ($py = $this->proxyPythonResep('/api/resep/products')) {
            return $this->response->setJSON($py);
        }

        $kb  = $this->muatBasisResepMysql();
        $out = [];
        foreach ($kb['recipes'] as $rec) {
            $out[] = [
                'product_id' => $rec['product_id'],
                'name'       => $rec['name'],
                'series'     => $rec['series'],
                'package'    => $rec['package'],
                'yield_pcs'  => $rec['yield_pcs'],
            ];
        }
        return $this->response->setJSON($out);
    }

    public function overview()
    {
        if ($py = $this->proxyPythonResep('/api/resep/overview')) {
            return $this->response->setJSON($py);
        }

        $kb  = $this->muatBasisResepMysql();
        $out = [];
        foreach ($kb['recipes'] as $rec) {
            $mx  = $this->hitungMaxBatches($rec, $kb['stock'], false);
            $low = [];
            foreach ($rec['lines'] as $ln) {
                $st = $kb['stock'][$ln['ingredient_id']] ?? null;
                if ($st !== null && $st['stock'] !== null && $st['stock'] < $st['minimum']) {
                    $low[] = $ln['ingredient'];
                }
            }
            $out[] = [
                'product_id' => $rec['product_id'],
                'name'       => $rec['name'],
                'series'     => $rec['series'],
                'package'    => $rec['package'],
                'yield_pcs'  => $rec['yield_pcs'],
                'max_paket'  => $mx['max_paket'],
                'limiting'   => array_values(array_unique(array_map(fn($l) => $l['ingredient'], $mx['limiting']))),
                'low'        => array_values(array_unique($low)),
            ];
        }
        return $this->response->setJSON($out);
    }

    public function stock()
    {
        if ($py = $this->proxyPythonResep('/api/resep/stock')) {
            return $this->response->setJSON($py);
        }

        $kb = $this->muatBasisResepMysql();
        return $this->response->setJSON(array_values($kb['stock']));
    }

    public function structured()
    {
        $payload = $this->request->getJSON(true) ?? [];

        if ($py = $this->proxyPythonResep('/api/resep/structured', $payload)) {
            return $this->response->setJSON($py);
        }

        $intent = $payload['intent'] ?? 'recipe';
        if ($intent === 'simulate_manual') {
            return $this->jalankanSimulasiManualMysql($payload);
        }

        $pid        = trim((string) ($payload['product_id'] ?? ''));
        $targetQty  = isset($payload['target_qty']) ? (float) $payload['target_qty'] : null;
        $targetUnit = (($payload['target_unit'] ?? 'paket') === 'pcs') ? 'pcs' : 'paket';

        $kb = $this->muatBasisResepMysql();
        if (!isset($kb['recipes'][$pid])) {
            return $this->response->setJSON([
                'status' => 'error',
                'error'  => ['code' => 'PRODUCT_NOT_FOUND', 'message' => "Produk '{$pid}' tidak ditemukan."],
            ]);
        }

        $rec = $kb['recipes'][$pid];

        if ($intent === 'recipe') {
            return $this->response->setJSON([
                'status'     => 'ok',
                'intent'     => 'recipe',
                'product_id' => $pid,
                'data'       => [
                    'status'     => 'ok',
                    'product_id' => $rec['product_id'],
                    'name'       => $rec['name'],
                    'series'     => $rec['series'],
                    'package'    => $rec['package'],
                    'yield_pcs'  => $rec['yield_pcs'],
                    'label'      => $rec['label'],
                    'lines'      => $rec['lines'],
                ],
            ]);
        }

        $discrete  = ['pcs', 'butir', 'lembar', 'pasang'];
        $needById  = [];
        $hasTarget = ($targetQty !== null && $targetQty > 0);
        if ($hasTarget) {
            $targetPcs = ($targetUnit === 'paket') ? ($targetQty * $rec['yield_pcs']) : $targetQty;
            $factor    = $targetPcs / $rec['yield_pcs'];
            foreach ($rec['lines'] as $ln) {
                $raw  = $ln['qty'] * $factor;
                $need = in_array(strtolower($ln['unit']), $discrete, true)
                    ? (float) ceil($raw - 1e-9)
                    : round($raw, 4);
                $needById[$ln['ingredient_id']] = $need;
            }
        }

        $mx     = $this->hitungMaxBatches($rec, $kb['stock'], false);
        $mxSafe = $this->hitungMaxBatches($rec, $kb['stock'], true);

        // Aturan Expert System R1–R6
        $findings   = [];
        $rulesFired = [];
        $table      = [];

        foreach ($mx['rows'] as $row) {
            $ln         = $row['ln'];
            $st         = $kb['stock'][$ln['ingredient_id']] ?? null;
            $stockVal   = ($st !== null) ? $st['stock'] : null;
            $minVal     = ($st !== null) ? $st['minimum'] : 0.0;
            $targetNeed = $needById[$ln['ingredient_id']] ?? null;
            $ratio      = $row['ratio'];
            $perBatch   = $ln['qty'];
            $maxFrom    = is_finite($ratio) ? (int) floor($ratio + 1e-9) : null;

            $table[] = [
                'ingredient_id'       => $ln['ingredient_id'],
                'ingredient'          => $ln['ingredient'],
                'unit'                => $ln['unit'],
                'per_paket'           => round($perBatch, 4),
                'stock'               => $stockVal !== null ? round($stockVal, 4) : null,
                'minimum'             => round($minVal, 4),
                'max_paket_from_this' => $maxFrom,
                'target_need'         => $targetNeed,
            ];

            if ($stockVal === null) {
                $rulesFired[] = 'R1_DATA_STOK_HILANG';
                $findings[]   = [
                    'severity' => 'KRITIS',
                    'rule'     => 'R1',
                    'message'  => "Data stok {$ln['ingredient']} tidak ada -> produksi dianggap tidak bisa.",
                ];
            }

            if ($stockVal !== null && $stockVal < $minVal) {
                $rulesFired[] = 'R2_STOK_DI_BAWAH_MINIMUM';
                $findings[]   = [
                    'severity' => 'PERINGATAN',
                    'rule'     => 'R2',
                    'message'  => "{$ln['ingredient']} sudah di bawah stok minimum ("
                        . $this->fmtIdNum($stockVal) . " < " . $this->fmtIdNum($minVal) . " {$ln['unit']}).",
                ];
            }

            if (is_finite($ratio) && abs($ratio - $mx['min_ratio']) < 1e-9) {
                $rulesFired[] = 'R3_BAHAN_PEMBATAS';
                $findings[]   = [
                    'severity' => 'INFO',
                    'rule'     => 'R3',
                    'message'  => "{$ln['ingredient']} adalah bahan pembatas (stok "
                        . $this->fmtIdNum($stockVal) . " {$ln['unit']}, butuh "
                        . $this->fmtIdNum($perBatch) . " {$ln['unit']}/paket).",
                ];

                $tambah       = $perBatch * ($mx['max_paket'] + 1) - ($stockVal ?? 0.0);
                $rulesFired[] = 'R6_REKOMENDASI_RESTOK';
                $findings[]   = [
                    'severity' => 'INFO',
                    'rule'     => 'R6',
                    'message'  => "Rekomendasi: tambah stok {$ln['ingredient']} minimal "
                        . $this->fmtIdNum($tambah) . " {$ln['unit']} untuk menambah 1 paket produksi.",
                ];
            }

            if ($stockVal !== null && $stockVal >= $minVal && $mx['max_paket'] > 0) {
                $sisa = $stockVal - ($perBatch * $mx['max_paket']);
                if ($sisa < $minVal - 1e-9) {
                    $rulesFired[] = 'R4_PRODUKSI_MAKS_MENEMBUS_MINIMUM';
                    $findings[]   = [
                        'severity' => 'PERINGATAN',
                        'rule'     => 'R4',
                        'message'  => "Produksi maksimum menyisakan {$ln['ingredient']} "
                            . $this->fmtIdNum(max(0.0, $sisa)) . " {$ln['unit']}, di bawah stok minimum ("
                            . $this->fmtIdNum($minVal) . ").",
                    ];
                }
            }

            if ($targetNeed !== null && (($stockVal ?? 0.0) + 1e-9) < $targetNeed) {
                $kurang       = $targetNeed - ($stockVal ?? 0.0);
                $rulesFired[] = 'R5_KEKURANGAN_UNTUK_TARGET';
                $findings[]   = [
                    'severity' => 'KRITIS',
                    'rule'     => 'R5',
                    'message'  => "Untuk target, {$ln['ingredient']} kurang "
                        . $this->fmtIdNum($kurang) . " {$ln['unit']} (butuh "
                        . $this->fmtIdNum($targetNeed) . ", stok " . $this->fmtIdNum($stockVal) . ").",
                ];
            }
        }

        $targetFeasible = null;
        if ($hasTarget) {
            $targetFeasible = true;
            foreach ($table as $t) {
                if ($t['stock'] === null || ($t['stock'] + 1e-9) < $t['target_need']) {
                    $targetFeasible = false;
                    break;
                }
            }
        }

        return $this->response->setJSON([
            'status'     => 'ok',
            'intent'     => 'feasibility',
            'product_id' => $pid,
            'data'       => [
                'status'                 => 'ok',
                'product_id'             => $pid,
                'label'                  => $rec['label'],
                'yield_pcs'              => $rec['yield_pcs'],
                'max_paket'              => $mx['max_paket'],
                'max_pcs'                => $mx['max_paket'] * $rec['yield_pcs'],
                'max_paket_keep_minimum' => $mxSafe['max_paket'],
                'max_pcs_keep_minimum'   => $mxSafe['max_paket'] * $rec['yield_pcs'],
                'limiting'               => array_map(fn($l) => ['ingredient' => $l['ingredient'], 'unit' => $l['unit']], $mx['limiting']),
                'limiting_keep_minimum'  => array_map(fn($l) => $l['ingredient'], $mxSafe['limiting']),
                'table'                  => $table,
                'target_qty'             => $hasTarget ? $targetQty : null,
                'target_unit'            => $hasTarget ? $targetUnit : null,
                'target_feasible'        => $targetFeasible,
                'findings'               => $findings,
                'rules_fired'            => $rulesFired,
            ],
        ]);
    }

    public function simulateManual()
    {
        $payload = $this->request->getJSON(true) ?? [];

        if ($py = $this->proxyPythonResep('/api/resep/simulate-manual', $payload)) {
            return $this->response->setJSON($py);
        }

        return $this->jalankanSimulasiManualMysql($payload);
    }

    private function konversiSatuanStok(float $nilai, string $satuanInput, string $satuanResep): ?float
    {
        $uIn   = strtolower(trim($satuanInput));
        $uRec  = strtolower(trim($satuanResep));
        $alias = [
            'kilogram' => 'kg', 'kilo' => 'kg', 'gr' => 'gram', 'g' => 'gram',
            'l' => 'liter', 'buah' => 'pcs', 'biji' => 'pcs',
        ];
        $uIn  = $alias[$uIn] ?? $uIn;
        $uRec = $alias[$uRec] ?? $uRec;

        if ($uIn === $uRec) {
            return $nilai;
        }
        $konv = [
            'kg|gram'  => 1000.0,
            'gram|kg'  => 0.001,
            'liter|ml' => 1000.0,
            'ml|liter' => 0.001,
        ];
        $key = $uIn . '|' . $uRec;
        return isset($konv[$key]) ? $nilai * $konv[$key] : null;
    }

    private function parseStokManualUser(string $teks, array $stock): array
    {
        $low = strtolower($teks);
        $low = str_replace(['daging ayam', 'ayam giling'], 'daging paha giling', $low);
        if (strpos($low, 'ayam') !== false && strpos($low, 'daging') === false) {
            $low = preg_replace('/\bayam\b/', 'daging paha giling', $low);
        }

        $pat   = '/([a-z\s]{2,35}?)\s+(\d+(?:[.,]\d+)?)\s*(kilogram|kilo|kg|gram|gr|g|liter|ml|l|pcs|buah|butir|pack|botol|bungkus|lembar|pasang|ikat|papan)\b/';
        $hasil = [];

        if (preg_match_all($pat, $low, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $kandidatNama = trim(preg_replace('/\b(stok|saya|punya|ada|kalau|jika|dengan|dan|sebanyak)\b/', ' ', $m[1]));
                if ($kandidatNama === '') {
                    continue;
                }
                $jumlah = (float) str_replace(',', '.', $m[2]);
                $satuan = $m[3];
                if ($jumlah <= 0) {
                    continue;
                }

                preg_match_all('/[a-z]+/', $kandidatNama, $tokMatches);
                $toks = array_unique($tokMatches[0] ?? []);
                if (empty($toks)) {
                    continue;
                }

                $cocokList = [];
                foreach ($stock as $st) {
                    preg_match_all('/[a-z]+/', strtolower($st['name']), $stTokMatches);
                    $stToks = array_unique($stTokMatches[0] ?? []);
                    $irisan = count(array_intersect($toks, $stToks));
                    $skor   = $irisan / count($toks);
                    if ($skor >= 0.5) {
                        $cocokList[] = ['skor' => $skor, 'st' => $st];
                    }
                }

                usort($cocokList, fn($a, $b) => $b['skor'] <=> $a['skor']);
                foreach (array_slice($cocokList, 0, 2) as $item) {
                    $st      = $item['st'];
                    $qtyKonv = $this->konversiSatuanStok($jumlah, $satuan, $st['unit']);
                    if ($qtyKonv !== null) {
                        $hasil[$st['ingredient_id']] = [
                            'name' => $st['name'],
                            'qty'  => $qtyKonv,
                            'unit' => $st['unit'],
                        ];
                    }
                }
            }
        }

        return $hasil;
    }

    private function jalankanSimulasiManualMysql(array $payload)
    {
        $kb             = $this->muatBasisResepMysql();
        $pid            = trim((string) ($payload['product_id'] ?? ''));
        $daftarStokTeks = trim((string) ($payload['daftar_stok_teks'] ?? ''));
        $manualItems    = $payload['manual_items'] ?? [];

        $rec = null;
        if ($pid !== '') {
            if (!isset($kb['recipes'][$pid])) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'intent' => 'simulate_manual',
                    'error'  => ['code' => 'PRODUCT_NOT_FOUND', 'message' => "Produk '{$pid}' tidak ditemukan."],
                ]);
            }
            $rec = $kb['recipes'][$pid];
        } else {
            foreach (['PROD-001', 'PROD-002', 'PROD-008'] as $fallbackPid) {
                if (isset($kb['recipes'][$fallbackPid])) {
                    $rec = $kb['recipes'][$fallbackPid];
                    break;
                }
            }
            if ($rec === null && !empty($kb['recipes'])) {
                $rec = reset($kb['recipes']);
            }
        }

        if ($rec === null) {
            return $this->response->setJSON([
                'status' => 'error',
                'intent' => 'simulate_manual',
                'error'  => ['code' => 'NO_RECIPE', 'message' => 'Data resep belum tersedia.'],
            ]);
        }

        $stokUser = [];
        if (is_array($manualItems) && !empty($manualItems)) {
            foreach ($manualItems as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $bid = trim((string) ($item['ingredient_id'] ?? ''));
                $qty = isset($item['qty']) ? (float) str_replace(',', '.', (string) $item['qty']) : 0.0;
                if ($bid === '' || $qty <= 0 || !isset($kb['stock'][$bid])) {
                    continue;
                }
                $st      = $kb['stock'][$bid];
                $satIn   = trim((string) ($item['unit'] ?? $st['unit']));
                $qtyKonv = $this->konversiSatuanStok($qty, $satIn, $st['unit']);
                if ($qtyKonv === null) {
                    return $this->response->setJSON([
                        'status' => 'error',
                        'intent' => 'simulate_manual',
                        'error'  => [
                            'code'    => 'UNIT_MISMATCH',
                            'message' => "Satuan '{$satIn}' untuk {$st['name']} tidak kompatibel dengan satuan resep ({$st['unit']}).",
                        ],
                    ]);
                }
                $stokUser[$bid] = ['name' => $st['name'], 'qty' => $qtyKonv, 'unit' => $st['unit']];
            }
        } elseif ($daftarStokTeks !== '') {
            $stokUser = $this->parseStokManualUser($daftarStokTeks, $kb['stock']);
        }

        if (empty($stokUser)) {
            return $this->response->setJSON([
                'status' => 'error',
                'intent' => 'simulate_manual',
                'error'  => [
                    'code'    => 'EMPTY_STOCK_INPUT',
                    'message' => 'Masukkan minimal satu bahan dengan jumlah yang valid (contoh: Daging Paha Giling 2 kg, Kulit Dimsum 150 pcs).',
                ],
            ]);
        }

        $matched     = [];
        $unmentioned = [];
        foreach ($rec['lines'] as $ln) {
            if (isset($stokUser[$ln['ingredient_id']])) {
                $u       = $stokUser[$ln['ingredient_id']];
                $qtyKonv = $this->konversiSatuanStok($u['qty'], $u['unit'], $ln['unit']);
                if ($qtyKonv === null) {
                    continue;
                }
                $rasio   = $ln['qty'] > 0 ? ($qtyKonv / $ln['qty']) : 0.0;
                $maksPkt = (int) floor($rasio + 1e-9);
                $maksPcs = $maksPkt * $rec['yield_pcs'];
                $matched[] = [
                    'ingredient_id' => $ln['ingredient_id'],
                    'ingredient'    => $ln['ingredient'] ?: $u['name'],
                    'available'     => round($qtyKonv, 4),
                    'unit'          => $ln['unit'],
                    'per_paket'     => round($ln['qty'], 4),
                    'max_paket'     => $maksPkt,
                    'max_pcs'       => $maksPcs,
                    'is_limiting'   => false,
                ];
            } else {
                $unmentioned[] = [
                    'ingredient_id' => $ln['ingredient_id'],
                    'ingredient'    => $ln['ingredient'],
                    'per_paket'     => round($ln['qty'], 4),
                    'unit'          => $ln['unit'],
                ];
            }
        }

        if (empty($matched)) {
            return $this->response->setJSON([
                'status' => 'error',
                'intent' => 'simulate_manual',
                'error'  => [
                    'code'    => 'NO_MATCHING_INGREDIENTS',
                    'message' => "Bahan yang dimasukkan belum cocok dengan komposisi {$rec['label']}. Pilih atau sebutkan bahan yang dipakai pada resep ini.",
                ],
            ]);
        }

        usort($matched, fn($a, $b) => ($a['max_paket'] <=> $b['max_paket']) ?: ($a['max_pcs'] <=> $b['max_pcs']));
        $minPkt   = $matched[0]['max_paket'];
        $minPcs   = $matched[0]['max_pcs'];
        $limiting = [];

        foreach ($matched as &$m) {
            if ($m['max_paket'] === $minPkt) {
                $m['is_limiting'] = true;
                $limiting[]       = [
                    'ingredient_id' => $m['ingredient_id'],
                    'ingredient'    => $m['ingredient'],
                    'available'     => $m['available'],
                    'unit'          => $m['unit'],
                    'per_paket'     => $m['per_paket'],
                    'max_paket'     => $m['max_paket'],
                    'max_pcs'       => $m['max_pcs'],
                ];
            }
        }
        unset($m);

        return $this->response->setJSON([
            'status'     => 'ok',
            'intent'     => 'simulate_manual',
            'product_id' => $rec['product_id'],
            'data'       => [
                'status'      => 'ok',
                'product_id'  => $rec['product_id'],
                'label'       => $rec['label'],
                'yield_pcs'   => $rec['yield_pcs'],
                'max_paket'   => $minPkt,
                'max_pcs'     => $minPcs,
                'limiting'    => $limiting,
                'matched'     => $matched,
                'unmentioned' => $unmentioned,
            ],
        ]);
    }
}