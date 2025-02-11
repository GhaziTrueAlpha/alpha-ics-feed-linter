#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/../src/IcsLinter.php';

$args = array_slice($argv, 1);
if (count($args) !== 1) {
    fwrite(STDERR, 'usage: php bin/ics-lint.php FILE.ics' . PHP_EOL);
    exit(2);
}
$linter = new IcsLinter();
$findings = $linter->lintFile($args[0]);
foreach ($findings as $f) {
    printf('line %d [%s] %s: %s' . PHP_EOL, $f['line'], $f['level'], $f['code'], $f['message']);
}
$errors = count(array_filter($findings, fn(array $f): bool => $f['level'] === 'error'));
printf('%d findings, %d errors' . PHP_EOL, count($findings), $errors);
exit($errors > 0 ? 1 : 0);
