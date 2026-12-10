<?php
/**
 * TTS audio proxy: fetches Arabic speech for the ?text= parameter, caches it
 * on disk keyed by the text's MD5 hash, and serves it with CORS enabled.
 */

header( 'Access-Control-Allow-Origin: *' );

if ( !isset( $_GET[ 'text' ] ) ) {
    http_response_code( 400 );
    header( 'Content-Type: application/json' );
    echo json_encode( [ 'error' => 'Text parameter is required.' ] );
    exit;
}

$text = $_GET[ 'text' ];
$cacheFile = __DIR__ . '/cache/' . md5( $text ) . '.mp3';

if ( file_exists( $cacheFile ) ) {
    header( 'Content-Type: audio/mpeg' );
    readfile( $cacheFile );
    exit;
}

$audioData = file_get_contents(
    'https://translate.google.com/translate_tts?ie=UTF-8&client=tw-ob&tl=ar&q=' . urlencode( $text )
);
if ( $audioData === false ) {
    http_response_code( 500 );
    header( 'Content-Type: application/json' );
    echo json_encode( [ 'error' => 'Error fetching audio.' ] );
    exit;
}

file_put_contents( $cacheFile, $audioData );

header( 'Content-Type: audio/mpeg' );
echo $audioData;
