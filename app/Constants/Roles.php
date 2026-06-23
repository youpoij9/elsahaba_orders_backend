<?php

namespace App\Constants;

/**
 * Centralized role constants.
 * Use these instead of hardcoded role name strings throughout the codebase.
 */
class Roles
{
    // ── Individual roles ────────────────────────────────────────────────────

    public const MANAGER           = 'manager';
    public const INVENTORY_MANAGER = 'inventory_manager';
    public const ACCOUNTANT        = 'accountant';
    public const WORKER            = 'worker';
    public const DRIVER            = 'driver';
    public const SALES_REP         = 'sales_rep';

    // ── Role groups ──────────────────────────────────────────────────────────

    /**
     * Management tier: full access to dashboard, reports, master data, user management.
     * These roles bypass approval queues and see all orders.
     */
    public const FULL_ACCESS = [
        self::MANAGER,
        self::INVENTORY_MANAGER,
        self::ACCOUNTANT,
    ];

    /**
     * All roles that can see every order (not van-scoped) in the general orders list.
     * Workers are excluded — they use the /worker/orders preparation queue instead.
     */
    public const ALL_ORDER_VIEWERS = [
        self::MANAGER,
        self::INVENTORY_MANAGER,
        self::ACCOUNTANT,
    ];

    /**
     * Roles that operate at the field level (van-scoped order visibility).
     */
    public const FIELD_ROLES = [
        self::DRIVER,
        self::SALES_REP,
    ];

    /**
     * Roles that can perform driver review / dispatch / delivery actions.
     */
    public const DRIVER_ROLES = [
        self::DRIVER,
        self::SALES_REP,
        // Full-access can also review for management oversight
        self::MANAGER,
        self::INVENTORY_MANAGER,
        self::ACCOUNTANT,
    ];

    /**
     * Roles that can prepare order items.
     */
    public const WORKER_ROLES = [
        self::WORKER,
        self::MANAGER,
        self::INVENTORY_MANAGER,
        self::ACCOUNTANT,
    ];

    /**
     * All valid roles in the system.
     */
    public const ALL = [
        self::MANAGER,
        self::INVENTORY_MANAGER,
        self::ACCOUNTANT,
        self::WORKER,
        self::DRIVER,
        self::SALES_REP,
    ];
}
