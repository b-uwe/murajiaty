/**
 * @file Tests for normalizeArabic function
 */

const { normalizeArabic } = require( '../vocab-logic.js' );

describe( 'normalizeArabic', () => {
  test( 'should remove basic Arabic diacritics (fatha, kasra, damma, sukun)', () => {
    // Fatha
    expect( normalizeArabic( 'كَتَبَ' ) ).toBe( 'كتب' );
    // Kasra + sukun
    expect( normalizeArabic( 'بِسْمِ' ) ).toBe( 'بسم' );
    // Damma
    expect( normalizeArabic( 'عُمُر' ) ).toBe( 'عمر' );
    // Mixed diacritics
    expect( normalizeArabic( 'مَكْتَبَة' ) ).toBe( 'مكتبة' );
  } );

  test( 'should normalize alif forms (أ إ → ا)', () => {
    // Alif with hamza above
    expect( normalizeArabic( 'أحمد' ) ).toBe( 'احمد' );
    // Alif with hamza below
    expect( normalizeArabic( 'إبراهيم' ) ).toBe( 'ابراهيم' );
    // Mixed alif forms
    expect( normalizeArabic( 'أإا' ) ).toBe( 'ااا' );
  } );

  test( 'should handle complex text with both diacritics and alif normalization', () => {
    expect( normalizeArabic( 'أَحْمَدُ إِبْرَاهِيمُ' ) ).toBe( 'احمد ابراهيم' );
    expect( normalizeArabic( 'الْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ' ) ).toBe( 'الحمد لله رب العالمين' );
  } );

  test( 'should handle empty string', () => {
    expect( normalizeArabic( '' ) ).toBe( '' );
  } );

  test( 'should handle strings without diacritics or alif variants', () => {
    expect( normalizeArabic( 'مرحبا بك' ) ).toBe( 'مرحبا بك' );
    expect( normalizeArabic( 'كتاب' ) ).toBe( 'كتاب' );
  } );

  test( 'should handle mixed Arabic and non-Arabic text', () => {
    expect( normalizeArabic( 'Hello أَحْمَد World' ) ).toBe( 'Hello احمد World' );
    expect( normalizeArabic( '123 كَتَبَ 456' ) ).toBe( '123 كتب 456' );
  } );

  test( 'should handle shadda and other extended diacritics (Unicode range \\u064B-\\u0652\\u0670)', () => {
    // With shadda
    expect( normalizeArabic( 'مُحَمَّد' ) ).toBe( 'محمد' );
    // Shadda + damma
    expect( normalizeArabic( 'اللَّهُ' ) ).toBe( 'الله' );
  } );

  test( 'should preserve spaces and punctuation', () => {
    expect( normalizeArabic( 'مَرْحَبًا، كَيْفَ حَالُكَ؟' ) ).toBe( 'مرحبا، كيف حالك؟' );
    expect( normalizeArabic( 'نَعَمْ! هَذَا صَحِيحٌ.' ) ).toBe( 'نعم! هذا صحيح.' );
  } );
} );