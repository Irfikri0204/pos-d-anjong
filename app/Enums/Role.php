<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'Admin';
    case Manajer = 'Manajer';
    case Kasir = 'Kasir';

    /**
     * Permission bawaan untuk setiap role.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),

            self::Manajer => [
                Permission::DashboardView,
                Permission::CategoriesManage,
                Permission::UnitsManage,
                Permission::ProductsView,
                Permission::ProductsManage,
                Permission::SuppliersManage,
                Permission::CustomersManage,
                Permission::CustomersQuickCreate,
                Permission::PurchasesManage,
                Permission::StockAdjustmentsManage,
                Permission::StockCardView,
                Permission::ShiftsViewAll,
                Permission::SalesViewAll,
                Permission::SalesReprint,
                Permission::SalesVoid,
                Permission::SalesReturn,
                Permission::ReportsView,
            ],

            self::Kasir => [
                Permission::DashboardView,
                Permission::PosAccess,
                Permission::ShiftsOperate,
                Permission::SalesViewOwn,
                Permission::SalesReprint,
                Permission::CustomersQuickCreate,
            ],
        };
    }
}
