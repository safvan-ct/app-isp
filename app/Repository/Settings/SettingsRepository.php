<?php
namespace App\Repository\Settings;

use App\Models\Settings;
use Illuminate\Database\Eloquent\Builder;

class SettingsRepository implements SettingsInterface
{
    public function dataTable(): Builder
    {
        return Settings::select('id', 'key', 'value');
    }

    public function store(array $data): Settings
    {
        return Settings::create($data);
    }

    public function update(array $data, Settings $setting): bool
    {
        return $setting->update($data);
    }

    public function destroy(Settings $setting): bool
    {
        return (bool) $setting->delete();
    }
}
