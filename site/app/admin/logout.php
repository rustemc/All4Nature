<?php
// Panelden çıkış. Yalnızca CSRF token'lı POST isteği kabul edilir.
if (!is_post()) {
    redirect('admin');
}
csrf_check();
logout_user();
flash('info', at('login.logged_out'));
redirect('admin/login');
