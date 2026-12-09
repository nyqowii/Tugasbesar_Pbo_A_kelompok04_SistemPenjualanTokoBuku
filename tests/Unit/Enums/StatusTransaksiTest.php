<?php

namespace Tests\Unit\Enums;

use App\Enums\StatusTransaksi;
use PHPUnit\Framework\TestCase;

class StatusTransaksiTest extends TestCase
{
    public function test_provides_indonesian_label_for_each_status(): void
    {
        $this->assertSame('Menunggu', StatusTransaksi::Pending->label());
        $this->assertSame('Selesai', StatusTransaksi::Completed->label());
        $this->assertSame('Dibatalkan', StatusTransaksi::Cancelled->label());
    }

    public function test_only_pending_status_can_be_cancelled(): void
    {
        $this->assertTrue(StatusTransaksi::Pending->canBeCancelled());
        $this->assertFalse(StatusTransaksi::Completed->canBeCancelled());
        $this->assertFalse(StatusTransaksi::Cancelled->canBeCancelled());
    }

    public function test_completed_and_cancelled_statuses_are_final(): void
    {
        $this->assertFalse(StatusTransaksi::Pending->isFinal());
        $this->assertTrue(StatusTransaksi::Completed->isFinal());
        $this->assertTrue(StatusTransaksi::Cancelled->isFinal());
    }
}
