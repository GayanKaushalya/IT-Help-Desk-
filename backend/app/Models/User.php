<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EthicsPermission;
use App\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    /** Memoised per instance; strict mode forbids undeclared dynamic reads. */
    private ?bool $hrComplaintAccess = null;

    /** Memoised designation row for the separate ethics module. */
    private ?EthicsAccessPermission $ethicsAccessRecord = null;

    private bool $ethicsAccessLoaded = false;

    protected $fillable = [
        'full_name',
        'username',
        'employee_id',
        'epf_number',
        'email',
        'phone',
        'password',
        'role_id',
        'secondary_role_id',
        'branch_id',
        'department_id',
        'job_title',
        'avatar_path',
        'is_active',
        'is_approved',
    ];

    /**
     * Never serialised into an API response.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            // Hashes on assignment, so a plain password can never be persisted.
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    // -----------------------------------------------------------------
    // Relationships
    // -----------------------------------------------------------------

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function secondaryRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'secondary_role_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** Tickets this user raised. */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'requester_id');
    }

    /** Tickets currently owned by this user as an IT agent. */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    /** HR requests currently owned by this user as the primary assignee. */
    public function assignedHrRequests(): HasMany
    {
        return $this->hasMany(HrRequest::class, 'assigned_to');
    }

    /** Administration requests currently owned by this user as the primary assignee. */
    public function assignedAdmRequests(): HasMany
    {
        return $this->hasMany(AdmRequest::class, 'assigned_to');
    }

    /** Administration requests this user raised. */
    public function admRequests(): HasMany
    {
        return $this->hasMany(AdmRequest::class, 'requester_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class, 'author_id');
    }

    /** HR requests and complaints this user raised. */
    public function hrRequests(): HasMany
    {
        return $this->hasMany(HrRequest::class, 'requester_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    // -----------------------------------------------------------------
    // Authorization helpers
    // -----------------------------------------------------------------

    public function hasRole(RoleSlug|string ...$roles): bool
    {
        $slugs = array_map(
            fn (RoleSlug|string $role) => $role instanceof RoleSlug ? $role->value : $role,
            $roles
        );

        foreach ($this->resolveRoles() as $held) {
            if (in_array($held->slug, $slugs, true)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleSlug::SuperAdmin);
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRoleSlug(RoleSlug::staffSlugs());
    }

    public function isHrStaff(): bool
    {
        return $this->hasAnyRoleSlug(RoleSlug::hrStaffSlugs());
    }

    public function isAdministrationStaff(): bool
    {
        return $this->hasAnyRoleSlug(RoleSlug::administrationStaffSlugs());
    }

    /**
     * Administration desk accounts (officers, managers, specialists) that
     * appear in the assign picker. IT administrators stay out of the list.
     */
    public function isAssignableAdmAgent(): bool
    {
        if (! $this->canAccessSystem()) {
            return false;
        }

        if (! $this->hasAnyRoleSlug(RoleSlug::administrationDeskSlugs())) {
            return false;
        }

        $keywords = config('administration.assignable_name_keywords', []);
        if (! is_array($keywords) || $keywords === []) {
            return true;
        }

        $name = mb_strtolower($this->full_name);

        foreach ($keywords as $keyword) {
            if (is_string($keyword) && $keyword !== '' && str_contains($name, mb_strtolower($keyword))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeAssignableAdmAgents(Builder $query): Builder
    {
        $keywords = config('administration.assignable_name_keywords', []);

        $query
            ->active()
            ->where(function (Builder $inner): void {
                $inner->whereHas(
                    'role',
                    fn (Builder $role) => $role->whereIn('slug', RoleSlug::administrationDeskSlugs()),
                )->orWhereHas(
                    'secondaryRole',
                    fn (Builder $role) => $role->whereIn('slug', RoleSlug::administrationDeskSlugs()),
                );
            });

        if (is_array($keywords) && $keywords !== []) {
            $query->where(function (Builder $inner) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    if (! is_string($keyword) || $keyword === '') {
                        continue;
                    }

                    $inner->orWhere('full_name', 'like', '%'.$keyword.'%');
                }
            });
        }

        return $query;
    }

    /**
     * HR Officer / Manager accounts that appear in the assign picker.
     * Admins stay out of the list; only the configured desk names are shown.
     */
    public function isAssignableHrAgent(): bool
    {
        if (! $this->canAccessSystem()) {
            return false;
        }

        if (! $this->hasRole(RoleSlug::HrOfficer, RoleSlug::HrManager)) {
            return false;
        }

        $keywords = config('hr.assignable_name_keywords', []);
        if (! is_array($keywords) || $keywords === []) {
            return true;
        }

        $name = mb_strtolower($this->full_name);

        foreach ($keywords as $keyword) {
            if (is_string($keyword) && $keyword !== '' && str_contains($name, mb_strtolower($keyword))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeAssignableHrAgents(Builder $query): Builder
    {
        $keywords = config('hr.assignable_name_keywords', []);

        $hrSlugs = [RoleSlug::HrOfficer->value, RoleSlug::HrManager->value];

        $query
            ->active()
            ->where(function (Builder $inner) use ($hrSlugs): void {
                $inner->whereHas('role', fn (Builder $role) => $role->whereIn('slug', $hrSlugs))
                    ->orWhereHas('secondaryRole', fn (Builder $role) => $role->whereIn('slug', $hrSlugs));
            });

        if (is_array($keywords) && $keywords !== []) {
            $query->where(function (Builder $inner) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    if (! is_string($keyword) || $keyword === '') {
                        continue;
                    }

                    $inner->orWhere('full_name', 'like', '%'.$keyword.'%');
                }
            });
        }

        return $query;
    }

    /**
     * Confidential HR complaints are visible to managers, holders of the
     * view_confidential permission, and users granted explicit complaint access.
     */
    public function canViewConfidentialHr(): bool
    {
        if ($this->isSuperAdmin() || $this->hasRole(RoleSlug::HrManager, RoleSlug::Administrator)) {
            return true;
        }

        if ($this->hasPermission('hr.requests.view_confidential')) {
            return true;
        }

        return $this->hasHrComplaintAccess();
    }

    /**
     * Counselling meeting requests are opt-in. IT administrators do not
     * automatically receive this access via the general HR manager pack.
     */
    public function canViewCounsellingMeetings(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->hasPermission('hr.meetings.view_counselling');
    }

    public function hasHrComplaintAccess(): bool
    {
        return $this->hrComplaintAccess ??= HrComplaintAccess::query()
            ->where('user_id', $this->getKey())
            ->exists();
    }

    /**
     * Super admins implicitly hold every permission, which keeps the seeded
     * permission matrix from being able to lock everyone out of the system.
     */
    public function hasPermission(string $slug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        foreach ($this->resolveRoles() as $role) {
            $role->loadMissing('permissions');

            if ($role->permissions->contains('slug', $slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Permissions of the separate Whistleblower & Ethics module.
     *
     * Deliberately NOT routed through hasPermission(): IT/HR/Administration
     * roles and the super-admin shortcut never grant ethics case access.
     *   - ethics.report.submit is implicit for every active account.
     *   - ethics.settings.manage is implicit for super admins only, so that
     *     the first officers can always be designated (no case access).
     *   - Everything else comes from a dedicated ethics role or from an
     *     explicit, active designation in ethics_access_permissions.
     */
    public function hasEthicsPermission(EthicsPermission|string $permission): bool
    {
        $slug = $permission instanceof EthicsPermission ? $permission->value : $permission;

        if (! $this->canAccessSystem()) {
            return false;
        }

        if ($slug === EthicsPermission::Submit->value) {
            return true;
        }

        if ($slug === EthicsPermission::SettingsManage->value && $this->isSuperAdmin()) {
            return true;
        }

        foreach ($this->resolveRoles() as $role) {
            if (! in_array($role->slug, RoleSlug::ethicsSlugs(), true)) {
                continue;
            }

            $role->loadMissing('permissions');

            if ($role->permissions->contains('slug', $slug)) {
                return true;
            }
        }

        return $this->ethicsAccessRecord()?->grants($slug) ?? false;
    }

    /** True when the user holds any ethics permission beyond submitting. */
    public function hasEthicsStaffAccess(): bool
    {
        foreach (EthicsPermission::designatable() as $slug) {
            if ($this->hasEthicsPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function ethicsPermissionSlugs(): array
    {
        return array_values(array_filter(
            EthicsPermission::all(),
            fn (string $slug): bool => $this->hasEthicsPermission($slug),
        ));
    }

    private function ethicsAccessRecord(): ?EthicsAccessPermission
    {
        if (! $this->ethicsAccessLoaded) {
            $this->ethicsAccessRecord = EthicsAccessPermission::query()
                ->where('user_id', $this->getKey())
                ->first();
            $this->ethicsAccessLoaded = true;
        }

        return $this->ethicsAccessRecord;
    }

    /**
     * Primary role. Prefer resolveRoles() when checking membership or permissions.
     */
    private function resolveRole(): ?Role
    {
        $this->loadMissing('role');

        return $this->getRelation('role');
    }

    /**
     * Primary + optional secondary role (deduped).
     *
     * @return list<Role>
     */
    public function resolveRoles(): array
    {
        // Strict mode: factory/create instances may omit nullable FKs until refreshed.
        if ($this->exists && ! array_key_exists('secondary_role_id', $this->getAttributes())) {
            $this->forceFill([
                'secondary_role_id' => static::query()->whereKey($this->getKey())->value('secondary_role_id'),
            ])->syncOriginalAttribute('secondary_role_id');
        }

        $this->loadMissing(['role', 'secondaryRole']);

        $roles = [];
        $seen = [];

        foreach ([$this->getRelation('role'), $this->getRelation('secondaryRole')] as $role) {
            if (! $role instanceof Role) {
                continue;
            }

            if (isset($seen[$role->id])) {
                continue;
            }

            $seen[$role->id] = true;
            $roles[] = $role;
        }

        return $roles;
    }

    /**
     * @param  list<string>  $slugs
     */
    private function hasAnyRoleSlug(array $slugs): bool
    {
        foreach ($this->resolveRoles() as $role) {
            if (in_array($role->slug, $slugs, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * All permission slugs granted by every held role, for the session payload.
     *
     * @return array<int, string>
     */
    public function permissionSlugs(): array
    {
        $slugs = [];

        foreach ($this->resolveRoles() as $role) {
            $role->loadMissing('permissions');
            foreach ($role->permissions->pluck('slug') as $slug) {
                $slugs[$slug] = true;
            }
        }

        return array_keys($slugs);
    }

    /**
     * Only approved and active accounts may authenticate.
     */
    public function canAccessSystem(): bool
    {
        return $this->is_active && $this->is_approved;
    }

    // -----------------------------------------------------------------
    // Scopes
    // -----------------------------------------------------------------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_approved', true);
    }

    public function scopeStaff(Builder $query): Builder
    {
        return $query->where(function (Builder $inner): void {
            $inner->whereHas('role', fn (Builder $role) => $role->whereIn('slug', RoleSlug::staffSlugs()))
                ->orWhereHas('secondaryRole', fn (Builder $role) => $role->whereIn('slug', RoleSlug::staffSlugs()));
        });
    }

    public function scopeHrStaff(Builder $query): Builder
    {
        return $query->where(function (Builder $inner): void {
            $inner->whereHas('role', fn (Builder $role) => $role->whereIn('slug', RoleSlug::hrStaffSlugs()))
                ->orWhereHas('secondaryRole', fn (Builder $role) => $role->whereIn('slug', RoleSlug::hrStaffSlugs()));
        });
    }

    public function scopeAdministrationStaff(Builder $query): Builder
    {
        return $query->where(function (Builder $inner): void {
            $inner->whereHas(
                'role',
                fn (Builder $role) => $role->whereIn('slug', RoleSlug::administrationStaffSlugs()),
            )->orWhereHas(
                'secondaryRole',
                fn (Builder $role) => $role->whereIn('slug', RoleSlug::administrationStaffSlugs()),
            );
        });
    }
}
