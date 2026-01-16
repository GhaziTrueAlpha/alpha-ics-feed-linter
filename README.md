# ICS Calendar Feed Linter

> Clinic and events teams publish .ics feeds that silently break in calendar clients because of duplicate UIDs, inverted end times, bad timezones, or missing DTEND fields. This PHP 8 CLI unfolds continuation lines, validates every VEVENT, and returns CI-friendly exit codes and JSON reports.

**Stack:** PHP

**Status:** v0.9.0 development checkpoint (2026-01-16)

## Recent checkpoints
- v0.4.0 (2024-04-26): Parse DTSTART and DTEND values and reject inverted event windows
- v0.5.0 (2025-02-11): Add basic ICS linter CLI printing findings and a count summary
- v0.6.0 (2025-05-15): Require DTEND or DURATION and warn about floating and mixed date types
- v0.7.0 (2025-05-27): capture Add starter ICS linter test script for clean and broken samples implementation notes in DEVLOG
- v0.8.0 (2026-01-07): Add starter ICS linter test script for clean and broken samples
- v0.9.0 (2026-01-16): record Add option parsing, file existence checks, and summaries to ICS CLI implementation notes in DEVLOG

## Next milestone
- v0.10.0: Add option parsing, file existence checks, and summaries to ICS CLI
