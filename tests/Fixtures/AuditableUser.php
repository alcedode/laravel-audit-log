<?php

declare(strict_types=1);

namespace Alcedo\AuditLog\Tests\Fixtures;

use Alcedo\AuditLog\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property ?string $tenant_id
 * @property string $name
 * @property string $email
 * @property ?string $password
 * @property ?string $api_token
 * @property ?string $internal_secret_note
 */
final class AuditableUser extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $table = 'test_users';

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'api_token',
        'internal_secret_note',
    ];

    /** @var list<string> */
    protected array $auditExclude = [
        'internal_secret_note',
    ];
}
