<?php

use App\Enums\RoleSlug;

return [
    // Role yang boleh dipilih saat registrasi
    'registrable_roles' => [RoleSlug::User->value, RoleSlug::Creator->value],

    // Role yang TIDAK boleh reset password lewat alur tanpa email
    'reset_blocked_roles' => [RoleSlug::Superadmin->value],

    // Batas waktu halaman reset password setelah input email (menit)
    'reset_ttl_minutes' => 10,
];
