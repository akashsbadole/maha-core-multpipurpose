<?php

namespace Tests\Unit;

use App\Support\ErrorFingerprint;
use App\Support\ErrorScrubber;
use RuntimeException;
use Tests\TestCase;

class ErrorSupportTest extends TestCase
{
    public function test_fingerprint_normalises_numbers_in_message(): void
    {
        $a = new class extends RuntimeException {};
        $b = new class extends RuntimeException {};

        $mk = function (string $msg) {
            try {
                throw new RuntimeException($msg);
            } catch (RuntimeException $e) {
                return ErrorFingerprint::forThrowable($e);
            }
        };

        $this->assertSame($mk('Invoice 12345 not found'), $mk('Invoice 67890 not found'));
        $this->assertNotSame($mk('Invoice 12345 not found'), $mk('Payment 12345 not found'));
        $this->assertSame('invoice # not found', ErrorFingerprint::normalise('  Invoice   42  NOT found '));
        $this->assertInstanceOf(RuntimeException::class, $a);
        $this->assertInstanceOf(RuntimeException::class, $b);
    }

    public function test_scrubber_masks_sensitive_keys_and_phone_numbers(): void
    {
        $clean = ErrorScrubber::scrub([
            'password' => 'hunter2',
            'nested' => ['api_key' => 'abc123', 'name' => 'Shop'],
            'note' => 'Call me on 9822012345 please',
        ]);

        $this->assertSame('[Filtered]', $clean['password']);
        $this->assertSame('[Filtered]', $clean['nested']['api_key']);
        $this->assertSame('Shop', $clean['nested']['name']);
        $this->assertStringNotContainsString('9822012345', $clean['note']);
        $this->assertStringContainsString('[Filtered]', $clean['note']);
    }

    public function test_trace_keeps_only_file_line_function(): void
    {
        $frames = ErrorScrubber::trace([
            ['file' => base_path('app/Services/X.php'), 'line' => 42, 'function' => 'run', 'args' => ['secret']],
            ['file' => '/vendor/x.php', 'line' => 1, 'function' => 'boot'],
        ]);

        $this->assertCount(2, $frames);
        $this->assertArrayNotHasKey('args', $frames[0]);
        $this->assertSame('app/Services/X.php', $frames[0]['file']);
        $this->assertSame(42, $frames[0]['line']);
    }
}
