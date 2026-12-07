<?php

namespace App\Modules\Licensing\Queries;

use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\ServiceRequirement;

/**
 * Mengambil layanan aktif beserta syarat dokumen untuk formulir pengajuan warga.
 */
class GetLicensingFormDataQuery
{
    /**
     * Ambil daftar layanan aktif untuk dipilih warga pada formulir pengajuan.
     *
     * @return list<array{
     *     id: string,
     *     name: string,
     *     organization_name: string,
     *     is_assumption: bool,
     *     requirements: list<array{id: string, name: string, is_mandatory: bool}>
     * }>
     */
    public function execute(): array
    {
        return Service::query()
            ->where('is_active', true)
            ->with([
                'organization',
                'requirements' => static fn ($query) => $query->orderBy('name'),
            ])
            ->orderBy('name')
            ->get()
            ->map(static fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'organization_name' => $service->organization->name,
                'is_assumption' => $service->is_assumption,
                'requirements' => $service->requirements
                    ->map(static fn (ServiceRequirement $requirement): array => [
                        'id' => $requirement->id,
                        'name' => $requirement->name,
                        'is_mandatory' => $requirement->is_mandatory,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
