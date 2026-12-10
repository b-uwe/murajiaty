/**
 * @file Tests for removeArabicDiacritics, which drops vowel marks, shadda
 * and the dagger alif but keeps hamza-carrying letters, since those are
 * letters that matter for pronunciation.
 */

const { removeArabicDiacritics } = require( '../vocab-logic.js' );

describe( 'removeArabicDiacritics', () => {
  test( 'removes vowels, sukun, tanween and shadda', () => {
    expect( removeArabicDiacritics( 'مُدَرِّسٌ' ) ).toBe( 'مدرس' );
    expect( removeArabicDiacritics( 'بِسْمِ' ) ).toBe( 'بسم' );
  } );

  test( 'removes the dagger alif', () => {
    expect( removeArabicDiacritics( 'هٰذا' ) ).toBe( 'هذا' );
  } );

  test( 'keeps hamza on alif', () => {
    expect( removeArabicDiacritics( 'أَنا' ) ).toBe( 'أنا' );
    expect( removeArabicDiacritics( 'إِسْم' ) ).toBe( 'إسم' );
  } );
} );
