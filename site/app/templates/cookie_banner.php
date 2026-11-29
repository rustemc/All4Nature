<?php
// Çerez bandı. Ziyaretçi "Accept" derse (ve config'te ölçüm kimliği varsa)
// Google Analytics yüklenir; "Reject" derse hiçbir analiz çerezi kurulmaz.
// Seçim tarayıcıda 'a4n_consent' çerezinde 6 ay saklanır (main.js). Footer'daki
// "Cookie settings" bandı tekrar açar; sonradan "Reject" denirse GA çerezleri silinir.
// tabindex="-1": band tekrar açılınca klavye odağı bandın üstüne taşınabilsin (erişilebilirlik).
?>
<div class="cookie-banner" id="cookieBanner" role="region" aria-label="<?= e(t('cookies.label')) ?>"
     data-ga-id="<?= e(analytics_id()) ?>" tabindex="-1" hidden>
    <div class="container d-flex flex-column flex-md-row align-items-md-center gap-3">
        <p class="mb-0 flex-grow-1"><?= e(t('cookies.text')) ?></p>
        <div class="d-flex gap-2 flex-shrink-0">
            <!-- İki buton eşit görünür: GDPR'a göre reddetmek kabul etmek kadar kolay olmalı -->
            <button type="button" class="btn btn-outline-light" data-consent="no"><?= e(t('cookies.reject')) ?></button>
            <button type="button" class="btn btn-light" data-consent="yes"><?= e(t('cookies.accept')) ?></button>
        </div>
    </div>
</div>
