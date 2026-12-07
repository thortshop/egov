<?php

namespace App\Modules\Organization\Queries;

use App\Modules\Organization\Models\Organization;

/**
 * Mengambil daftar Organisasi Perangkat Daerah (OPD) beserta atribut keterlacakan regulasi.
 */
class ListOrganizationsQuery
{
    /**
     * Ambil seluruh OPD terurut berdasarkan tipe dan nama.
     *
     * @return list<array{
     *     id: string,
     *     name: string,
     *     type: string,
     *     eselon_type: string,
     *     legal_basis: string,
     *     source_document: string,
     *     is_assumption: bool
     * }>
     */
    public function execute(): array
    {
        return Organization::query()
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(static fn (Organization $organization): array => [
                'id' => $organization->id,
                'name' => $organization->name,
                'type' => $organization->type->value,
                'eselon_type' => $organization->eselon_type->value,
                'legal_basis' => $organization->legal_basis,
                'source_document' => $organization->source_document,
                'is_assumption' => $organization->is_assumption,
            ])
            ->values()
            ->all();
    }
}
