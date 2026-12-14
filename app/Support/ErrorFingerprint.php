<?php

namespace App\Support;

use Throwable;

class ErrorFingerprint
{
    public static function forThrowable(Throwable $e): string
    {
        [$file, $line] = self::firstAppFrame($e);

        return sha1($e::class.'|'.$file.':'.$line.'|'.self::normalise($e->getMessage()));
    }

    public static function normalise(string $message): string
    {
        $message = strtolower(trim($message));
        $message = (string) preg_replace('/\d+/', '#', $message);

        return (string) preg_replace('/\s+/', ' ', $message);
    }

    /** @return array{0: string, 1: int} */
    public static function firstAppFrame(Throwable $e): array
    {
        $app = app_path();
        foreach ($e->getTrace() as $frame) {
            $file = (string) ($frame['file'] ?? '');
            if ($file !== '' && str_starts_with($file, $app)) {
                return [$file, (int) ($frame['line'] ?? 0)];
            }
        }

        return [$e->getFile(), $e->getLine()];
    }
}
