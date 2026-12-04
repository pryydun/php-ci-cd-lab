<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'ProductInput', type: 'object', required: ['name', 'brand'], properties: [
    new OA\Property(property: 'name', type: 'string', example: 'Лляна сукня'),
    new OA\Property(property: 'brand', type: 'string', example: 'Навчальний бренд'),
    new OA\Property(property: 'description', type: 'string', example: 'Літній одяг'),
    new OA\Property(property: 'category_id', type: 'integer', example: 1),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
    new OA\Property(property: 'price', description: 'Необов’язкова ціна типового SKU; ціна зберігається у product_variants.', type: 'number', minimum: 0),
    new OA\Property(property: 'variants', description: 'SKU створюються атомарно разом із товаром.', type: 'array', minItems: 1, items: new OA\Items(type: 'object', required: ['sku', 'size', 'color', 'price', 'stock'], properties: [
        new OA\Property(property: 'sku', type: 'string'),
        new OA\Property(property: 'size', type: 'string'),
        new OA\Property(property: 'color', type: 'string'),
        new OA\Property(property: 'price', type: 'number', minimum: 0),
        new OA\Property(property: 'stock', type: 'integer', minimum: 0),
    ])),
])]
#[OA\Schema(schema: 'ProductUpdate', type: 'object', properties: [
    new OA\Property(property: 'name', type: 'string', example: 'Лляна сукня'),
    new OA\Property(property: 'brand', type: 'string', example: 'Навчальний бренд'),
    new OA\Property(property: 'description', type: 'string', example: 'Літній одяг'),
    new OA\Property(property: 'category_id', type: 'integer', example: 1),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
])]
#[OA\Schema(schema: 'Product', type: 'object', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'name', type: 'string', example: 'Лляна сукня'),
    new OA\Property(property: 'brand', type: 'string', example: 'Навчальний бренд'),
    new OA\Property(property: 'description', type: 'string', example: 'Літній одяг'),
    new OA\Property(property: 'category_id', type: 'integer', example: 1),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
    new OA\Property(property: 'owner_id', type: 'integer', example: 1, nullable: true),
    new OA\Property(property: 'category', ref: '#/components/schemas/Category'),
    new OA\Property(property: 'variants', type: 'array', items: new OA\Items(ref: '#/components/schemas/Variant')),
])]
#[OA\Schema(schema: 'ProductResponse', type: 'object', properties: [
    new OA\Property(property: 'data', ref: '#/components/schemas/Product'),
])]
#[OA\Schema(schema: 'ProductCollection', type: 'object', properties: [
    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product')),
    new OA\Property(property: 'links', type: 'object', properties: [new OA\Property(property: 'first', type: 'string'), new OA\Property(property: 'last', type: 'string'), new OA\Property(property: 'prev', type: 'string', nullable: true), new OA\Property(property: 'next', type: 'string', nullable: true)]),
    new OA\Property(property: 'meta', type: 'object', properties: [new OA\Property(property: 'current_page', type: 'integer'), new OA\Property(property: 'last_page', type: 'integer'), new OA\Property(property: 'per_page', type: 'integer'), new OA\Property(property: 'total', type: 'integer')]),
])]
#[OA\Schema(schema: 'CategoryInput', type: 'object', required: ['name', 'slug'], properties: [
    new OA\Property(property: 'name', type: 'string', example: 'Сукні'),
    new OA\Property(property: 'slug', type: 'string', example: 'dresses'),
    new OA\Property(property: 'description', type: 'string', example: 'Жіночий одяг'),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
])]
#[OA\Schema(schema: 'CategoryUpdate', type: 'object', properties: [
    new OA\Property(property: 'name', type: 'string', example: 'Сукні'),
    new OA\Property(property: 'slug', type: 'string', example: 'dresses'),
    new OA\Property(property: 'description', type: 'string', example: 'Жіночий одяг'),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
])]
#[OA\Schema(schema: 'Category', type: 'object', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'name', type: 'string', example: 'Сукні'),
    new OA\Property(property: 'slug', type: 'string', example: 'dresses'),
    new OA\Property(property: 'description', type: 'string', example: 'Жіночий одяг'),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
    new OA\Property(property: 'owner_id', type: 'integer', example: 1, nullable: true),
    new OA\Property(property: 'products', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product')),
])]
#[OA\Schema(schema: 'CategoryResponse', type: 'object', properties: [
    new OA\Property(property: 'data', ref: '#/components/schemas/Category'),
])]
#[OA\Schema(schema: 'CategoryCollection', type: 'object', properties: [
    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Category')),
    new OA\Property(property: 'links', type: 'object', properties: [new OA\Property(property: 'first', type: 'string'), new OA\Property(property: 'last', type: 'string'), new OA\Property(property: 'prev', type: 'string', nullable: true), new OA\Property(property: 'next', type: 'string', nullable: true)]),
    new OA\Property(property: 'meta', type: 'object', properties: [new OA\Property(property: 'current_page', type: 'integer'), new OA\Property(property: 'last_page', type: 'integer'), new OA\Property(property: 'per_page', type: 'integer'), new OA\Property(property: 'total', type: 'integer')]),
])]
#[OA\Schema(schema: 'VariantInput', type: 'object', required: ['product_id', 'sku', 'size', 'color', 'price', 'stock'], properties: [
    new OA\Property(property: 'product_id', type: 'integer', example: 1),
    new OA\Property(property: 'sku', type: 'string', example: 'DRESS-M-BLUE'),
    new OA\Property(property: 'size', type: 'string', example: 'M'),
    new OA\Property(property: 'color', type: 'string', example: 'Синій'),
    new OA\Property(property: 'price', type: 'number', example: 1200.5),
    new OA\Property(property: 'stock', type: 'integer', example: 10),
])]
#[OA\Schema(schema: 'VariantUpdate', type: 'object', properties: [
    new OA\Property(property: 'product_id', type: 'integer', example: 1),
    new OA\Property(property: 'sku', type: 'string', example: 'DRESS-M-BLUE'),
    new OA\Property(property: 'size', type: 'string', example: 'M'),
    new OA\Property(property: 'color', type: 'string', example: 'Синій'),
    new OA\Property(property: 'price', type: 'number', example: 1200.5),
    new OA\Property(property: 'stock', type: 'integer', example: 10),
])]
#[OA\Schema(schema: 'Variant', type: 'object', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'product_id', type: 'integer', example: 1),
    new OA\Property(property: 'sku', type: 'string', example: 'DRESS-M-BLUE'),
    new OA\Property(property: 'size', type: 'string', example: 'M'),
    new OA\Property(property: 'color', type: 'string', example: 'Синій'),
    new OA\Property(property: 'price', type: 'string', example: '1200.50'),
    new OA\Property(property: 'stock', type: 'integer', example: 10),
    new OA\Property(property: 'product', ref: '#/components/schemas/Product'),
])]
#[OA\Schema(schema: 'VariantResponse', type: 'object', properties: [
    new OA\Property(property: 'data', ref: '#/components/schemas/Variant'),
])]
#[OA\Schema(schema: 'VariantCollection', type: 'object', properties: [
    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Variant')),
    new OA\Property(property: 'links', type: 'object', properties: [new OA\Property(property: 'first', type: 'string'), new OA\Property(property: 'last', type: 'string'), new OA\Property(property: 'prev', type: 'string', nullable: true), new OA\Property(property: 'next', type: 'string', nullable: true)]),
    new OA\Property(property: 'meta', type: 'object', properties: [new OA\Property(property: 'current_page', type: 'integer'), new OA\Property(property: 'last_page', type: 'integer'), new OA\Property(property: 'per_page', type: 'integer'), new OA\Property(property: 'total', type: 'integer')]),
])]
#[OA\Schema(schema: 'CustomerInput', type: 'object', required: ['name', 'email', 'password'], properties: [
    new OA\Property(property: 'name', type: 'string', example: 'Тестова покупчиня'),
    new OA\Property(property: 'email', type: 'string', example: 'customer@example.test'),
    new OA\Property(property: 'password', type: 'string', format: 'password', writeOnly: true, minLength: 8),
    new OA\Property(property: 'phone', type: 'string', example: '0501234567'),
    new OA\Property(property: 'default_address', type: 'string', example: 'Івано-Франківськ'),
    new OA\Property(property: 'loyalty_code', type: 'string', example: 'TEST-001'),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
])]
#[OA\Schema(schema: 'CustomerUpdate', type: 'object', properties: [
    new OA\Property(property: 'name', type: 'string', example: 'Тестова покупчиня'),
    new OA\Property(property: 'email', type: 'string', example: 'customer@example.test'),
    new OA\Property(property: 'password', type: 'string', format: 'password', writeOnly: true, minLength: 8),
    new OA\Property(property: 'phone', type: 'string', example: '0501234567'),
    new OA\Property(property: 'default_address', type: 'string', example: 'Івано-Франківськ'),
    new OA\Property(property: 'loyalty_code', type: 'string', example: 'TEST-001'),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
])]
#[OA\Schema(schema: 'Customer', type: 'object', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'name', type: 'string', example: 'Тестова покупчиня'),
    new OA\Property(property: 'email', type: 'string', example: 'customer@example.test'),
    new OA\Property(property: 'phone', type: 'string', example: '0501234567'),
    new OA\Property(property: 'default_address', type: 'string', example: 'Івано-Франківськ'),
    new OA\Property(property: 'loyalty_code', type: 'string', example: 'TEST-001'),
    new OA\Property(property: 'is_active', type: 'boolean', example: true),
])]
#[OA\Schema(schema: 'CustomerResponse', type: 'object', properties: [
    new OA\Property(property: 'data', ref: '#/components/schemas/Customer'),
])]
#[OA\Schema(schema: 'CustomerCollection', type: 'object', properties: [
    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Customer')),
    new OA\Property(property: 'links', type: 'object', properties: [new OA\Property(property: 'first', type: 'string'), new OA\Property(property: 'last', type: 'string'), new OA\Property(property: 'prev', type: 'string', nullable: true), new OA\Property(property: 'next', type: 'string', nullable: true)]),
    new OA\Property(property: 'meta', type: 'object', properties: [new OA\Property(property: 'current_page', type: 'integer'), new OA\Property(property: 'last_page', type: 'integer'), new OA\Property(property: 'per_page', type: 'integer'), new OA\Property(property: 'total', type: 'integer')]),
])]
#[OA\Schema(schema: 'CartInput', type: 'object', properties: [
    new OA\Property(property: 'currency', type: 'string', example: 'UAH', enum: ['UAH']),
])]
#[OA\Schema(schema: 'CartUpdate', type: 'object', properties: [
    new OA\Property(property: 'currency', type: 'string', example: 'UAH', enum: ['UAH']),
])]
#[OA\Schema(schema: 'Cart', type: 'object', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'currency', type: 'string', example: 'UAH', enum: ['UAH']),
    new OA\Property(property: 'customer_id', type: 'integer', example: 1),
    new OA\Property(property: 'customer', ref: '#/components/schemas/Customer'),
    new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/CartItem')),
])]
#[OA\Schema(schema: 'CartResponse', type: 'object', properties: [
    new OA\Property(property: 'data', ref: '#/components/schemas/Cart'),
])]
#[OA\Schema(schema: 'CartCollection', type: 'object', properties: [
    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Cart')),
    new OA\Property(property: 'links', type: 'object', properties: [new OA\Property(property: 'first', type: 'string'), new OA\Property(property: 'last', type: 'string'), new OA\Property(property: 'prev', type: 'string', nullable: true), new OA\Property(property: 'next', type: 'string', nullable: true)]),
    new OA\Property(property: 'meta', type: 'object', properties: [new OA\Property(property: 'current_page', type: 'integer'), new OA\Property(property: 'last_page', type: 'integer'), new OA\Property(property: 'per_page', type: 'integer'), new OA\Property(property: 'total', type: 'integer')]),
])]
#[OA\Schema(schema: 'CartItemInput', type: 'object', required: ['cart_id', 'variant_id', 'quantity'], properties: [
    new OA\Property(property: 'cart_id', type: 'integer', example: 1),
    new OA\Property(property: 'variant_id', type: 'integer', example: 1),
    new OA\Property(property: 'quantity', type: 'integer', example: 2),
])]
#[OA\Schema(schema: 'CartItemUpdate', type: 'object', required: ['quantity'], properties: [
    new OA\Property(property: 'quantity', type: 'integer', example: 2),
])]
#[OA\Schema(schema: 'CartItem', type: 'object', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'cart_id', type: 'integer', example: 1),
    new OA\Property(property: 'variant_id', type: 'integer', example: 1),
    new OA\Property(property: 'quantity', type: 'integer', example: 2),
    new OA\Property(property: 'variant', ref: '#/components/schemas/Variant'),
])]
#[OA\Schema(schema: 'CartItemResponse', type: 'object', properties: [
    new OA\Property(property: 'data', ref: '#/components/schemas/CartItem'),
])]
#[OA\Schema(schema: 'CartItemCollection', type: 'object', properties: [
    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/CartItem')),
    new OA\Property(property: 'links', type: 'object', properties: [new OA\Property(property: 'first', type: 'string'), new OA\Property(property: 'last', type: 'string'), new OA\Property(property: 'prev', type: 'string', nullable: true), new OA\Property(property: 'next', type: 'string', nullable: true)]),
    new OA\Property(property: 'meta', type: 'object', properties: [new OA\Property(property: 'current_page', type: 'integer'), new OA\Property(property: 'last_page', type: 'integer'), new OA\Property(property: 'per_page', type: 'integer'), new OA\Property(property: 'total', type: 'integer')]),
])]
#[OA\Schema(schema: 'OrderInput', type: 'object', required: ['recipient_name', 'recipient_phone', 'delivery_address', 'checkout_key', 'expected_total'], properties: [
    new OA\Property(property: 'recipient_name', type: 'string', example: 'Тестова покупчиня'),
    new OA\Property(property: 'recipient_phone', type: 'string', example: '0501234567'),
    new OA\Property(property: 'delivery_address', type: 'string', example: 'Івано-Франківськ'),
    new OA\Property(property: 'checkout_key', type: 'string', example: 'demo-checkout-unique-001'),
    new OA\Property(property: 'expected_total', type: 'number', example: 2401),
])]
#[OA\Schema(schema: 'OrderUpdate', type: 'object', properties: [
    new OA\Property(property: 'recipient_name', type: 'string', example: 'Тестова покупчиня'),
    new OA\Property(property: 'recipient_phone', type: 'string', example: '0501234567'),
    new OA\Property(property: 'delivery_address', type: 'string', example: 'Івано-Франківськ'),
    new OA\Property(property: 'status', type: 'string', example: 'confirmed', enum: ['new', 'confirmed', 'shipped', 'completed', 'cancelled']),
    new OA\Property(property: 'tracking_number', type: 'string', example: 'DEMO-TRACK-001'),
])]
#[OA\Schema(schema: 'Order', type: 'object', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'recipient_name', type: 'string', example: 'Тестова покупчиня'),
    new OA\Property(property: 'recipient_phone', type: 'string', example: '0501234567'),
    new OA\Property(property: 'delivery_address', type: 'string', example: 'Івано-Франківськ'),
    new OA\Property(property: 'customer_id', type: 'integer', example: 1),
    new OA\Property(property: 'status', type: 'string', example: 'new'),
    new OA\Property(property: 'total', type: 'string', example: '2401.00'),
    new OA\Property(property: 'tracking_number', type: 'string', nullable: true),
    new OA\Property(property: 'customer', ref: '#/components/schemas/Customer'),
    new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/OrderItem')),
])]
#[OA\Schema(schema: 'OrderResponse', type: 'object', properties: [
    new OA\Property(property: 'data', ref: '#/components/schemas/Order'),
])]
#[OA\Schema(schema: 'OrderCollection', type: 'object', properties: [
    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Order')),
    new OA\Property(property: 'links', type: 'object', properties: [new OA\Property(property: 'first', type: 'string'), new OA\Property(property: 'last', type: 'string'), new OA\Property(property: 'prev', type: 'string', nullable: true), new OA\Property(property: 'next', type: 'string', nullable: true)]),
    new OA\Property(property: 'meta', type: 'object', properties: [new OA\Property(property: 'current_page', type: 'integer'), new OA\Property(property: 'last_page', type: 'integer'), new OA\Property(property: 'per_page', type: 'integer'), new OA\Property(property: 'total', type: 'integer')]),
])]
#[OA\Schema(schema: 'OrderItemInput', type: 'object', required: ['order_id', 'variant_id', 'quantity'], properties: [
    new OA\Property(property: 'order_id', type: 'integer', example: 1),
    new OA\Property(property: 'variant_id', type: 'integer', example: 1),
    new OA\Property(property: 'quantity', type: 'integer', example: 2),
])]
#[OA\Schema(schema: 'OrderItemUpdate', type: 'object', required: ['quantity'], properties: [
    new OA\Property(property: 'quantity', type: 'integer', example: 2),
])]
#[OA\Schema(schema: 'OrderItem', type: 'object', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'order_id', type: 'integer', example: 1),
    new OA\Property(property: 'variant_id', type: 'integer', example: 1),
    new OA\Property(property: 'quantity', type: 'integer', example: 2),
    new OA\Property(property: 'unit_price', type: 'string', example: '1200.50'),
    new OA\Property(property: 'product_label', type: 'string', example: 'Лляна сукня M Синій'),
    new OA\Property(property: 'variant', ref: '#/components/schemas/Variant'),
])]
#[OA\Schema(schema: 'OrderItemResponse', type: 'object', properties: [
    new OA\Property(property: 'data', ref: '#/components/schemas/OrderItem'),
])]
#[OA\Schema(schema: 'OrderItemCollection', type: 'object', properties: [
    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/OrderItem')),
    new OA\Property(property: 'links', type: 'object', properties: [new OA\Property(property: 'first', type: 'string'), new OA\Property(property: 'last', type: 'string'), new OA\Property(property: 'prev', type: 'string', nullable: true), new OA\Property(property: 'next', type: 'string', nullable: true)]),
    new OA\Property(property: 'meta', type: 'object', properties: [new OA\Property(property: 'current_page', type: 'integer'), new OA\Property(property: 'last_page', type: 'integer'), new OA\Property(property: 'per_page', type: 'integer'), new OA\Property(property: 'total', type: 'integer')]),
])]
#[OA\Schema(schema: 'Error', type: 'object', properties: [
    new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.'),
    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string'))),
])]
#[OA\Schema(schema: 'LoginInput', type: 'object', required: ['email', 'password'], properties: [
    new OA\Property(property: 'email', type: 'string', example: 'customer@example.test'),
    new OA\Property(property: 'password', type: 'string', format: 'password', writeOnly: true),
])]
#[OA\Schema(schema: 'RegisterInput', type: 'object', required: ['name', 'email', 'password', 'password_confirmation'], properties: [
    new OA\Property(property: 'name', type: 'string', example: 'Нова покупчиня'),
    new OA\Property(property: 'email', type: 'string', example: 'new@example.test'),
    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, writeOnly: true),
    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', writeOnly: true),
])]
#[OA\Schema(schema: 'AuthResponse', type: 'object', properties: [
    new OA\Property(property: 'user', type: 'object', properties: [new OA\Property(property: 'id', type: 'integer'), new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'email', type: 'string'), new OA\Property(property: 'role', type: 'string')]),
    new OA\Property(property: 'token', type: 'string', description: 'Показується лише при видачі; зберігайте приватно.'),
    new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'),
])]
final class Schemas {}
