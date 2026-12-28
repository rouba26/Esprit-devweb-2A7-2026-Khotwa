# Front Office assets (KHOTWA v2 "Al-Bab")

Public, browser-loaded files. `lib/` stays server-only (`Require all denied`), so front-end libraries live here.

| Folder | Resource | Source | License |
|---|---|---|---|
| vendor/gsap | GSAP 3.15.1 core + ScrollTrigger | github.com/greensock/GSAP (npm `gsap`) | GSAP Standard "No Charge" License |
| vendor/lenis | Lenis 1.3.32 smooth scroll | github.com/darkroomengineering/lenis (npm `lenis`) | MIT |
| fonts | Readex Pro (variable: wght 160–700, HEXP 0–100; Latin + Arabic) | github.com/ThomasJockin/readexpro via Fontsource | SIL OFL 1.1 |
| fonts | Reem Kufi Bold (Arabic display) | github.com/aliftype/reem-kufi via Fontsource | SIL OFL 1.1 |
| fonts | Caveat Medium (handwriting: diary and letter) | github.com/googlefonts/caveat via Fontsource | SIL OFL 1.1 |

Used by `css/khotwa-v2.css` (all Front Office pages) and `views/frontoffice/index.php` + `js/khotwa-home.js` (home page).

## Home page opening: "The light you carry"

Real-time 3D (three.js 0.187, MIT, bundled in `js/khotwa-light.js`). No model or texture files: the valley is generated in the browser.

| File | Role |
|---|---|
| `tools/3d/src/` | source: `world.js` (valley), `glsl.js` (shaders), `light.js` (camera, light, quality levels) |
| `js/khotwa-light.js` | built file, never edit by hand: `cd tools/3d && npm install && npm run build`, then raise its `?v=` in `index.php` |
| `js/khotwa-hero.js` | connects it to the scroll, the pointer and the texts |
| `light/1..4.webp`, `*-tall.webp` | stills of the same scene for reduced motion, very weak devices, no WebGL or no JavaScript |
| `world/` | views and cut-outs of the same valley for the sections after the opening: `cd tools/3d && npm run stills && python test/stills.py` |
| `world/door-*, leaf-*, room-*, window, pen, seal` | the objects of the home page, built in `tools/3d/test/room.js`: `node test/still.mjs "" room && python test/rooms.py` |
| `light/night.webp` | valley behind the closing panel |

Quality levels: `high` (reflections, glow), `mid` (built-in graphics chips), `low` (phones, small machines). Each lowers its own cost if frames are slow.

## Smart Orientation: the notebook

`orient/` holds the signpost, notebooks, compass, key, cup, shelf and desk, built in `tools/3d/test/room.js` (section 5): `cd tools/3d && node test/still.mjs "sign,book,compass,needle,key,cup,desk,shelf" room && python test/orient.py`.
Styles: `css/khotwa-orientation.css`. Behaviour: `js/khotwa-orientation.js`. `css/orientation.css` and `js/orientation.js` are shared with the Back Office.

## Module pages: one place per module

A page sets `$homeLook = true; $place = '...'` and `includes/head.php` loads `css/khotwa-places.css` (shared objects) and `css/place-<name>.css`. Behaviour: `js/khotwa-places.js`.

| `$place` | Module | Place |
|---|---|---|
| medical | Medical Network | hallway of consulting room doors |
| world | Recovery Journey, My world | a 3D island that grows with finished goals (see below) |
| journey | Recovery Journey, public page | the notebook of the information page |

`rugs/`: the Circles page. Five sets (cushions, kitchen table, armchairs, poufs, benches), each object its own layer. Made by section 10 of `tools/3d/test/room.js`, then `tools/3d/test/rugs.py`, which also writes the positions in `views/frontoffice/support/_rugs.php`. The free seat is always the orange one.

## My world (Recovery Journey)

`index.php?action=m3_index` is the island. The goals followed with numbers, moods over 90 days, think it through and the private report were removed.
Logic: `controllers/WorldController.php`, `models/WorldModel.php`, `models/StepModel.php`. Lists to edit: `config/journey_world.php` (objects, visitors, places), `config/journey_steps.php` (goal ideas).
Database: `database/migration_journey_world.sql`, six new `journey_*` tables, nothing existing is changed.
3D: `tools/3d/world`, then `cd tools/3d && npm run world` writes `js/khotwa-world.js`. `world/items/` are the small pictures (`node shot.mjs items.json` in `tools/3d/world`), `world/<land>.webp` the picture shown while loading or without WebGL.

Fish: `tools/3d/world/fish.js` (ten kinds, `SHOALS` says how many and where). Guide "How it works": `tools/3d/world/guide.js`, shown once (cookie `khotwa_world`, reset by the welcome tour button in the footer).
Public page `info&page=recovery-journey`: pictures of the real island in `world/islands/`, slider in `js/khotwa-compare.js`.
Finished example: `php tools/seed_finished_world.php` creates the test account `finished_world` with every goal done (positions in `tools/seed_finished_world.json`). Test data only: remove this account before going online.

## Contact page

`controllers/ContactController.php` receives the postcard, `services/SmtpMailer.php` sends it. Settings: copy `config/mail.example.php` to `config/mail.php` (private, in `.gitignore`). Without a password, or if the mail server refuses, messages wait in `storage/contact-messages.log`.

## Rating card

`views/frontoffice/includes/rating_card.php`, `css/khotwa-rate.css`, `js/khotwa-rate.js`, `controllers/RatingController.php`. Appears at the end of the home and info pages. One rating per member, saved in the `logs` table as `site_rating` (example: `4/5`). The team reads them in the back office journal, filtered on `site_rating`.
