# M2 — Medical Network

**KHOTWA | ESPRIT — Web Technologies Project 2A | 2026–2027**

## Objective

Medical Network connects members with verified health professionals and supports the appointment-to-consultation workflow within the integrated KHOTWA platform. This is an academic prototype; demonstrations must use fictional data, not clinical records.

## Basic business functionality

- Browse professionals, filter by specialty and city, and search the directory.
- Create, modify and cancel an appointment as a member.
- Accept or decline requests, manage availability and days off, and mark a finished appointment as completed as a professional.
- Create, view, edit and delete consultation reports with authorized roles.
- Administration of appointments and consultations, and role-based access to private reports.

## Advanced functionality

| Feature | Implementation and value |
| --- | --- |
| Professional matching | Specialty and city match scores, then the next actual available slot and name, help users find a suitable professional. |
| Availability management | Real working hours, appointment conflicts, days off and free slots are checked before accepting reservations. |
| Reminders | In-app reminders for confirmed appointments, with a notification count, read status and snooze. No background SMS/email delivery is claimed. |
| Medical statistics | Back-office totals, appointment status, monthly trends, filters by year and mode, and aggregated CSV export. |
| Voice-to-Consultation | Local AI converts authorized speech into the selected consultation report field, then the professional reviews the editable text. |

Online appointments use Jitsi and the map uses Leaflet/OpenStreetMap. These integrations need internet access. An online room is accessible only to the linked accounts during the configured appointment window.

## Architecture

```text
Browser (HTML / CSS / JS)
    -> index.php?action=...
    -> PHP controllers (business logic and authorization)
    -> PDO / MySQL (appointments, consultations and related tables)
    -> PHP views

Voice-to-Consultation:
Browser microphone -> POST to PHP -> authenticated local Python service
    -> faster-whisper model -> transcription -> editable report field
    -> normal PHP report validation and save
```

| Location | Role |
| --- | --- |
| `controllers/AppointmentController.php`, `ConsultationController.php` | Appointment and consultation workflows |
| `controllers/SmartHealthController.php`, `MedicalToolsController.php`, `MedicalStatsController.php` | Advanced medical functions, tools and metrics |
| `controllers/VoiceConsultationController.php` | PHP gateway for service status and transcription |
| `controllers/MedicalAudit.php` | Medical activity traceability |
| `models/AppointmentModel.php`, `ConsultationModel.php`, `SmartHealthModel.php` | Entities and data operations |
| `views/frontoffice/medical-network/` | Member/professional interface and voice panel |
| `views/backoffice/appointments/`, `views/backoffice/consultations/` | Administration interface |
| `js/voice-consultation.js` | Microphone recording, service checks and transcript insertion |
| `voice_service/server.py` | Local Flask API and Whisper inference |
| `voice_service/start_voice.bat`, `requirements.txt` | Service startup and reproducible environment |

## Business rules and validation

- A professional must be approved; a member must be authenticated.
- Requested slots must be valid and available. Conflicting appointments and blocked days are rejected.
- The professional may not mark a future or still-running appointment as completed.
- A consultation report belongs to a completed appointment; the same appointment cannot receive duplicate reports. Report access is restricted.
- The professional reviews the transcript; it does not generate diagnoses or automatically save reports.
- PHP server-side validation and JavaScript form checks complement PDO prepared queries, sessions, authorization and CSRF checks.

## Run the module

Use the team's existing integrated application and database: `database/khotwa_integration.sql`, database name `khotwa_integration`. For general installation and additional module migrations, consult the project's root README and integration documentation. Do not replace the shared database with legacy module SQL.

For voice transcription, install Python 3.11 64-bit and start the service from the project folder in a separate PowerShell window:

```powershell
cd voice_service
.\start_voice.bat
```

The first launch installs dependencies and downloads the multilingual Whisper base model. Wait for the local service on `127.0.0.1:8765`; keep the terminal open. PHP cURL and mbstring, a compatible browser and microphone permission are required. The local model/token, virtual environment and runtime files must not be committed to Git.

### Demo scenario

1. Sign in as a member and find a professional.
2. Reserve an appointment; sign in as the professional and accept it.
3. Use an already completed fictional appointment that has no consultation report.
4. Open **Consultations → New report** and select that appointment.
5. Under Voice-to-Consultation, check service status, choose a field, language and authorized dictation, then record and stop.
6. Review the transcribed text, complete all required fields and save.
7. Verify the report and explore the administration statistics and activity log.

The voice service is a local speech-recognition feature, not a clinical decision-making system. Never dictate real patient information in the academic demonstration.

## Tests and documentation

- `tests/m2_php_lint.bat` — PHP syntax checks.
- `tests/m2_front_unit.cjs` — front-end validation tests.
- [Final upgrade and validation instructions](M2_FINAL_UPGRADE.md).
- [M2 validation plan](M2_PLAN_VALIDATION.md).

The final test results must be checked on the team's demonstration computer.
