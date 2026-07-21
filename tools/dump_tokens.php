<?php
$s = file_get_contents(__DIR__ . '/../public/api/property_search.php');
$t = token_get_all($s);
$pos = 0;
foreach ($t as $tok) {
    if (is_array($tok)) {
        list($id, $text, $line) = $tok;
        if ($line >= 270 && $line <= 310) {
            printf("%s:%d:%s\n", token_name($id), $line, str_replace("\n", "\\n", $text));
        }
        $pos += strlen($text);
    } else {
        // single-char token
        $char = $tok;
        // compute line by counting newlines in the processed prefix
        $line = substr_count(substr($s, 0, $pos), "\n") + 1;
        if ($line >= 270 && $line <= 310) {
            printf("CHAR:%d:%s\n", $line, $char);
        }
        $pos += strlen($char);
    }
}
