<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Support\Admin\SystemAdminIdentity;
use Illuminate\Console\Command;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

class AuditSystemAdmin extends Command
{
    protected $signature = 'smask:system-admin-audit';

    protected $description = 'SMASK システム管理者のidentity・権限・Password hash fingerprintを読み取り専用で確認します。';

    public function handle(): int
    {
        $accounts = User::query()
            ->whereHas('roles', fn ($roles) => $roles->where('code', SystemAdminIdentity::ROLE))
            ->with('roles.permissions')
            ->orderBy('users.id')
            ->get();

        if ($accounts->count() !== 1) {
            $this->error('system_admin countが1ではありません。変更せず調査を停止してください。');

            return SymfonyCommand::FAILURE;
        }

        $account = $accounts->firstOrFail();
        $permissions = $account->roles
            ->flatMap(fn (Role $role) => $role->permissions->pluck('code'))
            ->unique()
            ->sort()
            ->values()
            ->all();
        $expected = SystemAdminIdentity::EXPECTED_PERMISSIONS;
        sort($expected);
        $missing = array_values(array_diff($expected, $permissions));
        $unexpected = array_values(array_diff($permissions, $expected));

        $this->line('Login ID: '.$account->username);
        $this->line('Display Name: '.$account->name);
        $this->line('Active: '.($account->is_active ? 'YES' : 'NO'));
        $this->line('Role: '.SystemAdminIdentity::ROLE);
        $this->line('system_admin count: '.$accounts->count());
        $this->line('Expected permissions: '.count($expected));
        $this->line('Effective permissions: '.count($permissions));
        $this->line('Missing permissions: '.count($missing));
        $this->line('Unexpected permissions: '.count($unexpected));
        $this->line('Password hash fingerprint (SHA-256): '.strtoupper(hash('sha256', $account->getAuthPassword())));

        $valid = $account->username === SystemAdminIdentity::USERNAME
            && $account->name === SystemAdminIdentity::DISPLAY_NAME
            && $account->is_active
            && $account->hasRole(SystemAdminIdentity::ROLE)
            && $missing === []
            && $unexpected === [];

        if (! $valid) {
            $this->error('Canonical system administrator invariant: FAIL');

            return SymfonyCommand::FAILURE;
        }

        $this->info('Canonical system administrator invariant: PASS');

        return SymfonyCommand::SUCCESS;
    }
}
