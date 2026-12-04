<?php
/*
 * Bagian atas laporan:
 *   1. Kartu ringkasan: kalimat pembuka dan sorotan (klik = lompat ke KPI)
 *   2. Kartu per KPI dengan grafik mini. Data grafiknya ada di kpi/*.php bagian 'mini':
 *        'type' => 'area'  (garis/area, mis. tren)
 *                  'bars'  (batang tegak)
 *                  'hbars' (batang mendatar, mis. top menu)
 *                  'stack' (satu batang bertumpuk, mis. porsi %)
 *                  'pie'   (donat, mis. porsi kategori)
 * Variabel $ringkasan & $kpis berasal dari index.php.
 */

if (!function_exists('ovBold')) {
    // **teks** -> <strong>teks</strong> (setelah di-escape)
    function ovBold(string $s): string {
        return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($s));
    }
}

if (!function_exists('ovNum')) {
    function ovNum(float $v, string $unit = ''): string {
        $txt = floor($v) == $v ? number_format($v, 0, ',', '.') : number_format($v, 1, ',', '.');
        return $txt . $unit;
    }
}

if (!function_exists('ovMini')) {
    // Grafik mini untuk kartu KPI
    function ovMini(array $m): string {
        $vals = array_map('floatval', $m['values']);
        $labs = $m['labels'] ?? [];
        $max  = max($vals) ?: 1;
        $unit = $m['unit'] ?? '';
        $out  = '';

        switch ($m['type']) {
            case 'area':
                $n = count($vals);
                $min = min($vals);
                $pts = [];
                foreach ($vals as $i => $v) {
                    $x = $n > 1 ? $i / ($n - 1) * 200 : 100;
                    $y = 66 - (($v - $min) / max(1, $max - $min)) * 58;
                    $pts[] = round($x, 2) . ',' . round($y, 2);
                }
                $line = implode(' ', $pts);
                $out = '<svg class="mini-area" viewBox="0 0 200 70" preserveAspectRatio="none" aria-hidden="true">'
                     . '<polygon points="0,70 ' . $line . ' 200,70" class="mini-fill"/>'
                     . '<polyline points="' . $line . '" class="mini-line" vector-effect="non-scaling-stroke"/>'
                     . '</svg>';
                if ($labs) {
                    $out .= '<div class="mini-axis"><span>' . e(reset($labs)) . '</span><span>' . e(end($labs)) . '</span></div>';
                }
                break;

            case 'bars':
                $peak = array_search($max, $vals);
                $show = !empty($m['show_values']);
                $out  = '<div class="mini-bars' . ($show ? ' has-values' : '') . '">';
                foreach ($vals as $i => $v) {
                    $out .= '<div class="mini-col' . ($i === $peak ? ' is-peak' : '') . '" title="' . e(($labs[$i] ?? '') . ': ' . ovNum($v, $unit)) . '">'
                          . ($show ? '<span class="mini-val">' . e(ovNum($v, $unit)) . '</span>' : '')
                          . '<span class="mini-bar" style="height:' . round($v / $max * 100, 1) . '%"></span>'
                          . (count($vals) <= 4 && isset($labs[$i]) ? '<span class="mini-lab">' . e($labs[$i]) . '</span>' : '')
                          . '</div>';
                }
                $out .= '</div>';
                if (count($vals) > 4 && $labs) {
                    $out .= '<div class="mini-axis"><span>' . e(reset($labs)) . '</span><span>' . e(end($labs)) . '</span></div>';
                }
                break;

            case 'hbars':
                $out = '<div class="mini-hbars">';
                foreach ($vals as $i => $v) {
                    $out .= '<div class="mini-hrow' . ($i === 0 ? ' is-peak' : '') . '">'
                          . '<span class="mini-hlab">' . e($labs[$i] ?? '') . '</span>'
                          . '<span class="mini-htrack"><span class="mini-hbar" style="width:' . round($v / $max * 100, 1) . '%"></span></span>'
                          . '<span class="mini-hval">' . e(ovNum($v, $unit)) . '</span></div>';
                }
                $out .= '</div>';
                break;

            case 'pie':
                $sum = array_sum($vals) ?: 1;
                $op  = [1, .62, .38, .2, .12];
                $off = 0;
                $out = '<div class="mini-pie"><svg viewBox="0 0 42 42" class="mini-donut" role="img" aria-label="' . e($m['caption'] ?? 'Pie chart') . '">'
                     . '<circle cx="21" cy="21" r="15.915" class="mini-donut-bg"/>';
                foreach ($vals as $i => $v) {
                    $pct  = $v / $sum * 100;
                    $out .= '<circle cx="21" cy="21" r="15.915" class="mini-donut-seg" style="opacity:' . ($op[$i] ?? .1) . '"'
                          . ' stroke-dasharray="' . round(max(0, $pct - 0.6), 3) . ' ' . round(100 - max(0, $pct - 0.6), 3) . '"'
                          . ' stroke-dashoffset="' . round(25 - $off, 3) . '"><title>' . e(($labs[$i] ?? '') . ': ' . ovNum($v, '%')) . '</title></circle>';
                    $off += $pct;
                }
                $out .= '<text x="21" y="22.6" class="mini-donut-txt">' . e(ovNum($vals[0], '%')) . '</text></svg><div class="mini-legend mini-legend-col">';
                foreach ($vals as $i => $v) {
                    $out .= '<span><i style="opacity:' . ($op[$i] ?? .1) . '"></i>' . e($labs[$i] ?? '') . ' <b>' . e(ovNum($v, '%')) . '</b></span>';
                }
                $out .= '</div></div>';
                break;

            case 'stack':
                $sum = array_sum($vals) ?: 1;
                $op  = [1, .62, .38, .2, .12];
                $out = '<div class="mini-stack">';
                foreach ($vals as $i => $v) {
                    $out .= '<span class="mini-seg" style="width:' . round($v / $sum * 100, 2) . '%;opacity:' . ($op[$i] ?? .1) . '" title="' . e(($labs[$i] ?? '') . ': ' . ovNum($v, '%')) . '"></span>';
                }
                $out .= '</div><div class="mini-legend">';
                foreach ($vals as $i => $v) {
                    $out .= '<span><i style="opacity:' . ($op[$i] ?? .1) . '"></i>' . e($labs[$i] ?? '') . ' <b>' . e(ovNum($v, '%')) . '</b></span>';
                }
                $out .= '</div>';
                break;
        }
        return $out;
    }
}

