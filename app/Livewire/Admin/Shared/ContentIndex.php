<?php

namespace App\Livewire\Admin\Shared;

use App\Concerns\HasBulkSelection;
use App\Concerns\HasPerPage;
use App\Concerns\ManagesPagesListing;
use App\Concerns\WithSearch;
use App\Support\AdminActivity;
use App\Support\PuckEditor;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Livewire\WithPagination;

/** The list screen shared by the Industries and Case Studies modules. */
abstract class ContentIndex extends Component
{
    use HasBulkSelection, HasPerPage, ManagesPagesListing, WithPagination, WithSearch;

    public string $statusFilter = '';

    public ?int $deletingId = null;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** Route name under `admin.`, e.g. "case-studies". */
    abstract protected function resource(): string;

    /** Singular label, e.g. "Case Study". */
    abstract protected function label(): string;

    abstract protected function pluralLabel(): string;

    /** Relations the table prints, on top of creator and page. */
    protected function extraRelations(): array
    {
        return [];
    }

    protected function pagesListingTypes(): array
    {
        return [(new ($this->model()))->pageType()];
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(int $id): void
    {
        $record = $this->model()::findOrFail($id);
        $newStatus = $record->status === 'active' ? 'inactive' : 'active';

        $record->update(['status' => $newStatus]);

        AdminActivity::log('updated', "{$this->label()}: {$record->name} ".($newStatus === 'active' ? 'activated' : 'deactivated'));
        $this->dispatch('notify', message: "{$this->label()} status updated");
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->dispatch('open-modal', name: 'content-delete');
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $record = $this->model()::findOrFail($this->deletingId);
            AdminActivity::log('deleted', "{$this->label()}: {$record->name}");
            $record->delete();
            $this->dispatch('notify', message: "{$this->label()} deleted successfully");
            $this->deletingId = null;
        }
        $this->dispatch('close-modal', name: 'content-delete');
    }

    public function confirmBulkDelete(): void
    {
        if ($this->selectedIds !== []) {
            $this->dispatch('open-modal', name: 'content-bulk-delete');
        }
    }

    public function bulkDelete(): void
    {
        $records = $this->model()::whereIn('id', $this->selectedIds)->get();

        foreach ($records as $record) {
            AdminActivity::log('deleted', "{$this->label()}: {$record->name}");
            $record->delete();
        }

        $this->selectedIds = [];

        $this->dispatch('notify', message: $records->count().' deleted successfully');
        $this->dispatch('close-modal', name: 'content-bulk-delete');
    }

    public function openPuckEditor(int $id): void
    {
        $page = $this->model()::with('page')->findOrFail($id)->page;
        abort_unless($page, 404);

        $token = PuckEditor::token(auth()->user(), "puck-builder-{$page->id}");

        $url = config('cms.editor_base_url')."/puck/edit/{$page->type}/{$page->id}#token={$token}";
        $this->js('window.open('.json_encode($url).', \'_blank\')');
    }

    public function render()
    {
        return view('livewire.admin.shared.content-index', [
            'records' => $this->model()::query()
                ->with(['creator', 'page', ...$this->extraRelations()])
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                    ->where('name->en', 'like', "%{$this->search}%")
                    ->orWhere('name->bn', 'like', "%{$this->search}%")))
                ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->paginate($this->perPage),
            'resource' => $this->resource(),
            'label' => $this->label(),
            'pluralLabel' => $this->pluralLabel(),
            'pageType' => (new ($this->model()))->pageType(),
        ])->layout('layouts.admin', ['title' => $this->pluralLabel(), 'hidePageHeading' => true]);
    }
}
