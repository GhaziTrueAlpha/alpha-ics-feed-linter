<?php
declare(strict_types=1);

final class IcsLinter
{
    public function lintFile(string $path): array
    {
        $text = @file_get_contents($path);
        if ($text === false) {
            throw new RuntimeException('cannot read file: ' . $path);
        }
        return $this->lintText($text);
    }

    public function lintText(string $text): array
    {
        $text = str_replace(chr(13) . chr(10), chr(10), $text);
        $text = str_replace(chr(13), chr(10), $text);
        $lines = $this->unfold(explode(chr(10), $text));
        $findings = [];
        $hasCalendar = false;
        $inEvent = false;
        $event = [];
        $startLine = 0;
        $events = 0;
        $uids = [];
        foreach ($lines as [$ln, $line]) {
            if (trim($line) === '') {
                continue;
            }
            $upper = strtoupper(trim($line));
            if ($upper === 'BEGIN:VCALENDAR') {
                $hasCalendar = true;
                continue;
            }
            if ($upper === 'BEGIN:VEVENT') {
                if ($inEvent) {
                    $findings[] = $this->finding($ln, 'error', 'nested_event', 'VEVENT started inside another VEVENT');
                }
                $inEvent = true;
                $event = [];
                $startLine = $ln;
                continue;
            }
            if ($upper === 'END:VEVENT') {
                if (!$inEvent) {
                    $findings[] = $this->finding($ln, 'error', 'stray_end', 'END:VEVENT without matching BEGIN');
                    continue;
                }
                $events++;
                $findings = array_merge($findings, $this->validateEvent($event, $startLine, $uids));
                $inEvent = false;
                $event = [];
                continue;
            }
            if ($inEvent) {
                [$name, $params, $value] = $this->parseLine($line);
                $event[] = ['line' => $ln, 'name' => $name, 'params' => $params, 'value' => $value];
            }
        }
        if (!$hasCalendar) {
            $findings[] = $this->finding(1, 'error', 'no_calendar', 'missing BEGIN:VCALENDAR');
        }
        if ($inEvent) {
            $findings[] = $this->finding($startLine, 'error', 'unterminated_event', 'VEVENT was never closed');
        }
        if ($events === 0) {
            $findings[] = $this->finding(1, 'warning', 'no_events', 'calendar contains no VEVENT blocks');
        }
        usort($findings, fn(array $a, array $b): int => [$a['line'], $a['code'], $a['message']] <=> [$b['line'], $b['code'], $b['message']]);
        return $findings;
    }

    private function finding(int $line, string $level, string $code, string $message): array
    {
        return ['line' => $line, 'level' => $level, 'code' => $code, 'message' => $message];
    }

    private function unfold(array $raw): array
    {
        $out = [];
        foreach ($raw as $idx => $line) {
            $ln = $idx + 1;
            if ($line !== '' && ($line[0] === ' ' || $line[0] === chr(9))) {
                if ($out !== []) {
                    $last = count($out) - 1;
                    $out[$last][1] .= substr($line, 1);
                    continue;
                }
                $line = ltrim($line);
            }
            $out[] = [$ln, $line];
        }
        return $out;
    }

    private function parseLine(string $line): array
    {
        $pos = strpos($line, ':');
        if ($pos === false) {
            return ['', [], trim($line)];
        }
        $left = substr($line, 0, $pos);
        $value = trim(substr($line, $pos + 1));
        $parts = explode(';', $left);
        $name = strtoupper(trim((string) array_shift($parts)));
        $params = [];
        foreach ($parts as $part) {
            $kv = explode('=', $part, 2);
            if (count($kv) === 2) {
                $params[strtoupper(trim($kv[0]))] = trim($kv[1], '"');
            }
        }
        return [$name, $params, $value];
    }

    private function allDay(array $prop): bool
    {
        if (($prop['params']['VALUE'] ?? '') === 'DATE') {
            return true;
        }
        return preg_match('/^[0-9]{8}$/', $prop['value']) === 1;
    }

