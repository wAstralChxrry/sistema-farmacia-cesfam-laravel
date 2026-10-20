<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrador = 'administrador';
    case Vendedor = 'vendedor';
    case TecnicoFarmacia = 'tecnico_farmacia';
    case QuimicoFarmaceutico = 'quimico_farmaceutico';

    public function label(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::Vendedor => 'Vendedor',
            self::TecnicoFarmacia => 'Técnico en Farmacia',
            self::QuimicoFarmaceutico => 'Químico Farmacéutico',
        };
    }

    /**
     * @return array<int, array{key: string, label: string, active: bool}>
     */
    public function navigation(): array
    {
        $modules = [
            'administrador' => [
                ['key' => 'users', 'label' => 'Usuarios', 'active' => true],
                ['key' => 'products', 'label' => 'Productos', 'active' => false],
                ['key' => 'inventory', 'label' => 'Inventario', 'active' => false],
                ['key' => 'orders', 'label' => 'Pedidos', 'active' => false],
                ['key' => 'alerts', 'label' => 'Alertas', 'active' => false],
                ['key' => 'controlled-ledger', 'label' => 'Libro de controlados', 'active' => true],
                ['key' => 'reports', 'label' => 'Reportes', 'active' => false],
                ['key' => 'audit', 'label' => 'Auditoría', 'active' => false],
            ],
            'vendedor' => [
                ['key' => 'dispensing', 'label' => 'Mostrador', 'active' => false],
            ],
            'tecnico_farmacia' => [
                ['key' => 'inventory', 'label' => 'Inventario', 'active' => false],
                ['key' => 'shipments', 'label' => 'Recepción de remesas', 'active' => false],
                ['key' => 'dispensing', 'label' => 'Mostrador', 'active' => false],
                ['key' => 'third-party', 'label' => 'Entrega a terceros', 'active' => false],
                ['key' => 'crash-cart', 'label' => 'Carro de Paro y unidosis', 'active' => false],
            ],
            'quimico_farmaceutico' => [
                ['key' => 'inventory', 'label' => 'Inventario', 'active' => false],
                ['key' => 'dispensing', 'label' => 'Mostrador', 'active' => false],
                ['key' => 'controlled-ledger', 'label' => 'Libro de controlados', 'active' => true],
                ['key' => 'reports', 'label' => 'Reportes', 'active' => false],
            ],
        ];

        return $modules[$this->value];
    }
}
