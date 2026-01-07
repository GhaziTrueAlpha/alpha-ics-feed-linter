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
check($linter->lintFile(__DIR__ . '/../samples/clean.ics') === [], 'clean sample has no findings');
$broken = array_column($linter->lintFile(__DIR__ . '/../samples/broken.ics'), 'code');
check(in_array('duplicate_uid', $broken, true), 'duplicate UID reported');
check(in_array('dtend_not_after', $broken, true), 'inverted DTEND reported');
check(in_array('missing_dtend', $broken, true), 'missing DTEND reported');
$dur = $linter->lintText(ics(['BEGIN:VCALENDAR', 'BEGIN:VEVENT', 'UID:dur-1', 'DTSTART:20260110T090000Z', 'DURATION:PT45M', 'END:VEVENT', 'END:VCALENDAR']));
check($dur === [], 'valid DURATION accepted');
echo 'ok: 5 starter ics checks' . PHP_EOL;
