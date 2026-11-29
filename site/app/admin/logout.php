<?php
// Panelden çıkış (/admin/logout). Oturumu kapatır ve giriş sayfasına gönderir.
// Güvenlik: yalnızca CSRF token'lı POST isteği kabul edilir; başka bir site gizli bir
// linkle (GET) kullanıcıyı panelden çıkaramaz.
if (!is_post()) {
    redirect('admin');
}
csrf_check();
logout_user();
flash('info', at('login.logged_out'));
redirect('admin/login');
