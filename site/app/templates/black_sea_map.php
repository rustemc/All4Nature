<?php
// Ana sayfadaki Karadeniz haritası (SVG çizimi, dış servis yok).
// Her merkez bir iğne; iğneye tıklayınca merkezin sayfası açılır.
// Kıyı çizgisi: Natural Earth (kamu malı) verisinden sadeleştirilmiş çizim.
// Kullanım: $centers değişkeni hazırken require edilir.

$pins = [];
foreach ($centers as $c) {
    if ($c['latitude'] === null || $c['longitude'] === null) {
        continue;                                   // konumu girilmemiş merkez haritada görünmez
    }
    [$x, $y] = map_point((float) $c['latitude'], (float) $c['longitude']);
    $pins[] = ['c' => $c, 'x' => $x, 'y' => $y, 'pos' => $x > 480 ? 'left' : 'right'];
}
// Birbirine çok yakın iki iğnenin yazıları üst üste binmesin: biri üste, biri alta
for ($i = 0; $i < count($pins); $i++) {
    for ($j = $i + 1; $j < count($pins); $j++) {
        $dx = abs($pins[$i]['x'] - $pins[$j]['x']);
        $dy = abs($pins[$i]['y'] - $pins[$j]['y']);
        $upper = $pins[$i]['y'] <= $pins[$j]['y'] ? $i : $j;
        if ($dx < 30 && $dy < 30) {             // neredeyse aynı yerde: biri üste, biri alta
            $pins[$upper]['pos'] = 'above';
            $pins[$upper === $i ? $j : $i]['pos'] = 'below';
        } elseif ($dx < 90 && $dy < 45) {       // yakın: üstteki iğnenin yazısı üste
            $pins[$upper]['pos'] = 'above';
        }
    }
}
?>
<figure class="sea-map" aria-labelledby="seaMapCaption">
    <svg viewBox="-40 -32 696 412" role="group" aria-labelledby="seaMapCaption">
        <!-- Deniz ve kara çizimi ayrı dosyada (tarayıcı önbelleğe alır) -->
        <image href="<?= e(asset('img/black-sea-map.svg')) ?>" x="-40" y="-32" width="696" height="412"/>
        <text class="sea-name" x="300" y="205" text-anchor="middle"><?= e(t('home.map_sea')) ?></text>

        <?php foreach ($pins as $p): ?>
            <?php
            $c = $p['c'];
            // Yazının iğneye göre yeri
            switch ($p['pos']) {
                case 'left':  $tx = $p['x'] - 16; $ty = $p['y'] + 7;  $anchor = 'end';    break;
                case 'above': $tx = $p['x'];      $ty = $p['y'] - 20; $anchor = 'middle'; break;
                case 'below': $tx = $p['x'];      $ty = $p['y'] + 34; $anchor = 'middle'; break;
                default:      $tx = $p['x'] + 16; $ty = $p['y'] + 7;  $anchor = 'start';
            }
            ?>
            <a href="<?= e(url('centers/' . $c['slug'])) ?>" class="map-pin">
                <title><?= e($c['name']) ?></title>
                <circle class="pin-halo" cx="<?= e($p['x']) ?>" cy="<?= e($p['y']) ?>" r="13"/>
                <circle class="pin-dot" cx="<?= e($p['x']) ?>" cy="<?= e($p['y']) ?>" r="6.5"/>
                <text class="pin-label" x="<?= e($tx) ?>" y="<?= e($ty) ?>" text-anchor="<?= e($anchor) ?>"><?= e(t('country.' . $c['country'])) ?></text>
            </a>
        <?php endforeach; ?>
    </svg>
    <figcaption id="seaMapCaption"><?= e(t('home.map_caption')) ?></figcaption>
</figure>
