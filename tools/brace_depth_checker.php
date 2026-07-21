<?php
$lines = file(__DIR__ . '/../public/api/property_search.php');
$depth = 0;
foreach ($lines as $i => $line) {
    $lineNum = $i + 1;
    $open = substr_count($line, '{');
    $close = substr_count($line, '}');
    $depth += $open - $close;
    if ($lineNum >= 1 && $lineNum <= 320) {
        printf("%4d open=%d close=%d depth=%d %s", $lineNum, $open, $close, $depth, rtrim($line) . "\n");
    }
    // special note when catch occurs
    if (strpos($line, 'catch (Exception') !== false) {
        printf("-----> catch at line %d, depth=%d\n", $lineNum, $depth);
    }
}
