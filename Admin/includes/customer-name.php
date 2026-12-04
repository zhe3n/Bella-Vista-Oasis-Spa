<?php
declare(strict_types=1);

/*
 * Customer names.
 *
 * The customers table stores first_name / last_name (plus middle_name) and a combined full_name.
 * Display always prefers first_name + last_name. A customer who has no separate names saved yet
 * (for example one registered through the customer portal, which only collected a full name)
 * falls back to the stored full_name. Usernames and email addresses are never used as names.
 * Nothing here writes to the database.
 */

/* Compact display name, "First Last", as a SQL expression for the customers table aliased as c. */
defined('CNAME_SQL_C') || define('CNAME_SQL_C', "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', NULLIF(TRIM(c.first_name), ''), NULLIF(TRIM(c.last_name), ''))), ''), NULLIF(TRIM(c.full_name), ''))");

/* One string that matches a search on a first name, a last name, "First Last" or the stored full name. */
defined('CNAME_SEARCH_C') || define('CNAME_SEARCH_C', "CONCAT_WS(' ', c.full_name, c.first_name, c.last_name, CONCAT_WS(' ', c.first_name, c.last_name))");

if (!function_exists('cname_parts')) {
    /**
     * Separate first and last name for detail views.
     * 'derived' is true when the split had to be taken from full_name because the columns are empty.
     *
     * @return array{first:string,last:string,display:string,derived:bool}
     */
    function cname_parts($first, $last, $full): array
    {
        $clean = static fn($v): string => trim((string)preg_replace('/\s+/u', ' ', (string)$v));
        $first = $clean($first);
        $last  = $clean($last);
        $full  = $clean($full);
        $derived = false;

        if ($first === '' && $last === '' && $full !== '') {
            $derived = true;
            $words   = explode(' ', $full);
            if (count($words) > 1) {
                $last  = (string)array_pop($words);
                $first = implode(' ', $words);
            } else {
                $first = $full;
            }
        }
        $display = trim($first . ' ' . $last);
        return ['first' => $first, 'last' => $last, 'display' => $display !== '' ? $display : 'Unnamed guest', 'derived' => $derived];
    }
}