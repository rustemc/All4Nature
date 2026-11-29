// Yönetim panelinin küçük JavaScript'i (çerçeve yok). İki iş yapar:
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
