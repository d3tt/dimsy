<?php
/*
 * =====================================================================
 *  DASHBOARD 7 KPI DAPOYUMYA  ·  app/Views/dashboard/index.php
 *  Palet Solid Warm Terracotta (Tanpa Gradasi, Tone Halus & Kontras)
 *  Interaktif penuh (cross-filtering live dari MySQL 'dimsy') + Tab Tableau
 * =====================================================================
 */

$ringkasan = include __DIR__ . '/ringkasan.php';
$periode   = $ringkasan['periode'] ?? '2 Agustus – 30 September 2026';

$kpiFiles = glob(__DIR__ . '/kpi/*.php') ?: [];
natsort($kpiFiles);
$kpis = array_map(fn($f) => include $f, array_values($kpiFiles));
usort($kpis, fn($a, $b) => $a['no'] <=> $b['no']);

if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('dashParseNum')) {
    function dashParseNum($val): float {
        if (is_int($val) || is_float($val)) return (float) $val;
        $raw = trim((string) $val);
        if ($raw === '' || $raw === '-') return 0.0;
        $isRp = stripos($raw, 'rp') !== false;
        $s = preg_replace('/[Rr][Pp]|%|\s/', '', $raw);
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        } elseif (substr_count($s, '.') > 1) {
            $s = str_replace('.', '', $s);
        } elseif (substr_count($s, '.') === 1 && ($isRp || preg_match('/^-?\d{1,3}\.\d{3}$/', $s))) {
            $s = str_replace('.', '', $s);
        }
        $s = preg_replace('/[^\d.\-]/', '', $s);
        return $s === '' ? 0.0 : (float) $s;
    }
}

if (!function_exists('vizMeta')) {
    function vizMeta(array $v): array {
        if (!empty($v['name'])) {
            [$wb, $sheet] = explode('/', $v['name'], 2);
            $v['img']  = $v['img']  ?? substr($wb, 0, 2) . '/' . $wb . '/' . $sheet;
            $v['open'] = $v['open'] ?? 'https://public.tableau.com/views/' . $v['name'];
        }
        $v['static'] = 'https://public.tableau.com/static/images/' . $v['img'] . '/1.png';
        $v['label']  = $v['label'] ?? 'Chart';
        return $v;
    }
}

if (!function_exists('tableauFromLink')) {
    function tableauFromLink(string $raw): ?array {
        $raw = html_entity_decode(trim($raw), ENT_QUOTES, 'UTF-8');
        if ($raw === '') return null;
        if (preg_match("/name=['\"]name['\"]\s+value=['\"]([^'\"]+)['\"]/i", $raw, $m)) {
            return ['name' => $m[1]];
        }
        if (preg_match("/name=['\"]path['\"]\s+value=['\"]shared\/([^'\"]+)['\"]/i", $raw, $m)) {
            $code = $m[1];
        } elseif (preg_match('~/shared/([A-Za-z0-9]+)~', $raw, $m)) {
            $code = $m[1];
        }
        if (isset($code)) {
            return [
                'path' => 'shared/' . $code,
                'img'  => substr($code, 0, 2) . '/' . $code,
                'open' => 'https://public.tableau.com/shared/' . $code,
            ];
        }
        if (preg_match('~/(?:viz|views)/([^/?#]+)/([^/?#]+)~', $raw, $m)) {
            return ['name' => $m[1] . '/' . $m[2]];
        }
        return null;
    }
}

if (!function_exists('normalizeTableau')) {
    function normalizeTableau($items): ?array {
        if (empty($items)) return null;
        $out = [];
        foreach ((array) $items as $i => $item) {
            $opts = is_array($item) ? $item : ['link' => (string) $item];
            if (!empty($opts['link'])) {
                $parsed = tableauFromLink($opts['link']);
                if (!$parsed) continue;
                $opts = array_merge($parsed, $opts);
            } elseif (empty($opts['name']) && empty($opts['path'])) {
                continue;
            }
            $opts += ['label' => 'Chart ' . ($i + 1), 'ratio' => 0.6, 'min' => 460, 'max' => 660];
            $out[] = $opts;
        }
        return $out ?: null;
    }
}

foreach ($kpis as &$kpi) {
    $kpi['tableau'] = normalizeTableau($kpi['tableau'] ?? null);
}
unset($kpi);

$terpasang = count(array_filter($kpis, fn($k) => !empty($k['tableau'])));

/* =====================================================================
   MUAT DATA TRANSAKSI LIVE DARI MYSQL 'dimsy' UNTUK CROSS-FILTERING
   Format ringkas per baris:
   [tgl, bln, minggu, hariIdx(0=Sen..6=Min), sesi, stand, kat, produk, qty, total, hpp, txKey]
   ===================================================================== */
$salesRecords = [];
$fixedCosts   = ['Agustus' => 6440000, 'September' => 6340000];

