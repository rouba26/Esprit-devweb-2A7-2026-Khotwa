<?php
// Copy this file to config/mail.php (never shared: it is in .gitignore) and fill it in.
// Gmail: turn on 2-step verification, then create an "app password" and paste it in 'password'.
return [
    'to'       => 'team@example.com',      // who receives the messages of the Contact page
    'host'     => 'smtp.gmail.com',
    'port'     => 587,
    'secure'   => 'tls',                   // tls (587), ssl (465), or none for a test server on this computer
    'username' => 'sender@example.com',    // the account that sends
    'password' => '',                      // empty: nothing is sent, messages wait in storage/contact-messages.log
];
