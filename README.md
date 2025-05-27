# ICS Calendar Feed Linter

> Clinic and events teams publish .ics feeds that silently break in calendar clients because of duplicate UIDs, inverted end times, bad timezones, or missing DTEND fields. This PHP 8 CLI unfolds continuation lines, validates every VEVENT, and returns CI-friendly exit codes and JSON reports.

**Stack:** PHP

**Status:** v0.7.0 development checkpoint (2025-05-27)

## Recent checkpoints
- v0.2.0 (2022-01-06): Add valid clinic calendar feed sample with all-day and zoned events
- v0.3.0 (2024-03-20): Add broken ICS feed sample with duplicate UID and timezone faults
- v0.4.0 (2024-04-26): Parse DTSTART and DTEND values and reject inverted event windows
- v0.5.0 (2025-02-11): Add basic ICS linter CLI printing findings and a count summary
- v0.6.0 (2025-05-15): Require DTEND or DURATION and warn about floating and mixed date types
- v0.7.0 (2025-05-27): capture Add starter ICS linter test script for clean and broken samples implementation notes in DEVLOG

## Next milestone
- v0.8.0: Add starter ICS linter test script for clean and broken samples
