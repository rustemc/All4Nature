<?php
// Herkese açık takvim: /calendar. İki görünüm: ay tablosu (varsayılan) ve liste (?view=list).
// Ay ?month=2026-12 ile, filtreler ?center=mtirala ve ?type=2 ile seçilir. Etkinlikler ve
// merkezlerin kapalı günleri gösterilir. JavaScript gerekmez: filtre formu düz GET formudur.

// --- Adresteki seçimleri oku ve doğrula --------------------------------------
// Güvenlik: adresteki her değer kontrol edilir; geçersizse yok sayılır (varsayılana düşer).
$view = (($_GET['view'] ?? '') === 'list') ? 'list' : 'month';

// Ay: yalnızca "YYYY-AA" biçimi kabul edilir, aksi halde bu ay
$month_param = is_string($_GET['month'] ?? null) ? $_GET['month'] : '';
if (!preg_match('/^(20[0-9]{2})-(0[1-9]|1[0-2])$/', $month_param)) {
    $month_param = date('Y-m');
}
$month_start = $month_param . '-01';
$month_end   = date('Y-m-t', strtotime($month_start));     // t = ayın gün sayısı
$month_label = t('month.' . (int) substr($month_param, 5, 2)) . ' ' . substr($month_param, 0, 4);
$prev_month  = date('Y-m', strtotime($month_start . ' -1 month'));
$next_month  = date('Y-m', strtotime($month_start . ' +1 month'));

// Merkez filtresi: kısa ad (slug) veritabanındaki aktif merkezlerden biri olmalı
$centers = get_centers();
$center_slug = is_string($_GET['center'] ?? null) ? $_GET['center'] : '';
$center = null;
foreach ($centers as $c) {
    if ($c['slug'] === $center_slug) {
        $center = $c;
    }
}
$center_id   = $center ? (int) $center['id'] : null;
$slug_of     = array_column($centers, 'slug', 'id');       // merkez no => kısa ad anahtarı (takvim hücresi için)
$center_slug = $center ? $center['slug'] : '';

// Etkinlik türü filtresi: aktif türlerden birinin numarası olmalı
$types = calendar_event_types();
$type_param = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$type_id = null;
foreach ($types as $tp) {
    if ((string) $tp['id'] === $type_param) {
        $type_id = (int) $tp['id'];
    }
}

// Adres üretirken mevcut seçimler korunur; yalnızca değişen kısım verilir
$query = [
    'view'   => $view === 'list' ? 'list' : null,
    'month'  => $view === 'month' && $month_param !== date('Y-m') ? $month_param : null,
    'center' => $center_slug,
    'type'   => $type_id,
];

// --- Verileri hazırla ----------------------------------------------------------
$today = calendar_today();

