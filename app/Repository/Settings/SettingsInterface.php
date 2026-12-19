<?php
namespace App\Repository\Settings;

use App\Models\Settings;
use Illuminate\Database\Eloquent\Builder;

interface SettingsInterface
{
    public function dataTable(): Builder;
    public function store(array $data): Settings;
    public function update(array $data, Settings $setting): bool;
    public function destroy(Settings $setting): bool;
}
