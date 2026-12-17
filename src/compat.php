<?php
/**
 * PHP 8 helpers for phpWhois (loaded by WhoisClient.php).
 */
/**
 * each() was removed in PHP 8.0; phpWhois's parsers loop with
 * while (list($k, $v) = each($a)) and some nest two loops on one array, relying on the
 * shared internal pointer. phpwhois_each() is each() itself: it takes the array by
 * reference, returns [0 => key, 'key' => key, 1 => value, 'value' => value] and moves
 * the pointer on, false at the end, and false (each() returned null with a warning) for
 * anything that is not an array.
 */
if (!function_exists('phpwhois_each')) {
    function phpwhois_each(&$array)
    {
        if (!is_array($array)) {
            return false;
        }
        $key = key($array);
        if ($key === null) {
            return false;
        }
        $value = current($array);
        next($array);
        return [1 => $value, 'value' => $value, 0 => $key, 'key' => $key];
    }
}

/**
 * Sets $target[a][b]... to $value for a dotted field name ("regrinfo.domain.name"; an
 * empty part appends, so "zone.address.street." adds one street line), as the parsers'
 * eval('$r' . getvarname($field) . '=$v;') did, without eval: one of those evals put the
 * whois server's text inside a double-quoted PHP string, so an answer holding {$...}
 * ran as code. $target that is not an array yet ('' or null) becomes one; a level that
 * already holds a non-empty scalar is left alone (PHP 8 throws there; PHP 5 wrote a
 * single character into the string).
 */
if (!function_exists('phpwhois_set')) {
    function phpwhois_set(&$target, $vdef, $value)
    {
        if ($target === '' || $target === null) {
            $target = array();
        }
        $ref = &$target;
        foreach (explode('.', $vdef) as $part) {
            if ($ref === '' || $ref === null) {
                $ref = array();
            }
            if (!is_array($ref)) {
                return;
            }
            if ($part === '') {
                $ref[] = null;
                end($ref);
                $ref = &$ref[key($ref)];
            } else {
                $ref = &$ref[$part];
            }
        }
        $ref = $value;
    }
}

/**
 * A whois field as PHP 7 read it in arithmetic and in a comparison with a number: its
 * leading number ('2027T00:00:00Z' is 2027, '  12 ' is 12), 0 when it has none ('Expiry').
 * PHP 8 compares such a string with an int as strings and throws on 'Expiry' + 2000.
 */
if (!function_exists('phpwhois_num')) {
    function phpwhois_num($value)
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        if (!is_string($value)) {
            return 0;
        }
        return is_numeric($value) ? $value + 0 : (int) (float) $value;
    }
}
