<?php

namespace tests\oihana\files\archive ;

use ZipArchive ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\archive\isOpaqueArchive ;

/**
 * The archives another program may skip without a word, and those anyone sends.
 */
#[CoversFunction( 'oihana\files\archive\isOpaqueArchive' )]
final class IsOpaqueArchiveTest extends TestCase
{
    /**
     * The first bytes of a RAR, and of a 7z.
     */
    private const string RAR   = "Rar!\x1A\x07\x01\x00" ;
    private const string SEVEN = "7z\xBC\xAF\x27\x1C\x00\x04" ;

    /**
     * The word `Hello`, compressed by BZIP2.
     */
    private const string BZIP = '425a68343141592653591a546492000000050000400204a000219a68334d13338bb9229c28480d2a324900' ;

    /**
     * The method of LZMA, that PHP does not always know.
     */
    private const int LZMA = 14 ;

    /**
     * The file each content is written in.
     */
    private string $file ;

    protected function setUp() :void
    {
        $this->file = sys_get_temp_dir() . '/is_opaque_archive_' . bin2hex( random_bytes( 6 ) ) ;
    }

    protected function tearDown() :void
    {
        if ( is_file( $this->file ) )
        {
            unlink( $this->file ) ;
        }
    }

    /**
     * A zip of one file, written byte by byte: it says what the test wants of it.
     *
     * @param string   $content The bytes of the file, as the archive holds them.
     * @param int      $method  The method the file is said to be compressed by.
     * @param int|null $listed  The method in the list at the end; `null`: the same.
     * @param int      $flags   The flags: 1, a password.
     * @param int|null $size    The size the file is said to have; `null`: that of the content.
     * @param int      $crc     What is added to its checksum.
     */
    private static function zip( string $content , int $method = 0 , ?int $listed = null , int $flags = 0 , ?int $size = null , int $crc = 0 ) :string
    {
        $name = 'note.txt' ;
        $head = static fn( int $method ) :string => pack
        (
            'vvvvvVVVvv' , 20 , $flags , $method , 0 , 33 , crc32( $content ) + $crc , strlen( $content ) , $size ?? strlen( $content ) , strlen( $name ) , 0
        ) ;

        $local = "PK\x03\x04" . $head( $method ) . $name . $content ;
        $list  = "PK\x01\x02" . pack( 'v' , 20 ) . $head( $listed ?? $method ) . pack( 'vvvVV' , 0 , 0 , 0 , 0 , 0 ) . $name ;

        return $local . $list . "PK\x05\x06" . pack( 'vvvvVVv' , 0 , 0 , 1 , 1 , strlen( $list ) , strlen( $local ) , 0 ) ;
    }

