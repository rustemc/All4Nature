<?php
// Tek etkinlik kartı: tarih kutusu, başvuru durumu etiketi, tür, başlık, merkez,
// tarih ve süre, "Details" düğmesi. Takvimin liste görünümü, merkez sayfası ve
// ana sayfa bunu kullanır. Çağırmadan önce $ev (calendar_events() satırı) ayarlanır.
// $card_heading: başlık etiketi (h2/h3/h4); $card_show_center: merkez adı gösterilsin mi.
// İkisini de her require'dan ÖNCE ayarla: değişkenler önceki kullanımdan kalabilir.

// Etiket adı ekrana kaçırılmadan basıldığı için yalnızca bu listedekilerden biri olabilir
$card_heading     = in_array($card_heading ?? '', ['h2', 'h3', 'h4'], true) ? $card_heading : 'h3';
$card_show_center = $card_show_center ?? true;
$card_state       = event_booking_state($ev);
$card_link        = url('events/' . (int) $ev['id']);
$card_ts          = strtotime($ev['start_date']);
?>
<article class="event-card<?= in_array($card_state, ['cancelled', 'completed'], true) ? ' is-past' : '' ?>">
    <!-- Tarih kutusu yalnızca görsel; tam tarih aşağıda metin olarak da yazılı -->
    <div class="event-date" aria-hidden="true">
        <span class="event-date-day"><?= e(date('j', $card_ts)) ?></span>
        <span class="event-date-wd"><?= e(t('weekday_short.' . date('N', $card_ts))) ?></span>
    </div>
    <div class="event-body">
        <p class="event-type"><?= e($ev['type_name']) ?></p>
        <<?= $card_heading ?> class="event-title"<?= lang_attr($ev['title_lang']) ?>><a href="<?= e($card_link) ?>"><?= e($ev['title']) ?></a></<?= $card_heading ?>>
        <ul class="event-facts">
            <li>
                <?= e(format_date_range($ev['start_date'], $ev['end_date'])) ?><?php if (format_time($ev['start_time']) !== ''): ?>, <?= e(format_time($ev['start_time'])) ?><?php endif; ?>
            </li>
            <?php if (!empty($ev['duration_text'])): ?>
                <li><span class="visually-hidden"><?= e(t('calendar.duration')) ?>: </span><?= e($ev['duration_text']) ?></li>
            <?php endif; ?>
            <?php if ($card_show_center): ?>
                <li><span class="visually-hidden"><?= e(t('calendar.center')) ?>: </span><?= e($ev['center_name']) ?>, <?= e(t('country.' . $ev['center_country'])) ?></li>
            <?php endif; ?>
        </ul>
    </div>
    <div class="event-side">
        <span class="state-badge state-<?= e($card_state) ?>"><?= e(booking_state_label($card_state, $ev)) ?></span>
        <!-- Görsel düğme; asıl link başlıkta. Ekran okuyucu aynı linki iki kez duymasın diye gizli. -->
        <a class="btn btn-ghost btn-sm" href="<?= e($card_link) ?>" tabindex="-1" aria-hidden="true"><?= e(t('calendar.details')) ?></a>
    </div>
</article>
