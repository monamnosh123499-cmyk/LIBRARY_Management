<?php

return [
    'required'      => 'حقل :attribute مطلوب.',
    'required_if'   => 'حقل :attribute مطلوب عند اختيار :other بقيمة :value.',
    'string'        => 'حقل :attribute يجب أن يكون نصاً.',
    'email'         => 'يرجى إدخال بريد إلكتروني صحيح.',
    'unique'        => 'قيمة :attribute مستخدمة مسبقاً.',
    'exists'        => 'قيمة :attribute المحددة غير موجودة.',
    'in'            => 'قيمة :attribute المحددة غير صالحة.',
    'integer'       => 'حقل :attribute يجب أن يكون رقماً صحيحاً.',
    'array'         => 'حقل :attribute يجب أن يكون مصفوفة.',
    'date'          => 'حقل :attribute ليس تاريخاً صحيحاً.',
    'date_format'   => 'حقل :attribute يجب أن يطابق الصيغة :format.',
    'after'         => 'حقل :attribute يجب أن يكون تاريخاً بعد :date.',
    'min' => [
        'string'  => 'حقل :attribute يجب ألا يقل عن :min محارف.',
        'numeric' => 'حقل :attribute يجب ألا يقل عن :min.',
        'array'   => 'حقل :attribute يجب أن يحتوي على :min عنصر على الأقل.',
    ],
    'max' => [
        'string' => 'حقل :attribute يجب ألا يزيد عن :max محرف.',
    ],

    'attributes' => [
        'name'              => 'الاسم',
        'email'             => 'البريد الإلكتروني',
        'phone'             => 'رقم الهاتف',
        'password'          => 'كلمة المرور',
        'code'              => 'الكود',
        'delivery_address'  => 'عنوان التوصيل',
        'payment_method'    => 'طريقة الدفع',
        'payment_reference' => 'رقم المرجع',
        'items'             => 'الكتب',
        'items.*.book_id'   => 'الكتاب',
        'items.*.quantity'  => 'الكمية',
        'items.*.return_date' => 'تاريخ الإرجاع',
        'return_date'       => 'تاريخ الإرجاع',
    ],
];
