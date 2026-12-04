<?php
/*
 * =====================================================================
 *  LAPORAN 7 KPI DAPOYUMYA  ·  app/Views/dashboard/index.php
 * ---------------------------------------------------------------------
 *  File ini hanya mengatur TAMPILAN. Isi laporan ada di:
 *    dashboard/ringkasan.php      -> angka ringkasan di bagian atas
 *    dashboard/kpi/1_nabila.php   -> KPI 1  (chart, angka, insight)
 *    dashboard/kpi/2_richie.php   -> KPI 2
 *    ...                          -> satu file per KPI / PIC
 *  Untuk memasang chart Tableau, cukup edit file KPI masing-masing.
 * =====================================================================
 */

$ringkasan = include __DIR__ . '/ringkasan.php';
$periode   = $ringkasan['periode'];

$kpiFiles = glob(__DIR__ . '/kpi/*.php');
natsort($kpiFiles);
$kpis = array_map(fn($f) => include $f, array_values($kpiFiles));
usort($kpis, fn($a, $b) => $a['no'] <=> $b['no']);

if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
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
    /*
     * Ubah link / embed code Tableau Public yang ditempel menjadi pengaturan viz.
     * Diterima:
     *   https://public.tableau.com/app/profile/nama/viz/Workbook/Sheet?publish=yes
     *   https://public.tableau.com/views/Workbook/Sheet?:language=en-US&...
     *   https://public.tableau.com/shared/KODE?...
     *   <div class='tableauPlaceholder' ...> (embed code lengkap)
     */
    function tableauFromLink(string $raw): ?array {
        $raw = html_entity_decode(trim($raw), ENT_QUOTES, 'UTF-8');
        if ($raw === '') {
            return null;
        }
        // Embed code: ambil param "name" atau "path"
        if (preg_match("/name=['\"]name['\"]\s+value=['\"]([^'\"]+)['\"]/i", $raw, $m)) {
            return ['name' => $m[1]];
        }
        if (preg_match("/name=['\"]path['\"]\s+value=['\"]shared\/([^'\"]+)['\"]/i", $raw, $m)) {
            $code = $m[1];
        } elseif (preg_match('~/shared/([A-Za-z0-9]+)~', $raw, $m)) {
            $code = $m[1];
        }
        if (isset($code)) {
            return ['path' => 'shared/' . $code, 'img' => substr($code, 0, 2) . '/' . $code,
                    'open' => 'https://public.tableau.com/shared/' . $code];
        }
        if (preg_match('~/(?:viz|views)/([^/?#]+)/([^/?#]+)~', $raw, $m)) {
            return ['name' => $m[1] . '/' . $m[2]];
        }
        return null; // format tidak dikenali -> dianggap belum ada chart
    }
}

