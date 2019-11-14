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
        $inEvent = false;
        $event = [];
        $startLine = 0;
        $uids = [];
        foreach ($lines as [$ln, $line]) {
            $upper = strtoupper(trim($line));
            if ($upper === 'BEGIN:VEVENT') {
                $inEvent = true;
                $event = [];
                $startLine = $ln;
                continue;
            }
            if ($upper === 'END:VEVENT') {
                if ($inEvent) {
                    $findings = array_merge($findings, $this->checkBasic($event, $startLine, $uids));
                    $inEvent = false;
                    $event = [];
                }
                continue;
            }
            if ($inEvent && trim($line) !== '') {
                [$name, $params, $value] = $this->parseLine($line);
                $event[] = ['line' => $ln, 'name' => $name, 'params' => $params, 'value' => $value];
            }
        }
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

    private function checkBasic(array $props, int $startLine, array &$uids): array
    {
        $out = [];
        $get = [];
        foreach ($props as $p) {
            if (!isset($get[$p['name']])) {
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
        }
        return $out;
    }
}
