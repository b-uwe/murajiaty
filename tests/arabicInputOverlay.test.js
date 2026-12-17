/* global window, document, HTMLElement */

/**
 * @file Tests for the Arabic input overlay: typed text is shown as plain text,
 * never parsed as HTML. UIHelpers is stubbed so no audio is played.
 */

let renderArabicInput;

beforeAll( () => {
  // JSDOM has no Element.scrollTo.
  window.HTMLElement.prototype.scrollTo = jest.fn();
  require( '../vocab-logic.js' );
  window.UIHelpers = { 'flags': [ 'es', 'de', 'en' ],
    'pickRandomArabicFont': () => {
      return 'serif';
    },
    'speakArabic': jest.fn() };
  ( { renderArabicInput } = require( '../arabic-input.js' ) );
} );

/**
 * Renders the input for a word and types the given text into it.
 * @param {string} typed - Text to put into the input.
 * @returns {HTMLElement} The overlay after the input event.
 */
const typeInto = ( typed ) => {
  const mainElement = document.createElement( 'main' );
  renderArabicInput( { 'ar': 'كتاب',
    'de': 'Buch',
    'en': 'book',
    'es': 'libro' }, { mainElement,
    'successButton': document.createElement( 'button' ),
    'failButton': document.createElement( 'button' ) } );
  const input = mainElement.querySelector( '#arabicInput' );
  input.value = typed;
  input.dispatchEvent( new Event( 'input' ) );
  return mainElement.querySelector( '#arabicInputOverlay' );
};

describe( 'Arabic input overlay', () => {
  test( 'shows typed markup as text instead of creating elements', () => {
    const overlay = typeInto( '<img>' );
    expect( overlay.querySelector( 'img' ) ).toBeNull();
    expect( overlay.textContent ).toBe( '<img>' );
  } );

  test( 'marks matching letters correct and others wrong', () => {
    const overlay = typeInto( 'كتx' );
    const classes = [ ...overlay.children ].map( ( span ) => {
      return span.className;
    } );
    expect( classes ).toEqual( [ 'input-correct', 'input-correct', 'input-wrong', 'input-wrong' ] );
  } );
} );
