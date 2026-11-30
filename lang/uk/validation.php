<?php

return [
    'required' => 'Поле :attribute є обов’язковим.',
    'present' => 'Поле :attribute повинно бути присутнім.',
    'string' => 'Поле :attribute має бути текстом.',
    'integer' => 'Поле :attribute має бути цілим числом.',
    'numeric' => 'Поле :attribute має бути числом.',
    'email' => 'Вкажіть коректну електронну адресу.',
    'unique' => 'Таке значення поля :attribute уже використовується.',
    'exists' => 'Обраний запис поля :attribute не існує.',
    'array' => 'Поле :attribute має містити список значень.',
    'boolean' => 'Некоректне значення поля :attribute.',
    'in' => 'Обрано недопустиме значення поля :attribute.',
    'distinct' => 'Поле :attribute містить повтори.',
    'alpha_dash' => 'Поле :attribute може містити літери, цифри, дефіси та підкреслення.',
    'min' => ['numeric' => 'Поле :attribute має бути не менше :min.', 'string' => 'Поле :attribute має містити щонайменше :min символи.', 'array' => 'Оберіть щонайменше :min елемент.'],
    'max' => ['numeric' => 'Поле :attribute має бути не більше :max.', 'string' => 'Поле :attribute має містити не більше :max символів.', 'array' => 'Забагато елементів у полі :attribute.'],
    'attributes' => ['name' => 'назва', 'sku' => 'артикул', 'price' => 'ціна', 'stock' => 'залишок', 'email' => 'пошта', 'password' => 'пароль', 'category_id' => 'категорія', 'product_id' => 'товар', 'customer_id' => 'покупець', 'quantity' => 'кількість', 'variants' => 'варіанти товарів', 'recipient_name' => 'одержувач', 'recipient_phone' => 'телефон', 'delivery_address' => 'адреса'],
];
