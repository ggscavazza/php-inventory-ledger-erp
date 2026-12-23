<?php

declare(strict_types=1);

namespace App\Domain;

use DomainException;
use InvalidArgumentException;

final class WarehouseStockLedger
{
    /** @var array<string, int> */
    private array $onHand = [];

    /** @var array<string, int> */
    private array $reserved = [];

    /** @var list<array{type: string, warehouse: string, sku: string, qty: int}> */
    private array $movements = [];

    public function receive(string $warehouse, string $sku, int $qty): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }
        $key = $this->key($warehouse, $sku);
        $this->onHand[$key] = ($this->onHand[$key] ?? 0) + $qty;
        $this->movements[] = ['type' => 'RECEIVE', 'warehouse' => $warehouse, 'sku' => $sku, 'qty' => $qty];
    }

    public function reserve(string $warehouse, string $sku, int $qty): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }
        if ($this->available($warehouse, $sku) < $qty) {
            throw new DomainException("Insufficient available stock for {$sku} at {$warehouse}.");
        }
        $key = $this->key($warehouse, $sku);
        $this->reserved[$key] = ($this->reserved[$key] ?? 0) + $qty;
        $this->movements[] = ['type' => 'RESERVE', 'warehouse' => $warehouse, 'sku' => $sku, 'qty' => $qty];
    }

    public function commitReservation(string $warehouse, string $sku, int $qty): void
    {
        $key = $this->key($warehouse, $sku);
        if (($this->reserved[$key] ?? 0) < $qty) {
            throw new DomainException("Cannot commit more than reserved for {$sku}.");
        }
        $this->reserved[$key] -= $qty;
        $this->onHand[$key] -= $qty;
        $this->movements[] = ['type' => 'COMMIT', 'warehouse' => $warehouse, 'sku' => $sku, 'qty' => $qty];
    }

    public function available(string $warehouse, string $sku): int
    {
        $key = $this->key($warehouse, $sku);
        return ($this->onHand[$key] ?? 0) - ($this->reserved[$key] ?? 0);
    }

    /** @return list<array{type: string, warehouse: string, sku: string, qty: int}> */
    public function movements(): array
    {
        return $this->movements;
    }

    private function key(string $warehouse, string $sku): string
    {
        return strtoupper(trim($warehouse)) . '::' . strtoupper(trim($sku));
    }
}
