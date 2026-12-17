<?php
/**
 * TTS audio proxy: fetches Arabic speech for the ?text= parameter from
 * ElevenLabs, caches it on disk, and serves it as MP3 with CORS enabled.
 *
 * Expects proxy/config.php ( not versioned, blocked by .htaccess ) returning
 * [ 'ELEVENLABS_API_KEY' => '...' ] and optionally 'voice' and 'model'.
 * A POST with action=purge and text= ( valid murajiaty_token cookie, see
 * ../auth.php ) deletes that text's cached MP3.
 */

header( 'Access-Control-Allow-Origin: *' );

/**
 * Sends a JSON error response and stops the script.
 * @param int $status HTTP status code.
 * @param string $message Error message for the client.
 * @return never
 */
function fail( $status, $message ) {
    http_response_code( $status );
    header( 'Content-Type: application/json' );
    echo json_encode( [ 'error' => $message ] );
    exit;
}

// POST action=purge deletes a cached answer so the next GET asks ElevenLabs again.
$purge = ( $_POST[ 'action' ] ?? '' ) === 'purge';
$text = $purge ? ( $_POST[ 'text' ] ?? null ) : ( $_GET[ 'text' ] ?? null );
if ( $text === null ) {
    fail( 400, 'Text parameter is required.' );
}

$config = require __DIR__ . '/config.php';
$voice = $config[ 'voice' ] ?? 'xgSiV7H7IdXdpqdmbK7f';
$model = $config[ 'model' ] ?? 'eleven_v3';
$cacheFile = __DIR__ . '/cache/' . md5( "$voice|$model|$text" ) . '.mp3';

if ( $purge ) {
    require __DIR__ . '/../auth.php';
    if ( resolve_token( __DIR__ . '/../secrets.php' ) === null ) {
        fail( 403, 'Invalid token.' );
    }
    header( 'Content-Type: application/json' );
    echo json_encode( [ 'purged' => file_exists( $cacheFile ) && unlink( $cacheFile ) ] );
    exit;
}

if ( file_exists( $cacheFile ) ) {
    header( 'Content-Type: audio/mpeg' );
    readfile( $cacheFile );
    exit;
}

$context = stream_context_create( [
    'http' => [
        'method' => 'POST',
        'header' => "xi-api-key: {$config[ 'ELEVENLABS_API_KEY' ]}\r\nContent-Type: application/json\r\n",
        'content' => json_encode( [ 'text' => $text, 'model_id' => $model ] ),
        'ignore_errors' => true,
    ],
] );
$audioData = file_get_contents( "https://api.elevenlabs.io/v1/text-to-speech/$voice", false, $context );
$statusLine = $http_response_header[ 0 ] ?? '';

if ( $audioData === false ) {
    fail( 502, 'Error fetching audio: ' . ( error_get_last()[ 'message' ] ?? 'unknown error' ) );
}
if ( !preg_match( '/^HTTP\/\S+ 200\b/', $statusLine ) ) {
    fail( 502, "Error fetching audio, upstream: $statusLine" );
}
// Never cache an empty answer.
if ( $audioData === '' ) {
    fail( 502, 'Error fetching audio, upstream returned no audio' );
}

file_put_contents( $cacheFile, $audioData );

header( 'Content-Type: audio/mpeg' );
echo $audioData;
