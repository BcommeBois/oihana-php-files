<?php

namespace tests\oihana\files\storage ;

use InvalidArgumentException ;

use oihana\files\exceptions\DirectoryException ;
use oihana\files\exceptions\StorageException ;
use oihana\files\storage\DiskStorage ;

use PHPUnit\Framework\Attributes\CoversClass ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\deleteDirectory ;
use function oihana\files\storage\hashPath ;

/**
 * A storage on a local disk : a file stored whole under its hash, never written over, read-only.
 */
#[CoversClass( DiskStorage::class )]
final class DiskStorageTest extends TestCase
{
    private string $directory ;

    private string $root ;

    protected function setUp() :void
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'oihana-disk-storage-' . bin2hex( random_bytes( 4 ) ) ;
        $this->root      = $this->directory . '/storage' ;

        mkdir( $this->root , 0777 , true ) ;
    }

    protected function tearDown() :void
    {
        if( is_dir( $this->directory ) )
        {
            deleteDirectory( $this->directory ) ;
        }
    }

    /**
     * A file of the test, and the hash of its content.
     *
     * @return array{0: string, 1: string}
     */
    private function source( string $content = 'spring fair' , string $name = 'poster.txt' ) :array
    {
        $file = $this->directory . '/' . $name ;
        file_put_contents( $file , $content ) ;

        return [ $file , hash( 'sha256' , $content ) ] ;
    }

    public function testAMissingRootIsRefused() :void
    {
        $this->expectException( DirectoryException::class ) ;

        new DiskStorage( $this->directory . '/missing' ) ;
    }

    public function testAFileIsStoredUnderItsHash() :void
    {
        [ $file , $key ] = $this->source() ;

        $storage = new DiskStorage( $this->root . '/' ) ;

        $this->assertFalse( $storage->has( $key ) ) ;
        $this->assertNull( $storage->path( $key ) ) ;

        $this->assertTrue( $storage->put( $key , $file ) ) ;

        $this->assertTrue( $storage->has( $key ) ) ;
        $this->assertSame( $this->root . '/' . hashPath( $key ) , $storage->path( $key ) ) ;
        $this->assertSame( strlen( 'spring fair' ) , $storage->size( $key ) ) ;
        $this->assertFileExists( $file , 'the file given is left where it was' ) ;
    }

    public function testTheContentIsReadBack() :void
    {
        [ $file , $key ] = $this->source() ;

        $storage = new DiskStorage( $this->root ) ;
        $storage->put( $key , $file ) ;

        $stream = $storage->open( $key ) ;

        $this->assertSame( 'spring fair' , stream_get_contents( $stream ) ) ;

        fclose( $stream ) ;
    }

    public function testAStoredContentIsNeverWrittenOver() :void
    {
        [ $file , $key ] = $this->source() ;
        [ $other ]       = $this->source( 'another content' , 'other.txt' ) ;

        $storage = new DiskStorage( $this->root ) ;

        $this->assertTrue  ( $storage->put( $key , $file  ) ) ;
        $this->assertFalse ( $storage->put( $key , $other ) ) ;

        $this->assertSame( 'spring fair' , file_get_contents( (string) $storage->path( $key ) ) ) ;
    }

    public function testTheRightsAreSetWhateverTheUmask() :void
    {
        [ $file , $key ] = $this->source() ;

        $umask = umask( 0077 ) ;

        try
        {
            new DiskStorage( $this->root )->put( $key , $file ) ;
        }
        finally
        {
            umask( $umask ) ;
        }

        $stored = $this->root . '/' . hashPath( $key ) ;

        clearstatcache() ;

        $this->assertSame( 0440  , fileperms( $stored ) & 07777 ) ;
        $this->assertSame( 02770 , fileperms( dirname( $stored ) ) & 07777 ) ;
        $this->assertSame( 02770 , fileperms( dirname( $stored , 2 ) ) & 07777 ) ;
    }

    public function testTheRightsCanBeChosen() :void
    {
        [ $file , $key ] = $this->source() ;

        $storage = new DiskStorage( $this->root , 0750 , 0400 ) ;
        $storage->put( $key , $file ) ;

        $stored = (string) $storage->path( $key ) ;

        clearstatcache() ;

        $this->assertSame( 0400 , fileperms( $stored ) & 07777 ) ;
        $this->assertSame( 0750 , fileperms( dirname( $stored ) ) & 07777 ) ;
    }

    public function testNoTemporaryFileIsLeft() :void
    {
        [ $file , $key ] = $this->source() ;

        $storage = new DiskStorage( $this->root ) ;
        $storage->put( $key , $file ) ;
        $storage->put( $key , $file ) ;

        $this->assertSame( [ $key ] , array_values( array_diff( (array) scandir( dirname( (string) $storage->path( $key ) ) ) , [ '.' , '..' ] ) ) ) ;
    }

    public function testAFileThatCannotBeReadIsRefused() :void
    {
        $storage = new DiskStorage( $this->root ) ;

        $this->expectException( StorageException::class ) ;

        $storage->put( hash( 'sha256' , 'nothing' ) , $this->directory . '/missing.txt' ) ;
    }

    public function testAContentIsRemoved() :void
    {
        [ $file , $key ] = $this->source() ;

        $storage = new DiskStorage( $this->root ) ;
        $storage->put( $key , $file ) ;

        $this->assertTrue  ( $storage->delete( $key ) ) ;
        $this->assertFalse ( $storage->has( $key ) ) ;
        $this->assertFalse ( $storage->delete( $key ) ) ;
    }

    public function testAnEmptyKeyCannotBeOpened() :void
    {
        $this->expectException( StorageException::class ) ;

        new DiskStorage( $this->root )->open( hash( 'sha256' , 'nothing' ) ) ;
    }

    public function testAnEmptyKeyHasNoSize() :void
    {
        $this->expectException( StorageException::class ) ;

        new DiskStorage( $this->root )->size( hash( 'sha256' , 'nothing' ) ) ;
    }

    public function testAKeyThatIsNotAHashIsRefused() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        new DiskStorage( $this->root )->has( '../../etc/passwd' ) ;
    }
}
