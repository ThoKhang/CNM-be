<?php

namespace Tests\Feature\ThanhToan;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\DungDuLieuThanhToan;
use Tests\TestCase;

abstract class ThanhToanTestCase extends TestCase
{
    use DatabaseTransactions, DungDuLieuThanhToan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpThanhToan();
    }
}