if ($view === 'month') {
    $events = calendar_events($month_start, $month_end, $center_id, $type_id);
    // Aynı merkezin çakışan kapalılık kayıtları birleştirilir (bir günde iki kez yazılmasın)
    $closed = merge_closed_days(closed_days_between($center_id, $month_start, $month_end));

    // Her gün için o güne düşen etkinlikler ve kapalı merkezler: $days['2026-12-05']
    // Birden çok gün süren etkinlik (ör. 3 günlük kamp) her gününde görünür.
    // $agenda: telefon görünümü için; her kayıt bu aydaki İLK gününde bir kez listelenir.
    $days = [];
    $agenda = [];
    foreach ($events as $ev) {
        $first = max($ev['start_date'], $month_start);
        $last  = min($ev['end_date'], $month_end);
        for ($d = $first; $d <= $last; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $days[$d]['events'][] = $ev;
        }
        $agenda[$first]['events'][] = $ev;
    }
    foreach ($closed as $cd) {
        $first = max($cd['date_from'], $month_start);
        $last  = min($cd['date_to'], $month_end);
        for ($d = $first; $d <= $last; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $days[$d]['closed'][] = $cd;
        }
        $agenda[$first]['closed'][] = $cd;
    }
    ksort($agenda);

    // Tablo hücreleri: hafta Pazartesi başlar. Ayın ilk gününden önceki ve son
    // gününden sonraki boş hücreler komşu ayın günleridir (soluk, etkinliksiz).
    $lead  = (int) date('N', strtotime($month_start)) - 1;       // N: 1 = Pazartesi
    $cells = [];
    for ($i = $lead; $i > 0; $i--) {
        $cells[] = ['date' => date('Y-m-d', strtotime($month_start . " -$i day")), 'outside' => true];
    }
    for ($d = $month_start; $d <= $month_end; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        $cells[] = ['date' => $d, 'outside' => false];
    }
    $i = 1;
    while (count($cells) % 7 !== 0) {
        $cells[] = ['date' => date('Y-m-d', strtotime($month_end . " +$i day")), 'outside' => true];
        $i++;
    }
    $weeks = array_chunk($cells, 7);
} else {
    // Liste: bugünden itibaren 12 ay. Devam eden etkinlikler de (bitişi bugün veya sonra) dahil.
    $list_end = date('Y-m-d', strtotime($today . ' +12 months'));
    $events = calendar_events($today, $list_end, $center_id, $type_id);
    $closed = merge_closed_days(closed_days_between($center_id, $today, $list_end));

    // Aylara göre grupla: $groups['2026-12'] = ['events' => [...], 'closed' => [...]]
    $groups = [];
    foreach ($events as $ev) {
        $groups[substr(max($ev['start_date'], $today), 0, 7)]['events'][] = $ev;
    }
    foreach ($closed as $cd) {
        $groups[substr(max($cd['date_from'], $today), 0, 7)]['closed'][] = $cd;
    }
    ksort($groups);
}

$page_title = t('calendar.title');
$active_nav = 'calendar';

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('calendar.title')) ?></h1>
        <p class="lead"><?= e(t('calendar.intro')) ?></p>
    </div>
</section>

