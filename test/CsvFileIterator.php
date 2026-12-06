<?php
namespace Wamania\Snowball\Tests;

class CsvFileIterator implements \Iterator
{
    protected $file;
    protected $key = 0;
    protected $current;

    public function __construct($file)
    {
        if (! ($this->file = fopen($file, 'r'))) {
            die('Can\'t open file '.$this->file)."\n";
        }
    }

    public function __destruct()
    {
        fclose($this->file);
    }

    #[\ReturnTypeWillChange]
    public function rewind()
    {
        rewind($this->file);
        $this->current = $this->readRow();
        $this->key = 0;
    }

    #[\ReturnTypeWillChange]
    public function valid()
    {
        return $this->current !== null;
    }

    #[\ReturnTypeWillChange]
    public function key()
    {
        return $this->key;
    }

    #[\ReturnTypeWillChange]
    public function current()
    {
        return $this->current;
    }

    #[\ReturnTypeWillChange]
    public function next()
    {
        $this->current = $this->readRow();
        $this->key++;
    }

    /**
     * Reads the next "word stem" row, or returns null at the end of the file.
     * Checking the read result instead of feof() also handles a last line without trailing newline.
     */
    private function readRow()
    {
        $line = fgets($this->file);
        if ($line === false) {
            return null;
        }

        $current = explode(' ', $line);
        $current = array_filter($current);
        $current = array_values($current);

        return array_map('trim', $current);
    }
}
