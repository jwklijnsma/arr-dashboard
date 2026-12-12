<?php

// Every language file has exactly the keys of lang/en/ui.php, and no empty texts.
$flat = function (array $a, string $p = '') use (&$flat): array {
    $out = [];
    foreach ($a as $k => $v) {
        is_array($v) ? $out += $flat($v, "$p$k.") : $out["$p$k"] = $v;
    }

    return $out;
};
$base = $flat(require __DIR__.'/../lang/en/ui.php');
$bad = 0;
foreach (glob(__DIR__.'/../lang/*/ui.php') as $file) {
    $lang = basename(dirname($file));
    $keys = $flat(require $file);
    foreach (array_diff_key($base, $keys) as $k => $_) {
        echo "$lang: missing $k\n";
        $bad++;
    }
    foreach (array_diff_key($keys, $base) as $k => $_) {
        echo "$lang: extra $k\n";
        $bad++;
    }
    foreach ($keys as $k => $v) {
        if (trim((string) $v) === '') {
            echo "$lang: empty $k\n";
            $bad++;
        }
    }
}
echo $bad ? "$bad problem(s)\n" : "Translations complete.\n";
exit($bad ? 1 : 0);
