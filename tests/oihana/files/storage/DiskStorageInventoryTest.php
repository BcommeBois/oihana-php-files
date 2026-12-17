<?php

namespace tests\oihana\files\storage ;

use InvalidArgumentException ;

use oihana\files\exceptions\StorageException ;
use oihana\files\storage\DiskStorage ;
use oihana\files\storage\StorageInventory ;

use PHPUnit\Framework\Attributes\CoversClass ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\deleteDirectory ;
use function oihana\files\storage\hashPath ;

/**
 * A storage on a local disk tells what it keeps, when it stored it, and the room left on its disk.
 */
#[CoversClass( DiskStorage::class )]
final class DiskStorageInventoryTest extends TestCase
{
    private string $directory ;

    private string $root ;

    protected function setUp() :void
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'oihana-disk-inventory-' . bin2hex( random_bytes( 4 ) ) ;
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
     * Stores a content, and gives its key.
     */
    private function store( DiskStorage $storage , string $content ) :string
    {
        $file = $this->directory . '/' . bin2hex( random_bytes( 4 ) ) . '.txt' ;
        file_put_contents( $file , $content ) ;

        $key = hash( 'sha256' , $content ) ;
        $storage->put( $key , $file ) ;

        return $key ;
    }

    public function testADiskStorageIsAnInventory() :void
    {
        $this->assertInstanceOf( StorageInventory::class , new DiskStorage( $this->root ) ) ;
    }

    public function testAnEmptyStorageHasNoKey() :void
    {
        $this->assertSame( [] , iterator_to_array( new DiskStorage( $this->root )->keys() , false ) ) ;
    }

    public function testEveryKeyIsGivenOnceInTheOrderOfTheHashes() :void
    {
        $storage = new DiskStorage( $this->root ) ;

        $keys =
        [
            $this->store( $storage , 'spring fair' ) ,
            $this->store( $storage , 'autumn fair' ) ,
            $this->store( $storage , 'winter fair' ) ,
        ] ;

        $this->store( $storage , 'spring fair' ) ; // the same content : one key

        sort( $keys ) ;

        $this->assertSame( $keys , iterator_to_array( $storage->keys() , false ) ) ;
    }

    public function testWhatIsNotFiledUnderItsHashIsNotAKey() :void
    {
        $storage = new DiskStorage( $this->root ) ;
        $key     = $this->store( $storage , 'spring fair' ) ;

        $directory = dirname( $this->root . '/' . hashPath( $key ) ) ;
        $stranger  = hash( 'sha256' , 'misplaced' ) ;

        file_put_contents( $directory . '/.' . $key . '.0a1b2c3d4e5f' , 'a store in progress' ) ;
        file_put_contents( $directory . '/notes.txt' , 'a file put by hand' ) ;
        file_put_contents( $directory . '/' . $stranger , 'not under its own directories' ) ;
        mkdir( $this->root . '/lost+found' ) ;
        mkdir( $directory . '/' . hash( 'sha256' , 'a directory' ) ) ;

        $this->assertSame( [ $key ] , iterator_to_array( $storage->keys() , false ) ) ;
        $this->assertFalse( $storage->has( $stranger ) , 'what keys() skips, has() does not find' ) ;
    }

    public function testTheKeysAreReadOneAtATime() :void
    {
        $storage = new DiskStorage( $this->root ) ;
        $this->store( $storage , 'spring fair' ) ;

        $this->assertInstanceOf( \Generator::class , $storage->keys() ) ;
    }

    public function testADirectoryThatCannotBeReadIsAnError() :void
    {
        if ( function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 )
        {
            $this->markTestSkipped( 'root reads every directory.' ) ;
        }

        $storage = new DiskStorage( $this->root ) ;
        $key     = $this->store( $storage , 'spring fair' ) ;

        $level = $this->root . '/' . substr( $key , 0 , 2 ) ;
        chmod( $level , 0000 ) ;

        try
        {
            $this->expectException( StorageException::class ) ;

            iterator_to_array( $storage->keys() , false ) ;
        }
        finally
        {
            chmod( $level , 0770 ) ;
        }
    }

    public function testTheMomentAContentWasStored() :void
    {
        $storage = new DiskStorage( $this->root ) ;

        $before = time() ;
        $key    = $this->store( $storage , 'spring fair' ) ;

        $modified = $storage->modified( $key ) ;

        $this->assertIsInt( $modified ) ;
        $this->assertGreaterThanOrEqual( $before , $modified ) ;
        $this->assertLessThanOrEqual( time() , $modified ) ;

        touch( $this->root . '/' . hashPath( $key ) , 1_700_000_000 ) ;

        $this->assertSame( 1_700_000_000 , $storage->modified( $key ) , 'the time of the file, read again' ) ;
    }

    public function testAnEmptyKeyWasNeverStored() :void
    {
        $this->assertNull( new DiskStorage( $this->root )->modified( hash( 'sha256' , 'nothing' ) ) ) ;
    }

    public function testTheMomentOfAKeyThatIsNotAHashIsRefused() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        new DiskStorage( $this->root )->modified( '../../etc/passwd' ) ;
    }

    public function testTheRoomOfTheDisk() :void
    {
        $storage = new DiskStorage( $this->root ) ;

        $free  = $storage->freeBytes() ;
        $total = $storage->totalBytes() ;

        $this->assertIsInt( $free ) ;
        $this->assertIsInt( $total ) ;
        $this->assertGreaterThan( 0 , $total ) ;
        $this->assertGreaterThanOrEqual( 0 , $free ) ;
        $this->assertLessThanOrEqual( $total , $free ) ;
    }
}
