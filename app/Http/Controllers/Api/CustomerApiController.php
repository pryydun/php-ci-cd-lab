<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;

class CustomerApiController extends Controller
{
    #[OA\Get(
        path: '/customers',
        summary: 'Список із пагінацією',
        tags: ['Customer'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)), new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CustomerCollection')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Customer::class);
        $data = $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);

        return CustomerResource::collection(Customer::with('cart')->withCount('orders')->latest('id')->paginate($data['per_page'] ?? 15)->withQueryString());
    }

    #[OA\Post(
        path: '/customers',
        summary: 'Створити запис',
        tags: ['Customer'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CustomerInput')),
        responses: [
            new OA\Response(response: 201, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CustomerResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function store(Request $request)
    {
        Gate::authorize('create', Customer::class);
        $data = $request->validate($this->rules());
        $data['registered_at'] = now();
        $customer = Customer::create($data);

        return CustomerResource::make($customer->refresh())->response()->setStatusCode(201);
    }

    #[OA\Get(
        path: '/customers/{customer}',
        summary: 'Перегляд запису',
        tags: ['Customer'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'customer', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CustomerResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function show(Customer $customer)
    {
        Gate::authorize('view', $customer);

        return CustomerResource::make($customer->load('cart')->loadCount('orders'));
    }

    #[OA\Put(
        path: '/customers/{customer}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Customer'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'customer', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CustomerUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CustomerResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    #[OA\Patch(
        path: '/customers/{customer}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Customer'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'customer', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CustomerUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CustomerResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function update(Request $request, Customer $customer)
    {
        Gate::authorize('update', $customer);
        $data = $request->validate($this->rules($customer));
        DB::transaction(function () use ($customer, $data) {
            $customer->update($data);
            if (isset($data['password']) || ! $customer->is_active) {
                $this->revokeTokens($customer);
            }
        });

        return CustomerResource::make($customer->refresh()->load('cart')->loadCount('orders'));
    }

    #[OA\Delete(
        path: '/customers/{customer}',
        summary: 'Видалити або архівувати запис',
        tags: ['Customer'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'customer', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 204, description: 'Виконано; без тіла відповіді'),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function destroy(Customer $customer)
    {
        Gate::authorize('delete', $customer);
        DB::transaction(function () use ($customer) {
            // Preserve order history and revoke credentials on deactivation.
            $customer->update(['is_active' => false]);
            $this->revokeTokens($customer);
        });

        return response()->noContent();
    }

    private function rules(?Customer $customer = null): array
    {
        $required = $customer ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'required', 'string', 'min:3', 'max:255'],
            'email' => [$required, 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer?->id)],
            'password' => [$required, 'required', 'string', 'min:8', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'default_address' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'loyalty_code' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('users', 'loyalty_code')->ignore($customer?->id)],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['prohibited'],
        ];
    }

    private function revokeTokens(Customer $customer): void
    {
        // Login resolves User, while Customer is a scoped User subclass.
        PersonalAccessToken::where('tokenable_id', $customer->id)
            ->whereIn('tokenable_type', [$customer->getMorphClass(), (new User)->getMorphClass()])
            ->delete();
    }
}
