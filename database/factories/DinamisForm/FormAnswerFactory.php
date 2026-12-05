<?php

declare(strict_types=1);

namespace Database\Factories\DinamisForm;

use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Models\DinamisForm\FormField;
use App\Models\DinamisForm\FormSection;
use App\Models\ServiceCatalog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Collection;

/**
 * @extends Factory<FormAnswer>
 */
class FormAnswerFactory extends Factory
{
    protected $model = FormAnswer::class;

    /**
     * @var array<int, Collection<int, FormSection>>
     */
    protected static array $cachedFormSections = [];

    protected ?int $targetFormId = null;

    protected ?ServiceCatalog $targetService = null;

    protected ?User $targetUser = null;

    public function definition(): array
    {
        $formId = $this->resolveTargetFormId();
        $answers = $this->buildAnswersForFormId($formId);

        return [
            'form_id' => $formId,
            'created_by' => null,
            'answers' => json_encode($answers, JSON_UNESCAPED_UNICODE),
            'logs' => json_encode([
                [
                    'action' => 'create',
                    'message' => 'Jawaban formulir digenerate oleh Factory',
                    'meta' => ['is_test' => true],
                    'at' => now()->toIso8601String(),
                ],
            ], JSON_UNESCAPED_UNICODE),
        ];
    }

    public function forForm(Form|int $form): static
    {
        $id = $form instanceof Form ? $form->id : $form;
        $this->targetFormId = $id;

        return $this->state(fn (): array => [
            'form_id' => $id,
            'answers' => json_encode($this->buildAnswersForFormId($id), JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function forService(ServiceCatalog $service): static
    {
        $this->targetService = $service;
        $form = $service->effective_form ?? null;
        $formId = $form ? $form->id : $this->resolveTargetFormId();
        $this->targetFormId = $formId;

        return $this->state(fn (): array => [
            'form_id' => $formId,
            'answers' => json_encode($this->buildAnswersForFormId($formId, $service), JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function createByUser(User $user): static
    {
        $this->targetUser = $user;

        return $this->state(fn (): array => [
            'created_by' => $user->id,
            'logs' => json_encode([
                [
                    'action' => 'create',
                    'message' => "Jawaban form dibuat oleh {$user->name}",
                    'meta' => ['is_test' => true],
                    'at' => now()->toIso8601String(),
                ],
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAnswersForFormId(int $formId, ?ServiceCatalog $service = null): array
    {
        if (! isset(static::$cachedFormSections[$formId])) {
            static::$cachedFormSections[$formId] = FormSection::where('form_id', $formId)
                ->with([
                    'fields' => function ($q): void {
                        $q
                            ->whereNull('parent_field_id')
                            ->orderBy('ordering')
                            ->with('childrenRecursive');
                    },
                ])
                ->orderBy('ordering')
                ->get();
        }

        $lat = sprintf('-6.%06d', fake()->numberBetween(150000, 280000));
        $lng = sprintf('106.%06d', fake()->numberBetween(780000, 920000));
        $coordsStr = "{$lat},{$lng}";

        $userName = $this->targetUser?->name ?? fake()->name();
        $userPhone = $this->targetUser?->phone_e164 ?? ('+62812'.fake()->numerify('########'));
        $userAddress = $this->targetUser?->alamat ?? fake()->streetAddress();

        $answers = [];

        foreach (static::$cachedFormSections[$formId] as $section) {
            foreach ($section->fields as $field) {
                $key = $field->field_key;
                $answers[$key] = $this->generateFieldValue(
                    $field,
                    $userName,
                    $userPhone,
                    $userAddress,
                    $coordsStr
                );
            }
        }

        return $answers;
    }

    protected function resolveTargetFormId(): int
    {
        if ($this->targetFormId !== null) {
            return $this->targetFormId;
        }

        $existingId = Form::query()->value('id');
        if ($existingId !== null) {
            return (int) $existingId;
        }

        return (int) Form::factory()->create()->id;
    }

    protected function generateFieldValue(
        FormField $field,
        string $userName,
        string $userPhone,
        string $userAddress,
        string $coordsStr
    ): mixed {
        $key = $field->field_key;

        return match ($key) {
            'nama_lengkap', 'nama', 'nama_pemohon' => $userName,
            'nomor_hp', 'nomor_telepon', 'phone', 'phone_e164' => $userPhone,
            'share_location', 'koordinat' => $coordsStr,
            'alamat_jalan', 'alamat' => $userAddress,
            'catatan_tambahan', 'keterangan' => fake()->sentence(8),
            'bukti_pendukung' => null,
            default => $this->generateByFieldAttributes($field),
        };
    }

    protected function generateByFieldAttributes(FormField $field): mixed
    {
        $options = $field->options ?? [];
        if (! empty($options) && is_array($options)) {
            $val = fake()->randomElement($options);

            return is_array($val) ? ($val['value'] ?? ($val['label'] ?? null)) : $val;
        }

        return match ($field->input_type) {
            'number' => fake()->numberBetween(1, 10),
            'date' => now()->toDateString(),
            'checkbox' => ['Pilihan 1'],
            'textarea' => fake()->sentence(8),
            'file', 'photo', 'image' => 'submissions/fixtures/dummy_doc.jpg',
            'select', 'select2', 'radio' => 'Pilihan Default',
            default => fake()->words(2, true),
        };
    }
}
