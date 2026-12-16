<?php

namespace oihana\files\storage ;

use InvalidArgumentException ;

use oihana\files\exceptions\StorageException ;

/**
 * A place that keeps the content of files under a key, and gives it back.
 *
 * The key is the SHA-256 hash of the content (see {@see hashPath()}) : two files of the same content share
 * one stored copy, and a stored content is never modified — what is put under a key stays as it is until
 * the key is deleted. A storage does not check that the key is the hash of the file it receives : the
 * caller computed it before, and a storage does not read a large file twice for nothing.
 *
 * The first driver is {@see DiskStorage}. Another place — an object storage, a remote server — is one
 * more class behind this interface, and nothing that uses it changes.
 *
 * @package oihana\files\storage
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
interface Storage
{
    /**
     * Removes the content of a key.
     *
     * @param string $key The SHA-256 hash of the content.
     *
     * @return bool `true` when the content was removed, `false` when the key held nothing.
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     * @throws StorageException         When the content exists and cannot be removed.
     */
    public function delete( string $key ) :bool ;

    /**
     * Indicates whether a key holds a content.
     *
     * @param string $key The SHA-256 hash of the content.
     *
     * @return bool
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     */
    public function has( string $key ) :bool ;

    /**
     * Opens the content of a key, for reading.
     *
     * @param string $key The SHA-256 hash of the content.
     *
     * @return resource A stream opened in binary read mode ; the caller closes it.
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     * @throws StorageException         When the key holds nothing, or its content cannot be opened.
     */
    public function open( string $key ) :mixed ;

    /**
     * Returns the local path of the content of a key.
     *
     * A web server can send a file from its path without the application reading it ; a storage that keeps
     * no local file — an object storage — answers `null`.
     *
     * @param string $key The SHA-256 hash of the content.
     *
     * @return string|null The absolute path, or `null` when the key holds nothing or the storage keeps no local file.
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     */
    public function path( string $key ) :?string ;

    /**
     * Stores a copy of a file under a key.
     *
     * The file given is neither moved nor removed : the caller created it, the caller removes it. A key that
     * already holds a content is left as it is.
     *
     * @param string $key  The SHA-256 hash of the content of the file.
     * @param string $file The path of the file to store.
     *
     * @return bool `true` when the file was stored, `false` when the key already held a content.
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     * @throws StorageException         When the file cannot be read, or cannot be stored.
     */
    public function put( string $key , string $file ) :bool ;

    /**
     * Returns the size of the content of a key.
     *
     * @param string $key The SHA-256 hash of the content.
     *
     * @return int The size in bytes.
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     * @throws StorageException         When the key holds nothing.
     */
    public function size( string $key ) :int ;
}
