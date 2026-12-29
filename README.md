# KHOTWA — Every Step Matters

**Addiction prevention, guidance and recovery support**

KHOTWA is a web platform developed as part of the **Web Technologies Project (2A)** at **ESPRIT School of Engineering, Tunisia — 2026–2027**. It connects prevention, self-reflection, professional support, recovery tracking, education and community engagement in one experience.

The project is an academic prototype. It is not a medical diagnosis, treatment or emergency service. Use fictional data during demonstrations.

## Integrated modules

| Module | Main capabilities |
| --- | --- |
| **M1 — Smart Orientation** | Adaptive assessment, weighted scores, behavioral patterns, personalized guidance, assessment history and reports. |
| **M2 — Medical Network** | Professional directory and matching, appointments, online consultations, calendar, availability and days off, in-app reminders, consultation reports, voice dictation and medical statistics. |
| **M3 — Recovery Journey** | Personal goals, daily progress, interactive recovery world, smart suggestions, recovery lab and progress analytics. |
| **M4 — Emotional & Social Support** | Moderated support groups, anonymous posts, mood check-ins, private letters, similar-experience matching (Echoes) and support guide. |
| **M5 — Prevention & Education** | Academy, learning content, quizzes, learning progress, educational games and professional/admin content management. |
| **M6 — Awareness & Community** | Awareness campaigns, event management, registration, event calendar and personalized event recommendations. |

All six modules share the same PHP application, session, user roles, navigation and database. User management includes registration, authentication, profile, professional approval and administration.

## Advanced features

- **Voice-to-Consultation (M2):** local multilingual speech recognition with faster-whisper. A validated professional dictates a report field, reviews the transcript and saves it through the existing PHP consultation workflow.
- **Smart Event Assistant (M6):** natural-language event discovery using local semantic similarity (Sentence Transformers), with a TF-IDF fallback. PHP checks actual availability and registration rules before displaying event suggestions.
- **Smart Orientation and intelligent recovery tools (M1/M3):** personalized guidance, pattern detection, recovery analytics and locally hosted AI features where configured.
- **Emotional support (M4):** private letter drafting and similar-experience matching; AI-dependent features require their local service or configured provider.

## Technology stack

| Layer | Technology |
| --- | --- |
| Front end | HTML5, CSS3, JavaScript, Leaflet/OpenStreetMap, FullCalendar |
| Back end | PHP 8+, MVC, object-oriented PHP, PDO |
| Database | MySQL / MariaDB |
| Local AI | Python 3.11, Flask/Waitress, faster-whisper, FastAPI, scikit-learn, Sentence Transformers; optional Docker/Ollama |
| Collaboration | Git and GitHub |
| Development | XAMPP (Apache, MySQL), Visual Studio Code |

## Project structure

```text
final-khotwa/
├── index.php                  # Front controller and application routes
├── config/                    # Shared configuration, PDO, authentication helpers
├── controllers/               # Request processing, access checks and business rules
├── models/                    # Entities, data access and analysis
├── views/
│   ├── frontoffice/           # Member and professional interfaces
│   └── backoffice/            # Administration interfaces
├── css/ js/ img/ assets/ lib/ # Interface, client scripts and assets
├── database/                  # Integrated schema, seed data and migrations
├── voice_service/             # M2 local speech transcription
├── event_service/             # M6 local event recommendation engine
├── ai_service/                # Other local AI services
├── services/                  # Shared application services
├── docs/                      # Module documentation
└── tests/                     # Unit, integration and scenario test scripts
```

## Installation on Windows (XAMPP)

### 1. Requirements

- XAMPP with Apache, PHP 8+ and MariaDB/MySQL (PHP PDO MySQL, cURL and mbstring).
- Git and a modern browser (Chrome or Edge recommended).
- Python 3.11 (64-bit) for the local Python services.
- Internet access for the initial download of AI dependencies/models and for external maps or video services.
- Docker Desktop only if using the Docker-based AI service; see [DOCKER_WINDOWS.md](DOCKER_WINDOWS.md).

### 2. Get the application

