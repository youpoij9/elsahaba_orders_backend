<?php

return [
    // Order CRUD
    'created_successfully'   => 'تم إنشاء الطلب بنجاح.',
    'requested_successfully' => 'تم إرسال طلبك وهو قيد انتظار موافقة المدير.',
    'approved_successfully'  => 'تمت الموافقة على الطلب بنجاح.',
    'rejected_successfully'  => 'تم رفض الطلب.',
    'not_found'              => 'الطلب غير موجود أو ليس لديك صلاحية الوصول إليه.',
    'forbidden'              => 'ليس لديك صلاحية لعرض هذا الطلب.',

    // Status transition
    'invalid_transition'     => "لا يمكن تحويل الطلب من ':from' إلى ':to'.",

    // Rejection reason validation
    'reason_required'        => 'سبب الرفض مطلوب.',

    // PDF stubs
    'pdf_parse_not_implemented'   => 'استيراد ملفات PDF غير مدعوم بعد.',
    'pdf_confirm_not_implemented' => 'تأكيد PDF غير مدعوم بعد.',

    // Items validation
    'items_required'         => 'يجب أن يحتوي الطلب على منتج واحد على الأقل.',

    // Field attribute names (for validation messages)
    'customer_name_attribute' => 'اسم العميل',
    'van_id_attribute'        => 'العربية',
    'type_attribute'          => 'نوع الطلب',
    'items_attribute'         => 'المنتجات',
    'product_id_attribute'    => 'المنتج',
    'ordered_qty_attribute'   => 'الكمية المطلوبة',
    'unit_attribute'          => 'الوحدة',
    'cannot_dispatch_shortages' => 'لا يمكن التوجيه: يوجد نقص غير محلول',
    'cannot_dispatch_unreviewed'=> 'لا يمكن التوجيه: بعض المنتجات غير مؤكدة',
    'locked_by_other'           => 'هذا الطلب قيد المراجعة حالياً بواسطة :name. يرجى المحاولة لاحقاً.',
];
