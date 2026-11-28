// Sitenin JavaScript'i (çerçeve yok, düz JavaScript).
// Şimdilik tek görevi çerez bandı: ziyaretçinin seçimini 'a4n_consent'
// çerezinde 6 ay saklar; "Accept" denirse Google Analytics'i yükler.

(function () {
    'use strict';

    var COOKIE_NAME = 'a4n_consent';
    var SIX_MONTHS = 60 * 60 * 24 * 182; // saniye

    var banner = document.getElementById('cookieBanner');
    if (!banner) {
        return;
    }

    function getConsent() {
        var match = document.cookie.match(/(?:^|;\s*)a4n_consent=(yes|no)/);
        return match ? match[1] : null;
    }

    function saveConsent(value) {
        var secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = COOKIE_NAME + '=' + value + '; Max-Age=' + SIX_MONTHS + '; Path=/; SameSite=Lax' + secure;
    }

    // Google Analytics'i YALNIZCA onay verildiyse ve ölçüm kimliği tanımlıysa yükler
    function loadAnalytics() {
        var id = banner.getAttribute('data-ga-id');
        if (!id || window.a4nAnalyticsLoaded) {
            return;
        }
        window.a4nAnalyticsLoaded = true;
        var s = document.createElement('script');
        s.async = true;
        s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
        document.head.appendChild(s);
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', id, { anonymize_ip: true });
    }

    function showBanner() {
        banner.hidden = false;
    }

    var consent = getConsent();
    if (consent === 'yes') {
        loadAnalytics();
    } else if (consent === null) {
        showBanner();                    // henüz seçim yapılmamış
    }

    // Accept / Reject butonları
    banner.addEventListener('click', function (event) {
        var button = event.target.closest('[data-consent]');
        if (!button) {
            return;
        }
        var value = button.getAttribute('data-consent') === 'yes' ? 'yes' : 'no';
        var wasAccepted = getConsent() === 'yes';
        saveConsent(value);
        banner.hidden = true;
        if (value === 'yes') {
            loadAnalytics();
        } else if (wasAccepted) {
            // Önceden kabul edilmişti, şimdi reddedildi: Analytics'i kapatmak için sayfayı yenile
            location.reload();
        }
    });

    // Footer'daki "Cookie settings" bağlantısı bandı tekrar açar
    document.querySelectorAll('[data-cookie-settings]').forEach(function (el) {
        el.addEventListener('click', showBanner);
    });
})();
