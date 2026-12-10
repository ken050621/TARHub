<?php

declare(strict_types=1);

/**
 * Automated verifier for TARHub code specifications:
 * 1. Single file <= 400 lines
 * 2. Control-flow nesting <= 4 levels inside functions/methods
 */
$root = dirname(__DIR__);
$dirs = [$root . '/src', $root . '/views'];
$violations = [];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        checkFile($file->getPathname(), $root, $violations);
    }
}

if ($violations === []) {
    echo "PASS: All PHP files satisfy <= 400 lines and <= 4 nesting levels.\n";
    exit(0);
}

foreach ($violations as $v) {
    echo "FAIL: {$v}\n";
}
exit(1);

/**
 * @param list<string> $violations
 */
function checkFile(string $path, string $root, array &$violations): void
{
    $rel = str_replace($root . DIRECTORY_SEPARATOR, '', $path);
    $content = (string) file_get_contents($path);
    $lines = substr_count($content, "\n") + 1;

    if ($lines > 400) {
        $violations[] = "{$rel} has {$lines} lines (max 400)";
    }

    $maxDepth = measureMaxControlNesting($content);
    if ($maxDepth > 4) {
        $violations[] = "{$rel} has control nesting depth {$maxDepth} (max 4)";
    }
}

function measureMaxControlNesting(string $code): int
{
    $tokens = token_get_all($code);
    $controlIds = [T_IF, T_ELSEIF, T_ELSE, T_FOR, T_FOREACH, T_WHILE, T_DO, T_SWITCH, T_TRY, T_CATCH];
    $braceStack = [];
    $pendingControl = false;
    $maxDepth = 0;

    foreach ($tokens as $tok) {
        if (is_array($tok)) {
            if (in_array($tok[0], $controlIds, true)) {
                $pendingControl = true;
            }
            continue;
        }
        if ($tok === '{') {
            $braceStack[] = $pendingControl;
            $pendingControl = false;
            $depth = count(array_filter($braceStack));
            $maxDepth = max($maxDepth, $depth);
            continue;
        }
        if ($tok === '}') {
            array_pop($braceStack);
            continue;
        }
        if ($tok === ';') {
            $pendingControl = false;
        }
    }

    return $maxDepth;
}