<section class="section cal-section">
    <div class="container">

        <!-- Araç çubuğu: görünüm seçimi + filtreler -->
        <div class="cal-toolbar">
            <nav class="cal-views" aria-label="<?= e(t('calendar.view_label')) ?>">
                <a href="<?= e(calendar_url(['month' => $query['month'], 'center' => $center_slug, 'type' => $type_id])) ?>"
                   <?= $view === 'month' ? 'aria-current="page"' : '' ?>><?= e(t('calendar.view_month')) ?></a>
                <a href="<?= e(calendar_url(['view' => 'list', 'center' => $center_slug, 'type' => $type_id])) ?>"
                   <?= $view === 'list' ? 'aria-current="page"' : '' ?>><?= e(t('calendar.view_list')) ?></a>
            </nav>

            <form class="cal-filters" method="get" action="<?= e(url('calendar')) ?>" aria-label="<?= e(t('calendar.filters_label')) ?>">
                <?php if ($view === 'list'): ?>
                    <input type="hidden" name="view" value="list">
                <?php elseif ($query['month'] !== null): ?>
                    <input type="hidden" name="month" value="<?= e($month_param) ?>">
                <?php endif; ?>
                <div>
                    <label class="form-label" for="cal-center"><?= e(t('calendar.filter_center')) ?></label>
                    <select class="form-select" id="cal-center" name="center">
                        <option value=""><?= e(t('calendar.all_centers')) ?></option>
                        <?php foreach ($centers as $c): ?>
                            <option value="<?= e($c['slug']) ?>"<?= $c['slug'] === $center_slug ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="cal-type"><?= e(t('calendar.filter_type')) ?></label>
                    <select class="form-select" id="cal-type" name="type">
                        <option value=""><?= e(t('calendar.all_types')) ?></option>
                        <?php foreach ($types as $tp): ?>
                            <option value="<?= (int) $tp['id'] ?>"<?= (int) $tp['id'] === $type_id ? ' selected' : '' ?>><?= e($tp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cal-filter-actions">
                    <button type="submit" class="btn btn-accent"><?= e(t('calendar.filter_submit')) ?></button>
                    <?php if ($center_id !== null || $type_id !== null): ?>
                        <a href="<?= e(calendar_url(['view' => $query['view'], 'month' => $query['month']])) ?>"><?= e(t('calendar.filter_reset')) ?></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if ($view === 'month'): ?>
            <!-- ===== AY GÖRÜNÜMÜ ===== -->
            <nav class="cal-monthbar" aria-label="<?= e(t('calendar.month_nav')) ?>">
                <a class="cal-step" href="<?= e(calendar_url(array_merge($query, ['month' => $prev_month]))) ?>">
                    <span aria-hidden="true">‹</span><span class="visually-hidden"><?= e(t('calendar.prev_month')) ?></span>
                </a>
                <h2 class="cal-month-title"><?= e($month_label) ?></h2>
                <a class="cal-step" href="<?= e(calendar_url(array_merge($query, ['month' => $next_month]))) ?>">
                    <span aria-hidden="true">›</span><span class="visually-hidden"><?= e(t('calendar.next_month')) ?></span>
                </a>
                <?php if ($month_param !== date('Y-m')): ?>
                    <a class="btn btn-ghost btn-sm ms-sm-2" href="<?= e(calendar_url(array_merge($query, ['month' => null]))) ?>"><?= e(t('calendar.this_month')) ?></a>
                <?php endif; ?>
            </nav>

            <!-- Masaüstü: 7 sütunlu gerçek tablo (ekran okuyucu gün adlarını sütun başlığından okur) -->
            <div class="cal-grid-wrap">
                <table class="cal-grid">
                    <caption class="visually-hidden"><?= e(t('calendar.grid_caption', ['month' => $month_label])) ?></caption>
                    <thead>
                        <tr>
                            <?php for ($wd = 1; $wd <= 7; $wd++): ?>
                                <th scope="col"><abbr title="<?= e(t('weekday.' . $wd)) ?>"><?= e(t('weekday_short.' . $wd)) ?></abbr></th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($weeks as $week): ?>
                            <tr>
                                <?php foreach ($week as $cell):
                                    $d = $cell['date'];
                                    $classes = [];
                                    if ($cell['outside']) { $classes[] = 'is-outside'; }
                                    if ($d === $today) { $classes[] = 'is-today'; }
                                    if (!$cell['outside'] && !empty($days[$d]['closed'])) { $classes[] = 'has-closed'; }
                                ?>
                                    <td class="<?= e(implode(' ', $classes)) ?>"<?= $d === $today ? ' aria-current="date"' : '' ?>>
                                        <span class="cal-daynum"><?= e(date('j', strtotime($d))) ?><?php if ($d === $today): ?><span class="visually-hidden"> (<?= e(t('calendar.today')) ?>)</span><?php endif; ?></span>
                                        <?php if (!$cell['outside']): ?>
                                            <?php if (!empty($days[$d]['closed'])): ?>
                                                <?php /* Kapalı merkezler: hücre dar olduğu için merkezin KISA adıyla (lang: center.short.<slug>).
                                                     Merkezin tam adı: fareyle üstüne gelince (title), ekran okuyucuda
                                                     (visually-hidden) ve liste görünümünde. */ ?>
                                                <span class="cal-closed">
                                                    <?= e(t('calendar.closed')) ?><?php if ($center_id === null): ?>:
                                                        <?php foreach ($days[$d]['closed'] as $k => $cd): ?><?= $k > 0 ? ', ' : '' ?><span aria-hidden="true" title="<?= e($cd['center_name']) ?>"><?= e(t('center.short.' . $slug_of[(int) $cd['center_id']])) ?></span><span class="visually-hidden"><?= e($cd['center_name']) ?></span><?php endforeach; ?>
                                                    <?php endif; ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($days[$d]['events'])): ?>
                                                <ul class="cal-items">
                                                    <?php foreach ($days[$d]['events'] as $ev):
                                                        $st = event_booking_state($ev);
                                                        // Birkaç gün süren etkinlik her gününde görünür ama klavyeyle yalnızca
                                                        // bu aydaki ilk gününde durulur; diğer günlerde tabindex="-1" (Tab atlar).
                                                        $is_first_day = ($d === max($ev['start_date'], $month_start));
                                                    ?>
                                                        <li>
                                                            <a class="cal-event state-<?= e($st) ?>" href="<?= e(url('events/' . (int) $ev['id'])) ?>"<?= $is_first_day ? '' : ' tabindex="-1"' ?>>
                                                                <span<?= lang_attr($ev['title_lang']) ?>><?= e($ev['title']) ?></span>
                                                                <?php if ($st === 'cancelled' || $st === 'full'): ?>
                                                                    <span class="cal-event-flag"><?= e(booking_state_label($st, $ev)) ?></span>
                                                                <?php endif; ?>
                                                            </a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Telefon: tablo yerine yalnızca etkinlik/kapalı gün olan günlerin listesi -->
            <div class="cal-agenda">
                <?php if (!$agenda): ?>
                    <p class="cal-empty"><?= e(t('calendar.empty_month', ['month' => $month_label])) ?></p>
                <?php else: ?>
                    <ol class="cal-agenda-days">
                        <?php foreach ($agenda as $d => $items): $ts = strtotime($d); ?>
                            <li class="cal-agenda-day<?= $d === $today ? ' is-today' : '' ?>">
                                <h3 class="cal-agenda-date">
                                    <span class="cal-agenda-num"><?= e(date('j', $ts)) ?></span>
                                    <span><?= e(t('weekday.' . date('N', $ts))) ?><?php if ($d === $today): ?>, <?= e(t('calendar.today')) ?><?php endif; ?></span>
                                </h3>
                                <ul class="cal-agenda-items">
                                    <?php foreach ($items['closed'] ?? [] as $cd): ?>
                                        <li class="cal-closed">
                                            <?= e(t('calendar.closed_center', ['center' => $cd['center_name']])) ?>
                                            <?php if ($cd['date_from'] !== $cd['date_to']): ?>
                                                <span class="cal-agenda-range"><?= e(format_date_range($cd['date_from'], $cd['date_to'])) ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                    <?php foreach ($items['events'] ?? [] as $ev): $st = event_booking_state($ev); ?>
                                        <li>
                                            <a class="cal-event state-<?= e($st) ?>" href="<?= e(url('events/' . (int) $ev['id'])) ?>"<?= lang_attr($ev['title_lang']) ?>><?= e($ev['title']) ?></a>
                                            <span class="cal-agenda-meta">
                                                <?= e($ev['center_name']) ?>
                                                <?php if ($ev['start_date'] !== $ev['end_date']): ?>
                                                    <br><?= e(format_date_range($ev['start_date'], $ev['end_date'])) ?>
                                                <?php endif; ?>
                                            </span>
                                            <span class="state-badge state-<?= e($st) ?>"><?= e(booking_state_label($st, $ev)) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
            <?php if (!$agenda): ?>
                <p class="cal-empty cal-empty-desktop"><?= e(t('calendar.empty_month', ['month' => $month_label])) ?></p>
            <?php endif; ?>

        <?php else: ?>
            <!-- ===== LİSTE GÖRÜNÜMÜ ===== -->
            <h2 class="visually-hidden"><?= e(t('calendar.upcoming_title')) ?></h2>
            <?php if (!$groups): ?>
                <p class="cal-empty"><?= e(t('calendar.empty_upcoming')) ?></p>
            <?php endif; ?>
            <?php foreach ($groups as $ym => $group): ?>
                <section class="cal-month-group" aria-labelledby="m-<?= e($ym) ?>">
                    <h3 class="cal-group-title" id="m-<?= e($ym) ?>"><?= e(t('month.' . (int) substr($ym, 5, 2)) . ' ' . substr($ym, 0, 4)) ?></h3>
                    <?php if (!empty($group['events'])): ?>
                        <div class="event-list">
                            <?php foreach ($group['events'] as $ev): $card_heading = 'h4'; $card_show_center = true; ?>
                                <?php require APP_DIR . '/templates/event_card.php'; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($group['closed'])): ?>
                        <ul class="cal-closed-list" aria-label="<?= e(t('calendar.closed_title')) ?>">
                            <?php foreach ($group['closed'] as $cd): ?>
                                <li>
                                    <span class="cal-closed"><?= e(t('calendar.closed_center', ['center' => $cd['center_name']])) ?></span>
                                    <?= e(format_date_range($cd['date_from'], $cd['date_to'])) ?><?php if (!empty($cd['note'])): ?> (<?= e($cd['note']) ?>)<?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
