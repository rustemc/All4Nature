// Başvuru ve ziyaret formlarının JavaScript'i (çerçeve yok, düz JavaScript).
// 1) Form hatayla geri gelirse odak hata kutusuna gider (ekran okuyucu hemen okur).
// 2) Ziyaret formunda merkez veya tarih değişince o günün saatleri sayfa yenilenmeden gelir
//    (visit/slots adresinden). JS kapalıysa "Show available times" düğmesi aynı işi yapar.
// Güvenlik: sunucudan gelen metinler sayfaya textContent ile konur, HTML olarak değil.

(function () {
    'use strict';

    var errorBox = document.getElementById('form-errors');
    if (errorBox) {
        errorBox.focus();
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
