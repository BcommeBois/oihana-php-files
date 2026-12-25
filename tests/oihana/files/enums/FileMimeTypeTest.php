<?php

namespace tests\oihana\files\enums ;

use oihana\files\enums\FileExtension;
use oihana\files\enums\FileMimeType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FileMimeType::class)]
class FileMimeTypeTest extends TestCase
{
    protected function setUp(): void
    {
        FileMimeType::resetCaches();
        FileExtension::resetCaches();
    }

    public function testGetExtensionReturnsCorrectExtensionForSingleMimeType(): void
    {
        // Example: ‘audio/mpeg’ must correspond to .mp3
        $extension = FileMimeType::getExtension(FileMimeType::MP3 );
        $this->assertSame(FileExtension::MP3 , $extension );
    }

    public function testGetExtensionReturnsNullForUnknownMimeType(): void
    {
        $unknownMime = 'application/unknown-mime-type';
        $extension = FileMimeType::getExtension($unknownMime);
        $this->assertNull($extension);
    }

    public function testGetExtensionReturnsNullForEmptyMimeType(): void
    {
        $this->assertNull(FileMimeType::getExtension(''));
    }

    public function testGetExtensionReturnsCorrectExtensionForMimeTypeWithMultipleValues(): void
    {
        // Example for a MIME type stored as an array in FileMimeType (e.g. M4A)
        // Here we test the ability to retrieve the correct extension via getConstant
        $extensions = FileMimeType::getExtension(FileMimeType::M4A[0]);
        $this->assertSame(FileExtension::M4A, $extensions);
        $extensions2 = FileMimeType::getExtension(FileMimeType::M4A[1]);
        $this->assertSame(FileExtension::M4A, $extensions2);
    }

    public function testGetExtensionUsesCache(): void
    {
        // To check that the cache is being used, call twice
        $firstCall = FileMimeType::getExtension(FileMimeType::MP3);
        $secondCall = FileMimeType::getExtension(FileMimeType::MP3);
        $this->assertSame($firstCall, $secondCall);
    }

    public function testGetExtensionReturnsNullIfMimeUnknown()
    {
        $result = FileMimeType::getExtension('unknown/mime');
        $this->assertNull($result);
    }

    public function testGetExtensionReturnsExtensionForKnownMime()
    {
        $result = FileMimeType::getExtension('text/plain');
        $this->assertEquals('.txt', $result);
    }

    public function testGetExtensionReturnsMultipleExtensionForKnownMime()
    {
        $result = FileMimeType::getExtension( FileMimeType::JPEG );
        $this->assertEquals( [ '.jpeg' , '.jpg' ] , $result );
    }

    /**
     * A Markdown is written under two extensions, and both tell its type.
     */
    public function testAMarkdownHasTwoExtensions()
    {
        $this->assertSame( [ '.markdown' , '.md' ] , FileMimeType::getExtension( FileMimeType::MD ) );
        $this->assertSame( FileMimeType::MD , FileMimeType::getFromExtension( '.markdown' ) );
        $this->assertSame( FileMimeType::MD , FileMimeType::getFromExtension( '.md'       ) );
    }

    /**
     * The text track of a video has its own type and its own extension.
     */
    public function testAWebVttHasItsExtension()
    {
        $this->assertSame( FileExtension::VTT , FileMimeType::getExtension( FileMimeType::VTT ) );
        $this->assertSame( FileMimeType::VTT  , FileMimeType::getFromExtension( FileExtension::VTT ) );
    }

    /**
     * `application/octet-stream` is what finfo reports for a content it does not recognize :
     * no extension can be told from it, though `.app`, `.db`, `.enc` and `.tar.gz.enc` are
     * declared with it, having no type of their own.
     */
    public function testGetExtensionOfAnUnknownBinaryIsNull()
    {
        $this->assertNull( FileMimeType::getExtension( 'application/octet-stream' ) );
        $this->assertEquals( 'application/octet-stream' , FileMimeType::getFromExtension( FileExtension::DB ) );
    }

    /**
     * The names finfo reports for a WAV, an RTF and an XML document find the extension of their format.
     */
    public function testGetExtensionReadsTheAliasOfAFormat()
    {
        $this->assertEquals( FileExtension::WAV , FileMimeType::getExtension( 'audio/x-wav' ) );
        $this->assertEquals( FileExtension::RTF , FileMimeType::getExtension( 'text/rtf'    ) );
        $this->assertEquals( FileExtension::XML , FileMimeType::getExtension( 'text/xml'    ) );
        $this->assertEquals( FileExtension::AAC , FileMimeType::getExtension( 'audio/x-hx-aac-adts' ) );
        $this->assertEquals( FileExtension::MP4 , FileMimeType::getExtension( 'video/x-m4v' ) );
    }

    /**
     * A sound and a film in a WebM are two types with one extension, which alone tells the film.
     */
    public function testASoundInAWebmHasTheExtensionOfAWebm()
    {
        $this->assertSame( FileExtension::WEBM , FileMimeType::getExtension( FileMimeType::WEBM_AUDIO ) );
        $this->assertSame( FileExtension::WEBM , FileMimeType::getExtension( FileMimeType::WEBM ) );
        $this->assertSame( FileMimeType::WEBM  , FileMimeType::getFromExtension( FileExtension::WEBM ) );
    }

    public function testGetExtensionIgnoresTheCaseAndTheParameters()
    {
        $this->assertEquals( FileExtension::XML , FileMimeType::getExtension( 'Text/XML; charset=utf-8' ) );
        $this->assertEquals( FileExtension::PNG , FileMimeType::getExtension( 'IMAGE/PNG' ) );
    }
    public function testGetFromExtensionKnown()
    {
        $this->assertEquals('image/jpeg',  FileMimeType::getFromExtension(FileExtension::JPEG ));
        $this->assertEquals('image/jpeg',  FileMimeType::getFromExtension('.jpg'));
        $this->assertEquals('image/jpeg', FileMimeType::getFromExtension('jpg') );
    }

    public function testGetFromExtensionUnknown()
    {
        $result = FileMimeType::getFromExtension('.unknownext');
        $this->assertNull($result);
    }
}