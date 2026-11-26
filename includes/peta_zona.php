<?php
function render_peta_zona(array $zones, array $reports = [], string $judul = 'Peta Visualisasi Risiko Berbasis Zona') {
    usort($zones, fn($a, $b) => (int)$a['id'] <=> (int)$b['id']);
    $shapes = [
        '60,28 175,14 215,40 190,92 105,100 40,70',
        '40,70 105,100 190,92 200,140 140,182 50,150',
        '190,92 215,40 285,62 345,128 330,170 255,152 200,140',
        '140,182 200,140 255,152 250,205 215,242 165,238 135,205'
    ];
    $centers = [[135, 50], [112, 124], [268, 112], [195, 186]];
    $fills = ['safe' => '#bfe3c8', 'caution' => '#f5df9b', 'warning' => '#f3bd91', 'danger' => '#e9a4a2'];
    $statusClass = ['Baru' => 'baru', 'Terverifikasi' => 'verif', 'Dalam Penanganan' => 'tangani'];
    $maxDots = 6;
    $zoneCount = count($zones);
    if ($zoneCount > 4) {
        $shapes = [];
        $centers = [];
        $cols = (int)ceil(sqrt($zoneCount));
        $rowsN = (int)ceil($zoneCount / $cols);
        $cw = 320 / $cols;
        $ch = 200 / $rowsN;
        for ($k = 0; $k < $zoneCount; $k++) {
            $cx = 20 + ($k % $cols) * $cw;
            $cy = 24 + intdiv($k, $cols) * $ch;
            $shapes[$k] = round($cx, 1)
                . ','
                . round($cy, 1)
                . ' '
                . round($cx + $cw, 1)
                . ','
                . round($cy, 1)
                . ' '
                . round($cx + $cw, 1)
                . ','
                . round($cy + $ch, 1)
                . ' '
                . round($cx, 1)
                . ','
                . round($cy + $ch, 1);
            $centers[$k] = [(int)round($cx + $cw / 2), (int)round($cy + $ch / 2 - 14)];
        }
    }
    $zoneReports = [];
    $statusCount = ['baru' => 0, 'verif' => 0, 'tangani' => 0];
    foreach ($reports as $r) {
        $zoneReports[(int)$r['zona_id']][] = $r;
        $statusCount[$statusClass[$r['status']] ?? 'baru']++;
    }
    echo '<section class="content-card zone-map-card"><div class="section-head"><div><h2>'
        . e($judul)
        . '</h2><p class="muted">Warna zona menunjukkan tingkat risiko. Arahkan kursor (atau ketuk) zona dan titik untuk detailnya.</p>' .
        '</div></div>';
    if ($reports) {
        echo '<div class="map-filter" role="group" aria-label="Filter status laporan">' .
            '<span class="map-filter-label">Tampilkan laporan:</span>';
        echo '<button type="button" class="active" data-filter="all">Semua ('
            . count($reports)
            . ')</button>';
        echo '<button type="button" data-filter="baru"><i class="legend-dot st-baru"></i> Baru ('
            . $statusCount['baru']
            . ')</button>';
        echo '<button type="button" data-filter="verif"><i class="legend-dot st-verif">' .
            '</i> Terverifikasi ('
            . $statusCount['verif']
            . ')</button>';
        echo '<button type="button" data-filter="tangani"><i class="legend-dot st-tangani">' .
            '</i> Dalam Penanganan ('
            . $statusCount['tangani']
            . ')</button></div>';
    }
    echo '<div class="zone-map-wrap"><svg class="zone-map" viewBox="0 0 360 250" role="img" aria-label="Visualisasi zona risiko satwa">';
    echo '<rect x="6" y="6" width="348" height="238" rx="14" fill="#e6eee0" stroke="#b5c9a9" stroke-width="2"/>';
    foreach ($zones as $i => $z) {
        $score = (int)($z['skor'] ?? 0);
        $maxWeight = (int)($z['bobot_maks'] ?? 0);
        [$level, $color] = risk_info($score, $maxWeight);
        $count = (int)($z['jumlah'] ?? 0);
        $list = $zoneReports[(int)$z['id']] ?? [];
        $center = $centers[$i];
        $shape = $shapes[$i];
        $byAnimal = [];
        foreach ($list as $r) {
            $n = $r['nama_satwa'] ?? 'Satwa tidak diketahui';
            $byAnimal[$n] = ($byAnimal[$n] ?? 0) + 1;
        }
        $parts = [];
        foreach ($byAnimal as $n => $c) $parts[] = $n . ' ×' . $c;
        $tip = ($z['nama_zona'] ?? 'Zona') . (!empty($z['desa']) ? ' · ' . $z['desa'] : '') . "
" . 'Status: ' . $level . ' (skor ' . $score . ')' . "
"
    . ($count
    ? $count
    . ' laporan aktif'
    . ($parts
    ? ': '
    . implode(', ', $parts)
    : '')
    : 'Tidak ada laporan penampakan aktif');
        echo '<polygon points="'
            . $shape
            . '" fill="'
            . ($fills[$color]
            ?? '#c9d8c2')
            . '" stroke="#fff" stroke-width="4" class="map-zone" data-tip="'
            . e($tip)
            . '"/>';
        echo '<text x="'
            . $center[0]
            . '" y="'
            . ($center[1] - 10)
            . '" class="map-zone-label">'
            . e($z['nama_zona'])
            . '</text>';
        echo '<text x="'
            . $center[0]
            . '" y="'
            . ($center[1] + 5)
            . '" class="map-zone-sub">'
            . e($level)
            . ' · '
            . $count
            . ' laporan</text>';
        foreach (array_slice($list, 0, $maxDots) as $j => $r) {
            $x = $center[0] + (($j % 3) - 1) * 17;
            $y = $center[1] + 22 + intdiv($j, 3) * 15;
            $st = $statusClass[$r['status']] ?? 'baru';
            $dotTip = 'Laporan #' . (int)$r['id'] . ' · ' . ($r['nama_satwa'] ?? 'Satwa tidak diketahui') . "
" . 'Status: ' . $r['status'] . "
" . 'Kejadian: ' . ($r['tanggal_kejadian'] ?? '');
            echo '<a href="#map-report-'
                . (int)$r['id']
                . '" class="map-dot st-'
                . $st
                . '" data-status="'
                . $st
                . '" data-tip="'
                . e($dotTip)
                . '"><circle cx="'
                . $x
                . '" cy="'
                . $y
                . '" r="8" class="map-report-dot"/><circle cx="'
                . $x
                . '" cy="'
                . $y
                . '" r="3" fill="#fff" pointer-events="none"/></a>';
        }
    }
    echo '</svg><div class="map-legend"><div class="map-legend-group"><b>Warna zona (skor risiko)</b>' .
        '<ul><li><i class="legend-swatch green"></i><span><b>Aman</b> — skor 0</span>' .
        '</li><li><i class="legend-swatch yellow"></i><span><b>Waspada</b> — skor 1</span>' .
        '</li><li><i class="legend-swatch orange"></i><span><b>Siaga</b> — skor 2–4, atau ada satwa bobot 2</span>' .
        '</li><li><i class="legend-swatch danger"></i><span><b>Bahaya</b> — skor 5 ke atas, atau ada satwa bobot 3</span>' .
        '</li></ul></div><div class="map-legend-group"><b>Titik laporan (status)</b>' .
        '<ul><li><i class="legend-dot st-baru"></i><span>Baru (belum diverifikasi)</span>' .
        '</li><li><i class="legend-dot st-verif"></i><span>Terverifikasi</span>' .
        '</li><li><i class="legend-dot st-tangani"></i><span>Dalam Penanganan</span>' .
        '</li></ul><small>Skor = jumlah bobot satwa dari laporan penampakan aktif (bobot: 1 rendah, 2 sedang, 3 tinggi).</small>' .
        '</div></div></div>';
    if ($reports) {
        echo '<div class="map-report-list"><h3>Laporan yang ditampilkan</h3>';
        foreach ($reports as $r) {
            $st = $statusClass[$r['status']] ?? 'baru';
            echo '<article id="map-report-'
                . (int)$r['id']
                . '" class="map-report-item" data-status="'
                . $st
                . '"><span class="legend-dot st-'
                . $st
                . '"></span><div><b>#'
                . (int)$r['id']
                . ' · '
                . e($r['nama_satwa']
                ?? 'Satwa tidak diketahui')
                . '</b><small>'
                . e($r['nama_zona']
                ?? 'Zona')
                . ' · '
                . e($r['tanggal_kejadian']
                ?? '')
                . ' · '
                . e($r['status']
                ?? '')
                . '</small><p>'
                . e($r['deskripsi']
                ?? '')
                . '</p></div></article>';
        }
        echo '<p class="empty map-empty" hidden>Tidak ada laporan dengan status ini.</p></div>';
    }
    echo '<small class="map-note">Peta bersifat ilustratif. Posisi titik menggambarkan zona laporan, bukan lokasi GPS. Maksimal '
        . $maxDots
        . ' titik per zona; daftar di bawah peta memuat semua laporan.</small></section>';
}