Clone the team's GitHub repository into the XAMPP document root, using the actual repository URL:

```powershell
cd C:\xampp\htdocs
git clone https://github.com/rouba26/Esprit-devweb-2A7-2026-Khotwa.git khotwa-integration
cd khotwa-integration
```

Alternatively, extract the source archive to `C:\xampp\htdocs\khotwa-integration`. Confirm that `index.php` is directly inside that folder.

### 3. Prepare the database

1. Start Apache and MySQL in the XAMPP control panel.
2. Open [phpMyAdmin](http://localhost/phpmyadmin/).
3. For a **new installation**, import `database/khotwa_integration.sql`. It creates the `khotwa_integration` database used by `config/database.php`.
4. Select **khotwa_integration** in phpMyAdmin, then import the following additional schema migrations in order (the base SQL already includes `journey_worlds`, `journey_steps`, `journey_marks`, `journey_stones`, `journey_things`, `journey_gifts`, and `journey_ideas`, but does **not** contain these 3 migrations):
   - `database/migration_journey_smart.sql` — M3 smart journey (`journey_shown`, `journey_events`).
   - `database/migration_m4_mes_mots.sql` — M4 private letters (`support_letters`).
   - `database/migration_m4_echoes.sql` — M4 Echoes consent and helpfulness (`echo_consents`, `echo_helpful`).
5. Optional: import `database/migration_m4_local_ai_seed.sql` only when you need its fictional M4 demo posts.

If upgrading an existing database, **export a backup first** and check which schema migrations are already applied. Do not delete an existing database or blindly import legacy scripts from `database/sources/`. The migration named `migration_khotwa_final_add_m2_m3_m4_m5_m6.sql` targets a different legacy database (`khotwa_final`), not the default fresh installation.

### 4. Set local configuration

The default local connection is XAMPP's `root` account with an empty password. If your installation uses different credentials, copy `config/local.example.php` to `config/local.php` and set your own values. Set a correct `base_url` (or leave it empty for local URL detection).

Never commit `config/local.php`, `config/mail.php`, real credentials, API keys or local AI tokens.

Open the platform at:

**http://localhost/final-khotwa/**

If your folder name differs, use the actual folder name in the browser URL.

### 5. Start the local AI services

Open a separate PowerShell window for each service and keep it open during demonstration.

**M2 — Voice-to-Consultation**

```powershell
cd C:\xampp\htdocs\final-khotwa\voice_service
.\start_voice.bat
```

Wait for the service on `127.0.0.1:8765`. The first start downloads Whisper model weights and installs dependencies. In the professional consultation form, select a completed appointment, check the service, choose a field and language, allow the microphone, record fictional speech, stop and review the text. See [M2 final upgrade](docs/M2_FINAL_UPGRADE.md).

**M6 — Smart Event Assistant**

```powershell
cd C:\xampp\htdocs\final-khotwa\event_service
.\start_event_ai.bat
```

Wait for the service on `127.0.0.1:8767`. The launcher uses semantic mode when available and may fall back to TF-IDF. To start the lightweight mode explicitly, run `.\start_event_ai.bat lexical`. Test it with published future events with remaining seats. See [M6 Event Assistant](docs/M6_EVENT_ASSISTANT.md).

**Other AI features (M1/M3/M4)**

The local AI service uses port 8001; see [AI service](ai_service/README.md) and [Docker instructions](DOCKER_WINDOWS.md) for configuration. AI features may be unavailable until the applicable services/models are ready. Never expose local AI service endpoints to the public internet.

> **Note (Windows Python venv):** If a `.venv/` folder was copied from another machine, delete and recreate it locally (`py -3.11 -m venv .venv`) before running the Python service launchers.

### 6. Demo accounts

The SQL seed provides fictional accounts for local academic demonstrations (local demo password documented in the original project: `Khotwa@2026`).

| Role | Login |
| --- | --- |
| Administrator | `admin@khotwa.tn` |
| Member / patient | `sami@khotwa.tn` |
| Approved professional | `sonia@khotwa.tn` |
| Professional awaiting approval | `karim@khotwa.tn` |

Change demo passwords and use restricted database credentials before any deployment beyond localhost. Do not enter real patient information.

## Validation scenario

1. **Member:** sign in and complete a Smart Orientation assessment.
2. **Medical Network:** find a professional by specialty/city and request an appointment.
3. **Professional:** accept the request and manage availability; use an already completed fictional appointment to open a consultation report.
4. **Voice-to-Consultation:** dictate a field, verify transcription, complete the required fields, and save the report.
5. **Recovery and support:** track a goal, view recovery progress and explore support and educational features.
6. **Community:** discover a relevant event using Smart Event Assistant and register.
7. **Administrator:** demonstrate professional approval, module management, moderation, statistics and activity logs.

Check the full integrated scenario and services on the actual demonstration computer before validation. Keep a completed fictional appointment and suitable future events ready.

## Security and data protection

The implementation includes role-based access, session handling, password hashing, prepared PDO queries, CSRF checks, input validation, and ownership checks for sensitive actions. Clinical notes should never appear in public data or demo logs. Voice transcription assists documentation but does not produce a diagnosis.

Runtime dependencies, model weights, local configuration, generated caches, logs, tokens and user uploads must stay outside Git; they are recreated or configured locally.

## Team collaboration

The team's contribution history should remain visible through individual commits, feature branches and pull requests. Reuse the existing repository rather than creating a new repository from the ZIP. Review changed files before committing, and merge into the agreed integration branch after team review.

The GitHub **Contributors**, commit history and pull requests identify the actual contributors. The six module owners are responsible for presenting their own contributions during validation; the integrated source archive itself is not a substitute for Git history.

## Deliverables & validation checklist

### Repository deliverables (GitHub)
- Integrated 6-module PHP MVC application (`M1` to `M6`) with shared auth, roles, and database.
- Advanced AI / local-service module features (Voice-to-Consultation M2, Recovery Lab & My World M3, Mes Mots / Echoes M4, Smart Event Assistant M6).
- Collaborative Git history (individual branches, descriptive commits, Pull Requests).
- Complete project and module documentation (`README.md` + `docs/`).

### Individual / presentation deliverables (outside source code)
- LinkedIn post / communication deliverable.
- Live oral demonstration.
- Demonstration video.
- Commercial poster.

## M3 – Aziz Task Tracking

Personal task tracking space for **M3 – Recovery Journey (Aziz)**:

- [M3_AZIZ_TODO.md](docs/M3_AZIZ/M3_AZIZ_TODO.md) — Remaining M3 tasks and priorities
- [M3_AZIZ_DONE.md](docs/M3_AZIZ/M3_AZIZ_DONE.md) — Completed and verified M3 features
- [M3_AZIZ_PROGRESS.md](docs/M3_AZIZ/M3_AZIZ_PROGRESS.md) — Overall progress dashboard and blockers

## Documentation and tests

- [M1 Smart Orientation](docs/M1_SMART_ORIENTATION.md)
- [M2 validation plan](docs/M2_PLAN_VALIDATION.md) and [M2 final upgrade](docs/M2_FINAL_UPGRADE.md)
- [M3 Recovery Journey](docs/M3_RECOVERY_JOURNEY.md), [M3 TODO list](docs/M3_TODO.md) and [M3 legacy README](docs/M3_README.md)
- [M4 integration](docs/M4_INTEGRATION.md) and [M4 README](docs/M4_README.md)
- [M5 Prevention & Education](docs/M5_README.md)
- [M6 Smart Event Assistant](docs/M6_EVENT_ASSISTANT.md) and [M6 README](docs/M6_README.md)

Test scripts are stored in `tests/` (including `m1_scenarios.php`, `m2_front_unit.cjs`, `m2_php_lint.bat`, `test_event_assistant.py` and integration/back-office scenarios). Run the relevant tests with their prerequisites and test database configured before the final validation. This README does not claim that all tests passed on your computer.

---

Developed for Projet Technologies Web 2A — ESPRIT, 2026–2027.
