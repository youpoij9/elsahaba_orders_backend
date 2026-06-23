<?php

return [
    // Order CRUD
    'created_successfully'   => 'Order created successfully.',
    'requested_successfully' => 'Order request submitted and awaiting approval.',
    'approved_successfully'  => 'Order approved successfully.',
    'rejected_successfully'  => 'Order rejected.',
    'not_found'              => 'Order not found or access denied.',
    'forbidden'              => 'You do not have permission to view this order.',

    // Status transition
    'invalid_transition'     => "Cannot transition order from ':from' to ':to'.",

    // Rejection reason validation
    'reason_required'        => 'A rejection reason is required.',

    // PDF stubs
    'pdf_parse_not_implemented'   => 'PDF parsing is not yet implemented.',
    'pdf_confirm_not_implemented' => 'PDF confirmation is not yet implemented.',

    // Items validation
    'items_required'         => 'An order must have at least one item.',

    // Field attribute names (for validation messages)
    'customer_name_attribute' => 'customer name',
    'van_id_attribute'        => 'van',
    'type_attribute'          => 'order type',
    'items_attribute'         => 'items',
    'product_id_attribute'    => 'product',
    'ordered_qty_attribute'   => 'ordered quantity',
    'unit_attribute'          => 'unit',
    'cannot_dispatch_shortages' => 'Cannot dispatch: unresolved shortages exist',
    'cannot_dispatch_unreviewed'=> 'Cannot dispatch: some items are unconfirmed',
    'locked_by_other'           => 'This order is currently being reviewed by :name. Please try again later.',
];
