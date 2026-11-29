// Başvuru ve ziyaret formlarının JavaScript'i (çerçeve yok, düz JavaScript).
// 1) Form hatayla geri gelirse odak hata kutusuna gider (ekran okuyucu hemen okur).
// 2) Ziyaret formunda merkez veya tarih değişince o günün saatleri sayfa yenilenmeden gelir
//    (visit/slots adresinden). JS kapalıysa "Show available times" düğmesi aynı işi yapar.
// 3) Canlı alan kontrolü: alan doldurulurken/terk edilirken hatalıysa kırmızı olur ve altına kısa
//    bir not çıkar; düzelince normale döner. Bu yalnızca KOLAYLIK içindir: asıl doğrulama
//    sunucuda (lib/booking.php, booking_read_form) ve aynı kurallarla yapılır.
// Güvenlik: sunucudan gelen metinler sayfaya textContent ile konur, HTML olarak değil.

(function () {
    'use strict';

    var errorBox = document.getElementById('form-errors');
    if (errorBox) {
        errorBox.focus();
    }

    // ---- 3) Canlı alan kontrolü (hem başvuru hem ziyaret formunda) ----
    var liveForm = document.querySelector('form.book-form[data-live-messages]');
    if (liveForm) {
        setupLiveChecks(liveForm);
    }

    function setupLiveChecks(f) {
        var msg = {};
        try {
            msg = JSON.parse(f.getAttribute('data-live-messages')) || {};
        } catch (e) {
            return;                                  // bozuk veri: canlı kontrol olmadan devam
        }
        var touched = {};                            // kullanıcının dokunduğu alanlar

        // Alan geçerliyse null, değilse hata metni döner. Kurallar sunucudakiyle aynıdır.
        function check(input) {
            var v = input.value.trim().replace(/\s+/g, ' ');
            var len = v.length;
            switch (input.getAttribute('data-live')) {
                case 'name':
                    return (len < 2 || len > 190) ? msg.name : null;
                case 'phone':
                    return (!/^[0-9 +().\-]{6,40}$/.test(v) || (v.match(/[0-9]/g) || []).length < 6) ? msg.phone : null;
                case 'email':
                    // Boş olabilir (isteğe bağlı). Basit biçim: ad@alan.uzantı
                    return (v !== '' && (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || len > 190)) ? msg.email : null;
                case 'text':
                    return (len < 2 || len > 80) ? msg[input.name] : null;
                case 'participants':
                    var n = parseInt(v, 10);
                    var max = parseInt(input.getAttribute('max'), 10);
                    return (!/^[0-9]{1,4}$/.test(v) || n < 1 || n > max) ? msg.participants : null;
                case 'checkbox':
                    return input.checked ? null : msg[input.name];
                case 'center':
                    return input.value === '' ? msg.center : null;
                case 'date':
                    var min = input.getAttribute('min');
                    var maxd = input.getAttribute('max');
                    return (!/^\d{4}-\d{2}-\d{2}$/.test(input.value) || input.value < min || input.value > maxd) ? msg.visit_date : null;
            }
            return null;
        }

        // Hata notu kutusu (yoksa oluşturur); aria-live: ekran okuyucu da duyurur
        function box(input) {
            var id = input.id + '-live';
            var b = document.getElementById(id);
            if (!b) {
                b = document.createElement('div');
                b.id = id;
                b.className = 'invalid-feedback';
                b.setAttribute('aria-live', 'polite');
                var holder = input.closest('.form-check');
                if (holder) {
                    holder.appendChild(b);
                } else {
                    input.insertAdjacentElement('afterend', b);
                }
                var d = input.getAttribute('aria-describedby');
                input.setAttribute('aria-describedby', d ? d + ' ' + id : id);
            }
            return b;
        }

        function show(input) {
            var error = check(input);
            var b = box(input);
            // Sunucudan gelen eski hata metni artık geçerli değil
            var old = document.getElementById(input.name + '-error');
            if (old) {
                old.remove();
            }
            input.classList.remove('is-valid', 'is-invalid');
            input.removeAttribute('aria-invalid');
            if (error) {
                input.classList.add('is-invalid');
                input.setAttribute('aria-invalid', 'true');
                b.textContent = error;
                b.style.display = 'block';
            } else {
                b.textContent = '';
                b.style.display = 'none';
                // Doldurulmuş geçerli alan yeşil olur; boş isteğe bağlı alan nötr kalır
                if (input.type === 'checkbox' || input.value.trim() !== '') {
                    input.classList.add('is-valid');
                }
            }
        }

        f.querySelectorAll('[data-live]').forEach(function (input) {
            var isChoice = input.type === 'checkbox' || input.tagName === 'SELECT' || input.type === 'date';
            // Yazarken: dokunulmuş alanlar her tuşta, ilk kez yazılan alanlar ilk girişten itibaren kontrol edilir
            input.addEventListener(isChoice ? 'change' : 'input', function () {
                touched[input.id] = true;
                show(input);
            });
            // Alandan çıkınca: boş bırakılmış zorunlu alan da kırmızı olur (isteğe bağlı boş alan olmaz)
            input.addEventListener('blur', function () {
                touched[input.id] = true;
                show(input);
            });
        });
        // Not: gönder düğmesi engellenmez; eksikler sunucu tarafında yine denetlenir.
    }

    var form = document.querySelector('[data-visit-form]');
    if (!form) {
        return;
    }
    var centerSelect = form.querySelector('#f-center');
    var dateInput    = form.querySelector('#f-visit_date');
    var area         = form.querySelector('[data-slot-area]');
    var button       = form.querySelector('[data-slots-button]');
    var url          = form.getAttribute('data-slots-url');
    var requestNo    = 0;                 // eski bir cevap yenisinin üstüne yazmasın

    if (button) {
        button.hidden = true;             // JS çalışıyor: saatler kendiliğinden gelecek
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text) {
            node.textContent = text;
        }
        return node;
    }

    // Sunucunun hazırladığı seçenekleri, templates/visit_slots.php ile aynı düzende çizer
    function render(data) {
        var checked = form.querySelector('input[name="slot_id"]:checked');
        var keep = checked ? checked.value : null;
        area.textContent = '';
        if (data.days) {
            area.appendChild(el('p', 'slot-days', data.days));
        }
        if (data.message) {
            area.appendChild(el('p', 'slot-message', data.message));
        }
        if (data.slots && data.slots.length) {
            var list = el('div', 'slot-list');
            data.slots.forEach(function (slot) {
                var wrap  = el('div', 'slot-option');
                var input = el('input', 'btn-check');
                input.type = 'radio';
                input.name = 'slot_id';
                input.id = 'slot-' + slot.id;
                input.value = String(slot.id);
                input.disabled = !!slot.disabled;
                input.checked = !slot.disabled && keep === String(slot.id);
                var label = el('label', 'slot-label');
                label.htmlFor = input.id;
                label.appendChild(el('span', 'slot-time', slot.label));
                label.appendChild(el('span', 'slot-seats', slot.text));
                wrap.appendChild(input);
                wrap.appendChild(label);
                list.appendChild(wrap);
            });
            area.appendChild(list);
        }
    }

    function load() {
        var mine = ++requestNo;
        var query = '?center=' + encodeURIComponent(centerSelect.value) + '&date=' + encodeURIComponent(dateInput.value);
        area.setAttribute('aria-busy', 'true');
        fetch(url + query, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                if (mine === requestNo) {
                    render(data);
                }
            })
            .catch(function () {
                // Bağlantı sorunu: JS'siz yönteme dön (düğme görünür olsun)
                if (button) {
                    button.hidden = false;
                }
            })
            .then(function () {
                area.removeAttribute('aria-busy');
            });
    }

    centerSelect.addEventListener('change', load);
    dateInput.addEventListener('change', load);
})();
