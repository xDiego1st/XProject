<?php

namespace Database\Seeders;

use App\Helpers\StatusHelper;
use App\Models\DinamisForm\Form;
use App\Models\ServiceCatalog;
use Illuminate\Database\Seeder;

class ServiceCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pendataanForm = Form::query()->orderBy('id')->first();

        $cat1 = ServiceCatalog::updateOrCreate(
            ['name' => 'Layanan Administrasi & Rekomendasi'],
            [
                'parent_id' => null,
                'form_id' => null,
                'type' => 'kategori',
                'is_active' => true,
            ]
        );

        $sub11 = ServiceCatalog::updateOrCreate(
            ['name' => 'Penerbitan Surat Rekomendasi Teknis'],
            [
                'parent_id' => $cat1->id,
                'form_id' => null,
                'type' => 'sub_layanan',
                'is_active' => true,
            ]
        );

        ServiceCatalog::updateOrCreate(
            ['name' => 'Kategori Perseorangan / Masyarakat'],
            [
                'parent_id' => $sub11->id,
                'form_id' => null,
                'type' => 'varian_layanan',
                'is_active' => true,
            ]
        );

        ServiceCatalog::updateOrCreate(
            ['name' => 'Kategori Badan Usaha / Perusahaan'],
            [
                'parent_id' => $sub11->id,
                'form_id' => null,
                'type' => 'varian_layanan',
                'is_active' => true,
            ]
        );

        ServiceCatalog::updateOrCreate(
            ['name' => 'Verifikasi & Pengesahan Dokumen Legal'],
            [
                'parent_id' => $cat1->id,
                'form_id' => null,
                'type' => 'sub_layanan',
                'is_active' => true,
            ]
        );

        $cat2 = ServiceCatalog::updateOrCreate(
            ['name' => 'Layanan Survei & Pendataan Lapangan'],
            [
                'parent_id' => null,
                'form_id' => null,
                'type' => 'kategori',
                'is_active' => true,
            ]
        );

        ServiceCatalog::updateOrCreate(
            ['name' => 'Survei & Validasi Lapangan Faktual'],
            [
                'parent_id' => $cat2->id,
                'form_id' => $pendataanForm?->id,
                'type' => 'sub_layanan',
                'is_active' => true,
            ]
        );

        ServiceCatalog::updateOrCreate(
            ['name' => 'Pusat Pengaduan & Layanan Aspirasi'],
            [
                'parent_id' => $cat2->id,
                'form_id' => null,
                'type' => 'sub_layanan',
                'is_active' => true,
            ]
        );

        if ($pendataanForm) {
            StatusHelper::seedDefaultStatusesForForm($pendataanForm->id);
        }
    }
}
