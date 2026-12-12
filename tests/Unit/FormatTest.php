<?php

namespace Tests\Unit;

use App\Services\Support\Format;
use PHPUnit\Framework\TestCase;

class FormatTest extends TestCase
{
    public function test_bytes(): void
    {
        $this->assertSame('—', Format::bytes(0));
        $this->assertSame('512 B', Format::bytes(512));
        $this->assertSame('1.5 GB', Format::bytes(1.5 * 1024 ** 3));
    }

    public function test_timeleft(): void
    {
        $this->assertSame('—', Format::timeleft(null));
        $this->assertSame('12m', Format::timeleft('00:12:30'));
        $this->assertSame('2h 5m', Format::timeleft('02:05:00'));
        $this->assertSame('1d 3h', Format::timeleft('1.03:00:00'));
    }
}
