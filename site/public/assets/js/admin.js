// Yönetim panelinin küçük JavaScript'i (çerçeve yok). Dört iş yapar (3 ve 4 aşağıda):
// 1) Kullanıcı formunda rol "Site administrator" seçilince merkez seçimi gizlenir,
//    çünkü admin tüm merkezleri görür.
// 2) data-confirm="..." yazılı düğmeler (ör. Delete) form gönderilmeden önce onay sorar.
// Asıl kontroller sunucuda yapılır; bunlar yalnızca kolaylık.

(function () {
    'use strict';

    var role = document.querySelector('[data-role-select]');
    var centerField = document.querySelector('[data-center-field]');
    if (role && centerField) {
        var update = function () {
            centerField.hidden = role.value === 'admin';
        };
        role.addEventListener('change', update);
        update();
    }
})();

// Silme gibi geri alınamayan düğmeler: data-confirm="Emin misin?" yazılıysa önce sorar.
(function () {
    'use strict';
    document.addEventListener('submit', function (event) {
        var button = event.submitter || event.target.querySelector('[data-confirm]');
        var message = button && button.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
})();

// 3) Yazarken anlık kontrol: data-live="full_name|username|email|password|confirm" yazılı
//    alanlarda her tuşa basıldığında alanın altında yeşil (uygun) veya kırmızı
//    (uygun değil) bir not çıkar. Kurallar ve metinler sayfanın altındaki
//    #live-check-config JSON'undan gelir (lang/admin.php + sunucudaki sınırlar).
//    Bu yalnızca kolaylık: asıl kontrol "Save/Create" deyince sunucuda yapılır.
//    Kurulum anahtarının DOĞRU olup olmadığı burada kontrol edilmez; yoksa
//    sayfa anahtarı tahmin etmeye yarayan bir araca dönüşürdü.
(function () {
    'use strict';

    var configTag = document.getElementById('live-check-config');
    var fields = document.querySelectorAll('[data-live]');
    if (!configTag || fields.length === 0) {
        return;
    }
    var cfg = JSON.parse(configTag.textContent);
    var usernameRe = new RegExp(cfg.username_pattern);
    var fullNameRe = new RegExp(cfg.full_name_pattern, 'u');   // 'u': her alfabedeki harfleri tanır

    // {count} ve {n} yerlerine sayıları koyar
    function fill(text, values) {
        return text.replace(/\{(\w+)\}/g, function (all, key) {
            return values[key] !== undefined ? values[key] : all;
        });
    }

    // Karakter sayısı (ş, Gürcü harfi de 1 sayılır) ve bayt sayısı (bcrypt sınırı için)
    function charCount(text) {
        return Array.from(text).length;
    }
    function byteCount(text) {
        return new TextEncoder().encode(text).length;
    }

    // Kontrol sonucu: null = nötr (boş alan, not gösterme), {ok: true/false, text: '...'}
    function checkField(input) {
        var value = input.value;
        var kind = input.getAttribute('data-live');
        var form = input.form;

        if (kind === 'confirm') {
            var pass = form ? form.querySelector('[data-live="password"]') : null;
            if (value === '' || !pass || pass.value === '') {
                return null;
            }
            return value === pass.value
                ? { ok: true, text: cfg.msg.match }
                : { ok: false, text: cfg.msg.mismatch };
        }
        if (value === '') {
            return null;
        }
        if (kind === 'username') {
            if (!usernameRe.test(value)) {
                return { ok: false, text: cfg.msg.username_chars };
            }
            if (value.length < cfg.username_min) {
                return { ok: false, text: fill(cfg.msg.too_short, { count: value.length, n: cfg.username_min }) };
            }
            return { ok: true, text: cfg.msg.ok };
        }
        if (kind === 'full_name') {
            var name = value.trim().replace(/\s+/g, ' ');
            if (!fullNameRe.test(name)) {
                return { ok: false, text: cfg.msg.full_name_chars };
            }
            if (charCount(name) < cfg.full_name_min) {
                return { ok: false, text: fill(cfg.msg.too_short, { count: charCount(name), n: cfg.full_name_min }) };
            }
            return { ok: true, text: cfg.msg.ok };
        }
        if (kind === 'email') {
            // Tarayıcının kendi e-posta kuralı (form novalidate olsa da çalışır)
            return input.validity.typeMismatch
                ? { ok: false, text: cfg.msg.email }
                : { ok: true, text: cfg.msg.ok };
        }
        if (kind === 'password') {
            var chars = charCount(value);
            if (chars < cfg.password_min) {
                return { ok: false, text: fill(cfg.msg.too_short, { count: chars, n: cfg.password_min }) };
            }
            if (byteCount(value) > cfg.password_max) {
                return { ok: false, text: cfg.msg.too_long };
            }
            return { ok: true, text: cfg.msg.ok };
        }
        return null;
    }

    // Alanın altındaki not kutusu (yoksa oluşturur). aria-live: ekran okuyucu da duyurur.
    function messageBox(input) {
        var id = input.id + '-live';
        var box = document.getElementById(id);
        if (!box) {
            box = document.createElement('div');
            box.id = id;
            box.setAttribute('aria-live', 'polite');
            box.style.display = 'none';
            input.insertAdjacentElement('afterend', box);
            var described = input.getAttribute('aria-describedby');
            input.setAttribute('aria-describedby', described ? described + ' ' + id : id);
        }
        return box;
    }

    function show(input) {
        var result = checkField(input);
        var box = messageBox(input);

        // Sunucudan gelen eski hata metni artık geçerli değil; kaldır
        var serverError = document.getElementById(input.name + '-error');
        if (serverError) {
            serverError.remove();
        }

        // Alanın altındaki açıklama (form-text) not görünürken gizlenir; aynı şey iki kez yazmasın
        (input.getAttribute('aria-describedby') || '').split(' ').forEach(function (id) {
            var help = id ? document.getElementById(id) : null;
            if (help && help.classList.contains('form-text')) {
                help.hidden = result !== null;
            }
        });

        input.classList.remove('is-valid', 'is-invalid');
        if (result === null) {
            box.style.display = 'none';
            box.textContent = '';
            return;
        }
        input.classList.add(result.ok ? 'is-valid' : 'is-invalid');
        box.className = result.ok ? 'valid-feedback' : 'invalid-feedback';
        box.textContent = result.text;
        box.style.display = 'block';
    }

    fields.forEach(function (input) {
        input.addEventListener('input', function () {
            show(input);
            // Şifre değişince "tekrar" alanının sonucu da değişir
            if (input.getAttribute('data-live') === 'password' && input.form) {
                var confirm = input.form.querySelector('[data-live="confirm"]');
                if (confirm && confirm.value !== '') {
                    show(confirm);
                }
            }
        });
    });
})();

// 4) Başvuru listesi: başlıktaki kutu (data-check-all) aynı formdaki bütün satırları seçer/bırakır.
(function () {
    'use strict';
    document.querySelectorAll('[data-check-all]').forEach(function (all) {
        var boxes = all.form.querySelectorAll('input[name="ids[]"]');
        all.addEventListener('change', function () {
            boxes.forEach(function (box) {
                box.checked = all.checked;
            });
        });
    });
})();

// 5) Ziyaret saatleri formu: hazır gün seçimleri (Mon-Fri, Every day, Weekend) ve "başka saat aralığı ekle".
// JS kapalıysa bu düğmeler görünmez; form yine de çalışır (günler elle işaretlenir, 2 satır hazırdır).
(function () {
    'use strict';
    var presets = document.querySelector('.day-presets');
    if (presets) {
        presets.hidden = false;
        presets.querySelectorAll('button[data-days]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var days = btn.getAttribute('data-days').split(',');
                for (var d = 1; d <= 7; d++) {
                    var box = document.getElementById('add-day-' + d);
                    if (box) {
                        box.checked = days.indexOf(String(d)) !== -1;
                    }
                }
            });
        });
    }
    var addBtn = document.getElementById('add-range');
    if (addBtn) {
        addBtn.hidden = !document.querySelector('#ranges .range-row[hidden]');
        addBtn.addEventListener('click', function () {
            var hiddenRow = document.querySelector('#ranges .range-row[hidden]');
            if (hiddenRow) {
                hiddenRow.hidden = false;
            }
            if (!document.querySelector('#ranges .range-row[hidden]')) {
                addBtn.hidden = true;     // en fazla satıra ulaşıldı
            }
        });
    }
})();
