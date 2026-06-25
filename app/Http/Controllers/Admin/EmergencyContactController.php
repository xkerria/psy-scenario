<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEmergencyContactRequest;
use App\Http\Requests\Admin\UpdateEmergencyContactRequest;
use App\Models\EmergencyContact;
use App\Services\EmergencyContactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmergencyContactController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['region', 'city', 'type', 'is_active']);

        $paginator = EmergencyContact::query()
            ->when($filters['region'] ?? null, fn ($q, $v) => $q->where('region', $v))
            ->when($filters['city'] ?? null, fn ($q, $v) => $q->where('city', 'like', "%{$v}%"))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null,
                fn ($q) => $q->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (EmergencyContact $contact): array => [
                'id' => $contact->id,
                'region' => $contact->region,
                'country' => $contact->country,
                'province' => $contact->province,
                'city' => $contact->city,
                'name' => $contact->name,
                'phone' => $contact->phone,
                'type' => $contact->type,
                'description' => $contact->description,
                'sort_order' => $contact->sort_order,
                'is_active' => $contact->is_active,
                'created_at' => $contact->created_at?->toISOString(),
            ]);

        $stats = [
            'total' => EmergencyContact::query()->count(),
            'hotline' => EmergencyContact::query()->where('type', EmergencyContact::TYPE_HOTLINE)->count(),
            'medical' => EmergencyContact::query()->where('type', EmergencyContact::TYPE_MEDICAL)->count(),
            'psychological' => EmergencyContact::query()->where('type', EmergencyContact::TYPE_PSYCHOLOGICAL)->count(),
            'legal' => EmergencyContact::query()->where('type', EmergencyContact::TYPE_LEGAL)->count(),
            'social' => EmergencyContact::query()->where('type', EmergencyContact::TYPE_SOCIAL)->count(),
        ];

        return Inertia::render('admin/emergency-contacts/Index', [
            'contacts' => $paginator,
            'stats' => $stats,
            'filters' => $filters,
            'regionOptions' => $this->regionOptions(),
            'typeOptions' => $this->typeOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/emergency-contacts/Edit', [
            'contact' => null,
            'typeOptions' => $this->typeOptions(),
            'regionOptions' => $this->regionOptions(),
        ]);
    }

    public function store(
        StoreEmergencyContactRequest $request,
        EmergencyContactService $service,
    ): RedirectResponse {
        EmergencyContact::query()->create([
            'region' => $request->validated('region'),
            'country' => $request->validated('country'),
            'province' => $request->validated('province'),
            'city' => $request->validated('city'),
            'name' => $request->validated('name'),
            'phone' => $request->validated('phone'),
            'type' => $request->validated('type'),
            'description' => $request->validated('description'),
            'sort_order' => (int) $request->validated('sort_order', 0),
            'is_active' => (bool) $request->validated('is_active', true),
        ]);

        $service->forgetCache($request->validated('region'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => '紧急联系方式已添加。',
        ]);

        return to_route('admin.emergency-contacts.index');
    }

    public function edit(EmergencyContact $emergencyContact): Response
    {
        return Inertia::render('admin/emergency-contacts/Edit', [
            'contact' => [
                'id' => $emergencyContact->id,
                'region' => $emergencyContact->region,
                'country' => $emergencyContact->country,
                'province' => $emergencyContact->province,
                'city' => $emergencyContact->city,
                'name' => $emergencyContact->name,
                'phone' => $emergencyContact->phone,
                'type' => $emergencyContact->type,
                'description' => $emergencyContact->description,
                'sort_order' => $emergencyContact->sort_order,
                'is_active' => $emergencyContact->is_active,
            ],
            'typeOptions' => $this->typeOptions(),
            'regionOptions' => $this->regionOptions(),
        ]);
    }

    public function update(
        UpdateEmergencyContactRequest $request,
        EmergencyContact $emergencyContact,
        EmergencyContactService $service,
    ): RedirectResponse {
        $emergencyContact->forceFill([
            'region' => $request->validated('region'),
            'country' => $request->validated('country'),
            'province' => $request->validated('province'),
            'city' => $request->validated('city'),
            'name' => $request->validated('name'),
            'phone' => $request->validated('phone'),
            'type' => $request->validated('type'),
            'description' => $request->validated('description'),
            'sort_order' => (int) $request->validated('sort_order', 0),
            'is_active' => (bool) $request->validated('is_active', true),
        ])->save();

        $service->forgetCache($request->validated('region'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "紧急联系方式「{$emergencyContact->name}」已更新。",
        ]);

        return to_route('admin.emergency-contacts.index');
    }

    public function destroy(
        EmergencyContact $emergencyContact,
        EmergencyContactService $service,
    ): RedirectResponse {
        $name = $emergencyContact->name;
        $region = $emergencyContact->region;

        $emergencyContact->delete();

        $service->forgetCache($region);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "紧急联系方式「{$name}」已删除。",
        ]);

        return to_route('admin.emergency-contacts.index');
    }

    /**
     * @return array<string, string>
     */
    private function typeOptions(): array
    {
        return [
            EmergencyContact::TYPE_HOTLINE => '全国热线',
            EmergencyContact::TYPE_PSYCHOLOGICAL => '心理援助',
            EmergencyContact::TYPE_MEDICAL => '医疗机构',
            EmergencyContact::TYPE_LEGAL => '法律援助',
            EmergencyContact::TYPE_SOCIAL => '社会服务',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function regionOptions(): array
    {
        return [
            'cn' => '中国大陆',
        ];
    }
}
