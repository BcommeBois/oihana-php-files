<?php

namespace tests\oihana\files\archive\zip ;

use Closure ;
use DateTimeImmutable ;
use InvalidArgumentException ;
use ZipArchive ;

use oihana\files\archive\zip\ZipStream ;
use oihana\files\exceptions\FileException ;

use PHPUnit\Framework\Attributes\CoversClass ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\archive\zip\assertZip ;
use function oihana\files\archive\zip\unzip ;
use function oihana\files\archive\zip\validateZipStructure ;
use function oihana\files\deleteDirectory ;
use function oihana\files\writeFileAtomic ;

/**
 * Tests of {@see ZipStream} : an archive made while it is read, opened here by the zip extension.
 *
 * @package tests\oihana\files\archive\zip
 * @author  Marc Alcaraz (ekameleon)
 */
#[CoversClass( ZipStream::class )]
final class ZipStreamTest extends TestCase
{
    private string $directory ;

    protected function setUp() :void
    {
        $this->directory = sys_get_temp_dir() . '/oihana-php-files/tests/files/archive/zip-stream-tests-' . uniqid() ;

        mkdir( $this->directory , 0777 , true ) ;
    }

    protected function tearDown() :void
    {
        deleteDirectory( $this->directory ) ;
    }

    /**
     * Opens a text as a new stream, each time.
     */
    private static function text( string $text ) :Closure
    {
        return static function() use ( $text ) :mixed
        {
            $stream = fopen( 'php://memory' , 'r+b' ) ;

            fwrite( $stream , $text ) ;
            rewind( $stream ) ;

            return $stream ;
        } ;
    }

    /**
     * Writes an archive in a file.
     */
    private function write( ZipStream $zip ) :string
    {
        $file = $this->directory . '/archive.zip' ;

        file_put_contents( $file , implode( '' , iterator_to_array( $zip->chunks() , false ) ) ) ;

        return $file ;
    }

    public function testTheArchiveHoldsTheFilesUnderTheNamesGiven() :void
    {
        $zip = new ZipStream( 4 )
            ->addFile( 'plan.pdf' , self::text( 'the plan' ) , 8 )
            ->addFile( 'Photos/été « 2026 ».jpg' , self::text( str_repeat( 'pixels' , 1000 ) ) , 6000 )
            ->addFile( 'empty.txt' , self::text( '' ) , 0 )
            ->addDirectory( 'Nothing/' ) ;

        $file    = $this->write( $zip ) ;
        $archive = new ZipArchive() ;

        $this->assertTrue( $archive->open( $file , ZipArchive::CHECKCONS ) ) ;
        $this->assertSame( 4 , $archive->numFiles ) ;
        $this->assertSame
        (
            [ 'plan.pdf' , 'Photos/été « 2026 ».jpg' , 'empty.txt' , 'Nothing/' ] ,
            array_map( static fn( int $index ) :string|false => $archive->getNameIndex( $index , ZipArchive::FL_UNCHANGED ) , range( 0 , 3 ) )
        ) ;
        $this->assertSame( 'the plan' , $archive->getFromName( 'plan.pdf' ) ) ;
        $this->assertSame( str_repeat( 'pixels' , 1000 ) , $archive->getFromName( 'Photos/été « 2026 ».jpg' ) ) ;
        $this->assertSame( '' , $archive->getFromName( 'empty.txt' ) ) ;
        $this->assertSame( ZipArchive::CM_STORE , $archive->statName( 'plan.pdf' )[ 'comp_method' ] ) ;

        $archive->close() ;

        $this->assertCount( 4 , $zip ) ;
    }

    public function testTheOtherFunctionsOfTheFolderReadIt() :void
    {
        $file   = $this->write( new ZipStream()->addFile( 'a/b.txt' , self::text( 'content' ) , 7 )->addDirectory( 'c' ) ) ;
        $output = $this->directory . '/output' ;

        $this->assertTrue( assertZip( $file ) ) ;
        $this->assertTrue( validateZipStructure( $file ) ) ;

        unzip( $file , $output ) ;

        $this->assertSame( 'content' , file_get_contents( $output . '/a/b.txt' ) ) ;
        $this->assertDirectoryExists( $output . '/c' ) ;
        $this->assertSame( 0600 , fileperms( $output . '/a/b.txt' ) & 0600 , 'its owner reads and writes it' ) ;
    }

