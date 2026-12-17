/* global window */

/**
 * @file Tests that speakArabic requests TTS audio for the Arabic text with
 * all diacritics removed, since the TTS pronounces undiacritized text best.
 * fetch is stubbed to fail fast so only the requested URL is checked.
 */

const { speakArabic } = require( '../ui-helpers.js' );

describe( 'speakArabic', () => {
  beforeEach( () => {
    window.AudioContext = jest.fn();
    global.fetch = jest.fn( () => {
      return Promise.reject( new Error( 'offline' ) );
    } );
    jest.spyOn( console, 'error' ).mockImplementation( () => {
      return undefined;
    } );
  } );

  afterEach( () => {
    jest.restoreAllMocks();
  } );

  test( 'requests audio for the text without diacritics', () => {
    speakArabic( 'مُدَرِّسٌ' );
    expect( global.fetch ).toHaveBeenCalledWith( expect.stringContaining( `text=${encodeURIComponent( 'مدرس' )}` ) );
  } );

  test( 'keeps hamza letters in the request', () => {
    speakArabic( 'أَنا' );
    expect( global.fetch ).toHaveBeenCalledWith( expect.stringContaining( `text=${encodeURIComponent( 'أنا' )}` ) );
  } );
} );