if (!function_exists('normalizeTableau')) {
    // Samakan isian 'tableau' di file KPI: boleh berisi teks link atau array pengaturan.
    function normalizeTableau($items): ?array {
        if (empty($items)) {
            return null;
        }
        $out = [];
        foreach ((array) $items as $i => $item) {
            $opts = is_array($item) ? $item : ['link' => (string) $item];
            if (!empty($opts['link'])) {
                $parsed = tableauFromLink($opts['link']);
                if (!$parsed) {
                    continue;
                }
                $opts = array_merge($parsed, $opts);
            } elseif (empty($opts['name']) && empty($opts['path'])) {
                continue;
            }
            $opts += ['label' => 'Chart ' . ($i + 1), 'ratio' => 0.6, 'min' => 460, 'max' => 680];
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
$menyusul  = array_values(array_filter($kpis, fn($k) => empty($k['tableau'])));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dapoyumya | Laporan 7 KPI</title>

    <link rel="icon" type="image/png" href="/img/dimsy_mascot.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --ink: #1e293b;
            --muted: #64748b;
            --line: #f1e4d8;
            --cream: #fff7ed;
            --red: #b91c1c;
            --orange: #ea580c;
            --yellow: #ca8a04;
            --ok: #15803d;
        }
        * { box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        html { scroll-behavior: smooth; scroll-padding-top: 130px; }
        body {
            margin: 0;
            background-color: #f8fafc;
            color: var(--ink);
            background-image: radial-gradient(circle at 50% 0%, rgba(254, 215, 170, 0.28) 0%, transparent 60%);
        }

        /* ---------- Navbar ---------- */
        .dash-navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #fed7aa;
            padding: 12px 32px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
        }
        .dash-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #740000; font-weight: 700; font-size: 1.02rem; }
        .dash-brand img { width: 34px; height: 34px; object-fit: contain; }
        .dash-actions { display: flex; align-items: center; gap: 10px; }
        .btn-nav-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 50px;
            font-size: 0.78rem; font-weight: 600; text-decoration: none;
            transition: all 0.2s; border: 0; cursor: pointer;
        }
        .btn-home { background: #fff; border: 1px solid #e2e8f0; color: #475569; }
        .btn-home:hover { background: #f1f5f9; color: var(--ink); }
        .btn-ai { background: linear-gradient(135deg, #b91c1c 0%, #f6731c 65%, #fbbf24 100%); color: #fff; box-shadow: 0 4px 12px rgba(246, 115, 28, 0.25); }
        .btn-ai:hover { transform: translateY(-1px); color: #fff; }
        .dn-profile-btn { display: flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #fed7aa; padding: 4px 6px 4px 12px; border-radius: 50px; cursor: pointer; }
        .dn-profile-menu { width: 250px; border-radius: 18px; border: 1px solid #fed7aa; box-shadow: 0 14px 35px rgba(15, 23, 42, 0.10); padding: 16px; margin-top: 8px !important; }

        .dash-container { max-width: 1280px; margin: 0 auto; padding: 28px 24px 60px; }

        /* ---------- Overview ---------- */
        /* Panel pembungkus: ringkasan + kartu KPI menyatu dalam satu latar */
        .ov-panel {
            position: relative; overflow: hidden;
            border-radius: 28px; padding: 26px 26px 26px;
            background:
                radial-gradient(circle at 0% 0%, rgba(255, 255, 255, .9) 0%, transparent 45%),
                radial-gradient(circle at 100% 100%, rgba(251, 146, 60, .22) 0%, transparent 50%),
                linear-gradient(160deg, #fff7ed 0%, #ffedd5 60%, #fed7aa 100%);
            border: 1px solid #fed7aa;
            box-shadow: 0 18px 40px rgba(234, 88, 12, 0.08);
        }
        .ov-panel::before {
            content: ''; position: absolute; right: -90px; top: -90px; width: 280px; height: 280px; border-radius: 50%;
            border: 36px solid rgba(255, 255, 255, .35); pointer-events: none;
        }
        .ov { display: grid; grid-template-columns: repeat(12, 1fr); gap: 14px; position: relative; }
        .ov-card {
            background: #fff; border: 1px solid rgba(253, 186, 116, .45); border-radius: 20px;
            padding: 20px; box-shadow: 0 4px 14px rgba(154, 52, 18, 0.06);
            position: relative; min-width: 0;
        }
        a.ov-card { text-decoration: none; color: var(--ink); transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; }
        a.ov-card:hover { transform: translateY(-3px); box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08); border-color: color-mix(in srgb, var(--accent) 35%, #fff); color: var(--ink); }
        a.ov-card:focus-visible { outline: 3px solid var(--orange); outline-offset: 2px; }

        .ov-welcome { position: relative; padding: 2px 4px 20px; }
        .ov-kpi { grid-column: span 3; display: flex; flex-direction: column; gap: 10px; }
        .ov-kpi-wide { grid-column: span 4; }

        .ov-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
        .ov-eyebrow { font-size: 0.7rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--red); display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .ov-eyebrow-sep { color: #fdba74; }
        .ov-title { font-size: 1.6rem; font-weight: 800; margin: 6px 0 0; letter-spacing: -.01em; }
        .ov-lead { font-size: 0.88rem; color: #475569; max-width: 760px; margin: 10px 0 12px; line-height: 1.6; }
        .ov-lead strong { color: var(--ink); }

        .ov-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .ov-chip { display: inline-flex; align-items: center; gap: 6px; font-size: 0.74rem; font-weight: 600; padding: 5px 10px 5px 12px; border-radius: 50px; text-decoration: none; border: 1px solid; }
        .ov-chip-warn { background: #fff1f2; border-color: #fecdd3; color: #be123c; }
        .ov-chip-good { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
        .ov-chip:hover { filter: brightness(.97); }
        .ov-chip-go { font-size: .65rem; opacity: .6; }

        .ov-btn { display: inline-flex; align-items: center; gap: 7px; padding: 8px 16px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; border: 1px solid #e2e8f0; background: #fff; color: var(--ink); cursor: pointer; }
        .ov-btn:hover { background: #f8fafc; }

        /* Kartu KPI */
        .ov-card-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .ov-card-title { display: inline-flex; align-items: center; gap: 8px; font-size: 0.82rem; font-weight: 700; }
        .ov-ico { width: 28px; height: 28px; border-radius: 9px; display: grid; place-items: center; background: var(--soft); color: var(--accent); font-size: .85rem; }
        .ov-pic { font-size: 0.66rem; font-weight: 600; color: var(--muted); white-space: nowrap; }
        .ov-kpi-value { font-size: 1.45rem; font-weight: 800; line-height: 1.2; letter-spacing: -.01em; }
        .ov-kpi-value small { display: block; font-size: 0.7rem; font-weight: 500; color: var(--muted); letter-spacing: 0; }
        .ov-kpi-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 0.72rem; color: var(--muted); margin-top: auto; padding-top: 8px; border-top: 1px solid #f1f5f9; }
        .ov-kpi-foot b { color: var(--ink); }
        .ov-go { color: var(--accent); transition: transform .18s; }
        a.ov-kpi:hover .ov-go { transform: translateX(3px); }

        /* Grafik mini */
        .ov-mini { min-height: 108px; display: flex; flex-direction: column; gap: 6px; }
        .mini-cap { font-size: 0.66rem; color: var(--muted); font-weight: 500; }
        .mini-axis { display: flex; justify-content: space-between; font-size: 0.6rem; color: #94a3b8; }
        .mini-area { width: 100%; height: 72px; display: block; }
        .mini-fill { fill: var(--accent); fill-opacity: .12; }
        .mini-line { fill: none; stroke: var(--accent); stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; }

        .mini-bars { display: flex; align-items: flex-end; gap: 5px; height: 72px; }
        .mini-bars.has-values { height: 86px; }
        .mini-col { flex: 1; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: 3px; min-width: 0; }
        .mini-bar { width: 100%; max-width: 46px; border-radius: 5px 5px 2px 2px; background: color-mix(in srgb, var(--accent) 30%, #fff); }
        .mini-col.is-peak .mini-bar { background: var(--accent); }
        .mini-val { font-size: 0.72rem; font-weight: 800; color: var(--ink); }
        .mini-lab { font-size: 0.6rem; color: var(--muted); white-space: nowrap; }

        .mini-hbars { display: grid; gap: 5px; }
        .mini-hrow { display: grid; grid-template-columns: 92px 1fr 30px; align-items: center; gap: 6px; font-size: 0.66rem; }
        .mini-hlab { color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .mini-htrack { height: 8px; background: #f1f5f9; border-radius: 4px; overflow: hidden; }
        .mini-hbar { display: block; height: 100%; border-radius: 4px; background: color-mix(in srgb, var(--accent) 45%, #fff); }
        .mini-hrow.is-peak .mini-hbar { background: var(--accent); }
        .mini-hval { text-align: right; font-weight: 700; color: var(--ink); }

        .mini-pie { display: flex; align-items: center; gap: 14px; }
        .mini-donut { width: 92px; height: 92px; flex: 0 0 auto; }
        .mini-donut-bg { fill: none; stroke: #f1f5f9; stroke-width: 7; }
        .mini-donut-seg { fill: none; stroke: var(--accent); stroke-width: 7; }
        .mini-donut-txt { font-size: 7px; font-weight: 800; fill: var(--ink); text-anchor: middle; font-family: 'Poppins', sans-serif; }
        .mini-legend-col { flex-direction: column; gap: 3px; margin-top: 0; }
        .mini-stack { display: flex; height: 22px; border-radius: 7px; overflow: hidden; gap: 2px; margin-top: 6px; }
        .mini-seg { background: var(--accent); }
        .mini-legend { display: flex; flex-wrap: wrap; gap: 4px 12px; font-size: 0.66rem; color: #475569; margin-top: 4px; }
        .mini-legend i { display: inline-block; width: 8px; height: 8px; border-radius: 2px; background: var(--accent); margin-right: 5px; }
        .mini-legend b { color: var(--ink); }

        /* ---------- Navigasi KPI ---------- */
        .kpi-nav-wrap {
            position: sticky; top: 59px; z-index: 90;
            background: rgba(248, 250, 252, 0.92); backdrop-filter: blur(8px);
            margin: 18px -24px 8px; padding: 10px 24px;
            border-bottom: 1px solid #eef2f7;
        }
        .kpi-nav { display: flex; gap: 8px; overflow-x: auto; scrollbar-width: none; }
        .kpi-nav::-webkit-scrollbar { display: none; }
        .kpi-chip {
            flex: 0 0 auto; display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 12px 6px 6px; border-radius: 50px;
            background: #fff; border: 1px solid #e2e8f0;
            font-size: 0.74rem; font-weight: 600; color: #475569; text-decoration: none;
            transition: all .15s;
        }
        .kpi-chip:hover, .kpi-chip.active { border-color: #fdba74; color: var(--red); background: var(--cream); }
        .kpi-chip .num { width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; background: #f1f5f9; font-size: 0.7rem; }
        .kpi-chip.active .num { background: var(--red); color: #fff; }
        .dot { width: 7px; height: 7px; border-radius: 50%; }
        .dot-ok { background: #22c55e; }
        .dot-wait { background: #cbd5e1; }

        .progress-note { font-size: 0.76rem; color: var(--muted); }
        .progress-note b { color: var(--ink); }

        /* ---------- Section KPI ---------- */
        .kpi-section {
            background: #fff; border-radius: 22px;
            padding: 24px; margin-top: 22px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            border: 1px solid var(--line);
            border-top: 5px solid var(--accent);
        }
        .theme-red    { --accent: var(--red);    --soft: #fee2e2; --soft-ink: #991b1b; }
        .theme-orange { --accent: var(--orange); --soft: #ffedd5; --soft-ink: #9a3412; }
        .theme-yellow { --accent: var(--yellow); --soft: #fef9c3; --soft-ink: #854d0e; }

        .kpi-head { display: flex; gap: 16px; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; }
        .kpi-head-left { display: flex; gap: 14px; align-items: flex-start; min-width: 0; }
        .kpi-no {
            flex: 0 0 auto; width: 48px; height: 48px; border-radius: 14px;
            background: var(--soft); color: var(--accent);
            display: grid; place-items: center; font-weight: 800; font-size: 1.2rem;
        }
        .kpi-eyebrow { font-size: 0.68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--accent); }
        .kpi-title { font-size: 1.15rem; font-weight: 700; margin: 0; }
        .kpi-desc { font-size: 0.8rem; color: var(--muted); margin: 2px 0 0; }
        .kpi-tags { display: flex; gap: 6px; flex-wrap: wrap; }
        .tag { font-size: 0.7rem; font-weight: 600; padding: 5px 11px; border-radius: 50px; white-space: nowrap; display: inline-flex; align-items: center; gap: 5px; }
        .tag-pic { background: var(--soft); color: var(--soft-ink); }
        .tag-type { background: #f1f5f9; color: #475569; }
        .tag-ok { background: #dcfce7; color: var(--ok); }
        .tag-wait { background: #f1f5f9; color: #64748b; }

        .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 20px 0; }
        .stat {
            border: 1px solid #f1f5f9; background: linear-gradient(180deg, #fff 0%, #fffaf5 100%);
            border-radius: 16px; padding: 14px 16px; border-left: 4px solid var(--accent);
        }
        .stat-label { font-size: 0.72rem; color: var(--muted); font-weight: 500; }
        .stat-value { font-size: 1.3rem; font-weight: 800; line-height: 1.3; color: var(--ink); }
        .stat-note { font-size: 0.7rem; color: var(--muted); }

        /* Area chart Tableau */
        .viz-frame { border: 1px solid #f1f5f9; border-radius: 18px; background: #fcfcfd; overflow: hidden; }
        .viz-toolbar {
            display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
            padding: 10px 14px; border-bottom: 1px solid #f1f5f9; background: #fff;
            font-size: 0.74rem; color: var(--muted);
        }
        .viz-toolbar a { color: var(--accent); font-weight: 600; text-decoration: none; }
        .viz-toolbar a:hover { text-decoration: underline; }
        .viz-tabs .nav-link { font-size: 0.74rem; font-weight: 600; padding: 5px 14px; border-radius: 50px; color: #475569; }
        .viz-tabs .nav-link.active { background: var(--accent); color: #fff; }
        .viz-scroll { overflow-x: auto; }

        /* Beberapa chart berurutan (mis. KPI 3) */
        .viz-item + .viz-item { border-top: 1px dashed #f1e4d8; }
        .viz-caption { display: flex; align-items: center; gap: 8px; padding: 14px 16px 4px; font-size: 0.82rem; font-weight: 700; color: var(--ink); }
        .viz-caption-no { font-size: 0.66rem; font-weight: 700; color: var(--accent); background: var(--soft); border-radius: 6px; padding: 2px 7px; }

        /* Pelindung scroll di atas chart Tableau */
        .viz-guarded { position: relative; }
        .viz-guard {
            position: absolute; inset: 0; z-index: 5; width: 100%;
            border: 0; background: transparent; cursor: pointer;
            display: flex; align-items: flex-end; justify-content: center; padding-bottom: 14px;
        }
        .viz-guard span {
            font-size: 0.72rem; font-weight: 600; color: #fff;
            background: rgba(30, 41, 59, 0.78); padding: 6px 14px; border-radius: 50px;
            opacity: 0; transform: translateY(4px); transition: all .2s;
        }
        .viz-guard:hover span, .viz-guard:focus-visible span { opacity: 1; transform: none; }
        .viz-guarded.is-active .viz-guard { display: none; }
        @media (hover: none) { .viz-guard span { opacity: 1; transform: none; } }
        .tableau-slot { min-height: 320px; display: flex; align-items: center; justify-content: center; }
        .tableau-slot.built { display: block; }
        .viz-loading { color: var(--muted); font-size: 0.8rem; display: flex; align-items: center; gap: 8px; padding: 40px; }

        .viz-empty {
            min-height: 260px; display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 32px; gap: 6px;
            background: repeating-linear-gradient(135deg, #fff 0 14px, #fffaf5 14px 28px);
        }
        .viz-empty i { font-size: 2rem; color: #fdba74; }
        .viz-empty .t { font-weight: 700; font-size: 0.92rem; }
        .viz-empty .s { font-size: 0.76rem; color: var(--muted); max-width: 420px; }

        /* Insight */
        .insight-box h6, .reco-box h6 { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 10px; }
        .insight-box h6 { color: var(--accent); }
        .insight-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 10px; }
        .insight-list li { position: relative; padding-left: 22px; font-size: 0.84rem; line-height: 1.55; }
        .insight-list li::before { content: '\F26A'; font-family: 'bootstrap-icons'; position: absolute; left: 0; top: 1px; color: var(--accent); font-size: 0.85rem; }
        .reco-box { background: var(--soft); border-radius: 16px; padding: 16px 18px; height: 100%; }
        .reco-box h6 { color: var(--soft-ink); }
        .reco-box p { font-size: 0.84rem; line-height: 1.55; margin: 0; color: var(--ink); }
        .draft-note { font-size: 0.68rem; color: var(--muted); margin-top: 10px; }

        .report-foot { margin-top: 28px; font-size: 0.74rem; color: var(--muted); text-align: center; line-height: 1.6; }

        .print-only { display: none; }

        @media (max-width: 1100px) {
            .ov-kpi, .ov-kpi-wide { grid-column: span 6; }
        }
        @media (max-width: 767px) {
            .dash-navbar { padding: 10px 16px; }
            .dash-brand span { display: none; }
            .dash-container { padding: 18px 16px 48px; }
            .kpi-nav-wrap { margin: 14px -16px 6px; padding: 8px 16px; top: 55px; }
            .ov { gap: 12px; }
            .ov-panel { padding: 18px 14px 14px; border-radius: 22px; }
            .ov-welcome { padding: 2px 4px 16px; }
            .ov-title { font-size: 1.3rem; }
            .stat-grid { grid-template-columns: 1fr; }
            .kpi-section { padding: 18px 16px; }
        }
        @media (max-width: 520px) {
            .ov-kpi, .ov-kpi-wide { grid-column: span 12; }
        }

        /* Cetak / simpan PDF: chart diganti gambar statis dari Tableau */
        @media print {
            @page { margin: 12mm; }
            body { background: #fff; }
            .dash-navbar, .kpi-nav-wrap, .btn-print, .viz-tabs, .tableau-slot, .viz-guard, .viz-toolbar a { display: none !important; }
            .print-only { display: block; }
            .print-only img { width: 100%; height: auto; display: block; }
            .ov-btn { display: none !important; }
            .ov-card { box-shadow: none; break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .kpi-section { box-shadow: none; break-inside: avoid-page; page-break-before: always; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .tab-pane { display: block !important; opacity: 1 !important; }
        }
    </style>
</head>
<body>

    <header class="dash-navbar">
        <a href="/" class="dash-brand">
            <img src="/img/logo_dapoyumya.png" alt="Logo">
            <span>Dapoyumya • Laporan KPI</span>
        </a>
        <div class="dash-actions">
            <a href="/" class="btn-nav-pill btn-home"><i class="bi bi-house-door"></i> <span class="d-none d-sm-inline">Beranda</span></a>
            <a href="/chat" class="btn-nav-pill btn-ai"><i class="bi bi-stars"></i> <span class="d-none d-sm-inline">Tanya Dimsy AI</span></a>
            <div class="dropdown">
                <button class="dn-profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="fw-semibold small d-none d-sm-inline">Owner</span>
                    <img src="/img/dimsy_mascot.png" class="rounded-circle" style="width: 28px; height: 28px; object-fit: contain; background: #fff7ed;" alt="Owner">
                </button>
                <div class="dropdown-menu dropdown-menu-end dn-profile-menu">
                    <div class="d-flex align-items-center gap-3 pb-3 mb-2 border-bottom">
                        <img src="/img/dimsy_mascot.png" style="width: 42px; height: 42px; object-fit: contain; background: #fff7ed; border-radius: 10px; padding: 4px;" alt="Owner">
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.86rem;">Selvia Noveliani</div>
                            <span class="badge rounded-pill" style="background: #fee2e2; color: #b91c1c; font-size: 0.66rem;">Owner Dapoyumya</span>
                        </div>
                    </div>
                    <div class="small text-muted" style="font-size: 0.75rem;">
                        <div><i class="bi bi-shop text-warning me-2"></i>Cabang: Stand SP & Batu Aji</div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="dash-container">

        <!-- ===== Ringkasan (overview) ===== -->
        <?php include __DIR__ . '/overview.php'; ?>

        <!-- ===== Navigasi KPI ===== -->
        <div class="kpi-nav-wrap">
            <nav class="kpi-nav" id="kpiNav" aria-label="Navigasi KPI">
                <?php foreach ($kpis as $k): ?>
                    <a class="kpi-chip" href="#kpi-<?= $k['no'] ?>" data-target="kpi-<?= $k['no'] ?>">
                        <span class="num"><?= $k['no'] ?></span>
                        <?= e($k['short']) ?> · <?= e($k['pic']) ?>
                        <span class="dot <?= $k['tableau'] ? 'dot-ok' : 'dot-wait' ?>" title="<?= $k['tableau'] ? 'Chart terpasang' : 'Chart menyusul' ?>"></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <!-- ===== Section per KPI ===== -->
        <?php foreach ($kpis as $k): $id = 'kpi-' . $k['no']; ?>
            <section class="kpi-section theme-<?= e($k['theme']) ?>" id="<?= $id ?>">

                <div class="kpi-head">
                    <div class="kpi-head-left">
                        <div class="kpi-no"><?= $k['no'] ?></div>
                        <div>
                            <div class="kpi-eyebrow">KPI <?= $k['no'] ?></div>
                            <h2 class="kpi-title"><?= e($k['title']) ?></h2>
                            <p class="kpi-desc"><?= e($k['desc']) ?></p>
                        </div>
                    </div>
                    <div class="kpi-tags">
                        <span class="tag tag-pic"><i class="bi bi-person-fill"></i>PIC: <?= e($k['pic']) ?></span>
                        <span class="tag tag-type"><i class="bi <?= e($k['icon']) ?>"></i><?= e($k['chart']) ?></span>
                        <?php if (!$k['tableau']): ?>
                            <span class="tag tag-wait"><i class="bi bi-hourglass-split"></i>Chart menyusul</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat-grid">
                    <?php foreach ($k['stats'] as [$label, $value, $note]): ?>
                        <div class="stat">
                            <div class="stat-label"><?= e($label) ?></div>
                            <div class="stat-value"><?= e($value) ?></div>
                            <div class="stat-note"><?= e($note) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="viz-frame">
                    <?php if (!$k['tableau']): ?>
                        <div class="viz-empty">
                            <i class="bi bi-bar-chart-line"></i>
                            <div class="t">Chart Tableau menyusul</div>
                            <div class="s"><?= e($k['chart']) ?> dari <?= e($k['pic']) ?> akan tampil di sini setelah link Tableau Public-nya dipasang.</div>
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
                                <span><i class="bi bi-diagram-3 me-1"></i>Visualisasi interaktif Tableau Public<?= $multi ? ' · ' . count($vizzes) . ' chart' : '' ?></span>
                            <?php endif; ?>
                            <span>
                                <?php if (!empty($k['tableau_full'])): ?>
                                    <a href="<?= e($k['tableau_full']) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka dashboard lengkap</a>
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
                                            <div class="viz-loading"><span class="spinner-border spinner-border-sm"></span> Memuat chart Tableau…</div>
                                        </div>
                                    </div>
                                    <div class="print-only"><img src="<?= e($v['static']) ?>" alt="<?= e($k['title'] . ' – ' . $v['label']) ?>"></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-lg-7">
                        <div class="insight-box">
                            <h6><i class="bi bi-lightbulb me-1"></i>Temuan Utama</h6>
                            <ul class="insight-list">
                                <?php foreach ($k['insights'] as $line): ?>
                                    <li><?= e($line) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="reco-box">
                            <h6><i class="bi bi-flag me-1"></i>Rekomendasi</h6>
                            <p><?= e($k['reco']) ?></p>
                        </div>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>

        <footer class="report-foot">
            Angka ringkasan dihitung dari database <b>dimsy</b> (data penjualan, rekap keuangan, dan HPP aktual) periode <?= e($periode) ?>.<br>
            Chart interaktif disusun tiap PIC di Tableau Public · Dapoyumya × Dimsy AI
        </footer>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        // ---------- Embed Tableau Public (dimuat saat terlihat di layar) ----------
        const API = 'https://public.tableau.com/javascripts/api/viz_v1.js';

        function param(obj, name, value) {
            const p = document.createElement('param');
            p.name = name; p.value = value;
            obj.appendChild(p);
        }

        function buildViz(slot) {
            if (slot.dataset.built) return;
            const width = slot.clientWidth;
            if (!width) return; // masih tersembunyi (tab belum dibuka)
            slot.dataset.built = '1';
            slot.classList.add('built');

            const v = JSON.parse(slot.dataset.viz);
            const height = width < 500 ? 727 : Math.round(Math.min(v.max, Math.max(v.min, width * v.ratio)));

            const holder = document.createElement('div');
            holder.className = 'tableauPlaceholder';
            holder.style.position = 'relative';

            const obj = document.createElement('object');
            obj.className = 'tableauViz';
            obj.style.display = 'none';
            obj.style.width = '100%';
            obj.style.height = height + 'px';

            param(obj, 'host_url', 'https%3A%2F%2Fpublic.tableau.com%2F');
            param(obj, 'embed_code_version', '3');
            if (v.path) {
                param(obj, 'path', v.path);
            } else {
                param(obj, 'site_root', '');
                param(obj, 'name', v.name);
                param(obj, 'tabs', 'no');
            }
            param(obj, 'toolbar', 'yes');
            param(obj, 'static_image', v.static);
            param(obj, 'animate_transition', 'yes');
            param(obj, 'display_static_image', 'yes');
            param(obj, 'display_spinner', 'yes');
            param(obj, 'display_overlay', 'yes');
            param(obj, 'display_count', 'yes');
            param(obj, 'language', v.lang);
            if (v.filter) param(obj, 'filter', v.filter);

            holder.appendChild(obj);
            slot.innerHTML = '';
            slot.appendChild(holder);

            const s = document.createElement('script');
            s.src = API;
            obj.parentNode.insertBefore(s, obj);
        }

        const slots = document.querySelectorAll('.tableau-slot');
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach((en) => {
                    if (en.isIntersecting) {
                        buildViz(en.target);
                        if (en.target.dataset.built) io.unobserve(en.target);
                    }
                });
            }, { rootMargin: '600px 0px' });
            slots.forEach((s) => io.observe(s));
        } else {
            slots.forEach(buildViz);
        }

        // Tab versi (mis. KPI 7): bangun viz saat tab dibuka
        document.querySelectorAll('[data-bs-toggle="tab"]').forEach((btn) => {
            btn.addEventListener('shown.bs.tab', () => {
                const pane = document.querySelector(btn.dataset.bsTarget);
                pane && pane.querySelectorAll('.tableau-slot').forEach(buildViz);
            });
        });

        // ---------- Sorot chip KPI yang sedang dibaca ----------
        // ---------- Pelindung scroll ----------
        // Chart Tableau "menelan" scroll mouse, sehingga halaman tidak bisa digulir
        // saat kursor ada di atas chart. Lapisan .viz-guard menahan scroll tetap di
        // halaman; klik untuk berinteraksi, dan perlindungan aktif lagi saat kursor keluar.
        document.querySelectorAll('.viz-guarded').forEach((box) => {
            const guard = box.querySelector('.viz-guard');
            guard.addEventListener('click', () => box.classList.add('is-active'));
            box.addEventListener('mouseleave', () => box.classList.remove('is-active'));
        });
        document.addEventListener('touchstart', (ev) => {
            document.querySelectorAll('.viz-guarded.is-active').forEach((box) => {
                if (!box.contains(ev.target)) box.classList.remove('is-active');
            });
        }, { passive: true });

        const nav = document.getElementById('kpiNav');
        const chips = document.querySelectorAll('.kpi-chip');
        const sections = document.querySelectorAll('.kpi-section');
        if ('IntersectionObserver' in window) {
            const spy = new IntersectionObserver((entries) => {
                entries.forEach((en) => {
                    if (!en.isIntersecting) return;
                    chips.forEach((c) => {
                        const on = c.dataset.target === en.target.id;
                        c.classList.toggle('active', on);
                        // Geser HANYA baris chip secara horizontal. (scrollIntoView pada elemen
                        // sticky ikut menggulir halaman ke atas, itu yang membuat halaman macet.)
                        if (on && nav) {
                            nav.scrollTo({ left: c.offsetLeft - (nav.clientWidth - c.offsetWidth) / 2, behavior: 'smooth' });
                        }
                    });
                });
            }, { rootMargin: '-45% 0px -50% 0px' });
            sections.forEach((s) => spy.observe(s));
        }
    })();
    </script>
</body>
</html>