    public function testItIsWrittenInAFilePieceByPiece() :void
    {
        $file   = $this->directory . '/written.zip' ;
        $output = $this->directory . '/written' ;
        $zip    = new ZipStream( 4 )->addFile( 'a/b.txt' , self::text( 'the content' ) , 11 ) ;

        writeFileAtomic( $file , $zip->chunks() , 0600 ) ;

        $this->assertSame( $zip->size() , filesize( $file ) ) ;

        unzip( $file , $output ) ;

        $this->assertStringEqualsFile( $output . '/a/b.txt' , 'the content' ) ;
    }

    public function testTheSizeIsKnownBeforeTheFirstByte() :void
    {
        $zip = new ZipStream() ;

        $this->assertSame( 22 , $zip->size() ) ;
        $this->assertSame( 22 , filesize( $this->write( $zip ) ) , 'an empty archive' ) ;

        $zip->addFile( 'é.txt' , self::text( 'content' ) , 7 )->addDirectory( 'd' ) ;

        $size = $zip->size() ;

        clearstatcache() ;

        $this->assertSame( $size , filesize( $this->write( $zip ) ) ) ;
    }

    public function testAContentMayLeaveItsSizeOut() :void
    {
        $zip = new ZipStream()->addFile( 'known.txt' , self::text( 'content' ) , 7 ) ;

        $this->assertNotNull( $zip->size() ) ;

        $zip->addFile( 'made.txt' , self::text( 'made when its turn comes' ) )->addFile( 'last.txt' , self::text( 'last' ) , 4 ) ;

        $this->assertNull( $zip->size() , 'one is not known' ) ;

        $archive = new ZipArchive() ;

        $this->assertTrue( $archive->open( $this->write( $zip ) , ZipArchive::CHECKCONS ) ) ;
        $this->assertSame( 'made when its turn comes' , $archive->getFromName( 'made.txt' ) ) ;
        $this->assertSame( 'last' , $archive->getFromName( 'last.txt' ) , 'what follows is in its place' ) ;

        $archive->close() ;
    }

    public function testAContentWithoutASizeCannotMakeTheArchiveTooLarge() :void
    {
        $chunks = new ZipStream()->addFile( 'a.txt' , self::text( str_repeat( 'a' , 1000 ) ) )->addFile( 'b.bin' , self::text( '' ) , ZipStream::MAX_BYTES - 500 )->chunks() ;

        $this->expectException( FileException::class ) ;
        $this->expectExceptionMessage( 'cannot hold "a.txt"' ) ;

        $chunks->current() ;
    }

    public function testNothingIsOpenedBeforeItIsRead() :void
    {
        $opened = 0 ;
        $open   = static function() use ( &$opened ) :mixed
        {
            $opened++ ;
            return self::text( 'content' )() ;
        } ;

        $zip = new ZipStream()->addFile( 'a.txt' , $open , 7 )->addFile( 'b.txt' , $open , 7 ) ;

        $this->assertSame( 0 , $opened ) ;

        $zip->chunks()->current() ;

        $this->assertSame( 1 , $opened , 'the CRC-32 of the first file only' ) ;
    }

    public function testTheArchiveMayBeReadAgain() :void
    {
        $zip = new ZipStream()->addFile( 'a.txt' , self::text( 'content' ) , 7 ) ;

        $this->assertSame( iterator_to_array( $zip->chunks() , false ) , iterator_to_array( $zip->chunks() , false ) ) ;
    }

    public function testTheDatesAreKeptAsWritten() :void
    {
        $file = $this->write
        (
            new ZipStream()
                ->addFile( 'now.txt'    , self::text( '' ) , 0 , new DateTimeImmutable( '2026-12-21T16:42:38+01:00' ) )
                ->addFile( 'before.txt' , self::text( '' ) , 0 , new DateTimeImmutable( '1970-01-01T00:00:00Z' ) )
                ->addFile( 'after.txt'  , self::text( '' ) , 0 , new DateTimeImmutable( '2200-01-01T00:00:00Z' ) )
        ) ;

        $bytes = (string) file_get_contents( $file ) ;
        $read  = static function( string $name ) use ( $bytes ) :string
        {
            [ , $time , $date ] = unpack( 'v2' , $bytes , (int) strpos( $bytes , $name ) - 20 ) ;

            return sprintf( '%d-%02d-%02d %02d:%02d:%02d' , ( $date >> 9 ) + 1980 , ( $date >> 5 ) & 15 , $date & 31 , $time >> 11 , ( $time >> 5 ) & 63 , ( $time & 31 ) * 2 ) ;
        } ;

        $this->assertSame( '2026-12-21 16:42:38' , $read( 'now.txt' ) ) ;
        $this->assertSame( '1980-01-01 00:00:00' , $read( 'before.txt' ) ) ;
        $this->assertSame( '2107-12-31 23:59:58' , $read( 'after.txt' ) ) ;
    }

