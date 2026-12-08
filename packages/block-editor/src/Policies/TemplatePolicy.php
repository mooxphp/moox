<?php

declare(strict_types=1);

namespace Moox\BlockEditor\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Moox\BlockEditor\Models\Template;
use Moox\Core\Policies\BasePolicy;

class TemplatePolicy extends BasePolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->allows($user, 'ViewAny:Template');
    }

    public function view(Authenticatable $user, Template $template): bool
    {
        return $this->allows($user, 'View:Template');
    }

    public function create(Authenticatable $user): bool
    {
        return $this->allows($user, 'Create:Template');
    }

    public function update(Authenticatable $user, Template $template): bool
    {
        return $this->allows($user, 'Update:Template');
    }

    public function delete(Authenticatable $user, Template $template): bool
    {
        return $this->allows($user, 'Delete:Template');
    }
}