    /**
     * An archive in archives: `$levels` of them in all.
     */
    private static function nested( string $archive , int $levels ) :string
    {
        for ( $i = 1 ; $i < $levels ; $i++ )
        {
            $archive = self::zip( $archive ) ;
        }

        return $archive ;
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function contents() :array
    {
        $plain = self::zip( 'Hello' ) ;
        $lzma  = self::zip( 'Hello' , self::LZMA ) ;
        $bzip  = (string) hex2bin( self::BZIP ) ;
        $rar   = self::zip( self::RAR . 'x' ) ;

        return
        [
            'a text'                                   => [ 'Hello'                                                                           , false ] ,
            'an empty file'                            => [ ''                                                                                , false ] ,
            'a text that starts as a zip'              => [ 'PKW, the list'                                                                   , false ] ,
            'a zip'                                    => [ $plain                                                                            , false ] ,
            'a zip of an empty file'                   => [ self::zip( '' )                                                                   , false ] ,
            'an empty zip'                             => [ "PK\x05\x06" . str_repeat( "\0" , 18 )                                            , false ] ,
            'a zip in a zip'                           => [ self::nested( $plain , 2 )                                                        , false ] ,
            'zips in all the levels'                   => [ self::nested( $plain , 5 )                                                        , false ] ,
            'zips one level too deep'                  => [ self::nested( $plain , 6 )                                                        , true  ] ,
            'a zip by LZMA'                            => [ $lzma                                                                             , true  ] ,
            'a zip by BZIP2, that PHP may read'        => [ self::zip( $bzip , ZipArchive::CM_BZIP2 , size : 5 , crc : crc32( 'Hello' ) - crc32( $bzip ) ) , true ] ,
            'a zip by LZMA in another'                 => [ self::nested( $lzma , 2 )                                                         , true  ] ,
            'a zip by LZMA, four levels down'          => [ self::nested( $lzma , 5 )                                                         , true  ] ,
            'a zip whose list hides LZMA'              => [ self::zip( 'Hello' , self::LZMA , 0 )                                             , true  ] ,
            'a zip whose file hides LZMA'              => [ self::zip( 'Hello' , 0 , self::LZMA )                                             , true  ] ,
            'a zip that hides LZMA, in another'        => [ self::nested( self::zip( 'Hello' , self::LZMA , 0 ) , 2 )                         , true  ] ,
            'a zip whose file says it is empty'        => [ self::zip( (string) gzdeflate( self::RAR . 'x' ) , ZipArchive::CM_DEFLATE , size : 0 ) , true  ] ,
            'a zip whose zip is cut short'             => [ self::zip( substr( $plain , 0 , -8 ) )                                            , true  ] ,
            'a zip whose zip has a wrong checksum'     => [ self::zip( $plain , crc : 1 )                                                     , false ] ,
            'a zip by LZMA under a wrong checksum'     => [ self::zip( $lzma , crc : 1 )                                                      , true  ] ,
            'a zip cut short'                          => [ substr( $plain , 0 , -8 )                                                         , true  ] ,
            'a zip in parts'                           => [ "PK\x07\x08" . $plain                                                             , true  ] ,
            'a zip with a password'                    => [ self::zip( str_repeat( 'x' , 32 ) , flags : 1 , size : 20 )                       , true  ] ,
            'a RAR'                                    => [ self::RAR . 'x'                                                                   , true  ] ,
            'a RAR in a zip, under another name'       => [ $rar                                                                              , true  ] ,
            'a RAR two zips down'                      => [ self::nested( $rar , 2 )                                                          , true  ] ,
            'a 7z'                                     => [ self::SEVEN . 'x'                                                                 , true  ] ,
            'a 7z in a zip'                            => [ self::zip( self::SEVEN . 'x' )                                                    , true  ] ,
        ] ;
    }

    #[DataProvider( 'contents' )]
    public function testAnArchiveNothingReadsIsTold( string $content , bool $opaque ) :void
    {
        $before = glob( sys_get_temp_dir() . '/opaque_archive_*' ) ;

        file_put_contents( $this->file , $content ) ;

        $this->assertSame( $opaque , isOpaqueArchive( $this->file ) ) ;
        $this->assertSame( $content , file_get_contents( $this->file ) , 'the file is as it was' ) ;
        $this->assertSame( $before , glob( sys_get_temp_dir() . '/opaque_archive_*' ) , 'no copy is left' ) ;
    }

    public function testAnOfficeDocumentWithABookInItIsRead() :void
    {
        $zip = new ZipArchive() ;

        $zip->open( $this->file , ZipArchive::CREATE ) ;
        $zip->addFromString( '[Content_Types].xml'            , '<Types/>' ) ;
        $zip->addEmptyDir  ( 'word' ) ;
        $zip->addFromString( 'word/document.xml'              , str_repeat( '<w:p/>' , 500 ) ) ;
        $zip->addFromString( 'word/embeddings/Worksheet.xlsx' , self::zip( '<workbook/>' ) ) ;
        $zip->close() ;

        $this->assertFalse( isOpaqueArchive( $this->file ) ) ;
        $this->assertTrue ( isOpaqueArchive( $this->file , maxLevels : 1 ) , 'the book is not looked into' ) ;
    }

    public function testAFileFarInTheArchiveIsLookedAt() :void
    {
        $zip = new ZipArchive() ;

        $zip->open( $this->file , ZipArchive::CREATE ) ;
        $zip->addFromString( 'a.txt' , 'Hello' ) ;
        $zip->addFromString( 'b.zip' , self::zip( 'Hello' ) ) ;
        $zip->addFromString( 'c.zip' , self::zip( 'Hello' , self::LZMA ) ) ;
        $zip->close() ;

        $this->assertTrue( isOpaqueArchive( $this->file ) ) ;
    }

    public function testWhatIsTooLargeToBeLookedIntoIsTold() :void
    {
        $inner = self::zip( str_repeat( 'x' , 1000 ) ) ;
        $size  = strlen( $inner ) ;
        $zip   = new ZipArchive() ;

        $zip->open( $this->file , ZipArchive::CREATE ) ;
        $zip->addFromString( 'a.zip' , $inner ) ;
        $zip->addFromString( 'b.zip' , $inner ) ;
        $zip->close() ;

        $this->assertFalse( isOpaqueArchive( $this->file , maxBytes   : 2 * $size     ) , 'both, to the byte' ) ;
        $this->assertTrue ( isOpaqueArchive( $this->file , maxBytes   : 2 * $size - 1 ) , 'all together' ) ;
        $this->assertFalse( isOpaqueArchive( $this->file , maxEntries : 4             ) , 'two files, and one in each' ) ;
        $this->assertTrue ( isOpaqueArchive( $this->file , maxEntries : 3             ) ) ;
    }

    public function testAMissingFileIsNotOpaque() :void
    {
        $this->assertFalse( isOpaqueArchive( $this->file ) ) ;
        $this->assertFalse( isOpaqueArchive( sys_get_temp_dir() ) , 'nor is a directory' ) ;
    }
}
