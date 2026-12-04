<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * The signed-in user's own session payload. Adds the separate Whistleblower &
 * Ethics permissions, which are resolved outside the ordinary role matrix and
 * are only ever disclosed to the account itself (never in admin user lists).
 *
 * @mixin User
 */
class AuthUserResource extends UserResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'ethics_permissions' => $this->resource->ethicsPermissionSlugs(),
        ]);
    }
}
