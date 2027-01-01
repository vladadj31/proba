<?php
/**
 * Plugin Name: MATRIX PRINT HTTP allow
 * Description: Dozvoljava WordPress HTTP zahteve ka wordpress.org kada DNS vraća 198.18.0.0/15.
 */

add_filter('http_request_host_is_external', static function ($external, $host) {
    $host = strtolower((string) $host);
    if ($host === 'wordpress.org' || str_ends_with($host, '.wordpress.org')) {
        return true;
    }
    return $external;
}, 10, 2);
