<?php

/**
 * Made-up records for the browser test, in a fresh Krayin:
 *   php tests/demo.php /path/to/krayin
 */

use Illuminate\Contracts\Console\Kernel;
use Webkul\Contact\Models\Organization;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Type;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

$krayin = rtrim($argv[1], '/');
require $krayin.'/vendor/autoload.php';
(require $krayin.'/bootstrap/app.php')->make(Kernel::class)->bootstrap();

$user = fn (string $name, string $role, string $sees) => User::query()->updateOrCreate(
    ['email' => $name.'@example.com'],
    ['name' => ucfirst($name), 'password' => bcrypt('Automatio-demo-1'), 'status' => 1, 'role_id' => $role, 'view_permission' => $sees]
);
$all = Role::query()->where('permission_type', 'all')->value('id');
$sales = Role::query()->updateOrCreate(['name' => 'Sales'], [
    'description' => 'Sees own leads', 'permission_type' => 'custom',
    'permissions' => ['dashboard', 'leads', 'leads.view', 'activities', 'activities.create', 'automatio'],
])->id;
$guest = Role::query()->updateOrCreate(['name' => 'Reader'], [
    'description' => 'May not ask', 'permission_type' => 'custom', 'permissions' => ['dashboard', 'leads', 'leads.view'],
])->id;

$admin = $user('admin', $all, 'global');
$user('sales', $sales, 'individual');
$user('reader', $guest, 'global');

$organization = Organization::query()->updateOrCreate(['name' => 'Kettle Shop Demo'], [
    'address' => ['address' => '1 Example Street', 'country' => 'DE', 'state' => '', 'city' => 'Berlin', 'postcode' => '10115'],
    'user_id' => $admin->id,
]);
$person = Person::query()->updateOrCreate(['name' => 'Ana Example'], [
    'emails' => [['value' => 'ana@example.com', 'label' => 'work']], 'contact_numbers' => [['value' => '+15550100', 'label' => 'work']],
    'organization_id' => $organization->id, 'user_id' => $admin->id,
]);
$pipeline = Pipeline::query()->where('is_default', 1)->first();

foreach (['Kettles for 12 offices', '{{ 7 * 7 }} <img src=x onerror="window.automatioInjected=1">'] as $title) {
    Lead::query()->updateOrCreate(['title' => $title], [
        'description' => 'Asked for a price by mail.', 'lead_value' => 1200, 'status' => 1, 'user_id' => $admin->id, 'person_id' => $person->id,
        'lead_source_id' => Source::query()->value('id'), 'lead_type_id' => Type::query()->value('id'),
        'lead_pipeline_id' => $pipeline->id, 'lead_pipeline_stage_id' => $pipeline->stages()->orderBy('sort_order')->value('id'),
    ]);
}

echo 'leads: '.Lead::query()->pluck('id')->implode(' ').'  person: '.$person->id."\n";
