<?php

namespace Packages\Documents\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Packages\Documents\Models\CommitteeDocument;

#[Title('Documents')]
class ManageDocuments extends Component
{
    use AuthorizesRequests, WithFileUploads, WithPagination;

    public string $search = '';

    public string $categoryFilter = 'all';

    public string $statusFilter = 'all';

    public string $providerFilter = 'all';

    public ?int $selectedDocumentId = null;

    public ?int $editingDocumentId = null;

    public bool $showForm = false;

    public string $category = '';

    public string $title = '';

    public string $description = '';

    public string $status = CommitteeDocument::STATUS_DRAFT;

    public string $storageProvider = CommitteeDocument::PROVIDER_LOCAL;

    public ?string $externalUrl = null;

    public ?string $externalDocumentId = null;

    public ?string $externalFolder = null;

    public ?string $reviewDate = null;

    public ?TemporaryUploadedFile $documentFile = null;

    public function mount(): void
    {
        $this->authorize('viewAny', CommitteeDocument::class);
        $this->selectedDocumentId = request()->integer('document') ?: null;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedProviderFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('create', CommitteeDocument::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $documentId): void
    {
        $document = CommitteeDocument::query()->findOrFail($documentId);
        $this->authorize('update', $document);

        $this->editingDocumentId = $document->id;
        $this->showForm = true;
        $this->selectedDocumentId = $document->id;
        $this->category = $document->category;
        $this->title = $document->title;
        $this->description = (string) $document->description;
        $this->status = $document->status;
        $this->storageProvider = $document->storage_provider;
        $this->externalUrl = $document->external_url;
        $this->externalDocumentId = $document->external_document_id;
        $this->externalFolder = $document->external_folder;
        $this->reviewDate = $document->review_date?->format('Y-m-d');
        $this->documentFile = null;
    }

    public function save(): void
    {
        $document = $this->editingDocumentId !== null
            ? CommitteeDocument::query()->findOrFail($this->editingDocumentId)
            : new CommitteeDocument;

        if ($document->exists) {
            $this->authorize('update', $document);
        } else {
            $this->authorize('create', CommitteeDocument::class);
        }

        $data = $this->validate([
            'category' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:6000'],
            'status' => ['required', 'in:'.implode(',', array_keys(CommitteeDocument::statuses()))],
            'storageProvider' => ['required', 'in:'.implode(',', array_keys(CommitteeDocument::storageProviders()))],
            'externalUrl' => ['nullable', 'url', 'max:2048', 'required_unless:storageProvider,'.CommitteeDocument::PROVIDER_LOCAL],
            'externalDocumentId' => ['nullable', 'string', 'max:255'],
            'externalFolder' => ['nullable', 'string', 'max:255'],
            'reviewDate' => ['nullable', 'date'],
            'documentFile' => ['nullable', 'file', 'max:20480'],
        ]);

        $fileAttributes = [];

        if ($this->documentFile !== null) {
            $fileAttributes = [
                'file_path' => $this->documentFile->store('hoa-documents', 'public'),
                'mime_type' => $this->documentFile->getMimeType(),
                'file_size' => $this->documentFile->getSize(),
            ];
        }

        $document->fill([
            'category' => str($data['category'])->squish()->title()->toString(),
            'title' => str($data['title'])->squish()->toString(),
            'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
            'status' => $data['status'],
            'storage_provider' => $data['storageProvider'],
            'external_url' => $data['externalUrl'] ?: null,
            'external_document_id' => $data['externalDocumentId'] ?: null,
            'external_folder' => $data['externalFolder'] ?: null,
            'review_date' => $data['reviewDate'],
            'published_at' => $data['status'] === CommitteeDocument::STATUS_PUBLISHED
                ? ($document->published_at ?? now())
                : null,
            'updated_by_id' => auth()->id(),
            ...$fileAttributes,
        ]);

        if (! $document->exists) {
            $document->created_by_id = auth()->id();
        }

        $document->save();

        activity('documents')
            ->causedBy(auth()->user())
            ->performedOn($document)
            ->log($this->editingDocumentId === null ? 'committee document created' : 'committee document updated');

        $this->selectedDocumentId = $document->id;
        $this->resetForm();
        $this->showForm = false;
        $this->resetPage();

        session()->flash('status', 'Document saved.');
    }

    public function selectDocument(int $documentId): void
    {
        $document = CommitteeDocument::query()->findOrFail($documentId);
        $this->authorize('view', $document);

        $this->selectedDocumentId = $document->id;
    }

    public function publish(int $documentId): void
    {
        $this->transitionStatus($documentId, CommitteeDocument::STATUS_PUBLISHED, 'Document published.');
    }

    public function archive(int $documentId): void
    {
        $this->transitionStatus($documentId, CommitteeDocument::STATUS_ARCHIVED, 'Document archived.');
    }

    public function delete(int $documentId): void
    {
        $document = CommitteeDocument::query()->findOrFail($documentId);
        $this->authorize('delete', $document);

        $document->delete();

        activity('documents')
            ->causedBy(auth()->user())
            ->performedOn($document)
            ->log('committee document deleted');

        if ($this->selectedDocumentId === $documentId) {
            $this->selectedDocumentId = null;
        }

        if ($this->editingDocumentId === $documentId) {
            $this->resetForm();
            $this->showForm = false;
        }

        session()->flash('status', 'Document deleted.');
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    public function selectedDocument(): ?CommitteeDocument
    {
        if ($this->selectedDocumentId === null) {
            return null;
        }

        return CommitteeDocument::query()
            ->with(['creator', 'updater'])
            ->find($this->selectedDocumentId);
    }

    public function render(): View
    {
        $categories = CommitteeDocument::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->merge(CommitteeDocument::defaultCategories())
            ->unique()
            ->sort()
            ->values();

        return view('documents::livewire.pages.manage-documents', [
            'documents' => $this->documentQuery()->latest('updated_at')->paginate(12),
            'selectedDocument' => $this->selectedDocument(),
            'categories' => $categories,
            'statuses' => CommitteeDocument::statuses(),
            'storageProviders' => CommitteeDocument::storageProviders(),
        ]);
    }

    private function documentQuery()
    {
        return CommitteeDocument::query()
            ->search($this->search)
            ->category($this->categoryFilter)
            ->status($this->statusFilter)
            ->storageProvider($this->providerFilter);
    }

    private function resetForm(): void
    {
        $this->editingDocumentId = null;
        $this->category = '';
        $this->title = '';
        $this->description = '';
        $this->status = CommitteeDocument::STATUS_DRAFT;
        $this->storageProvider = CommitteeDocument::PROVIDER_LOCAL;
        $this->externalUrl = null;
        $this->externalDocumentId = null;
        $this->externalFolder = null;
        $this->reviewDate = now()->addYear()->format('Y-m-d');
        $this->documentFile = null;
        $this->resetValidation();
    }

    private function transitionStatus(int $documentId, string $status, string $message): void
    {
        $document = CommitteeDocument::query()->findOrFail($documentId);
        $this->authorize('approve', $document);

        $document->forceFill([
            'status' => $status,
            'published_at' => $status === CommitteeDocument::STATUS_PUBLISHED ? ($document->published_at ?? now()) : null,
            'updated_by_id' => auth()->id(),
        ])->save();

        activity('documents')
            ->causedBy(auth()->user())
            ->performedOn($document)
            ->log("committee document {$status}");

        $this->selectedDocumentId = $document->id;
        $this->resetPage();

        session()->flash('status', $message);
    }
}
