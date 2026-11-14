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
                ['key' => 'products', 'label' => 'Productos', 'active' => true],
                ['key' => 'inventory', 'label' => 'Inventario', 'active' => true],
                ['key' => 'orders', 'label' => 'Pedidos', 'active' => true],
                ['key' => 'alerts', 'label' => 'Alertas', 'active' => true],
                ['key' => 'controlled-ledger', 'label' => 'Libro de controlados', 'active' => true],
                ['key' => 'reports', 'label' => 'Reportes', 'active' => false],
                ['key' => 'audit', 'label' => 'Auditoría', 'active' => false],
            ],
            'vendedor' => [
                ['key' => 'dispensing', 'label' => 'Mostrador', 'active' => true],
            ],
            'tecnico_farmacia' => [
                ['key' => 'inventory', 'label' => 'Inventario', 'active' => true],
                ['key' => 'shipments', 'label' => 'Recepción de remesas', 'active' => true],
                ['key' => 'dispensing', 'label' => 'Mostrador', 'active' => true],
                ['key' => 'third-party', 'label' => 'Entrega a terceros', 'active' => true],
                ['key' => 'crash-cart', 'label' => 'Carro de Paro y unidosis', 'active' => true],
            ],
            'quimico_farmaceutico' => [
                ['key' => 'inventory', 'label' => 'Inventario', 'active' => true],
                ['key' => 'dispensing', 'label' => 'Mostrador', 'active' => true],
                ['key' => 'authorizations', 'label' => 'Autorizaciones', 'active' => true],
                ['key' => 'controlled-ledger', 'label' => 'Libro de controlados', 'active' => true],
                ['key' => 'crash-cart', 'label' => 'Carro de Paro y unidosis', 'active' => true],
                ['key' => 'reports', 'label' => 'Reportes', 'active' => false],
            ],
        ];

        return $modules[$this->value];
    }
}
