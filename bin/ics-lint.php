#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/../src/IcsLinter.php';

$args = array_slice($argv, 1);
$json = in_array('--json', $args, true);
$strict = in_array('--strict', $args, true);
$unknown = array_values(array_filter($args, fn(string $a): bool => str_starts_with($a, '--') && !in_array($a, ['--json', '--strict'], true)));
$files = array_values(array_filter($args, fn(string $a): bool => !str_starts_with($a, '--')));
if ($unknown !== [] || count($files) !== 1) {
    fwrite(STDERR, 'usage: php bin/ics-lint.php [--json] [--strict] FILE.ics' . PHP_EOL);
    exit(2);
}
if (!is_file($files[0])) {
    fwrite(STDERR, 'error: file not found: ' . $files[0] . PHP_EOL);
    exit(2);
}
$linter = new IcsLinter();
try {
    $findings = $linter->lintFile($files[0]);
} catch (RuntimeException $e) {
    fwrite(STDERR, 'error: ' . $e->getMessage() . PHP_EOL);
    exit(2);
}
$errors = count(array_filter($findings, fn(array $f): bool => $f['level'] === 'error'));
$warnings = count($findings) - $errors;
if ($json) {
    echo json_encode(['file' => $files[0], 'errors' => $errors, 'warnings' => $warnings, 'findings' => $findings], JSON_PRETTY_PRINT) . PHP_EOL;
} else {
    foreach ($findings as $f) {
        printf('line %d [%s] %s: %s' . PHP_EOL, $f['line'], $f['level'], $f['code'], $f['message']);
    }
    printf('%d findings, %d errors, %d warnings' . PHP_EOL, count($findings), $errors, $warnings);
}
exit(($errors > 0 || ($strict && $warnings > 0)) ? 1 : 0);
