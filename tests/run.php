<?php
declare(strict_types=1);

require __DIR__ . '/../src/IcsLinter.php';

function check(bool $cond, string $label): void
{
    if (!$cond) {
        fwrite(STDERR, 'FAIL: ' . $label . PHP_EOL);
        exit(1);
    }
}

function ics(array $lines): string
{
    return implode(chr(10), $lines);
}

$linter = new IcsLinter();
$passed = 0;
$clean = $linter->lintFile(__DIR__ . '/../samples/clean.ics');
check($clean === [], 'clean sample has no findings');
$passed++;
$broken = $linter->lintFile(__DIR__ . '/../samples/broken.ics');
$codes = array_column($broken, 'code');
check(in_array('duplicate_uid', $codes, true), 'broken sample reports duplicate UID');
check(in_array('dtend_not_after', $codes, true), 'broken sample reports inverted DTEND');
check(in_array('missing_dtend', $codes, true), 'broken sample reports missing DTEND');
check(in_array('bad_tzid', $codes, true), 'broken sample reports unknown TZID');
check(in_array('floating_time', $codes, true), 'broken sample reports floating time warning');
$passed += 5;
$noUid = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:', 'DTSTART:20260110T090000Z', 'DTEND:20260110T100000Z', 'END:VEVENT', 'END:VCALENDAR']));
check(array_column($noUid, 'code') === ['missing_uid'], 'empty UID is rejected');
$passed++;
$folded = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:fold-1', 'DTSTART:20260110T090000Z', 'DTEND;TZID=Europe/Berlin:20260110T110000', 'SUMMARY:Long ', ' title continued', 'END:VEVENT', 'END:VCALENDAR']));
check($folded === [], 'folded continuation lines are joined before parsing');
$passed++;
$duration = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:dur-1', 'DTSTART:20260110T090000Z', 'DURATION:PT45M', 'END:VEVENT', 'END:VCALENDAR']));
check($duration === [], 'valid DURATION replaces DTEND');
$passed++;
$badDuration = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:dur-2', 'DTSTART:20260110T090000Z', 'DURATION:45M', 'END:VEVENT', 'END:VCALENDAR']));
check(array_column($badDuration, 'code') === ['bad_duration'], 'invalid DURATION syntax is rejected');
$passed++;
$mixed = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:mix-1', 'DTSTART;VALUE=DATE:20260110', 'DTEND:20260110T100000Z', 'END:VEVENT', 'END:VCALENDAR']));
check(in_array('mixed_date_types', array_column($mixed, 'code'), true), 'all-day start with datetime end is flagged');
$passed++;
$malformed = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:bad-line', 'DTSTART:20260110T090000Z', 'DTEND:20260110T100000Z', 'THIS LINE HAS NO COLON', 'END:VEVENT', 'END:VCALENDAR']));
check(in_array('malformed_line', array_column($malformed, 'code'), true), 'property without colon is flagged');
$passed++;
$unterminated = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:open-1', 'DTSTART:20260110T090000Z', 'DTEND:20260110T100000Z']));
check(in_array('unterminated_event', array_column($unterminated, 'code'), true), 'open VEVENT is reported');
$passed++;
$duplicateProp = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:prop-1', 'DTSTART:20260110T090000Z', 'DTEND:20260110T100000Z', 'SUMMARY:One', 'SUMMARY:Two', 'END:VEVENT', 'END:VCALENDAR']));
check(in_array('duplicate_property', array_column($duplicateProp, 'code'), true), 'duplicate SUMMARY is flagged');
$passed++;
$noCalendar = $linter->lintText(ics(['BEGIN:VEVENT', 'UID:solo-1', 'DTSTART:20260110T090000Z', 'DTEND:20260110T100000Z', 'END:VEVENT']));
check(array_column($noCalendar, 'code') === ['no_calendar'], 'missing VCALENDAR wrapper is flagged');
$passed++;
$empty = $linter->lintText(ics(['BEGIN:VCALENDAR', 'VERSION:2.0', 'END:VCALENDAR']));
check(array_column($empty, 'code') === ['no_events'], 'calendar without events produces warning');
$passed++;
$badDate = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:date-1', 'DTSTART:20260231T090000Z', 'DTEND:20260301T100000Z', 'END:VEVENT', 'END:VCALENDAR']));
check(in_array('bad_datetime', array_column($badDate, 'code'), true), 'impossible calendar date is rejected');
$passed++;
echo 'ok: ' . $passed . ' ics linter checks' . PHP_EOL;
