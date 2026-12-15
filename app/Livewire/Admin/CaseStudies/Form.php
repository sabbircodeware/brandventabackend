<?php

namespace App\Livewire\Admin\CaseStudies;

use App\Livewire\Admin\Shared\ContentForm;
use App\Models\CaseStudy;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Form extends ContentForm
{
    protected function model(): string
    {
        return CaseStudy::class;
    }

    protected function resource(): string
    {
        return 'case-studies';
    }

    protected function label(): string
    {
        return 'Case Study';
    }

    /** @var array<int, int|string> */
    public array $serviceIds = [];

    protected function loadExtra(Model $record): void
    {
        $this->serviceIds = $record->services()->pluck('services.id')->map(fn ($id) => (string) $id)->all();
    }

    protected function extraRules(): array
    {
        return [
            'serviceIds' => 'array',
            'serviceIds.*' => ['integer', Rule::exists('services', 'id')->whereNull('deleted_at')],
        ];
    }

    protected function saveExtra(Model $record): void
    {
        $record->services()->sync($this->serviceIds);
    }

    protected function viewData(): array
    {
        return ['services' => Service::query()->orderBy('sort_order')->orderBy('id')->get()];
    }
}
