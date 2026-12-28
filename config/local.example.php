<?php
// Copy this file to config/local.php (never shared: it is in .gitignore) and fill it in.
//
// Database account limited to this site. Create it once in phpMyAdmin, SQL tab, with your own password:
//   CREATE USER 'khotwa_site'@'localhost' IDENTIFIED BY 'your-password';
//   GRANT SELECT, INSERT, UPDATE, DELETE ON khotwa_integration.* TO 'khotwa_site'@'localhost';
return [
    'debug'    => false,           // true on your own computer only: the reset link is shown on the page, no e-mail is sent
    'base_url' => '',              // online: the real address, for example https://www.example.com
    'db_user'  => 'khotwa_site',
    'db_pass'  => '',
];
