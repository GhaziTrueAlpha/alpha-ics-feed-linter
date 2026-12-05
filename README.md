# ICS Calendar Feed Linter

> Clinic and events teams publish .ics feeds that silently break in calendar clients because of duplicate UIDs, inverted end times, bad timezones, or missing DTEND fields. This PHP 8 CLI unfolds continuation lines, validates every VEVENT, and returns CI-friendly exit codes and JSON reports.

**Stack:** PHP

**Status:** v0.17.0 development checkpoint (2026-12-05)

## Recent checkpoints
- v0.12.0 (2026-09-19): capture Add edge-case ICS test suite for zones, folding, and duration syntax implementation notes in DEVLOG
- v0.13.0 (2026-10-03): summarize Add edge-case ICS test suite for zones, folding, and duration syntax implementation notes in DEVLOG
- v0.14.0 (2026-10-17): Add edge-case ICS test suite for zones, folding, and duration syntax
- v0.15.0 (2026-11-22): Add JSON report and strict warning failure mode to ICS CLI
- v0.16.0 (2026-11-27): tighten Add calendar wrapper and empty-feed checks with matching ICS tests implementation notes in DEVLOG
- v0.17.0 (2026-12-05): outline Add calendar wrapper and empty-feed checks with matching ICS tests implementation notes in DEVLOG

## Next milestone
- v1.0.0: Add calendar wrapper and empty-feed checks with matching ICS tests