?>
<section class="ov-panel" aria-label="Ringkasan laporan">

    <!-- 1. Kartu ringkasan -->
    <header class="ov-welcome">
        <div class="ov-top">
            <div>
                <div class="ov-eyebrow">
                    <i class="bi bi-calendar3"></i> Periode <?= e($periode) ?>
                    <span class="ov-eyebrow-sep">·</span> Stand SP &amp; Batu Aji
                </div>
                <h1 class="ov-title">Dashboard Utama</h1>
            </div>
            <button type="button" class="ov-btn btn-print" onclick="window.print()"><i class="bi bi-printer"></i> Cetak / Simpan PDF</button>
        </div>

        <p class="ov-lead"><?= ovBold($ringkasan['pembuka']) ?></p>

        <div class="ov-chips">
            <?php foreach ($ringkasan['sorotan'] as [$jenis, $icon, $teks, $link]): ?>
                <a class="ov-chip ov-chip-<?= e($jenis) ?>" href="<?= e($link) ?>"><i class="bi <?= e($icon) ?>"></i><?= e($teks) ?><i class="bi bi-chevron-right ov-chip-go"></i></a>
            <?php endforeach; ?>
        </div>
    </header>

    <div class="ov">

    <!-- 2. Kartu per KPI (4 di baris pertama, 3 lebih lebar di baris kedua) -->
    <?php foreach ($kpis as $idx => $k):
        [$l0, $v0] = $k['stats'][0];
        [$l1, $v1] = $k['stats'][$k['mini']['foot'] ?? 1];
    ?>
        <a class="ov-card ov-kpi theme-<?= e($k['theme']) ?> <?= $idx >= 4 ? 'ov-kpi-wide' : '' ?>" href="#kpi-<?= $k['no'] ?>">
            <div class="ov-card-head">
                <span class="ov-card-title"><span class="ov-ico"><i class="bi <?= e($k['icon']) ?>"></i></span><?= e($k['short']) ?></span>
                <span class="ov-pic">KPI <?= $k['no'] ?> · <?= e($k['pic']) ?></span>
            </div>
            <div class="ov-kpi-value"><?= e($v0) ?> <small><?= e($l0) ?></small></div>

            <?php if (!empty($k['mini'])): ?>
                <div class="ov-mini">
                    <div class="mini-cap"><?= e($k['mini']['caption'] ?? '') ?></div>
                    <?= ovMini($k['mini']) ?>
                </div>
            <?php endif; ?>

            <div class="ov-kpi-foot">
                <span><?= e($l1) ?>: <b><?= e($v1) ?></b></span>
                <i class="bi bi-arrow-right ov-go"></i>
            </div>
        </a>
    <?php endforeach; ?>
    </div>
</section>
