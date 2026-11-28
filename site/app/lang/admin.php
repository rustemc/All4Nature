<?php
// Yönetim paneli metinleri. Panel yalnızca İngilizcedir (CLAUDE.md kuralı),
// bu yüzden çevirisi yok. Kullanım: at('users.title')
// {n} gibi süslü parantezli yerler kod tarafından doldurulur.

return [
    // --- Genel ---
    'panel.name'          => 'All4Nature Admin',
    'panel.skip'          => 'Skip to content',
    'panel.view_site'     => 'View site',
    'panel.signed_in_as'  => 'Signed in as {name}',
    'panel.menu'          => 'Menu',
    'common.save'         => 'Save',
    'common.cancel'       => 'Cancel',
    'common.edit'         => 'Edit',
    'common.delete'       => 'Delete',
    'common.back'         => 'Back',
    'common.yes'          => 'Yes',
    'common.no'           => 'No',
    'common.never'        => 'Never',
    'common.all_centers'  => 'All centres',
    'common.required'     => 'required',
    'common.optional'     => 'optional',
    'common.saved'        => 'Saved.',
    'common.fix_errors'   => 'Please correct the highlighted fields.',
    'common.not_found'    => 'The page or record you are looking for does not exist.',
    'common.forbidden'    => 'You do not have permission to open this page.',
    'common.forbidden_title' => 'Access denied',
    'common.not_found_title' => 'Not found',

    // --- Menü ---
    'nav.dashboard'       => 'Dashboard',
    'nav.users'           => 'Users',
    'nav.events'          => 'Events',
    'nav.closed_days'     => 'Closed days',
    'nav.visit_slots'     => 'Visiting hours',
    'nav.news'            => 'News',
    'nav.resources'       => 'Resources',
    'nav.centers'         => 'Centres',
    'nav.event_types'     => 'Event types',
    'nav.password'        => 'Change password',
    'nav.logout'          => 'Log out',

    // --- Rol adları ---
    'role.admin'          => 'Site administrator',
    'role.editor'         => 'Centre editor',

    // --- Giriş ---
    'login.title'         => 'Sign in',
    'login.username'      => 'Username',
    'login.password'      => 'Password',
    'login.submit'        => 'Sign in',
    'login.failed'        => 'Invalid username or password.',
    'login.locked'        => 'Too many failed attempts. Please wait {seconds} seconds and try again.',
    'login.expired'       => 'You were signed out after 30 minutes of inactivity.',
    'login.logged_out'    => 'You have been signed out.',
    'login.no_key'        => 'The site is not configured yet: app_key in config.php is missing or too short (at least 32 characters).',

    // --- İlk kurulum ---
    'setup.title'         => 'Create the first administrator',
    'setup.intro'         => 'No user accounts exist yet. Create the first site administrator account. This page stops working as soon as one account exists.',
    'setup.key'           => 'Setup key (the app_key value in config.php)',
    'setup.key_wrong'     => 'The setup key is not correct.',
    'setup.done'          => 'The administrator account has been created. You can now sign in.',
    'setup.closed'        => 'Setup is already complete.',

    // --- Pano ---
    'dashboard.title'     => 'Dashboard',
    'dashboard.welcome'   => 'Welcome, {name}.',
    'dashboard.role'      => 'Your role: {role}',
    'dashboard.center'    => 'Your centre: {center}',
    'dashboard.next'      => 'Use the menu to manage the site.',

    // --- Kullanıcılar ---
    'users.title'         => 'Users',
    'users.new'           => 'New user',
    'users.edit'          => 'Edit user',
    'users.username'      => 'Username',
    'users.username_help' => '3 to 60 characters: letters, numbers, dot, dash, underscore.',
    'users.email'         => 'Institutional e-mail',
    'users.email_help'    => 'Notifications about new bookings are sent to this address.',
    'users.role'          => 'Role',
    'users.center'        => 'Centre',
    'users.center_help'   => 'Required for centre editors. Administrators see all centres.',
    'users.choose_center' => '— choose a centre —',
    'users.active'        => 'Account is active',
    'users.status'        => 'Status',
    'users.status_active' => 'Active',
    'users.status_inactive' => 'Inactive',
    'users.last_login'    => 'Last sign-in',
    'users.password'      => 'Password',
    'users.password_new_help' => 'At least {n} characters. Give it to the user in person or by phone, never by e-mail.',
    'users.password_edit' => 'New password',
    'users.password_edit_help' => 'Leave empty to keep the current password.',
    'users.password_confirm' => 'Repeat password',
    'users.none'          => 'No users yet.',
    'users.created'       => 'User created.',
    'users.updated'       => 'User updated.',
    'users.you'           => '(you)',
    'users.err_username'  => 'Use 3 to 60 characters: letters, numbers, dot, dash, underscore.',
    'users.err_username_taken' => 'This username is already in use.',
    'users.err_email'     => 'Enter a valid e-mail address.',
    'users.err_role'      => 'Choose a role.',
    'users.err_center'    => 'Choose the centre of this editor.',
    'users.err_self_role' => 'You cannot remove your own administrator role.',
    'users.err_self_inactive' => 'You cannot deactivate your own account.',
    'users.err_last_admin' => 'There must always be at least one active administrator.',

    // --- Şifre değiştirme ---
    'password.title'      => 'Change password',
    'password.current'    => 'Current password',
    'password.new'        => 'New password',
    'password.confirm'    => 'Repeat new password',
    'password.help'       => 'At least {n} characters. A short sentence is easier to remember than random characters.',
    'password.wrong_current' => 'The current password is not correct.',
    'password.changed'    => 'Your password has been changed.',
    'password.too_short'  => 'The password must be at least {n} characters long.',
    'password.too_long'   => 'The password can be at most {n} characters long.',
    'password.mismatch'   => 'The two passwords do not match.',

    // --- Çok dilli içerik formları (ortak) ---
    'content.lang_intro'   => 'English is required. Other languages are optional: if a language is left empty, the English text is shown on that language version of the site.',
    'content.lang_optional' => 'Optional. Fill in only if you have a {lang} version.',
    'content.filled'       => 'filled',
    'content.en_required'  => 'The English version is required.',
    'content.lang_required' => 'Fill in this field too, or leave the whole {lang} tab empty.',
    'content.too_long'     => 'Too long: at most {n} characters.',
    'common.err_date'      => 'Enter a valid date.',
    'common.err_time'      => 'Enter a valid time (HH:MM).',
    'common.confirm_delete' => 'Delete this permanently?',
    'common.deleted'       => 'Deleted.',
    'common.actions'       => 'Actions',
    'common.filter'        => 'Filter',
    'common.center'        => 'Centre',
    'common.published'     => 'Published',
    'common.draft'         => 'Hidden',

    // --- Dosya yükleme (ortak) ---
    'upload.too_big'       => 'The file is too large (maximum {mb} MB).',
    'upload.failed'        => 'The file could not be uploaded. Please try again.',
    'upload.wrong_type_pdf' => 'Only PDF files are allowed.',
    'upload.wrong_type_image' => 'Only JPG or PNG images are allowed.',

    // === AŞAMA 3: ETKİNLİKLER VE ETKİNLİK TÜRLERİ ===

    // === AŞAMA 3: KAPALI GÜNLER, ZİYARET SAATLERİ, MERKEZLER ===

    // === AŞAMA 3: HABERLER ===

    // === AŞAMA 3: RESOURCES ===
];