try {
    $db = \Config\Database::connect();

    $hppMap = [];
    $hppRows = $db->query("SELECT * FROM `hpp_produk_aktual`")->getResultArray();
    foreach ($hppRows as $hr) {
        $pid = trim((string) ($hr['id_produk'] ?? ''));
        if ($pid !== '') {
            $hppMap[$pid] = dashParseNum($hr['total_hpp_aktual'] ?? 0);
        }
    }

    $rows = $db->query("SELECT * FROM `fix_data_penjualan_produk`")->getResultArray();
    foreach ($rows as $r) {
        $pid = trim((string) ($r['id_produk'] ?? ''));
        if (strcasecmp($pid, 'Tidak Ketemu') === 0) continue;

        $tglRaw = trim((string) ($r['tanggal_penjualan'] ?? ''));
        if ($tglRaw === '') continue;
        $ts = strtotime($tglRaw);
        if ($ts === false) continue;

        $mNum = (int) date('n', $ts);
        if ($mNum === 10) continue;
        $bln = $mNum === 8 ? 'Agustus' : ($mNum === 9 ? 'September' : date('F', $ts));
        $tgl = date('Y-m-d', $ts);
        $hariIdx = (int) date('N', $ts) - 1;

        $mgRaw = (string) ($r['minggu_ke'] ?? ($r['minggu_ke-'] ?? ''));
        if (preg_match('/(\d+)/', $mgRaw, $mm)) {
            $mgNum = (int) $mm[1];
        } else {
            $mgNum = (int) ceil(((int) date('j', $ts)) / 7);
        }
        $mgLabel = ($mNum === 8 ? 'Agu ' : ($mNum === 9 ? 'Sep ' : substr($bln, 0, 3) . ' ')) . $mgNum;

        $wkt = strtolower(trim((string) ($r['waktu_penjualan'] ?? '')));
        if (str_contains($wkt, 'pagi')) {
            $sesi = 'Pagi';
        } elseif (str_contains($wkt, 'sore') || str_contains($wkt, 'malam')) {
            $sesi = 'Sore';
        } elseif (preg_match('/(\d{1,2})/', $wkt, $wm)) {
            $sesi = ((int) $wm[1]) < 14 ? 'Pagi' : 'Sore';
        } else {
            $sesi = 'Pagi';
        }

        $stRaw = strtolower(preg_replace('/\s+/', ' ', trim((string) ($r['tempat_penjualan'] ?? ''))));
        if ($stRaw === '') continue;
        $stand = ($stRaw === 'sp' || str_contains($stRaw, 'sp'))
            ? 'Stand SP'
            : (str_contains($stRaw, 'batu') ? 'Stand Batu Aji' : ucwords($stRaw));

        $katRaw = trim((string) ($r['kategori_produk'] ?? 'Lainnya'));
        $katLow = strtolower($katRaw);
        if (str_contains($katLow, 'premium')) $kat = 'Premium';
        elseif (str_contains($katLow, 'reguler') || str_contains($katLow, 'regular')) $kat = 'Reguler';
        elseif (str_contains($katLow, 'goreng')) $kat = 'Favorit Goreng';
        elseif (str_contains($katLow, 'family')) $kat = 'Family';
        else $kat = $katRaw ?: 'Lainnya';

        $produk = preg_replace('/\s+/', ' ', trim((string) ($r['nama_produk'] ?? '')));
        if ($produk === '') continue;

        $qty   = dashParseNum($r['jumlah_terjual'] ?? 0);
        $harga = dashParseNum($r['harga_produk'] ?? 0);
        $total = dashParseNum($r['total_penjualan'] ?? 0);
        if ($total <= 0 && $qty > 0 && $harga > 0) $total = $qty * $harga;

        $hppPerPkt = $hppMap[$pid] ?? ($total > 0 && $qty > 0 ? ($total / $qty) * 0.499 : 0);
        $hppTotal  = round($qty * $hppPerPkt);

        $txRaw = trim((string) ($r['id_transaksi'] ?? ''));
        $txKey = $tgl . '-' . ($txRaw !== '' ? $txRaw : count($salesRecords));

        $salesRecords[] = [
            $tgl,
            $bln,
            $mgLabel,
            $hariIdx,
            $sesi,
            $stand,
            $kat,
            $produk,
            (int) round($qty),
            (int) round($total),
            (int) $hppTotal,
            $txKey,
        ];
    }
} catch (\Throwable $e) {
    $salesRecords = [];
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dapoyumya | Dashboard 7 KPI</title>

    <link rel="icon" type="image/png" href="/img/dimsy_mascot.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        /* =====================================================================
           DESIGN SYSTEM — SOLID WARM TERRACOTTA (TANPA GRADASI)
           ===================================================================== */
        :root {
            --dy-primary: #d63b1f;
            --dy-primary-hover: #b82e15;
            --dy-primary-soft: #fff5eb;
            --dy-primary-border: #f5dfc9;
            --dy-orange: #e6611c;
            --dy-honey: #e59a24;
            --dy-emerald: #0f9d76;
            --dy-ink: #1e1b18;
            --dy-ink-soft: #4a453f;
            --dy-muted: #78716c;
            --dy-border: rgba(235, 222, 208, 0.88);
            --dy-line: #f5eee6;
            --dy-bg: #fffcf7;
        }

        * { box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            color: var(--dy-ink);
            background-color: var(--dy-bg);
            background-image:
                radial-gradient(ellipse 65% 55% at 10% 14%, rgba(254, 243, 199, 0.72) 0%, transparent 65%),
                radial-gradient(ellipse 60% 50% at 90% 10%, rgba(254, 226, 226, 0.56) 0%, transparent 62%),
                radial-gradient(ellipse 55% 48% at 50% 88%, rgba(255, 237, 213, 0.45) 0%, transparent 65%);
            background-attachment: fixed;
            -webkit-font-smoothing: antialiased;
        }

        @keyframes dyTuing {
            0%, 100% { transform: translateY(0) scale(1); }
            45% { transform: translateY(-4px) scale(1.04); }
        }

        /* ---------- Top Navbar ---------- */
        .db-navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--dy-border);
            padding: 10px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 120;
        }
        .db-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--dy-ink);
        }
        .db-brand img { width: 32px; height: 32px; object-fit: contain; }
        .db-brand-main { font-weight: 700; font-size: 0.95rem; line-height: 1.15; color: var(--dy-ink); }
        .db-brand-sub { font-size: 0.7rem; color: var(--dy-muted); font-weight: 500; }

        .db-nav-actions { display: flex; align-items: center; gap: 9px; }
        .db-nav-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 50px;
            font-size: 0.77rem;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid var(--dy-border);
            background: #ffffff;
            color: #57534e;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .db-nav-pill:hover { border-color: var(--dy-primary-border); background: var(--dy-primary-soft); color: var(--dy-primary); }
        .db-nav-pill.is-primary {
            background: var(--dy-primary);
            border-color: var(--dy-primary);
            color: #ffffff;
            box-shadow: 0 3px 10px rgba(201, 59, 29, 0.18);
        }
        .db-nav-pill.is-primary:hover { background: var(--dy-primary-hover); border-color: var(--dy-primary-hover); color: #ffffff; }

        .db-owner-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #ffffff;
            border: 1px solid var(--dy-border);
            padding: 4px 6px 4px 12px;
            border-radius: 50px;
            font-size: 0.77rem;
            font-weight: 600;
            color: var(--dy-ink);
            cursor: pointer;
        }
        .db-owner-badge {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: var(--dy-primary-soft);
            color: var(--dy-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.68rem;
            font-weight: 700;
        }
        .db-profile-menu {
            width: 245px;
            border-radius: 16px;
            border: 1px solid var(--dy-border);
            box-shadow: 0 14px 32px rgba(28, 25, 23, 0.10);
            padding: 14px 16px;
            margin-top: 8px !important;
        }

        /* ---------- Wrapper Utama ---------- */
        .db-wrap {
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: 18px 24px 48px;
        }

        /* Header Halaman */
        .db-top-header { margin-bottom: 14px; }
        .db-back-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.76rem;
            font-weight: 500;
            color: var(--dy-muted);
            text-decoration: none;
            padding: 5px 13px;
            border-radius: 50px;
            background: #ffffff;
            border: 1px solid var(--dy-border);
            margin-bottom: 10px;
            transition: all 0.16s ease;
        }
        .db-back-pill:hover { color: var(--dy-primary); border-color: var(--dy-primary-border); background: var(--dy-primary-soft); }

        .db-title-line { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .db-page-title {
            font-size: 1.72rem;
            font-weight: 700;
            color: var(--dy-ink);
            letter-spacing: -0.02em;
            margin: 0;
            line-height: 1.2;
        }
        .db-page-title span { color: var(--dy-primary); }
        .db-algo-pill {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--dy-primary);
            background: var(--dy-primary-soft);
            border: 1px solid var(--dy-primary-border);
            padding: 4px 11px;
            border-radius: 50px;
        }

        .db-dimsy-line {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 6px;
            font-size: 0.82rem;
            color: #57534e;
            line-height: 1.45;
        }
        .db-dimsy-line img { width: 22px; height: 22px; object-fit: contain; flex-shrink: 0; }
        .db-dimsy-line:hover img { animation: dyTuing 0.85s ease infinite; }
        .db-dimsy-line strong { color: var(--dy-ink); font-weight: 600; }

        /* Baris Tab Navigasi + Kapsul Ringkasan */
        .db-nav-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .db-tabs {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #ffffff;
            border: 1px solid var(--dy-border);
            padding: 4px;
            border-radius: 50px;
            flex-wrap: wrap;
        }
        .db-tab-btn {
            border: none;
            background: transparent;
            color: #57534e;
            font-size: 0.79rem;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .db-tab-btn:hover { color: var(--dy-primary); background: var(--dy-primary-soft); }
        .db-tab-btn[aria-current="page"] {
            background: var(--dy-primary);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(201, 59, 29, 0.2);
        }

        .db-summary-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid var(--dy-border);
            border-radius: 50px;
            padding: 7px 15px;
            font-size: 0.77rem;
            color: #57534e;
            flex-wrap: wrap;
        }
        .db-summary-pill strong { color: var(--dy-ink); font-weight: 600; }
        .db-sum-sep { width: 1px; height: 13px; background: #e8ddd0; display: inline-block; }

        .db-screen[hidden] { display: none !important; }

        /* =====================================================================
           INTERACTIVE SLICER BAR
           ===================================================================== */
        .db-slicer-bar {
            background: #ffffff;
            border: 1px solid var(--dy-border);
            border-radius: 18px;
            padding: 12px 16px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .db-slicer-groups {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .db-slicer-group {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }
        .db-slicer-lbl {
            font-size: 0.69rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--dy-muted);
            margin-right: 2px;
        }
        .db-slicer-sep { width: 1px; height: 22px; background: var(--dy-border); }
        .db-slicer-btn {
            border: 1px solid var(--dy-border);
            background: #fcfaf8;
            color: #57534e;
            font-size: 0.74rem;
            font-weight: 500;
            padding: 5px 12px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .db-slicer-btn:hover { border-color: var(--dy-primary-border); background: var(--dy-primary-soft); color: var(--dy-primary); }
        .db-slicer-btn[aria-pressed="true"] {
            background: var(--dy-primary);
            border-color: var(--dy-primary);
            color: #ffffff;
            font-weight: 600;
        }
        .db-slicer-select {
            font-size: 0.74rem;
            font-weight: 500;
            padding: 5px 12px;
            border-radius: 50px;
            border: 1px solid var(--dy-border);
            background: #fcfaf8;
            color: var(--dy-ink);
            outline: none;
            cursor: pointer;
        }
        .db-slicer-select:focus { border-color: var(--dy-primary); background: #ffffff; }

        .db-reset-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: 1px solid var(--dy-primary-border);
            background: var(--dy-primary-soft);
            color: var(--dy-primary);
            font-size: 0.73rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .db-reset-btn:hover { background: var(--dy-primary); border-color: var(--dy-primary); color: #ffffff; }
        .db-reset-btn[hidden] { display: none !important; }

        .db-active-filters {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 14px;
            padding: 9px 14px;
            border-radius: 14px;
            background: var(--dy-primary-soft);
            border: 1px solid var(--dy-primary-border);
            font-size: 0.75rem;
            color: var(--dy-primary-hover);
        }
        .db-active-filters[hidden] { display: none !important; }
        .db-af-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffff;
            border: 1px solid var(--dy-primary-border);
            color: var(--dy-primary);
            font-weight: 600;
            font-size: 0.72rem;
            padding: 3px 10px;
            border-radius: 50px;
            cursor: pointer;
        }
        .db-af-tag:hover { background: var(--dy-primary); border-color: var(--dy-primary); color: #ffffff; }

        /* =====================================================================
           TAB 1: BENTO DASHBOARD 7 KPI
           ===================================================================== */
        .db-headline-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 14px;
        }
        .db-stat-card {
            background: #ffffff;
            border: 1px solid var(--dy-border);
            border-radius: 18px;
            padding: 16px 18px;
            position: relative;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        }
        .db-stat-card::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: var(--dy-primary);
        }
        .db-stat-card:hover {
            transform: translateY(-2px);
            border-color: var(--dy-primary-border);
            box-shadow: 0 10px 22px rgba(28, 25, 23, 0.05);
        }
        .db-stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }
        .db-stat-lbl { font-size: 0.73rem; font-weight: 600; color: var(--dy-muted); }
        .db-stat-ico {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: var(--dy-primary-soft);
            color: var(--dy-primary);
            display: grid;
            place-items: center;
            font-size: 0.88rem;
        }
        .db-stat-val {
            font-size: 1.52rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1.2;
            color: var(--dy-ink);
        }
        .db-stat-sub { font-size: 0.72rem; color: var(--dy-muted); margin-top: 4px; }
        .db-stat-sub b { color: var(--dy-ink-soft); font-weight: 600; }

        /* Baris Sorotan Cepat */
        .db-alert-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            background: #ffffff;
            border: 1px solid var(--dy-border);
            border-radius: 16px;
            padding: 10px 16px;
            margin-bottom: 14px;
        }
        .db-alert-label {
            font-size: 0.73rem;
            font-weight: 600;
            color: var(--dy-muted);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .db-alert-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .db-sorotan-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 50px;
            border: 1px solid var(--dy-primary-border);
            background: var(--dy-primary-soft);
            color: var(--dy-primary);
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .db-sorotan-chip:hover {
            background: var(--dy-primary);
            border-color: var(--dy-primary);
            color: #ffffff;
            transform: translateY(-1px);
        }

        /* Grid Bento 7 Chart */
        .db-bento-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 14px;
        }
        .db-span-7 { grid-column: span 7; }
        .db-span-5 { grid-column: span 5; }
        .db-span-4 { grid-column: span 4; }

        .db-chart-card {
            background: #ffffff;
            border: 1px solid var(--dy-border);
            border-radius: 20px;
            padding: 17px 19px 15px;
            display: flex;
            flex-direction: column;
            min-width: 0;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .db-chart-card:hover {
            border-color: var(--dy-primary-border);
            box-shadow: 0 10px 24px rgba(28, 25, 23, 0.045);
        }
        .db-chart-card.is-filtered {
            border-color: var(--dy-primary);
            box-shadow: 0 0 0 2px rgba(201, 59, 29, 0.12);
        }
        .db-chart-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }
        .db-chart-meta {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 3px;
            flex-wrap: wrap;
        }
        .db-kpi-tag {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.65rem;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 50px;
            background: var(--dy-primary-soft);
            color: var(--dy-primary);
            border: 1px solid var(--dy-primary-border);
        }
        .db-pic-txt { font-size: 0.7rem; color: var(--dy-muted); font-weight: 500; }
        .db-chart-title { font-size: 0.92rem; font-weight: 700; color: var(--dy-ink); margin: 0; line-height: 1.3; }
        .db-chart-sub { font-size: 0.71rem; color: var(--dy-muted); margin-top: 2px; }

        .db-card-controls {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .db-mini-seg {
            display: inline-flex;
            background: #f8f4ef;
            border: 1px solid var(--dy-border);
            border-radius: 50px;
            padding: 2px;
        }
        .db-mini-seg button {
            border: none;
            background: transparent;
            color: var(--dy-muted);
            font-size: 0.66rem;
            font-weight: 600;
            padding: 3px 9px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .db-mini-seg button.is-on {
            background: var(--dy-primary);
            color: #ffffff;
        }
        .db-open-tbl-btn {
            border: 1px solid var(--dy-border);
            background: #fcfaf8;
            color: #57534e;
            font-size: 0.68rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .db-open-tbl-btn:hover {
            border-color: var(--dy-primary-border);
            background: var(--dy-primary-soft);
            color: var(--dy-primary);
        }

        .db-canvas-box { position: relative; height: 225px; width: 100%; flex: 1; }
        .db-canvas-box.is-donut { height: 210px; }
        .db-canvas-box canvas { cursor: pointer; }

        .db-chart-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 10px;
            padding-top: 9px;
            border-top: 1px solid var(--dy-line);
            font-size: 0.72rem;
            color: var(--dy-muted);
            flex-wrap: wrap;
        }
        .db-chart-foot strong { color: var(--dy-ink); font-weight: 600; }
        .db-badge-soft {
            font-size: 0.68rem;
            font-weight: 600;
            padding: 2px 9px;
            border-radius: 50px;
            background: var(--dy-primary-soft);
            color: var(--dy-primary);
            border: 1px solid var(--dy-primary-border);
        }

        /* =====================================================================
           TAB 2: DETAIL TABLEAU INTERAKTIF
           ===================================================================== */
        .db-kpi-switcher { display: flex; gap: 7px; flex-wrap: wrap; margin-bottom: 16px; }
        .db-kpi-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 0.76rem;
            font-weight: 500;
            padding: 7px 13px;
            border-radius: 50px;
            border: 1px solid var(--dy-border);
            background: #ffffff;
            color: #44403c;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .db-kpi-pill:hover { border-color: var(--dy-primary-border); background: var(--dy-primary-soft); color: var(--dy-primary); }
        .db-kpi-pill[aria-pressed="true"] {
            background: var(--dy-primary);
            border-color: var(--dy-primary);
            color: #ffffff;
            font-weight: 600;
        }
        .db-kpi-pill .pnum { font-family: 'JetBrains Mono', monospace; font-size: 0.68rem; font-weight: 700; opacity: 0.85; }

        .db-tableau-panel[hidden] { display: none !important; }

        .db-detail-grid { display: grid; grid-template-columns: 1fr 345px; gap: 16px; align-items: start; }
        .db-card {
            background: #ffffff;
            border: 1px solid var(--dy-border);
            border-radius: 20px;
            padding: 18px 20px;
            margin-bottom: 14px;
        }
        .db-hero-card {
            position: relative;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid var(--dy-border);
            border-radius: 20px;
            padding: 18px 20px;
            margin-bottom: 14px;
        }
        .db-hero-card::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: var(--dy-primary);
        }

        .db-det-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .db-det-title { font-size: 1.08rem; font-weight: 700; color: var(--dy-ink); margin: 2px 0 2px; }
        .db-det-desc { font-size: 0.78rem; color: var(--dy-muted); margin: 0; }

        .db-det-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 14px; }
        .db-det-stat {
            background: #fcfaf8;
            border: 1px solid var(--dy-line);
            border-radius: 13px;
            padding: 11px 13px;
        }
        .db-det-stat small { display: block; font-size: 0.69rem; color: var(--dy-muted); margin-bottom: 2px; }
        .db-det-stat strong { font-size: 1.05rem; font-weight: 700; color: var(--dy-ink); display: block; line-height: 1.25; }
        .db-det-stat:first-child strong { color: var(--dy-primary); }
        .db-det-stat span { font-size: 0.68rem; color: var(--dy-muted); }

        /* Bingkai Tableau Public */
        .viz-frame { border: 1px solid var(--dy-border); border-radius: 16px; background: #ffffff; overflow: hidden; }
        .viz-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            padding: 9px 14px;
            border-bottom: 1px solid var(--dy-line);
            background: #fcfaf8;
            font-size: 0.73rem;
            color: var(--dy-muted);
        }
        .viz-toolbar a { color: var(--dy-primary); font-weight: 600; text-decoration: none; }
        .viz-toolbar a:hover { text-decoration: underline; }
        .viz-tabs .nav-link { font-size: 0.72rem; font-weight: 600; padding: 4px 12px; border-radius: 50px; color: #57534e; }
        .viz-tabs .nav-link.active { background: var(--dy-primary); color: #ffffff; }
        .viz-scroll { overflow-x: auto; padding: 6px; background: #ffffff; }
        .viz-item + .viz-item { border-top: 1px dashed var(--dy-border); }
        .viz-caption { display: flex; align-items: center; gap: 8px; padding: 12px 14px 2px; font-size: 0.8rem; font-weight: 600; color: var(--dy-ink); }
        .viz-caption-no { font-family: 'JetBrains Mono', monospace; font-size: 0.66rem; font-weight: 700; color: var(--dy-primary); background: var(--dy-primary-soft); border-radius: 6px; padding: 2px 7px; }

        .viz-guarded { position: relative; }
        .viz-guard {
            position: absolute; inset: 0; z-index: 5; width: 100%; border: 0; background: transparent; cursor: pointer;
            display: flex; align-items: flex-end; justify-content: center; padding-bottom: 14px;
        }
        .viz-guard span {
            font-size: 0.71rem; font-weight: 600; color: #ffffff; background: rgba(28, 25, 23, 0.82);
            padding: 6px 14px; border-radius: 50px; opacity: 0; transform: translateY(4px); transition: all 0.18s ease;
        }
        .viz-guard:hover span, .viz-guard:focus-visible span { opacity: 1; transform: none; }
        .viz-guarded.is-active .viz-guard { display: none; }
        @media (hover: none) { .viz-guard span { opacity: 1; transform: none; } }

        .tableau-slot { min-height: 360px; display: flex; align-items: center; justify-content: center; }
        .tableau-slot.built { display: block; }
        .viz-loading { color: var(--dy-muted); font-size: 0.79rem; display: flex; align-items: center; gap: 8px; padding: 36px; }
        .viz-empty { min-height: 240px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 28px; color: var(--dy-muted); font-size: 0.8rem; }

        /* Sidebar Kanan Detail Tableau */
        .db-side-sticky { position: sticky; top: 72px; }
        .db-side-title {
            font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
            color: var(--dy-primary); display: flex; align-items: center; gap: 6px; margin: 0 0 10px 0;
        }
        .db-insight-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 9px; }
        .db-insight-list li { position: relative; padding-left: 16px; font-size: 0.8rem; line-height: 1.55; color: var(--dy-ink-soft); }
        .db-insight-list li::before { content: ""; position: absolute; left: 0; top: 8px; width: 6px; height: 6px; border-radius: 50%; background: var(--dy-primary); }
        .db-reco-box { background: var(--dy-primary-soft); border: 1px solid var(--dy-primary-border); border-radius: 16px; padding: 15px 17px; margin-bottom: 14px; }
        .db-reco-box p { font-size: 0.8rem; line-height: 1.58; margin: 0; color: var(--dy-ink); }

        .db-pager { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .db-pager-btn {
            border: 1px solid var(--dy-border); background: #ffffff; color: #44403c; border-radius: 50px;
            padding: 8px 12px; font-size: 0.75rem; font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 5px; transition: all 0.15s ease;
        }
        .db-pager-btn:hover:not(:disabled) { border-color: var(--dy-primary-border); background: var(--dy-primary-soft); color: var(--dy-primary); }
        .db-pager-btn:disabled { opacity: 0.45; cursor: not-allowed; }

        .db-footer { margin-top: 26px; text-align: center; font-size: 0.73rem; color: var(--dy-muted); line-height: 1.6; }
        .print-only { display: none; }

        @media (max-width: 1120px) {
            .db-headline-grid { grid-template-columns: repeat(2, 1fr); }
            .db-span-7, .db-span-5, .db-span-4 { grid-column: span 6; }
            .db-detail-grid { grid-template-columns: 1fr; }
            .db-side-sticky { position: static; }
        }
        @media (max-width: 767px) {
            .db-navbar { padding: 10px 16px; }
            .db-wrap { padding: 14px 16px 40px; }
            .db-headline-grid, .db-det-stats { grid-template-columns: 1fr; }
            .db-span-7, .db-span-5, .db-span-4 { grid-column: span 12; }
            .db-page-title { font-size: 1.42rem; }
            .db-slicer-sep { display: none; }
        }

        @media print {
            @page { margin: 10mm; size: landscape; }
            body { background: #ffffff; }
            .db-navbar, .db-back-pill, .db-tabs, .db-slicer-bar, .db-active-filters, .db-card-controls, .db-kpi-switcher, .db-pager, .btn-print-hide, .viz-guard, .viz-toolbar a { display: none !important; }
            .db-wrap { max-width: 100%; padding: 0; }
            .db-stat-card, .db-chart-card, .db-hero-card, .db-card { box-shadow: none; break-inside: avoid; }
            .print-only { display: block; }
            .print-only img { width: 100%; height: auto; }
        }

        /* Penyelarasan tone airy & lembut mengikuti beranda */
        .db-navbar {
            background: rgba(255, 253, 249, 0.88);
            border-bottom: 1px solid var(--dy-border);
        }
        .db-slicer-bar,
        .db-alert-strip,
        .db-stat-card,
        .db-chart-card,
        .db-card,
        .db-hero-card {
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid var(--dy-border);
            box-shadow: 0 8px 26px rgba(180, 125, 85, 0.055);
        }
        .db-stat-card::before,
        .db-hero-card::before {
            display: none;
        }
        .db-stat-card:hover,
        .db-chart-card:hover {
            border-color: #f3cbb0;
            box-shadow: 0 12px 28px rgba(180, 125, 85, 0.09);
        }
        .db-slicer-btn {
            background: #fffdfb;
        }
        .db-slicer-btn[aria-pressed="true"] {
            background: #fff1e6;
            border-color: #f3c6a8;
            color: var(--dy-primary);
            font-weight: 600;
        }
        .db-mini-seg {
            background: #faf6f1;
        }
        .db-mini-seg button.is-on {
            background: #fff1e6;
            color: var(--dy-primary);
            box-shadow: 0 1px 4px rgba(214, 59, 31, 0.12);
        }
        .db-badge-soft {
            background: #fff8f1;
            border-color: #f5dfc9;
            color: #b54708;
        }
        .db-sorotan-chip {
            background: #ffffff;
            border-color: var(--dy-border);
            color: var(--dy-ink-soft);
        }
        .db-sorotan-chip i { color: var(--dy-primary); }
        .db-sorotan-chip:hover {
            background: var(--dy-primary-soft);
            border-color: var(--dy-primary-border);
            color: var(--dy-primary);
        }
        .db-sorotan-chip:hover i { color: var(--dy-primary); }
    </style>
</head>
<body>

    <!-- Navbar -->
    <header class="db-navbar">
        <a href="/" class="db-brand">
            <img src="/img/logo_dapoyumya.png" alt="Logo Dapoyumya">
            <div>
                <div class="db-brand-main">Dapoyumya</div>
                <div class="db-brand-sub">Dimsy AI · Dashboard KPI</div>
            </div>
        </a>

        <div class="db-nav-actions">
            <a href="/" class="db-nav-pill"><i class="bi bi-house-door"></i> <span class="d-none d-sm-inline">Beranda</span></a>
            <button type="button" class="db-nav-pill btn-print-hide" onclick="window.print()">
                <i class="bi bi-printer"></i> <span class="d-none d-md-inline">Cetak PDF</span>
            </button>
            <a href="/chat" class="db-nav-pill is-primary"><i class="bi bi-stars"></i> <span class="d-none d-sm-inline">Tanya Dimsy AI</span></a>

            <div class="dropdown">
                <button class="db-owner-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="d-none d-sm-inline">Owner</span>
                    <span class="db-owner-badge">OW</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end db-profile-menu">
                    <div class="d-flex align-items-center gap-2 pb-2 mb-2 border-bottom">
                        <img src="/img/dimsy_mascot.png" style="width: 36px; height: 36px; object-fit: contain; background: #fdf2ee; border-radius: 10px; padding: 3px;" alt="Owner">
                        <div>
                            <div class="fw-bold" style="font-size: 0.82rem; color: #1c1917;">Selvia Noveliani</div>
                            <span class="badge rounded-pill" style="background: #fdf2ee; color: #c93b1d; font-size: 0.65rem;">Owner Dapoyumya</span>
                        </div>
                    </div>
                    <div style="font-size: 0.74rem; color: #78716c;">
                        <i class="bi bi-shop me-1" style="color: #c93b1d;"></i>Stand SP &amp; Stand Batu Aji
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="db-wrap">

        <!-- Header Halaman -->
        <div class="db-top-header">
            <a href="/chat" class="db-back-pill">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke ruang agent</span>
            </a>
            <div class="db-title-line">
                <h1 class="db-page-title">Dashboard <span>7 KPI</span></h1>
                <span class="db-algo-pill">Interactive BI Dashboard · Tableau Public</span>
            </div>
            <div class="db-dimsy-line">
                <img src="/img/dimsy_mascot.png" alt="Dimsy">
                <span id="dbLiveSubtitle">
                    Periode <strong><?= e($periode) ?></strong> &bull; Klik filter di atas atau klik batang/irisan grafik mana pun untuk menyaring seluruh dashboard secara langsung.
                </span>
            </div>
        </div>

        <!-- Baris Tab Navigasi + Kapsul Ringkasan -->
        <div class="db-nav-bar">
            <nav class="db-tabs" id="dbMainTabs" aria-label="Mode Dashboard">
                <button type="button" class="db-tab-btn" data-mode="overview" aria-current="page">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard 7 KPI</span>
                </button>
                <button type="button" class="db-tab-btn" data-mode="tableau">
                    <i class="bi bi-bar-chart-line-fill"></i>
                    <span>Detail Tableau (Per KPI)</span>
                </button>
            </nav>

            <div class="db-summary-pill" id="dbSummaryPill">
                <span><strong><?= $terpasang ?>/<?= count($kpis) ?></strong> Tableau aktif</span>
                <span class="db-sum-sep"></span>
                <span><strong id="pillTxCount">1.598</strong> transaksi tersaring</span>
                <span class="db-sum-sep"></span>
                <span>DB <strong>dimsy</strong></span>
            </div>
        </div>

        <!-- TAB 1: DASHBOARD 7 KPI INTERAKTIF -->
        <section class="db-screen" id="screen-overview">
            <?php include __DIR__ . '/overview.php'; ?>
        </section>

        <!-- TAB 2: DETAIL TABLEAU INTERAKTIF PER KPI -->
        <section class="db-screen" id="screen-tableau" hidden>
            <div class="db-kpi-switcher" id="dbKpiSwitcher">
                <?php foreach ($kpis as $idx => $k): ?>
                    <button type="button" class="db-kpi-pill" data-kpi-no="<?= $k['no'] ?>" aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>">
                        <span class="pnum">0<?= $k['no'] ?></span>
                        <span><?= e($k['short']) ?> · <?= e($k['pic']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <?php foreach ($kpis as $idx => $k):
                $id     = 'kpi-' . $k['no'];
                $prevNo = $idx > 0 ? $kpis[$idx - 1]['no'] : null;
                $nextNo = $idx < count($kpis) - 1 ? $kpis[$idx + 1]['no'] : null;
            ?>
                <div class="db-tableau-panel" id="panel-kpi-<?= $k['no'] ?>" <?= $idx > 0 ? 'hidden' : '' ?>>
                    <div class="db-detail-grid">
                        <div>
                            <div class="db-hero-card">
                                <div class="db-det-head">
                                    <div>
                                        <div class="db-chart-meta">
                                            <span class="db-kpi-tag">KPI 0<?= $k['no'] ?></span>
                                            <span class="db-pic-txt">PIC: <strong><?= e($k['pic']) ?></strong> &bull; <?= e($k['chart']) ?></span>
                                        </div>
                                        <h2 class="db-det-title"><?= e($k['title']) ?></h2>
                                        <p class="db-det-desc"><?= e($k['desc']) ?></p>
                                    </div>
                                    <button type="button" class="db-open-tbl-btn" onclick="switchMode('overview')">
                                        <i class="bi bi-grid-1x2"></i> Kembali ke Dashboard
                                    </button>
                                </div>

                                <div class="db-det-stats">
                                    <?php foreach ($k['stats'] as [$label, $value, $note]): ?>
                                        <div class="db-det-stat">
                                            <small><?= e($label) ?></small>
                                            <strong><?= e($value) ?></strong>
                                            <span><?= e($note) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="viz-frame">
                                    <?php if (!$k['tableau']): ?>
                                        <div class="viz-empty">
                                            <i class="bi bi-bar-chart-line mb-2" style="font-size:1.8rem; color:#d5c9bc;"></i>
                                            <div class="fw-semibold text-dark">Chart Tableau menyusul</div>
                                        </div>
                                    <?php else:
                                        $vizzes = array_map('vizMeta', $k['tableau']);
                                        $multi  = count($vizzes) > 1;
                                        $tabs   = $multi && ($k['layout'] ?? 'tabs') === 'tabs';
                                    ?>
                                        <div class="viz-toolbar">
                                            <?php if ($tabs): ?>
                                                <ul class="nav viz-tabs gap-1" role="tablist">
                                                    <?php foreach ($vizzes as $i => $v): ?>
                                                        <li class="nav-item" role="presentation">
                                                            <button class="nav-link <?= $i === 0 ? 'active' : '' ?>" data-bs-toggle="tab"
                                                                    data-bs-target="#<?= $id ?>-v<?= $i ?>" type="button" role="tab"><?= e($v['label']) ?></button>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php else: ?>
                                                <span><i class="bi bi-diagram-3 me-1"></i>Tableau Public Interaktif<?= $multi ? ' · ' . count($vizzes) . ' chart' : '' ?></span>
                                            <?php endif; ?>
                                            <span>
                                                <?php if (!empty($k['tableau_full'])): ?>
                                                    <a href="<?= e($k['tableau_full']) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka dashboard Tableau</a>
                                                <?php else: foreach ($vizzes as $i => $v): ?>
                                                    <a href="<?= e($v['open']) ?>" target="_blank" rel="noopener" class="<?= $multi ? 'ms-2' : '' ?>">
                                                        <i class="bi bi-box-arrow-up-right"></i> Buka<?= $multi ? ' ' . e($v['label']) : ' di Tableau' ?>
                                                    </a>
                                                <?php endforeach; endif; ?>
                                            </span>
                                        </div>

                                        <div class="<?= $tabs ? 'tab-content' : 'viz-stack' ?>">
                                            <?php foreach ($vizzes as $i => $v): ?>
                                                <div class="<?= $tabs ? 'tab-pane fade' . ($i === 0 ? ' show active' : '') : 'viz-item' ?>" id="<?= $id ?>-v<?= $i ?>" <?= $tabs ? 'role="tabpanel"' : '' ?>>
                                                    <?php if (!$tabs && !empty($v['title'])): ?>
                                                        <div class="viz-caption"><span class="viz-caption-no"><?= $k['no'] ?>.<?= $i + 1 ?></span><?= e($v['title']) ?></div>
                                                    <?php endif; ?>
                                                    <div class="viz-scroll viz-guarded">
                                                        <button type="button" class="viz-guard" aria-label="Aktifkan interaksi chart">
                                                            <span><i class="bi bi-hand-index-thumb"></i> Klik untuk berinteraksi dengan chart</span>
                                                        </button>
                                                        <div class="tableau-slot"
                                                             data-viz='<?= e(json_encode([
                                                                 'name'   => $v['name'] ?? null,
                                                                 'path'   => $v['path'] ?? null,
                                                                 'static' => $v['static'],
                                                                 'filter' => $v['filter'] ?? null,
                                                                 'lang'   => $v['lang'] ?? 'en-US',
                                                                 'ratio'  => $v['ratio'],
                                                                 'min'    => $v['min'],
                                                                 'max'    => $v['max'],
                                                             ])) ?>'>
                                                            <div class="viz-loading"><span class="spinner-border spinner-border-sm"></span> Memuat visualisasi Tableau…</div>
                                                        </div>
                                                    </div>
                                                    <div class="print-only"><img src="<?= e($v['static']) ?>" alt="<?= e($k['title']) ?>"></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <aside class="db-side-sticky">
                            <div class="db-card">
                                <h3 class="db-side-title"><i class="bi bi-lightbulb-fill"></i>Temuan Utama</h3>
                                <ul class="db-insight-list">
                                    <?php foreach ($k['insights'] as $line): ?>
                                        <li><?= e($line) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <div class="db-reco-box">
                                <h3 class="db-side-title"><i class="bi bi-flag-fill"></i>Rekomendasi Aksi</h3>
                                <p><?= e($k['reco']) ?></p>
                            </div>

                            <div class="db-pager">
                                <button type="button" class="db-pager-btn" <?= $prevNo ? 'onclick="bukaKpiTableau(' . $prevNo . ')"' : 'disabled' ?>>
                                    <i class="bi bi-arrow-left"></i> KPI <?= $prevNo ?: '-' ?>
                                </button>
                                <button type="button" class="db-pager-btn" <?= $nextNo ? 'onclick="bukaKpiTableau(' . $nextNo . ')"' : 'disabled' ?>>
                                    KPI <?= $nextNo ?: '-' ?> <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        </aside>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <footer class="db-footer">
            Data interaktif dihitung langsung dari database <strong>dimsy</strong> (periode <?= e($periode) ?>) &bull; Visualisasi Tableau Public &bull; Dapoyumya × Dimsy AI
        </footer>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
    // Dataset transaksi live dari MySQL 'dimsy':
    // [0:tgl, 1:bln, 2:minggu, 3:hariIdx, 4:sesi, 5:stand, 6:kat, 7:produk, 8:qty, 9:total, 10:hpp, 11:txKey]
    const RAW_SALES   = <?= json_encode($salesRecords, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const FIXED_COSTS = <?= json_encode($fixedCosts, JSON_UNESCAPED_UNICODE) ?>;

    const WEEK_ORDER = ['Agu 1', 'Agu 2', 'Agu 3', 'Agu 4', 'Agu 5', 'Sep 1', 'Sep 2', 'Sep 3', 'Sep 4', 'Sep 5'];
    const DAY_NAMES  = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    const DAY_SHORT  = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    const KAT_ORDER  = ['Premium', 'Reguler', 'Favorit Goreng', 'Family'];

    /* =====================================================================
       PALET SOLID ORANYE BRAND DAPOYUMYA (SAMA DENGAN 7 AGENT: #ea580c)
       ===================================================================== */
    const TONE = {
        primary: '#ea580c',       // Oranye utama brand (persis --dy-orange agent)
        primaryHover: '#b33d16',
        primaryFill: 'rgba(234, 88, 12, 0.10)',
        deepOrange: '#c2410c',    // Oranye tua (kontras tinggi di sebelah #ea580c)
        apricot: '#ab2c16',       // Amber brand (garis AOV & kategori ke-3)
        apricotHover: '#d97706',
        apricotFill: 'rgba(245, 158, 11, 0.10)',
        peach: '#ffcb48',         // Oranye muda cerah (kontras cabang ke-2)
        taupe: '#f5ba1a',         // Krim peach lembut (kategori minor Family)
        sand: '#f5e6d8',          // Batang non-puncak hangat
        sandHover: '#ffcb2f',
        inactiveSlice: '#f5eee6', // Irisan non-aktif saat filter menyala
        grid: '#f5eee6',
        tick: '#78716c',
    };
    const KAT_COLORS = [TONE.primary, TONE.deepOrange, TONE.apricot, TONE.taupe];
    const LOC_COLORS = [TONE.primary, TONE.peach];

    Chart.defaults.font.family = "'Poppins', sans-serif";
    Chart.defaults.color = TONE.tick;

    const nf0 = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const nf1 = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    const nf2 = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function fmtRp(v) { return 'Rp' + nf0.format(Math.round(v || 0)); }
    function fmtJt(v) { return v >= 1000000 ? 'Rp' + nf2.format(v / 1000000) + ' jt' : fmtRp(v); }
    function escHtml(s) { return String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c])); }

    /* =====================================================================
       STATE FILTER & MODE INTERAKTIF (CROSS-FILTERING ENGINE)
       ===================================================================== */
    const STATE = {
        bulan: 'all',
        stand: 'all',
        sesi: 'all',
        kategori: 'all',
        minggu: null,
        hariIdx: null,
        produk: null,
        m1: 'minggu',
        m2: 'transaksi',
        m3: 'harian',
        m4: 'minggu',
        m6: 'bulan',
    };

    const CHARTS = {};

    function filterRows(ignoreKey = null) {
        return RAW_SALES.filter((r) => {
            if (ignoreKey !== 'bulan'    && STATE.bulan !== 'all'    && r[1] !== STATE.bulan) return false;
            if (ignoreKey !== 'stand'    && STATE.stand !== 'all'    && r[5] !== STATE.stand) return false;
            if (ignoreKey !== 'sesi'     && STATE.sesi !== 'all'     && r[4] !== STATE.sesi) return false;
            if (ignoreKey !== 'kategori' && STATE.kategori !== 'all' && r[6] !== STATE.kategori) return false;
            if (ignoreKey !== 'minggu'   && STATE.minggu !== null    && r[2] !== STATE.minggu) return false;
            if (ignoreKey !== 'hariIdx'  && STATE.hariIdx !== null   && r[3] !== STATE.hariIdx) return false;
            if (ignoreKey !== 'produk'   && STATE.produk !== null    && r[7] !== STATE.produk) return false;
            return true;
        });
    }

    function hasAnyFilter() {
        return STATE.bulan !== 'all' || STATE.stand !== 'all' || STATE.sesi !== 'all'
            || STATE.kategori !== 'all' || STATE.minggu !== null || STATE.hariIdx !== null || STATE.produk !== null;
    }

    function setFilter(key, val) {
        if (key === 'minggu' || key === 'hariIdx' || key === 'produk') {
            STATE[key] = (STATE[key] === val) ? null : val;
        } else {
            STATE[key] = (STATE[key] === val && val !== 'all') ? 'all' : val;
        }
        if (key === 'bulan' && STATE.minggu) {
            if (STATE.bulan === 'Agustus' && !STATE.minggu.startsWith('Agu')) STATE.minggu = null;
            if (STATE.bulan === 'September' && !STATE.minggu.startsWith('Sep')) STATE.minggu = null;
        }
        syncSlicerUI();
        updateAllDashboard();
    }

    function resetAllFilters() {
        STATE.bulan = 'all';
        STATE.stand = 'all';
        STATE.sesi = 'all';
        STATE.kategori = 'all';
        STATE.minggu = null;
        STATE.hariIdx = null;
        STATE.produk = null;
        syncSlicerUI();
        updateAllDashboard();
    }

    function setCardMode(chartKey, modeVal, btnEl) {
        STATE[chartKey] = modeVal;
        if (btnEl && btnEl.parentElement) {
            btnEl.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('is-on'));
            btnEl.classList.add('is-on');
        }
        updateAllDashboard();
    }

    function applySorotanPreset(type) {
        resetAllFilters();
        if (type === 'sep') {
            STATE.bulan = 'September';
        } else if (type === 'sepi') {
            STATE.m3 = 'hari';
            STATE.hariIdx = 3;
            document.querySelectorAll('#segM3 button').forEach(b => b.classList.toggle('is-on', b.dataset.m === 'hari'));
        } else if (type === 'batuaji') {
            STATE.stand = 'Stand Batu Aji';
        }
        syncSlicerUI();
        updateAllDashboard();
    }

    function syncSlicerUI() {
        document.querySelectorAll('[data-slicer-bulan]').forEach(b => {
            b.setAttribute('aria-pressed', String(b.dataset.slicerBulan === STATE.bulan));
        });
        document.querySelectorAll('[data-slicer-stand]').forEach(b => {
            b.setAttribute('aria-pressed', String(b.dataset.slicerStand === STATE.stand));
        });
        document.querySelectorAll('[data-slicer-sesi]').forEach(b => {
            b.setAttribute('aria-pressed', String(b.dataset.slicerSesi === STATE.sesi));
        });
        const selKat = document.getElementById('slicerKategori');
        if (selKat) selKat.value = STATE.kategori;

        const btnReset = document.getElementById('btnResetFilters');
        if (btnReset) btnReset.hidden = !hasAnyFilter();

        const bar = document.getElementById('activeFilterBar');
        const tags = [];
        if (STATE.bulan !== 'all') tags.push({ k: 'bulan', l: 'Bulan: ' + STATE.bulan });
        if (STATE.stand !== 'all') tags.push({ k: 'stand', l: STATE.stand });
        if (STATE.sesi !== 'all') tags.push({ k: 'sesi', l: 'Sesi ' + STATE.sesi });
        if (STATE.kategori !== 'all') tags.push({ k: 'kategori', l: 'Kategori: ' + STATE.kategori });
        if (STATE.minggu !== null) tags.push({ k: 'minggu', l: 'Minggu: ' + STATE.minggu });
        if (STATE.hariIdx !== null) tags.push({ k: 'hariIdx', l: 'Hari: ' + DAY_NAMES[STATE.hariIdx] });
        if (STATE.produk !== null) tags.push({ k: 'produk', l: 'Menu: ' + STATE.produk });

        if (bar) {
            if (!tags.length) {
                bar.hidden = true;
            } else {
                bar.hidden = false;
                bar.innerHTML = `<i class="bi bi-funnel-fill"></i> <strong>Filter aktif:</strong> ` +
                    tags.map(t => `<button type="button" class="db-af-tag" onclick="clearSingleFilter('${t.k}')">${escHtml(t.l)} <i class="bi bi-x"></i></button>`).join('') +
                    `<button type="button" class="db-reset-btn ms-auto" onclick="resetAllFilters()"><i class="bi bi-arrow-counterclockwise"></i> Reset semua</button>`;
            }
        }

        document.getElementById('cardKpi1')?.classList.toggle('is-filtered', STATE.minggu !== null);
        document.getElementById('cardKpi2')?.classList.toggle('is-filtered', STATE.produk !== null);
        document.getElementById('cardKpi3')?.classList.toggle('is-filtered', STATE.hariIdx !== null);
        document.getElementById('cardKpi5')?.classList.toggle('is-filtered', STATE.kategori !== 'all');
        document.getElementById('cardKpi6')?.classList.toggle('is-filtered', STATE.bulan !== 'all');
        document.getElementById('cardKpi7')?.classList.toggle('is-filtered', STATE.stand !== 'all');
    }

    function clearSingleFilter(k) {
        if (k === 'minggu' || k === 'hariIdx' || k === 'produk') STATE[k] = null;
        else STATE[k] = 'all';
        syncSlicerUI();
        updateAllDashboard();
    }

    const TOOLTIP_STYLE = {
        backgroundColor: '#1c1917',
        titleColor: '#ffffff',
        bodyColor: '#f5e6d8',
        padding: 10,
        cornerRadius: 10,
        displayColors: false,
    };

    function createOrUpdateChart(id, config) {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        if (CHARTS[id]) CHARTS[id].destroy();
        CHARTS[id] = new Chart(canvas, config);
    }

    /* =====================================================================
       RENDER 4 KARTU UTAMA + 7 GRAFIK INTERAKTIF (WARNA SOLID)
       ===================================================================== */
    function updateAllDashboard() {
        const rows = filterRows();

        let sumRev = 0, sumQty = 0, sumHpp = 0;
        const txSet = new Set();
        const daySet = new Set();
        const revByStand = { 'Stand SP': 0, 'Stand Batu Aji': 0 };
        const txByStand = { 'Stand SP': new Set(), 'Stand Batu Aji': new Set() };

        rows.forEach(r => {
            sumQty += r[8];
            sumRev += r[9];
            sumHpp += r[10];
            txSet.add(r[11]);
            daySet.add(r[0]);
            if (revByStand[r[5]] !== undefined) {
                revByStand[r[5]] += r[9];
                txByStand[r[5]].add(r[11]);
            }
        });

        const txCount = txSet.size;
        const aov = txCount > 0 ? sumRev / txCount : 0;
        const grossProfit = sumRev - sumHpp;
        const grossMargin = sumRev > 0 ? (grossProfit / sumRev) * 100 : 0;

        const isCompanyScope = STATE.stand === 'all' && STATE.sesi === 'all' && STATE.kategori === 'all'
            && STATE.minggu === null && STATE.hariIdx === null && STATE.produk === null;
        const fixedCost = STATE.bulan === 'Agustus'
            ? FIXED_COSTS.Agustus
            : (STATE.bulan === 'September' ? FIXED_COSTS.September : (FIXED_COSTS.Agustus + FIXED_COSTS.September));
        const netProfit = grossProfit - fixedCost;
        const netMargin = sumRev > 0 ? (netProfit / sumRev) * 100 : 0;

        const pillTx = document.getElementById('pillTxCount');
        if (pillTx) pillTx.textContent = nf0.format(txCount);

        document.getElementById('hlOmzetVal').textContent = fmtJt(sumRev);
        document.getElementById('hlOmzetSub').innerHTML = daySet.size > 0
            ? `Rata-rata <b>${fmtJt(sumRev / daySet.size)}/hari</b> &bull; ${daySet.size} hari jualan`
            : 'Tidak ada data pada filter ini';

        document.getElementById('hlPaketVal').innerHTML = `${nf0.format(sumQty)} <span style="font-size:0.84rem; font-weight:600; color:#78716c;">paket</span>`;
        document.getElementById('hlPaketSub').innerHTML = `Dari <b>${nf0.format(txCount)} transaksi</b> &bull; ${txCount > 0 ? nf2.format(sumQty / txCount) : '0'} pkt/tx`;

        const aovSp = txByStand['Stand SP'].size > 0 ? revByStand['Stand SP'] / txByStand['Stand SP'].size : 0;
        const aovBa = txByStand['Stand Batu Aji'].size > 0 ? revByStand['Stand Batu Aji'] / txByStand['Stand Batu Aji'].size : 0;
        document.getElementById('hlAovVal').textContent = fmtRp(aov);
        document.getElementById('hlAovSub').innerHTML = `SP <b>${fmtRp(aovSp)}</b> &bull; Batu Aji <b>${fmtRp(aovBa)}</b>`;

        if (isCompanyScope) {
            document.getElementById('hlMarginLbl').textContent = 'Margin Keuntungan Bersih';
            document.getElementById('hlMarginVal').textContent = nf1.format(netMargin) + '%';
            document.getElementById('hlMarginSub').innerHTML = `Laba bersih <b>${fmtJt(netProfit)}</b> &bull; Kotor <b>${nf1.format(grossMargin)}%</b>`;
        } else {
            document.getElementById('hlMarginLbl').textContent = 'Margin Kotor (Tersaring)';
            document.getElementById('hlMarginVal').textContent = nf1.format(grossMargin) + '%';
            document.getElementById('hlMarginSub').innerHTML = `Laba kotor <b>${fmtJt(grossProfit)}</b> &bull; HPP <b>${fmtJt(sumHpp)}</b>`;
        }

        renderKpi1(filterRows(STATE.m1 === 'minggu' ? 'minggu' : 'bulan'));
        renderKpi2(filterRows('produk'));
        renderKpi3(filterRows(STATE.m3 === 'hari' ? 'hariIdx' : null));
        renderKpi4(filterRows(STATE.m4 === 'minggu' ? 'minggu' : 'stand'));
        renderKpi5(filterRows('kategori'));
        renderKpi6(filterRows(STATE.m6 === 'bulan' ? 'bulan' : 'kategori'));
        renderKpi7(filterRows('stand'));
    }

    // ---------- KPI 1: Pendapatan (Mingguan / Bulanan) ----------
    function renderKpi1(rows) {
        const isBulan = STATE.m1 === 'bulan';
        const map = {};
        rows.forEach(r => {
            const k = isBulan ? r[1] : r[2];
            map[k] = (map[k] || 0) + r[9];
        });
        const keys = isBulan
            ? ['Agustus', 'September'].filter(k => map[k] !== undefined)
            : WEEK_ORDER.filter(k => map[k] !== undefined);
        const vals = keys.map(k => +(map[k] / 1000000).toFixed(2));
        const maxV = Math.max(0, ...vals);
        const peakIdx = vals.indexOf(maxV);
        const activeKey = isBulan ? (STATE.bulan !== 'all' ? STATE.bulan : null) : STATE.minggu;

        document.getElementById('subKpi1').textContent = isBulan
            ? 'Omzet bulanan (Rp jt) · klik batang untuk filter bulan'
            : 'Omzet per minggu (Rp jt) · klik batang untuk filter minggu';
        document.getElementById('footKpi1L').innerHTML = `Total tersaring: <strong>${fmtJt(vals.reduce((a, b) => a + b * 1000000, 0))}</strong>`;
        document.getElementById('footKpi1R').textContent = peakIdx >= 0 ? `Puncak: ${keys[peakIdx]} (Rp${nf2.format(maxV)} jt)` : 'Tidak ada data';

        createOrUpdateChart('bentoChart-1', {
            type: 'bar',
            data: {
                labels: keys,
                datasets: [{
                    data: vals,
                    backgroundColor: keys.map((lbl, i) => {
                        const isHi = activeKey ? (lbl === activeKey) : (i === peakIdx);
                        return isHi ? TONE.primary : TONE.sand;
                    }),
                    hoverBackgroundColor: keys.map((lbl, i) => {
                        const isHi = activeKey ? (lbl === activeKey) : (i === peakIdx);
                        return isHi ? TONE.primaryHover : TONE.sandHover;
                    }),
                    borderRadius: 7,
                    maxBarThickness: isBulan ? 64 : 32,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                onClick: (_, els) => {
                    if (!els.length) return;
                    setFilter(isBulan ? 'bulan' : 'minggu', keys[els[0].index]);
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...TOOLTIP_STYLE,
                        callbacks: { label: (ctx) => `Rp ${nf2.format(ctx.parsed.y)} jt (klik untuk filter)` }
                    }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 } } },
                    y: {
                        beginAtZero: true, border: { display: false }, grid: { color: TONE.grid },
                        ticks: { font: { size: 10 }, maxTicksLimit: 5, callback: v => v + ' jt' }
                    }
                }
            }
        });
    }

    // ---------- KPI 2: Top 6 Produk Terlaris ----------
    function renderKpi2(rows) {
        const byPaket = STATE.m2 === 'paket';
        const txMap = {}, qtyMap = {};
        rows.forEach(r => {
            if (!txMap[r[7]]) txMap[r[7]] = new Set();
            txMap[r[7]].add(r[11]);
            qtyMap[r[7]] = (qtyMap[r[7]] || 0) + r[8];
        });

        const entries = Object.keys(qtyMap).map(name => ({
            name,
            val: byPaket ? qtyMap[name] : txMap[name].size,
        })).sort((a, b) => b.val - a.val).slice(0, 6);

        const labels = entries.map(e => e.name.replace(/^Dimsum\s+/i, ''));
        const fullNames = entries.map(e => e.name);
        const vals = entries.map(e => e.val);

        document.getElementById('subKpi2').textContent = byPaket
            ? 'Top 6 menu (paket terjual) · klik menu untuk filter'
            : 'Top 6 menu (jumlah transaksi) · klik menu untuk filter';
        document.getElementById('footKpi2L').innerHTML = entries[0]
            ? `Juara #1: <strong>${escHtml(entries[0].name)}</strong>`
            : 'Tidak ada data';
        document.getElementById('footKpi2R').textContent = entries[0]
            ? `${nf0.format(entries[0].val)} ${byPaket ? 'paket' : 'transaksi'}`
            : '-';

        createOrUpdateChart('bentoChart-2', {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    data: vals,
                    backgroundColor: fullNames.map((nm, i) => {
                        const isHi = STATE.produk ? (nm === STATE.produk) : (i === 0);
                        return isHi ? TONE.primary : TONE.sand;
                    }),
                    hoverBackgroundColor: fullNames.map((nm, i) => {
                        const isHi = STATE.produk ? (nm === STATE.produk) : (i === 0);
                        return isHi ? TONE.primaryHover : TONE.sandHover;
                    }),
                    borderRadius: 6,
                    barPercentage: 0.65,
                    categoryPercentage: 0.78,
                    maxBarThickness: 14,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                onClick: (_, els) => {
                    if (!els.length) return;
                    setFilter('produk', fullNames[els[0].index]);
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...TOOLTIP_STYLE,
                        callbacks: {
                            title: (items) => fullNames[items[0].dataIndex],
                            label: (ctx) => `${nf0.format(ctx.parsed.x)} ${byPaket ? 'paket' : 'transaksi'} (klik untuk filter)`
                        }
                    }
                },
                scales: {
                    x: { beginAtZero: true, border: { display: false }, grid: { color: TONE.grid }, ticks: { font: { size: 10 }, maxTicksLimit: 5 } },
                    y: { border: { display: false }, grid: { display: false }, ticks: { font: { size: 10.5, weight: '500' }, color: '#292524' } }
                }
            }
        });
    }

    // ---------- KPI 3: Tren Waktu (Harian / Pola Hari) ----------
    function renderKpi3(rows) {
        const isPolaHari = STATE.m3 === 'hari';

        if (!isPolaHari) {
            const byDate = {};
            rows.forEach(r => { byDate[r[0]] = (byDate[r[0]] || 0) + r[9]; });
            const dates = Object.keys(byDate).sort();
            const vals = dates.map(d => byDate[d]);
            const maxV = Math.max(0, ...vals);
            const maxDate = dates[vals.indexOf(maxV)] || '-';
            const shortDates = dates.map(d => {
                const [, m, day] = d.split('-');
                return parseInt(day, 10) + (m === '08' ? ' Agu' : ' Sep');
            });

            let revPagi = 0, revTot = 0;
            rows.forEach(r => { revTot += r[9]; if (r[4] === 'Pagi') revPagi += r[9]; });
            const pctPagi = revTot > 0 ? (revPagi / revTot) * 100 : 0;

            document.getElementById('subKpi3').textContent = 'Fluktuasi omzet harian (Agustus–September 2026)';
            document.getElementById('footKpi3L').innerHTML = `Tertinggi: <strong>${fmtJt(maxV)}</strong> (${maxDate})`;
            document.getElementById('footKpi3R').textContent = `Sesi pagi: ${nf1.format(pctPagi)}%`;

            createOrUpdateChart('bentoChart-3', {
                type: 'line',
                data: {
                    labels: shortDates,
                    datasets: [{
                        data: vals,
                        borderColor: TONE.primary,
                        backgroundColor: TONE.primaryFill,
                        fill: true,
                        tension: 0.34,
                        borderWidth: 2.3,
                        pointRadius: 2.5,
                        pointHoverRadius: 5.5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: TONE.primary,
                        pointBorderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...TOOLTIP_STYLE,
                            callbacks: { label: (ctx) => fmtJt(ctx.parsed.y) }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 7 } },
                        y: {
                            beginAtZero: true, border: { display: false }, grid: { color: TONE.grid },
                            ticks: { font: { size: 10 }, maxTicksLimit: 5, callback: v => (v / 1000000).toFixed(1) + ' jt' }
                        }
                    }
                }
            });
        } else {
            const daySum = Array(7).fill(0);
            const dayDates = Array.from({ length: 7 }, () => new Set());
            rows.forEach(r => {
                daySum[r[3]] += r[9];
                dayDates[r[3]].add(r[0]);
            });
            const avgVals = daySum.map((s, i) => dayDates[i].size > 0 ? Math.round(s / dayDates[i].size) : 0);
            const maxV = Math.max(0, ...avgVals);
            const peakIdx = avgVals.indexOf(maxV);

            document.getElementById('subKpi3').textContent = 'Rata-rata omzet per hari · klik hari untuk filter';
            document.getElementById('footKpi3L').innerHTML = `Terkuat: <strong>${DAY_NAMES[peakIdx] || '-'} (${fmtJt(maxV)})</strong>`;
            document.getElementById('footKpi3R').textContent = STATE.hariIdx !== null ? `Filter: ${DAY_NAMES[STATE.hariIdx]}` : 'Klik hari untuk filter';

            createOrUpdateChart('bentoChart-3', {
                type: 'bar',
                data: {
                    labels: DAY_SHORT,
                    datasets: [{
                        data: avgVals,
                        backgroundColor: avgVals.map((_, i) => {
                            const isHi = STATE.hariIdx !== null ? (i === STATE.hariIdx) : (i === peakIdx);
                            return isHi ? TONE.primary : TONE.sand;
                        }),
                        hoverBackgroundColor: avgVals.map((_, i) => {
                            const isHi = STATE.hariIdx !== null ? (i === STATE.hariIdx) : (i === peakIdx);
                            return isHi ? TONE.primaryHover : TONE.sandHover;
                        }),
                        borderRadius: 7,
                        maxBarThickness: 36,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: (_, els) => {
                        if (!els.length) return;
                        setFilter('hariIdx', els[0].index);
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...TOOLTIP_STYLE,
                            callbacks: {
                                title: (items) => DAY_NAMES[items[0].dataIndex],
                                label: (ctx) => `Rata-rata ${fmtJt(ctx.parsed.y)}/hari (klik untuk filter)`
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 } } },
                        y: {
                            beginAtZero: true, border: { display: false }, grid: { color: TONE.grid },
                            ticks: { font: { size: 10 }, maxTicksLimit: 5, callback: v => (v / 1000000).toFixed(1) + ' jt' }
                        }
                    }
                }
            });
        }
    }

    // ---------- KPI 4: AOV (Mingguan / Per Cabang) ----------
    function renderKpi4(rows) {
        const isCabang = STATE.m4 === 'cabang';

        if (!isCabang) {
            const revMap = {}, txMap = {};
            rows.forEach(r => {
                revMap[r[2]] = (revMap[r[2]] || 0) + r[9];
                if (!txMap[r[2]]) txMap[r[2]] = new Set();
                txMap[r[2]].add(r[11]);
            });
            const keys = WEEK_ORDER.filter(k => revMap[k] !== undefined);
            const vals = keys.map(k => txMap[k].size > 0 ? Math.round(revMap[k] / txMap[k].size) : 0);
            const maxV = Math.max(0, ...vals);
            const peakKey = keys[vals.indexOf(maxV)] || '-';

            document.getElementById('subKpi4').textContent = 'Rata-rata belanja per minggu · klik titik untuk filter';
            document.getElementById('footKpi4L').innerHTML = `Tertinggi: <strong>${peakKey} (${fmtRp(maxV)})</strong>`;
            document.getElementById('footKpi4R').textContent = STATE.minggu ? `Filter: ${STATE.minggu}` : 'Stabil Rp29–41 rb';

            createOrUpdateChart('bentoChart-4', {
                type: 'line',
                data: {
                    labels: keys,
                    datasets: [{
                        data: vals,
                        borderColor: TONE.apricot,
                        backgroundColor: TONE.apricotFill,
                        fill: true,
                        tension: 0.34,
                        borderWidth: 2.3,
                        pointRadius: keys.map(k => k === STATE.minggu ? 6.5 : 3.8),
                        pointHoverRadius: 6.5,
                        pointBackgroundColor: keys.map(k => k === STATE.minggu ? TONE.primary : '#ffffff'),
                        pointBorderColor: TONE.apricot,
                        pointBorderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: (_, els) => {
                        if (!els.length) return;
                        setFilter('minggu', keys[els[0].index]);
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...TOOLTIP_STYLE,
                            callbacks: { label: (ctx) => `${fmtRp(ctx.parsed.y)} / transaksi (klik untuk filter)` }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 10.5 } } },
                        y: {
                            border: { display: false }, grid: { color: TONE.grid },
                            ticks: { font: { size: 10 }, maxTicksLimit: 5, callback: v => Math.round(v / 1000) + ' rb' }
                        }
                    }
                }
            });
        } else {
            const stands = ['Stand SP', 'Stand Batu Aji'];
            const vals = stands.map(st => {
                let rv = 0; const ts = new Set();
                rows.forEach(r => { if (r[5] === st) { rv += r[9]; ts.add(r[11]); } });
                return ts.size > 0 ? Math.round(rv / ts.size) : 0;
            });
            const maxV = Math.max(0, ...vals);
            const peakIdx = vals.indexOf(maxV);

            document.getElementById('subKpi4').textContent = 'Perbandingan AOV per cabang · klik untuk filter';
            document.getElementById('footKpi4L').innerHTML = `Tertinggi: <strong>${stands[peakIdx]} (${fmtRp(maxV)})</strong>`;
            document.getElementById('footKpi4R').textContent = `Selisih ${fmtRp(Math.abs(vals[0] - vals[1]))}`;

            createOrUpdateChart('bentoChart-4', {
                type: 'bar',
                data: {
                    labels: stands,
                    datasets: [{
                        data: vals,
                        backgroundColor: stands.map((st, i) => {
                            const isHi = STATE.stand !== 'all' ? (st === STATE.stand) : (i === peakIdx);
                            return isHi ? TONE.apricot : TONE.sand;
                        }),
                        hoverBackgroundColor: stands.map((st, i) => {
                            const isHi = STATE.stand !== 'all' ? (st === STATE.stand) : (i === peakIdx);
                            return isHi ? TONE.apricotHover : TONE.sandHover;
                        }),
                        borderRadius: 8,
                        maxBarThickness: 60,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: (_, els) => {
                        if (!els.length) return;
                        setFilter('stand', stands[els[0].index]);
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...TOOLTIP_STYLE,
                            callbacks: { label: (ctx) => `${fmtRp(ctx.parsed.y)} / transaksi (klik untuk filter)` }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 } } },
                        y: {
                            beginAtZero: true, border: { display: false }, grid: { color: TONE.grid },
                            ticks: { font: { size: 10 }, maxTicksLimit: 5, callback: v => Math.round(v / 1000) + ' rb' }
                        }
                    }
                }
            });
        }
    }

    // ---------- KPI 5: Kontribusi Kategori (Donat Solid Harmonis) ----------
    function renderKpi5(rows) {
        const map = {};
        let total = 0;
        rows.forEach(r => { map[r[6]] = (map[r[6]] || 0) + r[9]; total += r[9]; });

        const keys = KAT_ORDER.filter(k => (map[k] || 0) > 0);
        const pcts = keys.map(k => total > 0 ? +((map[k] / total) * 100).toFixed(1) : 0);
        const colors = keys.map(k => {
            const base = KAT_COLORS[KAT_ORDER.indexOf(k) % KAT_COLORS.length];
            if (STATE.kategori !== 'all' && STATE.kategori !== k) return TONE.inactiveSlice;
            return base;
        });
        const offsets = keys.map(k => STATE.kategori === k ? 10 : 0);

        const topIdx = pcts.length ? pcts.indexOf(Math.max(...pcts)) : -1;
        document.getElementById('footKpi5L').innerHTML = topIdx >= 0
            ? `Terbesar: <strong>${keys[topIdx]} (${nf1.format(pcts[topIdx])}%)</strong>`
            : 'Tidak ada data';
        document.getElementById('footKpi5R').textContent = STATE.kategori !== 'all' ? `Filter: ${STATE.kategori}` : 'Klik irisan untuk filter';

        createOrUpdateChart('bentoChart-5', {
            type: 'doughnut',
            data: {
                labels: keys,
                datasets: [{
                    data: pcts,
                    backgroundColor: colors,
                    borderColor: '#ffffff',
                    borderWidth: 2.5,
                    borderRadius: 4,
                    offset: offsets,
                    hoverOffset: 7,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                onClick: (_, els) => {
                    if (!els.length) return;
                    setFilter('kategori', keys[els[0].index]);
                },
                plugins: {
                    legend: {
                        position: 'right',
                        onClick: (_, legItem) => setFilter('kategori', keys[legItem.index]),
                        labels: {
                            boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: 'circle',
                            padding: 11, font: { size: 11, weight: '500' }, color: '#292524',
                            generateLabels: () => keys.map((lbl, i) => ({
                                text: `${lbl} (${nf1.format(pcts[i])}%)`,
                                fillStyle: colors[i],
                                strokeStyle: '#ffffff',
                                lineWidth: 0,
                                index: i,
                            }))
                        }
                    },
                    tooltip: {
                        ...TOOLTIP_STYLE,
                        callbacks: { label: (ctx) => `${ctx.label}: ${nf1.format(ctx.parsed)}% (${fmtJt(map[keys[ctx.dataIndex]])})` }
                    }
                }
            }
        });
    }

    // ---------- KPI 6: Margin Keuntungan (Bulanan / Per Kategori) ----------
    function renderKpi6(rows) {
        const isKat = STATE.m6 === 'kategori';

        if (!isKat) {
            const months = ['Agustus', 'September'];
            const revM = { Agustus: 0, September: 0 };
            const hppM = { Agustus: 0, September: 0 };
            rows.forEach(r => {
                if (revM[r[1]] !== undefined) { revM[r[1]] += r[9]; hppM[r[1]] += r[10]; }
            });

            const isCompanyScope = STATE.stand === 'all' && STATE.sesi === 'all' && STATE.kategori === 'all'
                && STATE.minggu === null && STATE.hariIdx === null && STATE.produk === null;

            const grossArr = months.map(m => revM[m] > 0 ? +(((revM[m] - hppM[m]) / revM[m]) * 100).toFixed(1) : 0);
            const netArr   = months.map(m => revM[m] > 0 ? +((((revM[m] - hppM[m]) - FIXED_COSTS[m]) / revM[m]) * 100).toFixed(1) : 0);

            const vals = isCompanyScope ? netArr : grossArr;
            const maxV = Math.max(0, ...vals);
            const peakIdx = vals.indexOf(maxV);

            document.getElementById('subKpi6').textContent = isCompanyScope
                ? 'Margin bersih per bulan (%) · klik untuk filter bulan'
                : 'Margin kotor tersaring per bulan (%) · klik untuk filter';
            document.getElementById('footKpi6L').innerHTML = isCompanyScope
                ? `Agustus → Sep: <strong>${nf1.format(vals[0])}% → ${nf1.format(vals[1])}%</strong>`
                : `Margin kotor: <strong>Ags ${nf1.format(vals[0])}% · Sep ${nf1.format(vals[1])}%</strong>`;
            document.getElementById('footKpi6R').textContent = isCompanyScope
                ? `Margin kotor: ${nf1.format((grossArr[0] + grossArr[1]) / 2)}%`
                : 'Klik bulan untuk filter';

            createOrUpdateChart('bentoChart-6', {
                type: 'bar',
                data: {
                    labels: months,
                    datasets: [{
                        data: vals,
                        backgroundColor: months.map((bln, i) => {
                            const isHi = STATE.bulan !== 'all' ? (bln === STATE.bulan) : (i === peakIdx);
                            return isHi ? TONE.primary : TONE.sand;
                        }),
                        hoverBackgroundColor: months.map((bln, i) => {
                            const isHi = STATE.bulan !== 'all' ? (bln === STATE.bulan) : (i === peakIdx);
                            return isHi ? TONE.primaryHover : TONE.sandHover;
                        }),
                        borderRadius: 8,
                        maxBarThickness: 56,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: (_, els) => {
                        if (!els.length) return;
                        setFilter('bulan', months[els[0].index]);
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...TOOLTIP_STYLE,
                            callbacks: {
                                label: (ctx) => isCompanyScope
                                    ? `Margin bersih: ${nf1.format(ctx.parsed.y)}% (kotor ${nf1.format(grossArr[ctx.dataIndex])}%)`
                                    : `Margin kotor: ${nf1.format(ctx.parsed.y)}%`
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 } } },
                        y: {
                            beginAtZero: true, border: { display: false }, grid: { color: TONE.grid },
                            ticks: { font: { size: 10 }, maxTicksLimit: 5, callback: v => v + '%' }
                        }
                    }
                }
            });
        } else {
            const revK = {}, hppK = {};
            rows.forEach(r => {
                revK[r[6]] = (revK[r[6]] || 0) + r[9];
                hppK[r[6]] = (hppK[r[6]] || 0) + r[10];
            });
            const keys = KAT_ORDER.filter(k => (revK[k] || 0) > 0);
            const vals = keys.map(k => +(((revK[k] - hppK[k]) / revK[k]) * 100).toFixed(1));
            const maxV = Math.max(0, ...vals);
            const peakIdx = vals.indexOf(maxV);

            document.getElementById('subKpi6').textContent = 'Margin kotor per kategori (%) · klik untuk filter';
            document.getElementById('footKpi6L').innerHTML = peakIdx >= 0
                ? `Tertinggi: <strong>${keys[peakIdx]} (${nf1.format(maxV)}%)</strong>`
                : 'Tidak ada data';
            document.getElementById('footKpi6R').textContent = 'Berdasarkan HPP aktual';

            createOrUpdateChart('bentoChart-6', {
                type: 'bar',
                data: {
                    labels: keys,
                    datasets: [{
                        data: vals,
                        backgroundColor: keys.map((k, i) => {
                            const isHi = STATE.kategori !== 'all' ? (k === STATE.kategori) : (i === peakIdx);
                            return isHi ? TONE.primary : TONE.sand;
                        }),
                        hoverBackgroundColor: keys.map((k, i) => {
                            const isHi = STATE.kategori !== 'all' ? (k === STATE.kategori) : (i === peakIdx);
                            return isHi ? TONE.primaryHover : TONE.sandHover;
                        }),
                        borderRadius: 7,
                        maxBarThickness: 40,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: (_, els) => {
                        if (!els.length) return;
                        setFilter('kategori', keys[els[0].index]);
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...TOOLTIP_STYLE,
                            callbacks: { label: (ctx) => `Margin kotor: ${nf1.format(ctx.parsed.y)}% (klik untuk filter)` }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 10 } } },
                        y: {
                            beginAtZero: true, max: 70, border: { display: false }, grid: { color: TONE.grid },
                            ticks: { font: { size: 10 }, maxTicksLimit: 5, callback: v => v + '%' }
                        }
                    }
                }
            });
        }
    }

    // ---------- KPI 7: Distribusi Lokasi (Donat Solid Harmonis) ----------
    function renderKpi7(rows) {
        const stands = ['Stand SP', 'Stand Batu Aji'];
        const map = { 'Stand SP': 0, 'Stand Batu Aji': 0 };
        let total = 0;
        rows.forEach(r => { if (map[r[5]] !== undefined) { map[r[5]] += r[9]; total += r[9]; } });

        const pcts = stands.map(s => total > 0 ? +((map[s] / total) * 100).toFixed(1) : 0);
        const colors = stands.map((s, i) => {
            if (STATE.stand !== 'all' && STATE.stand !== s) return TONE.inactiveSlice;
            return LOC_COLORS[i];
        });
        const offsets = stands.map(s => STATE.stand === s ? 10 : 0);

        document.getElementById('footKpi7L').innerHTML = `SP: <strong>${nf1.format(pcts[0])}%</strong> (${fmtJt(map['Stand SP'])})`;
        document.getElementById('footKpi7R').textContent = STATE.stand !== 'all' ? `Filter: ${STATE.stand}` : `Batu Aji: ${nf1.format(pcts[1])}%`;

        createOrUpdateChart('bentoChart-7', {
            type: 'doughnut',
            data: {
                labels: stands,
                datasets: [{
                    data: pcts,
                    backgroundColor: colors,
                    borderColor: '#ffffff',
                    borderWidth: 2.5,
                    borderRadius: 4,
                    offset: offsets,
                    hoverOffset: 7,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                onClick: (_, els) => {
                    if (!els.length) return;
                    setFilter('stand', stands[els[0].index]);
                },
                plugins: {
                    legend: {
                        position: 'right',
                        onClick: (_, legItem) => setFilter('stand', stands[legItem.index]),
                        labels: {
                            boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: 'circle',
                            padding: 12, font: { size: 11, weight: '500' }, color: '#292524',
                            generateLabels: () => stands.map((lbl, i) => ({
                                text: `${lbl.replace('Stand ', '')} (${nf1.format(pcts[i])}%)`,
                                fillStyle: colors[i],
                                strokeStyle: '#ffffff',
                                lineWidth: 0,
                                index: i,
                            }))
                        }
                    },
                    tooltip: {
                        ...TOOLTIP_STYLE,
                        callbacks: { label: (ctx) => `${ctx.label}: ${nf1.format(ctx.parsed)}% (${fmtJt(map[stands[ctx.dataIndex]])})` }
                    }
                }
            }
        });
    }

    /* =====================================================================
       NAVIGASI TAB UTAMA & EMBED TABLEAU ON-DEMAND
       ===================================================================== */
    const TABLEAU_API = 'https://public.tableau.com/javascripts/api/viz_v1.js';
    let activeKpiNo = <?= !empty($kpis) ? (int) $kpis[0]['no'] : 1 ?>;

    function addParam(obj, name, value) {
        const p = document.createElement('param');
        p.name = name; p.value = value;
        obj.appendChild(p);
    }

    function buildViz(slot) {
        if (!slot || slot.dataset.built) return;
        const width = slot.clientWidth;
        if (!width) return;

        slot.dataset.built = '1';
        slot.classList.add('built');

        const v = JSON.parse(slot.dataset.viz);
        const height = width < 500 ? 640 : Math.round(Math.min(v.max, Math.max(v.min, width * v.ratio)));

        const holder = document.createElement('div');
        holder.className = 'tableauPlaceholder';
        holder.style.position = 'relative';

        const obj = document.createElement('object');
        obj.className = 'tableauViz';
        obj.style.display = 'none';
        obj.style.width = '100%';
        obj.style.height = height + 'px';

        addParam(obj, 'host_url', 'https%3A%2F%2Fpublic.tableau.com%2F');
        addParam(obj, 'embed_code_version', '3');
        if (v.path) {
            addParam(obj, 'path', v.path);
        } else {
            addParam(obj, 'site_root', '');
            addParam(obj, 'name', v.name);
            addParam(obj, 'tabs', 'no');
        }
        addParam(obj, 'toolbar', 'yes');
        addParam(obj, 'static_image', v.static);
        addParam(obj, 'animate_transition', 'yes');
        addParam(obj, 'display_static_image', 'yes');
        addParam(obj, 'display_spinner', 'yes');
        addParam(obj, 'display_overlay', 'yes');
        addParam(obj, 'display_count', 'yes');
        addParam(obj, 'language', v.lang);
        if (v.filter) addParam(obj, 'filter', v.filter);

        holder.appendChild(obj);
        slot.innerHTML = '';
        slot.appendChild(holder);

        const s = document.createElement('script');
        s.src = TABLEAU_API;
        obj.parentNode.insertBefore(s, obj);
    }

    function buildVisibleTableau(kpiNo) {
        const panel = document.getElementById('panel-kpi-' + kpiNo);
        if (!panel) return;
        requestAnimationFrame(() => panel.querySelectorAll('.tableau-slot').forEach(buildViz));
    }

    function switchMode(mode) {
        const isOverview = mode === 'overview';
        document.getElementById('screen-overview').hidden = !isOverview;
        document.getElementById('screen-tableau').hidden = isOverview;

        document.querySelectorAll('#dbMainTabs .db-tab-btn').forEach((btn) => {
            if (btn.dataset.mode === mode) btn.setAttribute('aria-current', 'page');
            else btn.removeAttribute('aria-current');
        });

        if (!isOverview) buildVisibleTableau(activeKpiNo);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function bukaKpiTableau(kpiNo) {
        activeKpiNo = Number(kpiNo);
        document.querySelectorAll('#dbKpiSwitcher .db-kpi-pill').forEach((btn) => {
            btn.setAttribute('aria-pressed', String(Number(btn.dataset.kpiNo) === activeKpiNo));
        });
        document.querySelectorAll('.db-tableau-panel').forEach((panel) => {
            panel.hidden = panel.id !== ('panel-kpi-' + activeKpiNo);
        });
        switchMode('tableau');
    }

    document.getElementById('dbMainTabs').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-mode]');
        if (btn) switchMode(btn.dataset.mode);
    });

    document.getElementById('dbKpiSwitcher').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-kpi-no]');
        if (btn) bukaKpiTableau(btn.dataset.kpiNo);
    });

    document.querySelectorAll('[data-bs-toggle="tab"]').forEach((btn) => {
        btn.addEventListener('shown.bs.tab', () => {
            const pane = document.querySelector(btn.dataset.bsTarget);
            if (pane) pane.querySelectorAll('.tableau-slot').forEach(buildViz);
        });
    });

    document.querySelectorAll('.viz-guarded').forEach((box) => {
        const guard = box.querySelector('.viz-guard');
        guard.addEventListener('click', () => box.classList.add('is-active'));
        box.addEventListener('mouseleave', () => box.classList.remove('is-active'));
    });

    document.addEventListener('DOMContentLoaded', () => {
        syncSlicerUI();
        updateAllDashboard();
    });
    </script>
</body>
</html>