<?php

declare(strict_types=1);

namespace Moox\Department\Models;

use Illuminate\Database\Eloquent\Model;
use Moox\Core\Traits\Relations\HasRelations;
use Moox\Support\Active\Models\HasActive;
use Moox\Support\Archive\Models\HasArchive;
use Moox\Support\Audit\Models\HasAudit;
use Moox\Support\Data\Models\HasData;
use Moox\Support\External\Models\HasExternal;
use Moox\Support\Identity\Models\HasIdentifier;
use Moox\Support\SoftDelete\Models\HasSoftDelete;

class Department extends Model
{
    use HasActive;
    use HasArchive;
    use HasAudit;
    use HasData;
    use HasExternal;
    use HasIdentifier;
    use HasRelations;
    use HasSoftDelete;

    protected $table = 'departments';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'note',
        'contact_id',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    public static function getResourceName(): string
    {
        return 'department';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contact_id' => 'integer',
        ];
    }
}