    private function parseDate(array $prop, array &$out): ?DateTimeImmutable
    {
        $value = $prop['value'];
        $line = $prop['line'];
        if ($this->allDay($prop)) {
            if (!preg_match('/^([0-9]{4})([0-9]{2})([0-9]{2})$/', $value, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
                $out[] = $this->finding($line, 'error', 'bad_date', 'invalid DATE value ' . $value);
                return null;
            }
            return new DateTimeImmutable($m[1] . '-' . $m[2] . '-' . $m[3] . ' 00:00:00', new DateTimeZone('UTC'));
        }
        if (!preg_match('/^([0-9]{4})([0-9]{2})([0-9]{2})T([0-9]{2})([0-9]{2})([0-9]{2})(Z?)$/', $value, $m)) {
            $out[] = $this->finding($line, 'error', 'bad_datetime', 'invalid DATE-TIME value ' . $value);
            return null;
        }
        if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || (int)$m[4] > 23 || (int)$m[5] > 59 || (int)$m[6] > 60) {
            $out[] = $this->finding($line, 'error', 'bad_datetime', 'out-of-range DATE-TIME ' . $value);
            return null;
        }
        $tzName = $prop['params']['TZID'] ?? null;
        try {
            if ($m[7] === 'Z') {
                $tz = new DateTimeZone('UTC');
            } elseif ($tzName !== null) {
                $tz = new DateTimeZone($tzName);
            } else {
                $tz = new DateTimeZone('UTC');
                $out[] = $this->finding($line, 'warning', 'floating_time', 'date-time has no Z or TZID');
            }
        } catch (Throwable $e) {
            $out[] = $this->finding($line, 'error', 'bad_tzid', 'unknown TZID ' . $tzName);
            return null;
        }
        return new DateTimeImmutable($m[1] . '-' . $m[2] . '-' . $m[3] . ' ' . $m[4] . ':' . $m[5] . ':' . $m[6], $tz);
    }

    private function validateEvent(array $props, int $startLine, array &$uids): array
    {
        $out = [];
        $get = [];
        foreach ($props as $p) {
            if ($p['name'] === '') {
                $out[] = $this->finding($p['line'], 'error', 'malformed_line', 'property line has no colon separator');
            } elseif (isset($get[$p['name']])) {
                $out[] = $this->finding($p['line'], 'error', 'duplicate_property', 'duplicate ' . $p['name'] . ' in VEVENT');
            } else {
                $get[$p['name']] = $p;
            }
        }
        if (!isset($get['UID']) || $get['UID']['value'] === '') {
            $out[] = $this->finding($startLine, 'error', 'missing_uid', 'VEVENT has no UID');
        } elseif (isset($uids[$get['UID']['value']])) {
            $out[] = $this->finding($get['UID']['line'], 'error', 'duplicate_uid', 'UID already used at line ' . $uids[$get['UID']['value']]);
        } else {
            $uids[$get['UID']['value']] = $get['UID']['line'];
        }
        if (!isset($get['DTSTART'])) {
            $out[] = $this->finding($startLine, 'error', 'missing_dtstart', 'VEVENT has no DTSTART');
            return $out;
        }
        $start = $this->parseDate($get['DTSTART'], $out);
        $duration = $get['DURATION'] ?? null;
        $endProp = $get['DTEND'] ?? null;
        if ($endProp === null && $duration === null) {
            $out[] = $this->finding($startLine, 'error', 'missing_dtend', 'VEVENT needs DTEND or DURATION');
        }
        if ($duration !== null && !preg_match('/^P(T?[0-9]+[DHMSW])+$/', $duration['value'])) {
            $out[] = $this->finding($duration['line'], 'error', 'bad_duration', 'invalid DURATION value ' . $duration['value']);
        }
        $end = $endProp !== null ? $this->parseDate($endProp, $out) : null;
        if ($start !== null && $end !== null) {
            if ($end <= $start) {
                $out[] = $this->finding($endProp['line'], 'error', 'dtend_not_after', 'DTEND must be after DTSTART');
            }
            if ($this->allDay($get['DTSTART']) !== $this->allDay($endProp)) {
                $out[] = $this->finding($endProp['line'], 'error', 'mixed_date_types', 'DTSTART and DTEND mix DATE with DATE-TIME');
            }
        }
        return $out;
    }
}
