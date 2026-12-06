<?php
namespace Wamania\Snowball\Tests;

class CsvFileIterator implements \Iterator
{
    protected $file;
    protected $key = 0;
    protected $current;

    public function __construct($file)
    {
        $handle = @fopen($file, 'r');
        if ($handle === false) {
            throw new \RuntimeException(sprintf('Can\'t open file %s', $file));
        }

        $this->file = $handle;
    }

    public function __destruct()
    {
        fclose($this->file);
    }

    #[\ReturnTypeWillChange]
    public function rewind()
    {
        rewind($this->file);
        //$this->current = fgetcsv($this->file, null, "\t");
        $line = fgets($this->file);
        $current = explode(' ', $line);
        $current = array_filter($current);
        $current = array_values($current);
        $current = array_map('trim', $current);
        $this->current = $current;
        $this->key = 0;
    }

    #[\ReturnTypeWillChange]
    public function valid()
    {
        return !feof($this->file);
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
        $line = fgets($this->file);
        $current = explode(' ', $line);
        $current = array_filter($current);
        $current = array_values($current);
        $current = array_map('trim', $current);
        $this->current = $current;
        $this->key++;
    }
}
