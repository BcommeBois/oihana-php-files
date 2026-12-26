<?php

namespace oihana\files\archive\zip ;

use Closure ;
use Countable ;
use DateTimeImmutable ;
use DateTimeInterface ;
use Generator ;
use InvalidArgumentException ;

use oihana\enums\Char ;
use oihana\files\exceptions\FileException ;

/**
 * A zip archive made while it is read : given piece by piece, never written on the disk nor held in memory.
 *
 * Where {@see zip()} writes the whole archive in a file, this one is sent as it is made : a response of many files
 * starts at once, and leaves nothing to remove when the reader goes away. Its pieces are written in a file by
 * {@see \oihana\files\writeFileAtomic()}, whatever the size of the contents.
 *
 * - An entry has the name given, whatever the name of its file : the content comes from a closure that opens it, so from
 *   a file, a {@see \oihana\files\storage\Storage}, or any stream.
 * - The contents are **stored, not compressed** : photos, videos and PDF already are. {@see size()} is therefore known
 *   before the first byte, for a `Content-Length`.
 * - A content made only when its turn comes — a smaller copy of an image — may leave its size out : the archive starts
 *   without waiting for it, and {@see size()} is then unknown.
 * - Each content is read **twice** : for its CRC-32, which comes before it in the archive, then to be given. The archive
 *   needs no trailing descriptor, which some readers refuse on a stored entry.
 * - A content that is not the size said, or that changes between the two readings, stops the archive : a
 *   {@see FileException}, rather than an archive with a wrong file in it.
 * - The archive has the original format, not ZIP64 : {@see self::MAX_BYTES} and {@see self::MAX_ENTRIES} at most.
 *
 * @example
 * ```php
 * use oihana\files\archive\zip\ZipStream ;
 *
 * $zip = new ZipStream() ;
 *
 * $zip->addFile( 'Photos/deck.jpg' , fn() => $storage->open( $key ) , $storage->size( $key ) ) ;
 * $zip->addFile( 'plan.pdf' , fn() => fopen( '/srv/plan.pdf' , 'rb' ) , filesize( '/srv/plan.pdf' ) ) ;
 * $zip->addDirectory( 'Empty' ) ;
 *
 * header( 'Content-Type: application/zip' ) ;
 * header( 'Content-Length: ' . $zip->size() ) ;
 *
 * foreach ( $zip->chunks() as $chunk )
 * {
 *     echo $chunk ;
 * }
 * ```
 *
 * @package oihana\files\archive\zip
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
final class ZipStream implements Countable
{
    /**
     * Creates an empty archive.
     *
     * @param int $chunkSize The bytes read at once from a content.
     *
     * @throws InvalidArgumentException When it is not positive.
     */
    public function __construct( private readonly int $chunkSize = self::DEFAULT_CHUNK_SIZE )
    {
        if ( $chunkSize < 1 )
        {
            throw new InvalidArgumentException( sprintf( 'A content is read by one byte at least, %d given.' , $chunkSize ) ) ;
        }
    }

    /**
     * The bytes read at once from a content, by default.
     */
    public const int DEFAULT_CHUNK_SIZE = 65536 ;

    /**
     * The most bytes of an archive that is not ZIP64.
     */
    public const int MAX_BYTES = 0xFFFFFFFE ;

    /**
     * The most entries of an archive that is not ZIP64.
     */
    public const int MAX_ENTRIES = 0xFFFE ;

    /**
     * The most bytes of the name of an entry.
     */
    public const int MAX_NAME_LENGTH = 0xFFFF ;

    /**
     * The attributes of a directory : `drwxr-xr-x`, and the flag of a directory of MS-DOS.
     */
    private const int ATTRIBUTES_DIRECTORY = ( 0o040755 << 16 ) | 0x10 ;

    /**
     * The attributes of a file : `-rw-r--r--`.
     */
    private const int ATTRIBUTES_FILE = 0o100644 << 16 ;

    /**
     * The bytes of the record of an entry in the central directory, without its name.
     */
    private const int CENTRAL_LENGTH = 46 ;

    /**
     * The algorithm of the CRC-32 of a zip archive.
     */
    private const string CRC = 'crc32b' ;

    /**
     * The bytes of the record that ends an archive.
     */
    private const int END_LENGTH = 22 ;

    /**
     * The flag of a name in UTF-8.
     */
    private const int FLAG_UTF8 = 0x0800 ;

    /**
     * The bytes of the header of an entry, without its name.
     */
    private const int LOCAL_LENGTH = 30 ;

    /**
     * The version that made the archive : 2.0, on Unix — what gives their meaning to the attributes.
     */
    private const int MADE_BY = ( 3 << 8 ) | self::VERSION ;

    /**
     * The signature of the record of an entry in the central directory.
     */
    private const int SIGNATURE_CENTRAL = 0x02014B50 ;

    /**
     * The signature of the record that ends an archive.
     */
    private const int SIGNATURE_END = 0x06054B50 ;

    /**
     * The signature of the header of an entry.
     */
    private const int SIGNATURE_LOCAL = 0x04034B50 ;

    /**
     * The version a reader needs : 2.0, the first with directories.
     */
    private const int VERSION = 20 ;

    /**
     * The entries, by name.
     *
     * @var array<string,array{name: string, open: (Closure():mixed)|null, size: int|null, time: int, date: int}>
     */
    private array $entries = [] ;

    /**
     * The bytes of the archive, so far : those of the contents without a size left out.
     */
    private int $size = self::END_LENGTH ;

    /**
     * Whether the size of every content is known.
     */
    private bool $sized = true ;

    /**
     * Adds a directory. The directories of a file need none : this one keeps a directory with nothing in it.
     *
     * @param string                 $name     Its name in the archive, `/` between the directories.
     * @param DateTimeInterface|null $modified Its date ; now when null.
     *
     * @return $this
     *
     * @throws FileException            When the archive would be too large.
     * @throws InvalidArgumentException When the name is refused, or already taken.
     */
    public function addDirectory( string $name , ?DateTimeInterface $modified = null ) :self
    {
        return $this->add( rtrim( $name , Char::SLASH ) , true , null , 0 , $modified ) ;
    }

    /**
     * Adds a file. Nothing is read before {@see chunks()}.
     *
     * @param string                 $name     Its name in the archive, `/` between the directories.
     * @param Closure():mixed        $open     Opens its content : a new stream each time, read from its start, then closed.
     * @param int|null               $size     The bytes of its content ; null when they are known only once it is opened.
     * @param DateTimeInterface|null $modified Its date ; now when null. An archive keeps the hour as it is written, without
     *                                         its timezone, to two seconds, from 1980 on.
     *
     * @return $this
     *
     * @throws FileException            When the archive would be too large.
     * @throws InvalidArgumentException When the name is refused, or already taken, or the size negative.
     */
    public function addFile( string $name , Closure $open , ?int $size = null , ?DateTimeInterface $modified = null ) :self
    {
        if ( $size !== null && $size < 0 )
        {
            throw new InvalidArgumentException( sprintf( 'The size of the entry "%s" is negative.' , $name ) ) ;
        }

        return $this->add( $name , false , $open , $size , $modified ) ;
    }

    /**
     * Gives the archive, piece by piece. The archive may be read again : each reading opens the contents anew.
     *
     * @return Generator<int,string>
     *
     * @throws FileException When a content cannot be read, is not of the size said, or changes while it is read, or when the
     *                       contents without a size make the archive too large. What was already given is then no archive.
     */
    public function chunks() :Generator
    {
        $central = [] ;
        $offset  = 0 ;
        $total   = $this->size ;

        foreach ( $this->entries as $entry )
        {
            [ $crc , $size ] = $entry[ 'open' ] === null ? [ 0 , 0 ] : self::checksum( $entry[ 'name' ] , $entry[ 'open' ] , $entry[ 'size' ] ) ;

            $total += $entry[ 'size' ] === null ? $size : 0 ;

            if ( $total > self::MAX_BYTES )
            {
                throw self::tooLarge( $entry[ 'name' ] ) ;
            }

            $fields = pack
            (
                'vvvvvVVVvv' ,
                self::VERSION ,
                self::FLAG_UTF8 ,
                0 , // stored
                $entry[ 'time' ] ,
                $entry[ 'date' ] ,
                $crc ,
                $size ,
                $size ,
                strlen( $entry[ 'name' ] ) ,
                0   // no extra field
            ) ;

            yield pack( 'V' , self::SIGNATURE_LOCAL ) . $fields . $entry[ 'name' ] ;

            if ( $entry[ 'open' ] !== null )
            {
                yield from $this->content( $entry[ 'name' ] , $entry[ 'open' ] , $size , $crc ) ;
            }

            $central[] = pack( 'Vv' , self::SIGNATURE_CENTRAL , self::MADE_BY )
                       . $fields
                       . pack( 'vvvVV' , 0 , 0 , 0 , $entry[ 'open' ] === null ? self::ATTRIBUTES_DIRECTORY : self::ATTRIBUTES_FILE , $offset )
                       . $entry[ 'name' ] ;

            $offset += self::LOCAL_LENGTH + strlen( $entry[ 'name' ] ) + $size ;
        }

        $directory = implode( Char::EMPTY , $central ) ;
        $count     = count( $central ) ;

        yield $directory . pack( 'VvvvvVVv' , self::SIGNATURE_END , 0 , 0 , $count , $count , strlen( $directory ) , $offset , 0 ) ;
    }

    /**
     * The number of entries, the directories added included.
     *
     * @return int
     */
    public function count() :int
    {
        return count( $this->entries ) ;
    }

    /**
     * The bytes of the whole archive, known before it is read.
     *
     * @return int|null Null when a content was added without its size.
     */
    public function size() :?int
    {
        return $this->sized ? $this->size : null ;
    }

    /**
     * Adds an entry.
     *
     * @param string                   $name      Its name, without a trailing slash.
     * @param bool                     $directory Whether it is a directory.
     * @param (Closure():mixed)|null   $open      Opens its content ; null for a directory.
     * @param int|null                 $size      The bytes of its content ; null when they are not known yet.
     * @param DateTimeInterface|null   $modified  Its date ; now when null.
     *
     * @return $this
     *
     * @throws FileException
     * @throws InvalidArgumentException
     */
    private function add( string $name , bool $directory , ?Closure $open , ?int $size , ?DateTimeInterface $modified ) :self
    {
        self::assertName( $name ) ;

        if ( isset( $this->entries[ $name ] ) )
        {
            throw new InvalidArgumentException( sprintf( 'The archive already has an entry "%s".' , $name ) ) ;
        }

        $written = $directory ? $name . Char::SLASH : $name ;
        $total   = $this->size + self::LOCAL_LENGTH + self::CENTRAL_LENGTH + 2 * strlen( $written ) + ( $size ?? 0 ) ;

        if ( $total > self::MAX_BYTES || count( $this->entries ) >= self::MAX_ENTRIES )
        {
            throw self::tooLarge( $name ) ;
        }

        [ $time , $date ] = self::moment( $modified ?? new DateTimeImmutable() ) ;

        $this->entries[ $name ] = [ 'name' => $written , 'open' => $open , 'size' => $size , 'time' => $time , 'date' => $date ] ;
        $this->size             = $total ;
        $this->sized            = $this->sized && $size !== null ;

        return $this ;
    }

    /**
     * Asserts that a name stays in the directory the archive is extracted in, and is read the same everywhere.
     *
     * @param string $name The name.
     *
     * @return void
     *
     * @throws InvalidArgumentException When it is empty, too long, not in UTF-8, absolute, or holds a part that is empty,
     *                                  `.` or `..`, a backslash or a control character.
     */
    private static function assertName( string $name ) :void
    {
        $refused = strlen( $name ) >= self::MAX_NAME_LENGTH
            || !mb_check_encoding( $name , 'UTF-8' )
            || preg_match( '/[\x00-\x1F\x7F\\\\]|^[A-Za-z]:/' , $name ) === 1
            || array_intersect( explode( Char::SLASH , $name ) , [ Char::EMPTY , '.' , '..' ] ) !== [] ;

        if ( $refused )
        {
            throw new InvalidArgumentException( sprintf( 'The archive refuses the name "%s".' , $name ) ) ;
        }
    }

    /**
     * Reads the CRC-32 of a content, and its size.
     *
     * @param string          $name The name of the entry.
     * @param Closure():mixed $open Opens its content.
     * @param int|null        $size The bytes it must have ; null when they are not known yet.
     *
     * @return array{0: int, 1: int} The CRC-32, then the bytes read.
     *
     * @throws FileException When it cannot be read, or is not of that size.
     */
    private static function checksum( string $name , Closure $open , ?int $size ) :array
    {
        $stream = self::stream( $name , $open ) ;

        try
        {
            $hash = hash_init( self::CRC ) ;
            $read = hash_update_stream( $hash , $stream ) ;
        }
        finally
        {
            fclose( $stream ) ;
        }

        if ( $size !== null && $read !== $size )
        {
            throw new FileException( sprintf( 'The content of the entry "%s" has %d bytes, not %d.' , $name , $read , $size ) ) ;
        }

        return [ (int) hexdec( hash_final( $hash ) ) , $read ] ;
    }

    /**
     * Gives a content, piece by piece, and checks that it is still the one whose CRC-32 was written.
     *
     * @param string          $name The name of the entry.
     * @param Closure():mixed $open Opens its content.
     * @param int             $size The bytes it must have.
     * @param int             $crc  The CRC-32 it must have.
     *
     * @return Generator<int,string>
     *
     * @throws FileException When it cannot be read, or has changed.
     */
    private function content( string $name , Closure $open , int $size , int $crc ) :Generator
    {
        $stream = self::stream( $name , $open ) ;

        try
        {
            $hash = hash_init( self::CRC ) ;
            $left = $size ;

            while ( $left > 0 )
            {
                $chunk = fread( $stream , max( 1 , min( $left , $this->chunkSize ) ) ) ;

                if ( $chunk === false || $chunk === Char::EMPTY )
                {
                    break ;
                }

                hash_update( $hash , $chunk ) ;

                $left -= strlen( $chunk ) ;

                yield $chunk ;
            }
        }
        finally
        {
            fclose( $stream ) ;
        }

        if ( $left !== 0 || (int) hexdec( hash_final( $hash ) ) !== $crc )
        {
            throw new FileException( sprintf( 'The content of the entry "%s" has changed while the archive was made.' , $name ) ) ;
        }
    }

    /**
     * Writes a date as an archive keeps it.
     *
     * @param DateTimeInterface $date The date.
     *
     * @return array{0: int, 1: int} The time, then the day.
     */
    private static function moment( DateTimeInterface $date ) :array
    {
        [ $year , $month , $day , $hour , $minute , $second ] = array_map( intval( ... ) , explode( Char::SPACE , $date->format( 'Y n j G i s' ) ) ) ;

        return match ( true )
        {
            $year < 1980 => [ 0 , ( 1 << 5 ) | 1 ] ,
            $year > 2107 => [ ( 23 << 11 ) | ( 59 << 5 ) | 29 , ( 127 << 9 ) | ( 12 << 5 ) | 31 ] ,
            default      => [ ( $hour << 11 ) | ( $minute << 5 ) | intdiv( $second , 2 ) , ( ( $year - 1980 ) << 9 ) | ( $month << 5 ) | $day ] ,
        } ;
    }

    /**
     * Opens a content.
     *
     * @param string          $name The name of the entry.
     * @param Closure():mixed $open Opens its content.
     *
     * @return resource
     *
     * @throws FileException When what is opened is not a stream.
     */
    private static function stream( string $name , Closure $open ) :mixed
    {
        $stream = $open() ;

        if ( !is_resource( $stream ) )
        {
            throw new FileException( sprintf( 'The content of the entry "%s" cannot be opened.' , $name ) ) ;
        }

        return $stream ;
    }

    /**
     * Makes the error of an archive that is too large.
     *
     * @param string $name The name of the entry it cannot hold.
     *
     * @return FileException
     */
    private static function tooLarge( string $name ) :FileException
    {
        return new FileException( sprintf( 'The archive cannot hold "%s" : %d bytes and %d entries at most.' , $name , self::MAX_BYTES , self::MAX_ENTRIES ) ) ;
    }
}
