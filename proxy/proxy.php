<?php
/**
 * TTS audio proxy: fetches Arabic speech for the ?text= parameter from Hamsa,
 * caches it on disk, and serves it as WAV with CORS enabled.
 *
 * Expects proxy/config.php ( not versioned, blocked by .htaccess ) returning
 * [ 'hamsaKey' => 'sk_...' ] and optionally 'speaker' and 'dialect'.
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

/**
 * Replaces the 0xFFFFFFFF placeholder sizes Hamsa streams in the RIFF and
 * data chunk headers with the real sizes, so strict decoders accept the file.
 * @param string $wav Raw WAV bytes.
 * @return string WAV bytes with correct chunk sizes.
 */
function fix_wav_sizes( $wav ) {
    $length = strlen( $wav );
    $dataPos = strpos( $wav, 'data', 12 );
    if ( substr( $wav, 0, 4 ) !== 'RIFF' || $dataPos === false ) {
        return $wav;
    }
    $wav = substr_replace( $wav, pack( 'V', $length - 8 ), 4, 4 );
    return substr_replace( $wav, pack( 'V', $length - $dataPos - 8 ), $dataPos + 4, 4 );
}

if ( !isset( $_GET[ 'text' ] ) ) {
    fail( 400, 'Text parameter is required.' );
}

$config = require __DIR__ . '/config.php';
$text = $_GET[ 'text' ];
$speaker = $config[ 'speaker' ] ?? '953c8729-3661-40d7-9b8c-4e20c7a8cfad';
$dialect = $config[ 'dialect' ] ?? 'egy';
$cacheFile = __DIR__ . '/cache/' . md5( "$speaker|$dialect|$text" ) . '.wav';

if ( file_exists( $cacheFile ) ) {
    header( 'Content-Type: audio/wav' );
    readfile( $cacheFile );
    exit;
}

$context = stream_context_create( [
    'http' => [
        'method' => 'POST',
        'header' => "Authorization: Token {$config[ 'hamsaKey' ]}\r\nContent-Type: application/json\r\n",
        'content' => json_encode( [ 'text' => $text, 'speaker' => $speaker, 'dialect' => $dialect ] ),
        'ignore_errors' => true,
    ],
] );
$audioData = file_get_contents( 'https://api.tryhamsa.com/v1/realtime/tts', false, $context );
$statusLine = $http_response_header[ 0 ] ?? '';

if ( $audioData === false ) {
    fail( 502, 'Error fetching audio: ' . ( error_get_last()[ 'message' ] ?? 'unknown error' ) );
}
if ( !preg_match( '/^HTTP\/\S+ 200\b/', $statusLine ) ) {
    fail( 502, "Error fetching audio, upstream: $statusLine" );
}
// A bare 44-byte WAV header carries no samples; never cache an empty answer.
if ( strlen( $audioData ) <= 44 ) {
    fail( 502, 'Error fetching audio, upstream returned no samples' );
}

$audioData = fix_wav_sizes( $audioData );
file_put_contents( $cacheFile, $audioData );

header( 'Content-Type: audio/wav' );
echo $audioData;
