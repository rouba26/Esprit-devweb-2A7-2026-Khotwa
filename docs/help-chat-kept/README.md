# The KHOTWA chatbot, removed from the site on 24 December 2026

No page of the site loads anything from this folder. It can be deleted without breaking the site.

- Pictures: `design-open.png`, `design-closed.png`, `design-phone.png`, and the first three ideas in `three-designs.png`.
- `code/`: the window (views, css, js), the light's picture and the answers (assets), the answers' source and the tests (tools).
- `translations.txt`: its sentences, English / French / Arabic.
- `public_footer.php`, `khotwa-tour.js`, `privacy.php`: these pages as they were with the chatbot.

To put it back: return the files of `code/` to their folders (`help_chat.php` goes in `views/frontoffice/includes/`), and load `help_chat.php` in `public_footer.php` after `rating_card.php`.
