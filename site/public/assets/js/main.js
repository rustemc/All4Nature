// Sitenin JavaScript'i (çerçeve yok, düz JavaScript). İki bölüm:
// 1) Kaydırma efektleri: header gölgesi, ana sayfadaki manzara katmanları (parallax) ve
//    merkezler patikası. JS kapalıysa sayfa efektsiz ama eksiksiz görünür.
// 2) Çerez bandı: seçimi 'a4n_consent' çerezinde 6 ay saklar; "Accept"
//    denirse Google Analytics'i yükler, "Reject" denirse GA çerezlerini siler.

(function () {
    'use strict';

    var header = document.querySelector('.site-header');
    var layers = document.querySelectorAll('.hero-scene [data-depth]');
    var trail  = document.querySelector('[data-trail]');
    var fill   = document.querySelector('[data-trail-fill]');
    var stops  = document.querySelectorAll('[data-trail-stop]');

    // Ziyaretçi işletim sisteminde "hareketi azalt" demişse manzara kaymaz.
    // Patika yine dolar: o bir yer değiştirme değil, yalnızca renk değişimi
    // (CSS bu durumda geçiş animasyonlarını da kapatır).
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (trail && fill) {
        trail.classList.add('is-live');   // CSS: patika boş başlasın
    }

    var waiting = false;                  // aynı karede iki kez hesaplama yapma

    function update() {
        waiting = false;
        var y = window.scrollY;

        if (header) {
            header.classList.toggle('is-scrolled', y > 4);
        }
        // Manzara katmanları: uzaktakiler daha yavaş kayar (data-depth büyük = daha uzak)
        if (!reduceMotion && y < 1000) {
            layers.forEach(function (layer) {
                var depth = parseFloat(layer.getAttribute('data-depth'));
                layer.style.transform = 'translateY(' + (y * depth) + 'px)';
            });
        }

        // Patika: ekranın %62'sine kadar gelen kısım yeşille dolar
        if (trail && fill) {
            var box = trail.getBoundingClientRect();
            var line = window.innerHeight * 0.62;
            var top = parseFloat(getComputedStyle(fill).top);
            var length = box.height - top * 2;
            var ratio = Math.max(0, Math.min(1, (line - box.top - top) / length));
            fill.style.height = (ratio * length) + 'px';
            stops.forEach(function (stop) {
                var r = stop.getBoundingClientRect();
                stop.classList.toggle('is-reached', r.top + r.height / 2 < line);
            });
        }
    }

    function requestUpdate() {
        if (!waiting) {
            waiting = true;
            window.requestAnimationFrame(update);
        }
    }

    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', requestUpdate);
    update();
})();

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
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        // Ziyaretçi yalnızca istatistiğe izin verdi: reklam amaçlı depolama ve kişiselleştirme kapalı
        window.gtag('consent', 'default', {
            analytics_storage: 'granted',
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied'
        });
        window.gtag('js', new Date());
        window.gtag('config', id, {
            allow_google_signals: false,              // Google hesabıyla eşleştirme yok
            allow_ad_personalization_signals: false,  // reklam kişiselleştirme yok
            cookie_expires: SIX_MONTHS                // _ga çerezi en fazla 6 ay (varsayılan 2 yıl)
        });
        var s = document.createElement('script');
        s.async = true;
        s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
        document.head.appendChild(s);
    }

    // Google Analytics çerezlerini (_ga, _ga_XXXX, _gid, _gat) siler. GA çerezi
    // "example.org" gibi üst alan adına da yazabildiği için her olası alan adı denenir.
    function deleteAnalyticsCookies() {
        var names = document.cookie.split(';').map(function (c) {
            return c.split('=')[0].trim();
        }).filter(function (n) {
            return /^_ga($|_)|^_gid$|^_gat/.test(n);
        });
        if (!names.length) {
            return;
        }
        var parts = location.hostname.split('.');
        var domains = [''];                                   // alan adı belirtmeden
        for (var i = 0; i < parts.length - 1; i++) {
            domains.push('; domain=.' + parts.slice(i).join('.'));
        }
        names.forEach(function (n) {
            domains.forEach(function (d) {
                document.cookie = n + '=; Max-Age=0; Path=/' + d;
            });
        });
    }

    function showBanner() {
        banner.hidden = false;
    }

    var consent = getConsent();
    if (consent === 'yes') {
        loadAnalytics();
    } else {
        deleteAnalyticsCookies();        // reddedildiyse veya seçim yoksa GA çerezi kalmasın
        if (consent === null) {
            showBanner();                // henüz seçim yapılmamış
        }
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
        } else {
            deleteAnalyticsCookies();
            if (wasAccepted && window.a4nAnalyticsLoaded) {
                // Analytics bu sayfada çalışıyordu: tamamen durması için sayfayı yenile
                location.reload();
            }
        }
    });

    // Footer'daki "Cookie settings" bağlantısı bandı tekrar açar; klavye odağı banda geçer
    document.querySelectorAll('[data-cookie-settings]').forEach(function (el) {
        el.addEventListener('click', function () {
            showBanner();
            banner.focus();
        });
    });
})();

// 3) Açık / karanlık tema düğmesi. İlk tema <head> içindeki küçük betikle ayarlanır
//    (sayfa yanıp sönmesin); burada yalnızca düğme ve cihaz ayarı değişimi işlenir.
//    Seçim tarayıcının localStorage'ında durur (çerez değil, sunucuya gitmez).
(function () {
    'use strict';
    var root = document.documentElement;
    var button = document.querySelector('[data-theme-toggle]');

    function stored() {
        try { return localStorage.getItem('a4n_theme'); } catch (e) { return null; }
    }
    function apply(theme) { root.setAttribute('data-bs-theme', theme); }

    if (button) {
        button.addEventListener('click', function () {
            var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            apply(next);
            try { localStorage.setItem('a4n_theme', next); } catch (e) {}
        });
    }

    // Ziyaretçi düğmeyle seçim yapmadıysa cihazın ayarı değişince tema da değişir
    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    if (media && media.addEventListener) {
        media.addEventListener('change', function (ev) {
            var s = stored();
            if (s !== 'light' && s !== 'dark') { apply(ev.matches ? 'dark' : 'light'); }
        });
    }
})();
