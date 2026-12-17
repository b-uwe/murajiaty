<?php
/**
 * Shared token check for the write endpoints ( comments, TTS cache purge ).
 */

/**
 * Resolves the request cookie token to its holder record, or null when the
 * cookie is absent or the token is unknown.
 *
 * @param string $secretsFile Absolute path to the secrets file.
 * @return array|null The holder record ( name, canDelete ) or null.
 */
function resolve_token( $secretsFile ) {
    if ( !isset( $_COOKIE[ 'murajiaty_token' ] ) || !file_exists( $secretsFile ) ) {
        return null;
    }
    $given = hash( 'sha256', $_COOKIE[ 'murajiaty_token' ] );
    $tokens = require $secretsFile;
    foreach ( $tokens as $storedHash => $holder ) {
        if ( hash_equals( $storedHash, $given ) ) {
            return $holder;
        }
    }
    return null;
}
