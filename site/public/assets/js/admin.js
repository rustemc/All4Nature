// Yönetim panelinin küçük JavaScript'i (çerçeve yok).
// Kullanıcı formunda rol "Site administrator" seçilince merkez seçimi gizlenir,
// çünkü admin tüm merkezleri görür. Asıl kontrol sunucuda yapılır; bu yalnızca kolaylık.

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
