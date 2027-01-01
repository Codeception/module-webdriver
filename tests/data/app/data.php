<?php

class data
{
    public static $filename = '/db';

    public static function get($key)
    {
        // The browser may still be submitting the form when a test reads the data, so wait for it briefly
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $data = self::load();
            if (array_key_exists($key, $data)) {
                break;
            }
            usleep(100000);
        }
        return $data[$key];
    }

    public static function set($key, $value)
    {
        $data = self::load();
        $data[$key] = $value;
        self::save($data);
    }

    public static function remove($key)
    {
        $data = self::load();
        unset($data[$key]);
        self::save($data);
    }

    public static function clean()
    {
        self::save(array());
    }

    protected static function load()
    {
        $data = file_get_contents(__DIR__ . self::$filename);
        $data = $data ? unserialize($data) : $data = array();
        if (!is_array($data)) {
            $data = array();
        }
        return $data;
    }

    protected static function save($data)
    {
        // Write to a temporary file and rename it, so that get() never reads a half-written file
        $file = __DIR__ . self::$filename;
        $temporaryFile = $file . '.' . getmypid();
        file_put_contents($temporaryFile, serialize($data));
        rename($temporaryFile, $file);
    }
}
