# ICS Calendar Feed Linter

Clinic and events teams publish .ics feeds that silently break in calendar clients because of duplicate UIDs, inverted end times, bad timezones, or missing DTEND fields. This PHP 8 CLI unfolds continuation lines, validates every VEVENT, and returns CI-friendly exit codes and JSON reports.

**Stack:** PHP  
**Edition:** Public  
**Maintainer:** Alpha Insiders

## Features
- Unfolds RFC 5545 continuation lines and parses property parameters such as TZID and VALUE
- Validates UIDs, DTSTART, DTEND, DURATION, timezone names, all-day consistency, and event structure
- Flags floating date-times and malformed or nested calendar blocks with sorted diagnostics
- Supports clean text or JSON output plus strict mode that fails on warnings

## Quick start
```bash
Run php bin/ics-lint.php samples/clean.ics or php bin/ics-lint.php samples/broken.ics. Add --json for machine-readable findings and --strict to fail on warnings as well as errors. Run the test suite with php tests/run.php.
```

## Project layout
- `CHANGELOG.md`
- `LICENSE`
- `README.md`
- `VERSION`
- `bin/ics-lint.php`
- `docs/DEVLOG.md`
- `samples/broken.ics`
- `samples/clean.ics`
- `src/IcsLinter.php`
- `tests/run.php`

## Versioning
This repository follows a versioned commit timeline: each commit in the history records a concrete milestone, starting from 0.1.0 up to v1.0.0. See `CHANGELOG.md` for the full release timeline.

## License
MIT © 2026 Alpha Insiders