    /**
     * @return iterable<string,array{0: string}>
     */
    public static function names() :iterable
    {
        yield 'none'                 => [ '' ] ;
        yield 'absolute'             => [ '/etc/hosts' ] ;
        yield 'above'                => [ '../a.txt' ] ;
        yield 'above, further'       => [ 'a/../../b.txt' ] ;
        yield 'the directory itself' => [ './a.txt' ] ;
        yield 'an empty part'        => [ 'a//b.txt' ] ;
        yield 'a trailing slash'     => [ 'a.txt/' ] ;
        yield 'a backslash'          => [ 'a\\b.txt' ] ;
        yield 'a drive'              => [ 'C:a.txt' ] ;
        yield 'a line feed'          => [ "a\nb.txt" ] ;
        yield 'not UTF-8'            => [ "\xE9t\xE9.txt" ] ;
        yield 'too long'             => [ str_repeat( 'a' , 65536 ) ] ;
    }

    #[DataProvider( 'names' )]
    public function testANameThatLeavesTheDirectoryOrIsNotReadEverywhereIsRefused( string $name ) :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        new ZipStream()->addFile( $name , self::text( '' ) , 0 ) ;
    }

    public function testANameIsTakenOnce() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        new ZipStream()->addFile( 'a.txt' , self::text( '' ) , 0 )->addFile( 'a.txt' , self::text( '' ) , 0 ) ;
    }

    public function testANegativeSizeIsRefused() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        new ZipStream()->addFile( 'a.txt' , self::text( '' ) , -1 ) ;
    }

    public function testAContentIsReadByOneByteAtLeast() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        new ZipStream( 0 ) ;
    }

    public function testAnArchiveTooLargeIsRefusedBeforeItIsRead() :void
    {
        $zip = new ZipStream()->addFile( 'a.bin' , self::text( '' ) , ZipStream::MAX_BYTES - 1000 ) ;

        $this->expectException( FileException::class ) ;

        $zip->addFile( 'b.bin' , self::text( '' ) , 1000 ) ;
    }

    public function testTooManyEntriesAreRefused() :void
    {
        $zip = new ZipStream() ;

        for ( $i = 0 ; $i < ZipStream::MAX_ENTRIES ; $i++ )
        {
            $zip->addDirectory( 'd' . $i ) ;
        }

        $this->expectException( FileException::class ) ;

        $zip->addDirectory( 'one too many' ) ;
    }

    /**
     * @return iterable<string,array{0: Closure, 1: int, 2: string}>
     */
    public static function contents() :iterable
    {
        yield 'shorter than said'     => [ self::text( 'short' ) , 7 , 'has 5 bytes, not 7' ] ;
        yield 'longer than said'      => [ self::text( 'much longer' ) , 7 , 'has 11 bytes, not 7' ] ;
        yield 'that cannot be opened' => [ static fn() :bool => false , 7 , 'cannot be opened' ] ;
    }

    #[DataProvider( 'contents' )]
    public function testAContentThatIsNotTheOneSaidStopsTheArchive( Closure $open , int $size , string $message ) :void
    {
        $this->expectException( FileException::class ) ;
        $this->expectExceptionMessage( $message ) ;

        iterator_to_array( new ZipStream()->addFile( 'a.txt' , $open , $size )->chunks() , false ) ;
    }

    /**
     * @return iterable<string,array{0: string}>
     */
    public static function changes() :iterable
    {
        yield 'another content'   => [ 'CONTENT' ] ;
        yield 'a shorter content' => [ 'cont' ] ;
    }

    #[DataProvider( 'changes' )]
    public function testAContentThatChangesBetweenTheTwoReadingsStopsTheArchive( string $second ) :void
    {
        $texts = [ 'content' , $second ] ;
        $zip   = new ZipStream()->addFile( 'a.txt' , static function() use ( &$texts ) :mixed { return self::text( array_shift( $texts ) )() ; } , 7 ) ;

        $this->expectException( FileException::class ) ;
        $this->expectExceptionMessage( 'has changed' ) ;

        iterator_to_array( $zip->chunks() , false ) ;
    }

    public function testAReaderWhoLeavesClosesTheContent() :void
    {
        $streams = [] ;
        $open    = static function() use ( &$streams ) :mixed
        {
            return $streams[] = self::text( 'content' )() ;
        } ;

        $chunks = new ZipStream( 1 )->addFile( 'a.txt' , $open , 7 )->chunks() ;

        $chunks->current() ;
        $chunks->next() ;

        $this->assertTrue( is_resource( $streams[ 1 ] ) ) ;

        unset( $chunks ) ;

        $this->assertFalse( is_resource( $streams[ 1 ] ) ) ;
    }
}
