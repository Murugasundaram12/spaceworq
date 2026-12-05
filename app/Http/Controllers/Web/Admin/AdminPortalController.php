<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Http\Requests\Admin\UpdateCouponRequest;
use App\Http\Requests\Admin\UpdateProviderStatusRequest;
use App\Http\Requests\Admin\VerifyProviderKycRequest;
use App\Models\Amenity;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\City;
use App\Models\Consultation;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Locality;
use App\Models\PartnerInquiry;
use App\Models\PaymentTransaction;
use App\Models\Provider;
use App\Models\ProviderDocument;
use App\Models\ProviderRole;
use App\Models\ProviderSetting;
use App\Models\ProviderUser;
use App\Models\Refund;
use App\Models\ReserveRequest;
use App\Models\SupportTicket;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Models\Workspace;
use App\Models\WorkspaceApprovalHistory;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceImage;
use App\Models\WorkspaceReview;
use App\Models\WorkspaceSubcategory;
use App\Notifications\ProviderApprovalNotification;
use App\Services\Admin\AdminReportQueryService;
use App\Services\Admin\MasterDataService;
use App\Services\Admin\ReviewModerationService;
use App\Services\Admin\SystemSettingService;
use App\Services\AuditLogService;
use App\Services\Payment\RefundAndRevenueService;
use App\Services\Provider\ProviderOnboardingService;
use App\Support\CsvSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPortalController extends Controller
{
    public function __construct(
        private readonly ProviderOnboardingService $onboardingService,
        private readonly ReviewModerationService $reviewModerationService,
        private readonly AuditLogService $auditLogService,
        private readonly RefundAndRevenueService $refundAndRevenueService,
        private readonly MasterDataService $masterDataService,
        private readonly AdminReportQueryService $reportQueryService,
        private readonly SystemSettingService $systemSettingService
    ) {
    }

    public function dashboard(): View|Response
    {
        $revenue = $this->refundAndRevenueService->bookingRevenueMetrics();

        return $this->renderPortalView('admin.dashboard', [
            'metrics' => [
                'customers_total' => User::query()->where('user_type', User::TYPE_CUSTOMER)->count(),
                'providers_total' => Provider::query()->count(),
                'providers_pending' => Provider::query()->where('status', Provider::STATUS_PENDING)->count(),
                'providers_approved' => Provider::query()->where('status', Provider::STATUS_ACTIVE)->count(),
                'providers_rejected' => Provider::query()->where('status', Provider::STATUS_REJECTED)->count(),
                'providers_suspended' => Provider::query()->where('status', Provider::STATUS_SUSPENDED)->count(),
                'providers_kyc_pending' => Provider::query()->where('kyc_status', Provider::KYC_PENDING)->count(),
                'workspaces_total' => Workspace::query()->count(),
                'workspaces_pending_review' => Workspace::query()->where('status', Workspace::STATUS_IN_REVIEW)->count(),
                'workspaces_published' => Workspace::query()->where('is_published', true)->count(),
                'consultations_open' => Consultation::query()->where('status', 'NEW')->count(),
                'partner_inquiries_open' => PartnerInquiry::query()->where('status', 'NEW')->count(),
                'support_tickets_open' => SupportTicket::query()->where('status', SupportTicket::STATUS_OPEN)->count(),
                'reviews_total' => WorkspaceReview::query()->count(),
                'bookings_total' => Booking::query()->count(),
                'bookings_paid' => $revenue['bookings_paid'],
                'gross_paid_revenue' => $revenue['gross_paid_revenue'],
                'refunds_total' => $revenue['refunds_total'],
                'net_revenue' => $revenue['net_revenue'],
                'coupons_active' => Coupon::query()->where('is_active', true)->count(),
                'reserve_requests_total' => ReserveRequest::query()->count(),
                'reserve_requests_open' => ReserveRequest::query()->where('status', 'Open')->count(),
            ],
            'recentAuditLogs' => AuditLog::query()->with('actor:id,name,email')->latest('id')->limit(10)->get(),
        ]);
    }

    public function providers(Request $request): View|Response
    {
        $query = Provider::query()
            ->with(['city:id,name,slug', 'owner:id,name,email,mobile'])
            ->withCount(['workspaces', 'documents'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('kyc_status')) {
            $query->where('kyc_status', (string) $request->input('kyc_status'));
        }
        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(company_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(brand_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(business_email) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(gstin) LIKE ?', [$term])
                    ->orWhereHas('owner', function ($oq) use ($term): void {
                        $oq->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(mobile) LIKE ?', [$term]);
                    });
            });
        }

        return $this->renderPortalView('admin.providers.index', [
            'providers' => $query->paginate(20),
            'cities' => City::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function storeProvider(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', 'unique:users,email'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'company_name' => ['required', 'string', 'max:160'],
            'brand_name' => ['nullable', 'string', 'max:160'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'pan' => ['nullable', 'string', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'onboarding_mode' => ['required', 'string', 'in:PENDING,VERIFIED_ACTIVE'],
        ]);

        $provider = DB::transaction(function () use ($validated, $request): Provider {
            $firstName = trim($validated['first_name']);
            $lastName = trim((string) ($validated['last_name'] ?? ''));
            $fullName = trim($firstName . ' ' . $lastName);
            $email = strtolower(trim($validated['email']));
            $mobile = trim($validated['mobile']);
            $isVerified = $validated['onboarding_mode'] === 'VERIFIED_ACTIVE';

            $user = User::query()->create([
                'first_name' => $firstName,
                'last_name' => $lastName ?: null,
                'name' => $fullName,
                'email' => $email,
                'mobile' => $mobile,
                'user_type' => User::TYPE_PROVIDER,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
                'password' => Hash::make($validated['password']),
            ]);
            $user->assignRole('provider_owner');

            $baseSlug = Str::slug($validated['company_name']) ?: 'provider';
            $slug = $baseSlug;
            $suffix = 1;
            while (Provider::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . (++$suffix);
            }

            $provider = Provider::query()->create([
                'owner_user_id' => $user->id,
                'company_name' => trim($validated['company_name']),
                'slug' => $slug,
                'brand_name' => !empty($validated['brand_name']) ? trim($validated['brand_name']) : trim($validated['company_name']),
                'business_email' => $email,
                'business_phone' => $mobile,
                'city_id' => (int) $validated['city_id'],
                'gstin' => !empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null,
                'pan' => !empty($validated['pan']) ? strtoupper(trim($validated['pan'])) : null,
                'address' => $validated['address'] ?? null,
                'status' => $isVerified ? Provider::STATUS_ACTIVE : Provider::STATUS_PENDING,
                'kyc_status' => $isVerified ? Provider::KYC_VERIFIED : Provider::KYC_NOT_SUBMITTED,
                'submitted_at' => now(),
                'verified_at' => $isVerified ? now() : null,
                'verified_by' => $isVerified ? $request->user()->id : null,
                'status_updated_at' => now(),
                'status_updated_by' => $request->user()->id,
            ]);

            $ownerRole = ProviderRole::query()->create([
                'provider_id' => $provider->id,
                'workspace_id' => null,
                'name' => 'Provider Admin',
                'description' => 'Full provider organization owner role.',
                'permissions' => ProviderRole::CANONICAL_PERMISSIONS,
                'is_system' => true,
            ]);

            ProviderUser::query()->create([
                'provider_id' => $provider->id,
                'user_id' => $user->id,
                'workspace_id' => null,
                'provider_role_id' => $ownerRole->id,
                'role_name' => 'Provider Admin',
                'is_owner' => true,
                'status' => ProviderUser::STATUS_ACTIVE,
                'invited_by' => $request->user()->id,
            ]);

            ProviderSetting::query()->create([
                'provider_id' => $provider->id,
                'notification_email' => $email,
            ]);

            $this->auditLogService->log('admin.provider_created', $request->user(), $provider, [
                'company_name' => $provider->company_name,
                'onboarding_mode' => $validated['onboarding_mode'],
            ], $provider->id, $request);

            return $provider;
        });

        $message = "Provider [{$provider->company_name}] onboarded successfully.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'data' => $provider], 201);
        }

        return redirect()->route('admin.providers.show', $provider)->with('status', $message);
    }

    public function showProvider(Provider $provider): View|Response
    {
        $provider->load([
            'owner:id,name,email,mobile,status',
            'city:id,name,slug',
            'settings',
            'documents',
            'bankAccounts',
            'workspaces.category:id,name',
            'workspaces.city:id,name',
            'statusUpdatedBy:id,name,email',
        ]);

        return $this->renderPortalView('admin.providers.show', [
            'provider' => $provider,
        ]);
    }

    public function updateProviderStatus(Provider $provider, UpdateProviderStatusRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        $updated = $this->onboardingService->updateStatus(
            $provider,
            $request->user(),
            $validated['status'],
            $validated['notes'] ?? null,
            $request
        );

        $message = "Provider status updated to {$updated->statusLabel()}.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'status' => $updated->status]);
        }

        return back()->with('status', $message);
    }

    public function verifyProviderKyc(Provider $provider, VerifyProviderKycRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        $updated = $this->onboardingService->reviewKyc($provider, $request->user(), $validated, $request);
        $message = "Provider KYC updated to {$updated->kycStatusLabel()}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'kyc_status' => $updated->kyc_status,
                'status' => $updated->status,
            ]);
        }

        return back()->with('status', $message);
    }

    public function downloadProviderDocument(ProviderDocument $document): StreamedResponse
    {
        return $this->onboardingService->downloadDocument($document);
    }

    public function workspaces(Request $request): View|Response
    {
        $query = Workspace::query()
            ->with(['provider:id,company_name,kyc_status,status', 'category:id,code,name', 'city:id,name'])
            ->latest('id');

        if ($request->filled('approval_status')) {
            $query->where('approval_status', (string) $request->input('approval_status'));
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('provider_id')) {
            $query->where('provider_id', (int) $request->input('provider_id'));
        }
        if ($request->filled('city_id')) {
            $query->where('city_id', (int) $request->input('city_id'));
        }
        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$term])
                    ->orWhereHas('provider', function ($pq) use ($term): void {
                        $pq->whereRaw('LOWER(company_name) LIKE ?', [$term]);
                    });
            });
        }

        return $this->renderPortalView('admin.workspaces.index', [
            'workspaces' => $query->paginate(20),
            'providers' => Provider::query()->orderBy('company_name')->get(['id', 'company_name']),
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function showWorkspace(Workspace $workspace): View|Response
    {
        $workspace->load([
            'provider:id,company_name,brand_name,business_email,business_phone,status,kyc_status,owner_user_id',
            'provider.owner:id,name,email,mobile',
            'category:id,code,name',
            'subcategory:id,code,name',
            'city:id,name,slug',
            'locality:id,name',
            'amenities:id,name,icon_key',
            'images' => fn($q) => $q->orderBy('sort_order'),
            'floors',
            'listingConfigs.subcategory:id,name',
            'approvalHistories.actor:id,name,email',
        ]);

        return $this->renderPortalView('admin.workspaces.show', [
            'workspace' => $workspace,
        ]);
    }

    public function showWorkspaceImage(Workspace $workspace, WorkspaceImage $image): StreamedResponse
    {
        if ($image->workspace_id !== $workspace->id) {
            abort(404, 'Workspace image not found.');
        }

        $disk = Storage::disk($image->disk ?: 'local');
        if (!$disk->exists($image->storage_path)) {
            abort(404, 'Image file not found.');
        }

        return $disk->response($image->storage_path, $image->original_filename, [
            'Content-Type' => $image->mime_type,
        ]);
    }

    public function decideWorkspace(Workspace $workspace, Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:APPROVE,REJECT,SUSPEND,UNPUBLISH'],
            'notes' => ['nullable', 'string', 'max:1000', 'required_if:decision,REJECT,SUSPEND'],
        ]);

        $workspace->loadMissing(['provider.owner', 'city']);
        $decision = $validated['decision'];

        if ($decision === 'APPROVE') {
            if ($workspace->status === Workspace::STATUS_ACTIVE && $workspace->approval_status === Workspace::APPROVAL_APPROVED) {
                if (! $workspace->city || ! $workspace->city->is_active) {
                    throw ValidationException::withMessages([
                        'city' => ['Cannot approve or publish a workspace under an inactive city.'],
                    ]);
                }

                $message = "Workspace [{$workspace->name}] is already APPROVED and ACTIVE.";
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message, 'status' => $workspace->status]);
                }
                return back()->with('status', $message);
            }

            if (!$workspace->provider || !$workspace->provider->isVerifiedAndActive()) {
                throw ValidationException::withMessages([
                    'provider' => ['Provider account must be ACTIVE and KYC VERIFIED before approving a workspace.'],
                ]);
            }

            if (!$workspace->city || !$workspace->city->is_active) {
                throw ValidationException::withMessages([
                    'city' => ['Cannot approve or publish a workspace under an inactive city.'],
                ]);
            }
        }

        if ($decision === 'REJECT' && $workspace->status === Workspace::STATUS_REJECTED && $workspace->approval_status === Workspace::APPROVAL_REJECTED) {
            $message = "Workspace [{$workspace->name}] is already REJECTED.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'status' => $workspace->status]);
            }
            return back()->with('status', $message);
        }

        DB::transaction(function () use ($workspace, $decision, $validated, $request): void {
            $fromStatus = $workspace->status;
            $updates = match ($decision) {
                'APPROVE' => [
                    'status' => Workspace::STATUS_ACTIVE,
                    'approval_status' => Workspace::APPROVAL_APPROVED,
                    'is_published' => true,
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ],
                'REJECT' => [
                    'status' => Workspace::STATUS_REJECTED,
                    'approval_status' => Workspace::APPROVAL_REJECTED,
                    'is_published' => false,
                ],
                'SUSPEND' => [
                    'status' => Workspace::STATUS_SUSPENDED,
                    'is_published' => false,
                ],
                'UNPUBLISH' => [
                    'status' => Workspace::STATUS_INACTIVE,
                    'is_published' => false,
                ],
            };

            $updates['updated_by'] = $request->user()->id;
            $workspace->forceFill($updates)->save();

            WorkspaceApprovalHistory::query()->create([
                'workspace_id' => $workspace->id,
                'actor_user_id' => $request->user()->id,
                'from_status' => $fromStatus,
                'to_status' => $updates['status'],
                'notes' => $validated['notes'] ?? "Workspace decision: {$decision}",
            ]);
        });

        $this->auditLogService->log('admin.workspace_' . strtolower($decision), $request->user(), $workspace, [
            'decision' => $decision,
            'notes' => $validated['notes'] ?? null,
        ], $workspace->provider_id, $request);

        if ($workspace->provider?->owner) {
            $workspace->provider->owner->notify(new ProviderApprovalNotification(
                'Workspace',
                $workspace->id,
                $workspace->name,
                $decision,
                $validated['notes'] ?? null
            ));
        }

        $message = "Workspace decision [{$decision}] recorded.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'status' => $workspace->fresh()->status]);
        }

        return back()->with('status', $message);
    }

    public function customers(Request $request): View|Response
    {
        $query = User::query()
            ->where('user_type', User::TYPE_CUSTOMER)
            ->with('customerProfile')
            ->withCount(['bookings', 'reserveRequests'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(mobile) LIKE ?', [$term])
                    ->orWhereHas('customerProfile', function ($pq) use ($term): void {
                        $pq->whereRaw('LOWER(company_name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(gstin) LIKE ?', [$term]);
                    });
            });
        }

        return $this->renderPortalView('admin.customers.index', [
            'customers' => $query->paginate(20),
        ]);
    }

    public function showCustomer(User $user): View|Response
    {
        if ($user->user_type !== User::TYPE_CUSTOMER) {
            abort(404, 'Customer account not found.');
        }

        $user->load('customerProfile.preferredCity');

        return $this->renderPortalView('admin.customers.show', [
            'customer' => $user,
            'bookings' => Booking::query()
                ->where('customer_user_id', $user->id)
                ->with(['workspace:id,name,code', 'provider:id,company_name', 'paymentTransactions'])
                ->latest('id')
                ->limit(25)
                ->get(),
            'reserveRequests' => ReserveRequest::query()
                ->where('customer_user_id', $user->id)
                ->with(['workspace:id,name,code', 'provider:id,company_name'])
                ->latest('id')
                ->limit(25)
                ->get(),
            'supportTickets' => SupportTicket::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->limit(15)
                ->get(),
        ]);
    }

    public function updateCustomerStatus(User $user, Request $request): JsonResponse|RedirectResponse
    {
        if ($user->user_type !== User::TYPE_CUSTOMER) {
            abort(404, 'Customer account not found.');
        }

        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                'in:' . implode(',', [
                    User::STATUS_ACTIVE,
                    User::STATUS_SUSPENDED,
                    User::STATUS_INACTIVE,
                ])
            ],
        ]);

        $updates = ['status' => $validated['status']];
        if ($validated['status'] === User::STATUS_ACTIVE && !$user->email_verified_at) {
            $updates['email_verified_at'] = now();
        }

        $user->forceFill($updates)->save();
        if ($validated['status'] === User::STATUS_SUSPENDED) {
            $user->tokens()->delete();
        }

        $this->auditLogService->log('admin.customer_status_updated', $request->user(), $user, [
            'status' => $validated['status'],
        ], null, $request);

        $message = 'Customer account status updated.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }

    public function consultations(Request $request): View|Response
    {
        $query = Consultation::query()->with('handler:id,name,email')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return $this->renderPortalView('admin.consultations.index', [
            'consultations' => $query->paginate(20),
        ]);
    }

    public function updateConsultation(Consultation $consultation, Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:NEW,CONTACTED,QUALIFIED,CLOSED'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $consultation->forceFill(array_merge($validated, [
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]))->save();

        $this->auditLogService->log('admin.consultation_updated', $request->user(), $consultation, $validated, null, $request);
        $message = 'Consultation updated.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'data' => $consultation]);
        }

        return back()->with('status', $message);
    }

    public function partnerInquiries(Request $request): View|Response
    {
        $query = PartnerInquiry::query()->with('handler:id,name,email')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('inquiry_type')) {
            $query->where('inquiry_type', (string) $request->input('inquiry_type'));
        }

        return $this->renderPortalView('admin.partner-inquiries.index', [
            'inquiries' => $query->paginate(20),
        ]);
    }

    public function updatePartnerInquiry(PartnerInquiry $inquiry, Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:NEW,CONTACTED,ONBOARDING,CLOSED'],
            'admin_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $inquiry->forceFill(array_merge($validated, [
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]))->save();

        $this->auditLogService->log('admin.partner_inquiry_updated', $request->user(), $inquiry, $validated, null, $request);
        $message = 'Partner inquiry updated.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'data' => $inquiry]);
        }

        return back()->with('status', $message);
    }

    public function supportTickets(Request $request): View|Response
    {
        $query = SupportTicket::query()->with(['user:id,name,email', 'assignedAdmin:id,name,email'])->latest('id');
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return $this->renderPortalView('admin.support-tickets.index', [
            'tickets' => $query->paginate(20),
        ]);
    }

    public function updateSupportTicket(SupportTicket $ticket, Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                'in:' . implode(',', [
                    SupportTicket::STATUS_OPEN,
                    SupportTicket::STATUS_IN_PROGRESS,
                    SupportTicket::STATUS_RESOLVED,
                    SupportTicket::STATUS_CLOSED,
                ])
            ],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $ticket->forceFill([
            'status' => $validated['status'],
            'resolution_notes' => $validated['resolution_notes'] ?? $ticket->resolution_notes,
            'assigned_admin_id' => $request->user()->id,
        ])->save();

        $this->auditLogService->log('admin.support_ticket_updated', $request->user(), $ticket, [
            'status' => $ticket->status,
        ], null, $request);

        $message = 'Support ticket updated.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }

    public function reviews(Request $request): View|Response
    {
        return $this->renderPortalView('admin.reviews.index', [
            'reviews' => $this->reviewModerationService->paginate($request),
        ]);
    }

    public function moderateReview(WorkspaceReview $review, Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'is_visible' => ['required', 'boolean'],
            'moderation_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->reviewModerationService->moderate(
            $review,
            $request->user(),
            (bool) $validated['is_visible'],
            $validated['moderation_notes'] ?? null,
            $request
        );

        $message = 'Workspace review moderation updated.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'data' => $updated]);
        }

        return back()->with('status', $message);
    }

    public function masterData(): View|Response
    {
        return $this->renderPortalView('admin.master-data.index', [
            'cities' => City::query()->orderBy('sort_order')->get(),
            'localities' => Locality::query()->with('city:id,name')->orderBy('name')->get(),
            'categories' => WorkspaceCategory::query()->with('subcategories')->orderBy('sort_order')->get(),
            'amenities' => Amenity::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function storeCity(Request $request): JsonResponse|RedirectResponse
    {
        $city = $this->masterDataService->storeCity($request);

        $this->auditLogService->log('admin.city_created', $request->user(), $city, ['name' => $city->name], null, $request);
        $message = 'City created.';

        return $request->expectsJson() ? response()->json(['message' => $message, 'data' => $city], 201) : back()->with('status', $message);
    }

    public function updateCity(City $city, Request $request): JsonResponse|RedirectResponse
    {
        $city = $this->masterDataService->updateCity($city, $request);

        $this->auditLogService->log('admin.city_updated', $request->user(), $city, [], null, $request);
        $message = 'City updated.';

        return $request->expectsJson() ? response()->json(['message' => $message, 'data' => $city]) : back()->with('status', $message);
    }

    public function storeLocality(Request $request): JsonResponse|RedirectResponse
    {
        $locality = $this->masterDataService->storeLocality($request);

        $this->auditLogService->log('admin.locality_created', $request->user(), $locality, ['name' => $locality->name], null, $request);
        $message = 'Locality created.';

        return $request->expectsJson() ? response()->json(['message' => $message, 'data' => $locality], 201) : back()->with('status', $message);
    }

    public function updateLocality(Locality $locality, Request $request): JsonResponse|RedirectResponse
    {
        $locality = $this->masterDataService->updateLocality($locality, $request);

        $this->auditLogService->log('admin.locality_updated', $request->user(), $locality, [], null, $request);
        $message = 'Locality updated.';

        return $request->expectsJson() ? response()->json(['message' => $message, 'data' => $locality]) : back()->with('status', $message);
    }

    public function storeCategory(Request $request): JsonResponse|RedirectResponse
    {
        $category = $this->masterDataService->storeCategory($request);

        $this->auditLogService->log('admin.category_created', $request->user(), $category, ['code' => $category->code], null, $request);
        $message = 'Workspace category created.';

        return $request->expectsJson() ? response()->json(['message' => $message, 'data' => $category], 201) : back()->with('status', $message);
    }

    public function storeSubcategory(Request $request): JsonResponse|RedirectResponse
    {
        $subcategory = $this->masterDataService->storeSubcategory($request);

        $this->auditLogService->log('admin.subcategory_created', $request->user(), $subcategory, ['code' => $subcategory->code], null, $request);
        $message = 'Workspace subcategory created.';

        return $request->expectsJson() ? response()->json(['message' => $message, 'data' => $subcategory], 201) : back()->with('status', $message);
    }

    public function storeAmenity(Request $request): JsonResponse|RedirectResponse
    {
        $amenity = $this->masterDataService->storeAmenity($request);

        $this->auditLogService->log('admin.amenity_created', $request->user(), $amenity, ['name' => $amenity->name], null, $request);
        $message = 'Amenity created.';

        return $request->expectsJson() ? response()->json(['message' => $message, 'data' => $amenity], 201) : back()->with('status', $message);
    }

    public function updateAmenity(Amenity $amenity, Request $request): JsonResponse|RedirectResponse
    {
        $amenity = $this->masterDataService->updateAmenity($amenity, $request);
        $message = 'Amenity updated.';

        return $request->expectsJson() ? response()->json(['message' => $message, 'data' => $amenity]) : back()->with('status', $message);
    }

    public function auditLogs(Request $request): View|Response
    {
        $query = AuditLog::query()->with(['actor:id,name,email'])->latest('id');
        if ($request->filled('action')) {
            $query->where('action', (string) $request->input('action'));
        }
        if ($request->filled('provider_id')) {
            $query->where('provider_id', (int) $request->input('provider_id'));
        }

        return $this->renderPortalView('admin.audit-logs.index', [
            'auditLogs' => $query->paginate(30),
        ]);
    }

    public function bookings(Request $request): View|Response
    {
        $query = Booking::query()
            ->with([
                'workspace:id,name,code',
                'provider:id,company_name',
                'customer:id,name,email,mobile',
                'paymentTransactions' => fn($q) => $q->latest('id'),
            ])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', (string) $request->input('payment_status'));
        }
        if ($request->filled('provider_id')) {
            $query->where('provider_id', (int) $request->input('provider_id'));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('booking_date', '>=', (string) $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('booking_date', '<=', (string) $request->input('to_date'));
        }
        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(booking_reference) LIKE ?', [$term])
                    ->orWhereHas('customer', function ($cq) use ($term): void {
                        $cq->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                    })
                    ->orWhereHas('workspace', function ($wq) use ($term): void {
                        $wq->whereRaw('LOWER(name) LIKE ?', [$term]);
                    });
            });
        }

        return $this->renderPortalView('admin.bookings.index', [
            'bookings' => $query->paginate(20),
            'providers' => Provider::query()->orderBy('company_name')->get(['id', 'company_name']),
        ]);
    }

    public function showBooking(Booking $booking): View|Response
    {
        $booking->load([
            'workspace.city:id,name',
            'workspace.category:id,name',
            'provider:id,company_name,business_email,business_phone',
            'customer.customerProfile',
            'assignedStaff.user:id,name,email',
            'items',
            'coupon',
            'paymentTransactions' => fn($q) => $q->latest('id'),
            'cancellationRecord',
            'refunds' => fn($q) => $q->latest('id'),
        ]);

        return $this->renderPortalView('admin.bookings.show', [
            'booking' => $booking,
            'refundSummary' => $this->refundAndRevenueService->bookingRefundSummary($booking),
        ]);
    }

    public function recordBookingRefund(Booking $booking, Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'gateway_refund_id' => ['nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $refund = $this->refundAndRevenueService->recordRefund($booking, $request->user(), $validated, $request);

        $message = "Refund of ₹" . number_format((float) $refund->amount, 2) . " recorded for {$booking->booking_reference}.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'data' => $refund], 201);
        }

        return back()->with('status', $message);
    }

    public function reserveRequests(Request $request): View|Response
    {
        $query = ReserveRequest::query()
            ->with([
                'workspace:id,name,code',
                'provider:id,company_name',
                'customer:id,name,email,mobile',
                'assignedStaff.user:id,name',
            ])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('provider_id')) {
            $query->where('provider_id', (int) $request->input('provider_id'));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', (string) $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', (string) $request->input('to_date'));
        }
        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(request_code) LIKE ?', [$term])
                    ->orWhereHas('customer', function ($cq) use ($term): void {
                        $cq->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                    })
                    ->orWhereHas('workspace', function ($wq) use ($term): void {
                        $wq->whereRaw('LOWER(name) LIKE ?', [$term]);
                    });
            });
        }

        return $this->renderPortalView('admin.reserve-requests.index', [
            'reserveRequests' => $query->paginate(20),
            'providers' => Provider::query()->orderBy('company_name')->get(['id', 'company_name']),
        ]);
    }

    public function payments(Request $request): View|Response
    {
        $txQuery = PaymentTransaction::query()
            ->with([
                'booking:id,booking_reference,workspace_id,provider_id,total_amount,payment_status',
                'booking.workspace:id,name',
                'customer:id,name,email,mobile',
            ])
            ->latest('id');

        if ($request->filled('status')) {
            $txQuery->where('status', (string) $request->input('status'));
        }
        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $txQuery->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(gateway_order_id) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(gateway_payment_id) LIKE ?', [$term])
                    ->orWhereHas('booking', function ($bq) use ($term): void {
                        $bq->whereRaw('LOWER(booking_reference) LIKE ?', [$term]);
                    })
                    ->orWhereHas('customer', function ($cq) use ($term): void {
                        $cq->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                    });
            });
        }

        $ledgerSummary = $this->refundAndRevenueService->paymentLedgerSummary();

        return $this->renderPortalView('admin.payments.index', [
            'transactions' => $txQuery->paginate(20),
            'refunds' => Refund::query()
                ->with(['booking:id,booking_reference', 'paymentTransaction:id,gateway_payment_id'])
                ->latest('id')
                ->limit(20)
                ->get(),
            'webhookEvents' => WebhookEvent::query()->latest('id')->limit(20)->get(),
            'summary' => array_merge($ledgerSummary, [
                'webhooks_total' => WebhookEvent::query()->count(),
            ]),
        ]);
    }

    public function coupons(Request $request): View|Response
    {
        $query = Coupon::query()->withCount('usages')->latest('id');
        $archivedQuery = Coupon::onlyTrashed()->withCount('usages')->latest('deleted_at');
        $usagesQuery = CouponUsage::query()
            ->with(['coupon:id,code,title,deleted_at', 'user:id,name,email', 'booking:id,booking_reference,status,total_amount'])
            ->latest('id');

        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $filter = function ($q) use ($term): void {
                $q->whereRaw('LOWER(code) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(title) LIKE ?', [$term]);
            };
            $query->where($filter);
            $archivedQuery->where($filter);
            $usagesQuery->whereHas('coupon', fn ($q) => $q->withTrashed()->where($filter));
        }

        return $this->renderPortalView('admin.coupons.index', [
            'coupons' => $query->paginate(20),
            'archivedCoupons' => $archivedQuery->limit(20)->get(),
            'recentUsages' => $usagesQuery->limit(25)->get(),
            'categories' => WorkspaceCategory::query()->orderBy('sort_order')->get(['id', 'code', 'name']),
        ]);
    }

    public function storeCoupon(StoreCouponRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active', true);

        $coupon = Coupon::query()->create($validated);

        $this->auditLogService->log('admin.coupon_created', $request->user(), $coupon, [
            'code' => $coupon->code,
        ], null, $request);

        $message = "Coupon [{$coupon->code}] created.";

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'data' => $coupon], 201)
            : back()->with('status', $message);
    }

    public function updateCoupon(Coupon $coupon, UpdateCouponRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active');

        $coupon->forceFill($validated)->save();

        $this->auditLogService->log('admin.coupon_updated', $request->user(), $coupon, [
            'code' => $coupon->code,
        ], null, $request);

        $message = "Coupon [{$coupon->code}] updated.";

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'data' => $coupon])
            : back()->with('status', $message);
    }

    public function deleteCoupon(Coupon $coupon, Request $request): JsonResponse|RedirectResponse
    {
        $code = $coupon->code;
        $usageCount = DB::transaction(function () use ($coupon): int {
            $usagesCount = $coupon->usages()->count();
            $coupon->is_active = false;
            $coupon->save();
            $coupon->delete();

            return $usagesCount;
        });

        $this->auditLogService->log('admin.coupon_deleted', $request->user(), $coupon, [
            'code' => $code,
            'archived' => true,
            'usages_preserved' => $usageCount,
        ], null, $request);

        $message = "Coupon [{$code}] archived; historical usage records ({$usageCount}) preserved.";

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'usages_preserved' => $usageCount])
            : back()->with('status', $message);
    }

    public function settings(): View|Response
    {
        return $this->renderPortalView('admin.settings.index', [
            'settings' => SystemSetting::query()->with('updater:id,name,email')->orderBy('group')->orderBy('key')->get(),
        ]);
    }

    public function upsertSetting(Request $request): JsonResponse|RedirectResponse
    {
        $result = $this->systemSettingService->upsertFromRequest($request);
        $isBatch = is_array($result);
        $message = $isBatch
            ? count($result) . ' system settings saved.'
            : "System setting [{$result->key}] saved.";

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'data' => $result])
            : back()->with('status', $message);
    }

    public function bookingsReport(Request $request): View|Response
    {
        $rows = $this->reportQueryService->bookingsQuery($request)
            ->limit(2500)
            ->get();

        return $this->renderPortalView('admin.reports.bookings', [
            'rows' => $rows,
            'providers' => Provider::query()->orderBy('company_name')->get(['id', 'company_name']),
            'workspaces' => Workspace::query()->orderBy('name')->get(['id', 'name']),
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'categories' => WorkspaceCategory::query()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function bookingsReportExport(Request $request): StreamedResponse
    {
        $rows = $this->reportQueryService->bookingsQuery($request)->limit(5000)->get();
        $filename = 'admin-bookings-revenue-report.csv';
        $this->logCsvExport($request, 'bookings', $filename, $rows->count());

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Booking Ref', 'Provider', 'Workspace', 'City', 'Category', 'Customer', 'Booking Date', 'Slot', 'Seats', 'Total Amount', 'Payment Status', 'Status', 'Created At']);
            foreach ($rows as $r) {
                fputcsv($out, CsvSanitizer::sanitizeRow([
                    $r->booking_reference,
                    $r->provider?->company_name ?? '',
                    $r->workspace?->name ?? '',
                    $r->workspace?->city?->name ?? '',
                    $r->workspace?->category?->name ?? '',
                    $r->contact_name ?: ($r->customer?->name ?? ''),
                    $r->booking_date?->toDateString() ?? '',
                    $r->slot,
                    $r->seat_count,
                    $r->total_amount,
                    $r->payment_status,
                    $r->status,
                    $r->created_at?->toIso8601String() ?? '',
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function reserveRequestsReport(Request $request): View|Response
    {
        $rows = $this->reportQueryService->reserveRequestsQuery($request)
            ->limit(2500)
            ->get();

        return $this->renderPortalView('admin.reports.reserve-requests', [
            'rows' => $rows,
            'providers' => Provider::query()->orderBy('company_name')->get(['id', 'company_name']),
            'workspaces' => Workspace::query()->orderBy('name')->get(['id', 'name']),
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'categories' => WorkspaceCategory::query()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function reserveRequestsReportExport(Request $request): StreamedResponse
    {
        $rows = $this->reportQueryService->reserveRequestsQuery($request)->limit(5000)->get();
        $filename = 'admin-reserve-requests-report.csv';
        $this->logCsvExport($request, 'reserve_requests', $filename, $rows->count());

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Request Code', 'Provider', 'Workspace', 'City', 'Category', 'Customer', 'Requested Seats', 'Move-in Date', 'Status', 'Created At']);
            foreach ($rows as $r) {
                fputcsv($out, CsvSanitizer::sanitizeRow([
                    $r->request_code,
                    $r->provider?->company_name ?? '',
                    $r->workspace?->name ?? '',
                    $r->workspace?->city?->name ?? '',
                    $r->workspace?->category?->name ?? '',
                    $r->customer?->name ?? '',
                    $r->requested_seats,
                    $r->move_in_date?->toDateString() ?? '',
                    $r->status,
                    $r->created_at?->toIso8601String() ?? '',
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function inventoryReport(Request $request): View|Response
    {
        $rows = $this->reportQueryService->inventoryQuery($request)
            ->limit(2500)
            ->get();

        return $this->renderPortalView('admin.reports.inventory', [
            'rows' => $rows,
            'providers' => Provider::query()->orderBy('company_name')->get(['id', 'company_name']),
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'categories' => WorkspaceCategory::query()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function inventoryReportExport(Request $request): StreamedResponse
    {
        $rows = $this->reportQueryService->inventoryQuery($request)->limit(5000)->get();
        $filename = 'admin-workspace-inventory-report.csv';
        $this->logCsvExport($request, 'inventory', $filename, $rows->count());

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Workspace Code', 'Workspace Name', 'Provider', 'City', 'Category', 'Available Seats', 'Total Seats', 'Status', 'Approval Status', 'Published']);
            foreach ($rows as $ws) {
                fputcsv($out, CsvSanitizer::sanitizeRow([
                    $ws->code,
                    $ws->name,
                    $ws->provider?->company_name ?? '',
                    $ws->city?->name ?? '',
                    $ws->category?->name ?? '',
                    $ws->available_seats,
                    $ws->total_seats,
                    $ws->status,
                    $ws->approval_status,
                    $ws->is_published ? 'YES' : 'NO',
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function logCsvExport(Request $request, string $reportType, string $filename, int $rowCount): void
    {
        $safeFilters = [];
        foreach (['provider_id', 'workspace_id', 'city_id', 'city', 'category_id', 'category', 'status', 'from_date', 'to_date'] as $key) {
            if (! $request->filled($key)) {
                continue;
            }
            $value = trim((string) $request->input($key));
            if ($value !== '' && strtolower($value) !== 'all') {
                $safeFilters[$key] = in_array($key, ['provider_id', 'workspace_id', 'city_id', 'category_id'], true)
                    ? (int) $value
                    : $value;
            }
        }

        $this->auditLogService->log('admin.report_exported', $request->user(), null, [
            'report_type' => $reportType,
            'filename' => $filename,
            'row_count' => $rowCount,
            'filters' => $safeFilters,
        ], null, $request);
    }
}
