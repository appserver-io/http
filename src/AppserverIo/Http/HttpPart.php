<?php

/**
 * \AppserverIo\Http\HttpPart
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is available through the world-wide-web at this URL:
 * http://opensource.org/licenses/osl-3.0.php
 *
 * PHP version 5
 *
 * @author    Johann Zelger <jz@appserver.io>
 * @copyright 2015 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io/http
 * @link      https://www.appserver.io
 */

namespace AppserverIo\Http;

use AppserverIo\Psr\HttpMessage\PartInterface;

/**
 * A http part implementation.
 *
 * @author    Johann Zelger <jz@appserver.io>
 * @copyright 2015 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io/http
 * @link      https://www.appserver.io
 */

class HttpPart implements PartInterface
{

    /**
     * Holds input stream file pointer
     *
     * @var resource a file pointer resource on success, or false on error.
     */
    protected $inputStream;

    /**
     * The name of the part
     *
     * @var string
     */
    protected $name;

    /**
     * Hold the orig filename given in multipart header
     *
     * @var string
     */
    protected $filename;

    /**
     * Holds the header information as array
     *
     * @var array
     */
    protected $headers = array();

    /**
     * Holds  the number of bytes written to inputStream
     *
     * @var int
     */
    protected $size = 0;

    /**
     * Initiates a http form part object
     *
     * @param string $streamWrapper The stream wrapper to use per default temp stream wrapper
     * @param int    $maxMemory     MaxMemory in bytes per default to 5 MB.
     *
     * @throws \Exception
     */
    public function __construct($streamWrapper = self::STREAM_WRAPPER_TEMP, $maxMemory = 5242880)
    {
        // init inputStream
        if (!$this->inputStream = @fopen($streamWrapper . '/maxmemory:' . $maxMemory, 'r+')) {
            throw new \Exception();
        }
    }

    /**
     * Factory method to get a new instance of self
     *
     * @param string $streamWrapper The stream wrapper to init
     * @param int    $maxMemory     The memory limit for upload
     *
     * @return HttpPart|null
     *
     * @throws \Exception
     */
    public function getInstance($streamWrapper = self::STREAM_WRAPPER_TEMP, $maxMemory = 5242880)
    {
        $instance = null;
        try {
            $instance = new self($streamWrapper, $maxMemory);
        } catch (\Throwable $e) {
            throw $e;
        }
        return $instance;
    }

    /**
     * Puts content to input stream.
     *
     * @param string $content The content as string
     *
     * @return void
     * @throws \Exception
     */
    public function putContent($content)
    {
        // check if size do not exceed upload max filesize
        if ($this->getUploadMaxFileSize() < strlen($content)) {
            // throw 500 server error
            throw new \Exception(sprintf("Upload max filesize '%s' exceeded", $this->getUploadMaxFileSize(false)), 500);
        }
        // write to io stream
        $this->size = fwrite($this->inputStream, $content);
        // rewind file pointer
        rewind($this->inputStream);
    }

    /**
     * Gets the content of this part as an InputStream
     *
     * @return resource The content of this part as an InputStream
     */
    public function getInputStream()
    {
        return $this->inputStream;
    }

    /**
     * Gets the content type of this part.
     *
     * @return string The content type of this part.
    */
    public function getContentType()
    {
        return $this->getHeader(HttpProtocol::HEADER_CONTENT_TYPE);
    }

    /**
     * Sets the orig form filename
     *
     * @param string $filename The file's name
     *
     * @return void
     */
    public function setFilename($filename)
    {
        $this->filename = $filename;
    }

    /**
     * Gets the orig firm filename
     *
     * @return string The file's name
     */
    public function getFilename()
    {
        return $this->filename;
    }

    /**
     * Sets the name of the part
     *
     * @param string $name The part's name
     *
     * @return void
     */
    public function setName($name)
    {
        $this->name = $name;
    }

    /**
     * Adds header information to the part
     *
     * @param string $name  The header name
     * @param string $value The header value for given name
     *
     * @return void
     */
    public function addHeader($name, $value)
    {
        $this->headers[$name] = $value;
    }

    /**
     * Gets the name of this part
     *
     * @return string The name of this part as a String
    */
    public function getName()
    {
        return $this->name;
    }

    /**
     * Returns the size of this file.
     *
     * @return int The size of this part, in bytes.
    */
    public function getSize()
    {
        return $this->size;
    }

    /**
     * A convenience method to write this uploaded item to disk.
     *
     * @param string $fileName The name of the file to which the stream will be written.
     *
     * @return void
    */
    public function write($fileName)
    {
        return file_put_contents(
            $fileName,
            $this->getInputStream()
        );
    }

    /**
     * Deletes the underlying storage for a file item, including deleting any associated temporary disk file.
     *
     * @return void
    */
    public function delete()
    {
        fclose($this->inputStream);
    }

    /**
     * Returns the value of the specified mime header as a String.
     * If the Part did not include a header of the specified name, this method returns null.
     * If there are multiple headers with the same name, this method returns the first header in the part.
     * The header name is case insensitive. You can use this method with any request header.
     *
     * @param string $name a String specifying the header name
     *
     * @return string The headers value for given name
     */
    public function getHeader($name)
    {
        if (array_key_exists($name, $this->headers)) {
            return $this->headers[$name];
        }
    }

    /**
     * Gets the values of the Part header with the given name.
     *
     * @param string $name the header name whose values to return
     *
     * @return array
    */
    public function getHeaders($name = null)
    {
        if (is_null($name)) {
            return $this->headers;
        } else {
            return $this->getHeader($name);
        }
    }

    /**
     * Gets the header names of this Part.
     *
     * @return array
    */
    public function getHeaderNames()
    {
        return array_keys($this->headers);
    }
    
    /**
     * Returns upload_max_filesize in bytes if flag is not false
     *
     * @param boolean $asBytes If the return value should be bytes or string formated unit as given in ini
     *
     * @return int|string
     */
    public function getUploadMaxFileSize($asBytes = true)
    {
        $uploadMaxFilesizeIniValue = ini_get('upload_max_filesize');
        if ($asBytes === true) {
            $ini_v = trim($uploadMaxFilesizeIniValue);
            $s = array('g'=> 1<<30, 'm' => 1<<20, 'k' => 1<<10);
            return intval($ini_v) * ($s[strtolower(substr($ini_v, -1))] ?: 1);
        }
        return $uploadMaxFilesizeIniValue;
    }

    /**
     * Passes the content instead of the stream, as each thread needs a stream of its own.
     *
     * @return array The data to pass to another thread
     */
    public function __serialize(): array
    {
        $data = get_object_vars($this);
        $data['inputStream'] = is_resource($this->inputStream) ? stream_get_contents($this->inputStream, -1, 0) : '';
        return $data;
    }

    /**
     * Restores the part with a new stream.
     *
     * @param array $data The data returned by __serialize()
     *
     * @return void
     */
    public function __unserialize(array $data): void
    {
        $content = $data['inputStream'];
        unset($data['inputStream']);
        foreach ($data as $name => $value) {
            $this->$name = $value;
        }
        $this->__construct();
        if ($content !== '') {
            $this->putContent($content);
        }
    }
}
