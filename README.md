# ICS Calendar Feed Linter

> Clinic and events teams publish .ics feeds that silently break in calendar clients because of duplicate UIDs, inverted end times, bad timezones, or missing DTEND fields. This PHP 8 CLI unfolds continuation lines, validates every VEVENT, and returns CI-friendly exit codes and JSON reports.

**Stack:** PHP

**Status:** v0.13.0 development checkpoint (2026-10-03)

## Recent checkpoints
- v0.8.0 (2026-01-07): Add starter ICS linter test script for clean and broken samples
- v0.9.0 (2026-01-16): record Add option parsing, file existence checks, and summaries to ICS CLI implementation notes in DEVLOG
- v0.10.0 (2026-02-10): Add option parsing, file existence checks, and summaries to ICS CLI
- v0.11.0 (2026-09-13): Harden ICS linter with duplicate property, nesting, and sorting rules
- v0.12.0 (2026-09-19): capture Add edge-case ICS test suite for zones, folding, and duration syntax implementation notes in DEVLOG
- v0.13.0 (2026-10-03): summarize Add edge-case ICS test suite for zones, folding, and duration syntax implementation notes in DEVLOG

## Next milestone
- v0.14.0: Add edge-case ICS test suite for zones, folding, and duration syntax
