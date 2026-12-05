<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use ReflectionClass;
use ReflectionProperty;

/**
 * @deprecated Legacy Livewire helper trait. Use App\Traits\WithSweetAlert for ToastMagic notifications and SweetAlert2 confirmations.
 */
trait WithCustomTraits
{
    public $uniqueId;  // properti untuk menampung kunci unik

    public bool $isLoading = false;

    #[On('alertToast')]
    public function alertToast($msg)
    {
        // Mengirim data ke frontend menggunakan dispatch lagi
        $this->dispatch(
            'alert:message',
            title: $msg['title'],
            message: $msg['message'],
            type: $msg['type'],
        );
    }

    public function alertMessage($icon, $title, $text, $timer = 0)
    {
        $this->dispatch(
            'swal:alert',
            icon: $icon,
            title: $title,
            text: $text,
            timer: $timer,
        );
    }

    public function alertEvent($icon, $title, $text, $emitEvent, $data = [])
    {
        $this->dispatch(
            'swal:alert',
            title: $title,
            text: $text,
            icon: $icon,
            showConfirmButton: true,
            showCancelButton: true,
            cancelButtonText: 'Tidak',
            confirmButtonText: 'Ya',
            emitEvent: $emitEvent,  // Nama event yang akan diemit oleh Livewire
            data: $data,  // data yang dikirimkan
            componentId: $this->getId(),  // data yang dikirimkan
        );
    }

    /**
     * Explicit allowlist of property names (or dot prefixes like "formdata") writable via setProperty().
     * Fail-closed by default to prevent arbitrary Livewire state/Locked property tampering.
     *
     * @return array<int, string>
     */
    protected function allowedSettableProperties(): array
    {
        return [];
    }

    #[On('setProperty')]
    public function setProperty($property, $value)
    {
        if (! is_string($property) || $property === '' || ! preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $property)) {
            throw new AuthorizationException('Properti tidak valid.');
        }

        $rootProperty = explode('.', $property, 2)[0];
        $allowed = $this->allowedSettableProperties();

        if (! in_array($property, $allowed, true) && ! in_array($rootProperty, $allowed, true)) {
            throw new AuthorizationException('Properti tidak diizinkan untuk diubah melalui event.');
        }

        if (! property_exists($this, $rootProperty)) {
            throw new AuthorizationException('Properti tidak ditemukan.');
        }

        $refProp = new ReflectionProperty($this, $rootProperty);
        if (! $refProp->isPublic() || $refProp->isStatic() || $refProp->getAttributes(Locked::class) !== []) {
            throw new AuthorizationException('Properti terkunci atau tidak dapat dimodifikasi.');
        }

        data_set($this, $property, $value);
        $this->dispatch('select2:sync-values');
    }

    public function setSelectBox($SelectBoxID, $SelectValue)
    {
        $this->dispatch(
            'selectOption',
            selectId: $SelectBoxID,
            selectedValue: $SelectValue
        );
    }

    public function alertMessageSuccess($textSuccess)
    {
        $this->alertMessage('success', 'Berhasil', $textSuccess, 4000);
    }

    public function alertMessageWarning($textWarning)
    {
        $this->alertMessage('warning', 'Peringatan', $textWarning, 5000);
    }

    public function alertMessageInfo($textInfo)
    {
        $this->alertMessage('info', 'Informasi', $textInfo, 4000);
    }

    public function alertMessageError($textError)
    {
        $this->alertMessage('error', 'Gagal :(', $textError, 6000);
    }

    #[On('showAlert')]
    public function handleAlert($msg)
    {
        $this->alertMessage('success', 'Success', $msg, 5000);
    }

    public function getAllValueProperties()
    {
        $reflection = new ReflectionClass($this);
        $properties = $reflection->getProperties(ReflectionProperty::IS_PUBLIC);

        foreach ($properties as $property) {
            $propertyName = $property->getName();
            $datapublic[$propertyName] = $this->$propertyName;
        }
        $message = "Nilai variabel publik:\n";
        foreach ($datapublic as $name => $value) {
            $message .= "$name: $value\n";
        }

        return $message;
    }

    public function cleanTemporaryFiles($maxAgeInSeconds = 1800)
    {
        // default 3600 detik = 1 jam
        // Hapus file-file temporari yang melewati waktu tertentu
        collect(Storage::files('livewire-tmp'))
            ->filter(function ($path) use ($maxAgeInSeconds) {
                return now()->diffInSeconds(
                    Carbon::createFromTimestamp(Storage::lastModified($path))
                ) > $maxAgeInSeconds;
            })
            ->each(function ($path) {
                Storage::delete($path);
            });
    }

    public function confirmDialog($do, $id)
    {
        $data['id'] = $id;
        $data['do'] = $do;
        $this->alertEvent('warning', 'Are You Sure?', 'Kamu Akan Melakukan '.$do.' Terhadap Data #'.$id, 'confirmAction', $data);
    }

    public function fakeExampleResult($surat, $file_name)
    {
        // Path ke file contoh di root project database/data
        $filePath = file_exists(database_path('data/ExampleResult.pdf')) ? database_path('data/ExampleResult.pdf') : base_path('database/data/ExampleResult.pdf');

        // Pastikan file sumber ada
        if (file_exists($filePath)) {
            // Path tujuan penyimpanan file
            $destinationPath = storage_path('app/public/uploads/ExampleResult.pdf');

            // Pastikan direktori tujuan ada
            if (! file_exists(dirname($destinationPath))) {
                mkdir(dirname($destinationPath), 0777, true);
            }

            // Copy file ke lokasi tujuan
            copy($filePath, $destinationPath);

            // Simulasi file upload menggunakan file yang telah disalin
            $fakeFileFromDatabase = new UploadedFile(
                $destinationPath,  // Path ke file yang telah disalin
                'ExampleResult.pdf',
                'application/pdf',
                null,
                true
            );

            // Panggil fungsi uploadedFile di model
            $surat->uploadedFile($fakeFileFromDatabase, $file_name, $file_name);
        } else {
            // Handle jika file tidak ditemukan
            Log::error('File not found: '.$filePath);
        }
    }
}
