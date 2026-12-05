<?php

namespace App\Traits;

use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use ReflectionProperty;

trait WithModelValue
{
    /**
     * Explicit allowlist of property names writable via setProperty() (fail-closed by default).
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
        if (! is_string($property) || $property === '' || ! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $property)) {
            throw new AuthorizationException('Properti tidak valid.');
        }

        if (! in_array($property, $this->allowedSettableProperties(), true) || ! property_exists($this, $property)) {
            throw new AuthorizationException('Properti tidak diizinkan untuk diubah melalui event.');
        }

        $refProp = new ReflectionProperty($this, $property);
        if (! $refProp->isPublic() || $refProp->isStatic() || $refProp->getAttributes(Locked::class) !== []) {
            throw new AuthorizationException('Properti terkunci atau tidak dapat dimodifikasi.');
        }

        $this->$property = $value;
    }

    public function setSelectBox($SelectBoxID, $SelectValue)
    {
        $this->dispatch('selectOption',
            selectId: $SelectBoxID,
            selectedValue: $SelectValue
        );
    }

    // public function getAllValueProperties()
    // {
    //     $reflection = new ReflectionClass($this);
    //     $properties = $reflection->getProperties(\ReflectionProperty::IS_PUBLIC);

    //     foreach ($properties as $property) {
    //         $propertyName = $property->getName();
    //         $datapublic[$propertyName] = $this->$propertyName;
    //     }
    //     $message = "Nilai variabel publik:\n";
    //     foreach ($datapublic as $name => $value) {
    //         $message .= "$name: $value\n";
    //     }
    //     return $message;
    // }

}
