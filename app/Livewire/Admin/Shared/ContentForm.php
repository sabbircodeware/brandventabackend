<?php

namespace App\Livewire\Admin\Shared;

use App\Concerns\HasTranslatableFields;
use App\Concerns\StaysOnForm;
use App\Support\AdminActivity;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Validate;
use Livewire\Component;

/** The create/edit screen shared by the Industries and Case Studies modules. */
abstract class ContentForm extends Component
{
    use HasTranslatableFields;
    use StaysOnForm;

    public ?int $recordId = null;

    public array $name = [];

    public array $description = [];

    #[Validate('nullable|string|max:255')]
    public string $slug = '';

    /** The last auto-generated slug, to tell whether the admin typed their own. */
    public string $autoSlug = '';

    public string $featuredImage = '';

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function resource(): string;

    abstract protected function label(): string;

    protected function loadExtra(Model $record): void {}

    protected function extraRules(): array
    {
        return [];
    }

    protected function saveExtra(Model $record): void {}

    public function mount(?int $id = null): void
    {
        if ($id) {
            $record = $this->model()::findOrFail($id);
            $this->recordId = $id;
            $this->hydrateTranslatable($record, ['name', 'description']);
            $this->slug = (string) $record->slug;
            $this->featuredImage = $record->featured_image ?? '';
            $this->loadExtra($record);
        }
    }

    public function updated(string $name, mixed $value): void
    {
        if (! $this->isPrimaryLocaleUpdate($name, 'name')) {
            return;
        }

        if ($this->slug === '' || $this->slug === $this->autoSlug) {
            $this->autoSlug = Slug::make((string) $value);
            $this->slug = $this->autoSlug;
        }
    }

    public function save(): void
    {
        if (empty($this->slug) && $this->primaryValue('name')) {
            $this->slug = Slug::make($this->primaryValue('name'));
        }

        $rules = array_merge($this->getRules(), $this->translatableRules([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]), $this->extraRules());
        $rules['slug'] = ['required', 'string', 'max:255', ...Slug::uniqueRules($this->recordId, $this->model())];

        $this->validate($rules);

        $data = [
            'name' => $this->translatablePayload('name'),
            'description' => $this->translatablePayload('description') ?: null,
            'slug' => $this->slug,
            'featured_image' => $this->featuredImage ?: null,
        ];

        $creating = $this->recordId === null;

        if ($creating) {
            // New records stay inactive until switched on from the list.
            $record = $this->model()::create($data + ['status' => 'inactive']);
            $this->recordId = $record->id;
        } else {
            $record = $this->model()::findOrFail($this->recordId);
            $record->update($data);
        }

        $this->saveExtra($record);

        $this->dispatch('notify', message: $this->label().($creating ? ' created' : ' updated').' successfully');
        AdminActivity::log($creating ? 'created' : 'updated', "{$this->label()}: {$this->primaryValue('name')}");

        $this->stayOnForm($creating, "admin.{$this->resource()}.edit", $this->recordId);
    }

    protected function viewData(): array
    {
        return [];
    }

    public function render()
    {
        return view('livewire.admin.shared.content-form', [
            'resource' => $this->resource(),
            'label' => $this->label(),
            ...$this->viewData(),
        ])->layout('layouts.admin', ['title' => ($this->recordId ? 'Edit ' : 'New ').$this->label()]);
    }
}
