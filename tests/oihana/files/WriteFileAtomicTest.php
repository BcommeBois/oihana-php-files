<?php

namespace tests\oihana\files ;

use Generator;
use RuntimeException;

use PHPUnit\Framework\TestCase;

use oihana\files\exceptions\DirectoryException;
use oihana\files\exceptions\FileException;

use function oihana\files\deleteDirectory;
use function oihana\files\makeDirectory;
use function oihana\files\writeFileAtomic;

class WriteFileAtomicTest extends TestCase
{
    private string $tmpDir;

    /**
     * @throws DirectoryException
     */
    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/write_file_atomic_' . uniqid();
        makeDirectory( $this->tmpDir );
    }

    /**
     * @throws DirectoryException
     */
    protected function tearDown(): void
    {
        deleteDirectory( $this->tmpDir );
    }

    /**
     * @throws FileException
     * @throws DirectoryException
     */
    public function testWritesContentAndReturnsPath(): void
    {
        $file = $this->tmpDir . '/config.json';

        $this->assertSame( $file , writeFileAtomic( $file , '{"a":1}' ) );
        $this->assertStringEqualsFile( $file , '{"a":1}' );
    }

    /**
     * @throws FileException
     * @throws DirectoryException
     */
    public function testCreatesMissingParentDirectory(): void
    {
        $file = $this->tmpDir . '/nested/deep/data.txt';

        writeFileAtomic( $file , 'payload' );
        $this->assertFileExists( $file );
    }

    /**
     * @throws FileException
     * @throws DirectoryException
     */
    public function testOverwritesAnExistingFile(): void
    {
        $file = $this->tmpDir . '/data.txt';
        file_put_contents( $file , 'old' );

        writeFileAtomic( $file , 'new' );
        $this->assertStringEqualsFile( $file , 'new' );
    }

    /**
     * @throws FileException
     * @throws DirectoryException
     */
    public function testAppliesCustomPermissions(): void
    {
        if ( strtoupper( substr( PHP_OS , 0 , 3 ) ) === 'WIN' )
        {
            $this->markTestSkipped( 'Permission tests are not reliable on Windows.' );
        }

        $file = $this->tmpDir . '/secret.txt';

        writeFileAtomic( $file , 'data' , 0600 );
        $this->assertSame( 0600 , fileperms( $file ) & 0777 );
    }

    /**
     * @throws FileException
     * @throws DirectoryException
     */
    public function testLeavesNoTemporaryFileBehind(): void
    {
        $file = $this->tmpDir . '/clean.txt';

        writeFileAtomic( $file , 'data' );

        $entries = array_values( array_diff( scandir( $this->tmpDir ) , [ '.' , '..' ] ) );
        $this->assertSame( [ 'clean.txt' ] , $entries );
    }

    /**
     * @throws FileException
     * @throws DirectoryException
     */
    public function testWritesThePiecesOneAfterTheOther(): void
    {
        $file   = $this->tmpDir . '/pieces.txt';
        $pieces = static function() : Generator
        {
            yield 'one ' ;
            yield '' ;
            yield 'two' ;
        } ;

        writeFileAtomic( $file , $pieces() , 0600 );

        $this->assertStringEqualsFile( $file , 'one two' );
        $this->assertSame( [ 'pieces.txt' ] , $this->entries() );

        writeFileAtomic( $file , [ 'three' , ' four' ] );

        $this->assertStringEqualsFile( $file , 'three four' );
    }

    /**
     * Without a piece, the file is there and holds nothing.
     *
     * @throws FileException
     * @throws DirectoryException
     */
    public function testWritesAnEmptyFile(): void
    {
        writeFileAtomic( $this->tmpDir . '/text.txt'   , '' );
        writeFileAtomic( $this->tmpDir . '/pieces.txt' , [] );

        $this->assertStringEqualsFile( $this->tmpDir . '/text.txt'   , '' );
        $this->assertStringEqualsFile( $this->tmpDir . '/pieces.txt' , '' );
    }

    /**
     * @throws FileException
     * @throws DirectoryException
     */
    public function testKeepsThePreviousFileWhenThePiecesStop(): void
    {
        $file = $this->tmpDir . '/data.txt';
        file_put_contents( $file , 'old' );

        $pieces = static function() : Generator
        {
            yield 'half' ;

            throw new RuntimeException( 'The source is gone.' ) ;
        } ;

        try
        {
            writeFileAtomic( $file , $pieces() );
            $this->fail( 'The exception of the pieces is thrown again.' );
        }
        catch ( RuntimeException $exception )
        {
            $this->assertSame( 'The source is gone.' , $exception->getMessage() );
        }

        $this->assertStringEqualsFile( $file , 'old' );
        $this->assertSame( [ 'data.txt' ] , $this->entries() );
    }

    /**
     * A long content is not read by anyone else before it is whole and has its permissions.
     *
     * @throws FileException
     * @throws DirectoryException
     */
    public function testTheTemporaryFileIsReadByItsOwnerOnly(): void
    {
        if ( strtoupper( substr( PHP_OS , 0 , 3 ) ) === 'WIN' )
        {
            $this->markTestSkipped( 'Permission tests are not reliable on Windows.' );
        }

        $file        = $this->tmpDir . '/public.txt';
        $name        = null;
        $permissions = null;

        $pieces = function() use ( &$name , &$permissions ) : Generator
        {
            yield 'data' ;

            $name        = $this->entries()[ 0 ] ;
            $permissions = fileperms( $this->tmpDir . '/' . $name ) & 0777 ;
        } ;

        writeFileAtomic( $file , $pieces() );

        $this->assertStringStartsWith( '.public.txt.' , (string) $name );
        $this->assertSame( 0600 , $permissions );
        $this->assertSame( 0644 , fileperms( $file ) & 0777 );
    }

    /**
     * A disk without room writes a part of a content, and says so by the number of bytes only.
     *
     * @throws DirectoryException
     */
    public function testRefusesAContentWrittenInPart(): void
    {
        $disk = new class
        {
            /**
             * @var array<string,string>
             */
            public static array $files = [] ;

            public mixed $context = null ;

            private string $path = '' ;

            public function mkdir( string $path ) :bool
            {
                return true ;
            }

            public function rename( string $from , string $to ) :bool
            {
                self::$files[ $to ] = self::$files[ $from ] ;

                unset( self::$files[ $from ] ) ;

                return true ;
            }

            public function stream_close() :void
            {
            }

            public function stream_metadata( string $path , int $option , mixed $value ) :bool
            {
                return true ;
            }

            public function stream_open( string $path ) :bool
            {
                $this->path           = $path ;
                self::$files[ $path ] = '' ;

                return true ;
            }

            public function stream_write( string $data ) :int
            {
                $kept = substr( $data , 0 , max( 0 , 6 - strlen( self::$files[ $this->path ] ) ) ) ;

                self::$files[ $this->path ] .= $kept ;

                return strlen( $kept ) ;
            }

            public function unlink( string $path ) :bool
            {
                unset( self::$files[ $path ] ) ;

                return true ;
            }

            /**
             * @return array{mode: int}
             */
            public function url_stat( string $path ) :array
            {
                return [ 'mode' => 0040755 ] ;
            }
        } ;

        stream_wrapper_register( 'fulldisk' , $disk::class );

        try
        {
            foreach ( [ 'too long' , [ 'four' , 'four' ] ] as $content )
            {
                try
                {
                    writeFileAtomic( 'fulldisk://root/data.txt' , $content );
                    $this->fail( 'A content written in part is refused.' );
                }
                catch ( FileException $exception )
                {
                    $this->assertStringContainsString( 'temporary file' , $exception->getMessage() );
                }

                $this->assertSame( [] , $disk::$files );
            }
        }
        finally
        {
            stream_wrapper_unregister( 'fulldisk' );
        }
    }

    /**
     * @throws DirectoryException
     */
    public function testRefusesToReplaceADirectory(): void
    {
        mkdir( $this->tmpDir . '/taken' );

        try
        {
            writeFileAtomic( $this->tmpDir . '/taken' , 'data' );
            $this->fail( 'A directory is not replaced.' );
        }
        catch ( FileException $exception )
        {
            $this->assertStringContainsString( 'atomically' , $exception->getMessage() );
        }

        $this->assertSame( [ 'taken' ] , $this->entries() );
    }

    public function testThrowsWhenTemporaryWriteFails(): void
    {
        if ( strtoupper( substr( PHP_OS , 0 , 3 ) ) === 'WIN' )
        {
            $this->markTestSkipped( 'Permission tests are not reliable on Windows.' );
        }

        $readOnly = $this->tmpDir . '/readonly';
        mkdir( $readOnly , 0555 );

        try
        {
            $this->expectException( FileException::class );
            $this->expectExceptionMessage( 'temporary file' );
            writeFileAtomic( $readOnly . '/file.txt' , 'data' );
        }
        finally
        {
            @chmod( $readOnly , 0755 );
        }
    }

    /**
     * The names of what the directory holds, the hidden files included.
     *
     * @return list<string>
     */
    private function entries(): array
    {
        return array_values( array_diff( scandir( $this->tmpDir ) , [ '.' , '..' ] ) );
    }
}
