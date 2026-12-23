<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\WarehouseStockLedger;
use DomainException;
use PHPUnit\Framework\TestCase;

final class WarehouseStockLedgerTest extends TestCase
{
    public function testReceiveReserveAndCommitStock(): void
    {
        $ledger = new WarehouseStockLedger();
        $ledger->receive('WH-LIS', 'SKU-100', 10);
        $ledger->reserve('WH-LIS', 'SKU-100', 4);
        self::assertSame(6, $ledger->available('WH-LIS', 'SKU-100'));

        $ledger->commitReservation('WH-LIS', 'SKU-100', 4);
        self::assertSame(6, $ledger->available('WH-LIS', 'SKU-100'));
        self::assertCount(3, $ledger->movements());
    }

    public function testPreventsOverselling(): void
    {
        $ledger = new WarehouseStockLedger();
        $ledger->receive('WH-SPO', 'SKU-200', 2);
        $this->expectException(DomainException::class);
        $ledger->reserve('WH-SPO', 'SKU-200', 3);
    }
}
