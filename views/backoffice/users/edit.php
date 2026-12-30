<?php ad_open('Edit ' . $user->getUsername(), 'Changes apply at once.', [], ['Accounts', ad_url('admin_users')]); require __DIR__ . '/_form.php'; ad_close(['js/validation.js']); ?>
