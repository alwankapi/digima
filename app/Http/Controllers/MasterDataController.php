<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterDataRequest;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\Talent;
use App\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    /** @return array<string, array{label: string, singular: string, placeholder: string, model: class-string<Model>}> */
    private function categories(): array
    {
        return [
            'content-types' => ['label' => 'Jenis Konten', 'singular' => 'Jenis Konten', 'placeholder' => 'Cari jenis konten...', 'model' => ContentType::class],
            'content-pillars' => ['label' => 'Content Pillar', 'singular' => 'Content Pillar', 'placeholder' => 'Cari Content Pillar...', 'model' => ContentPillar::class],
            'talents' => ['label' => 'Talent', 'singular' => 'Talent', 'placeholder' => 'Cari talent...', 'model' => Talent::class],
            'platforms' => ['label' => 'Platform', 'singular' => 'Platform', 'placeholder' => 'Cari platform...', 'model' => Platform::class],
        ];
    }

    public function index(Request $request): View
    {
        $categories = $this->categories();
        $category = $request->string('category')->toString();
        $category = array_key_exists($category, $categories) ? $category : 'content-types';
        $definition = $categories[$category];
        $model = $definition['model'];
        $records = $model::query()->when($category === 'talents', fn ($query) => $query->with('campus'))->orderBy('name');
        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $records->where(function ($query) use ($search, $category): void {
                $query->where('name', 'like', "%{$search}%");
                if ($category === 'talents') {
                    $query->orWhereHas('campus', fn ($campusQuery) => $campusQuery->where('code', 'like', "%{$search}%"));
                }
            });
        }
        $campusId = $request->integer('campus');
        if ($category === 'talents' && $campusId > 0) {
            $records->where('campus_id', $campusId);
        }

        return view('master-data.index', [
            'title' => 'Master Data',
            'page' => 'master-data',
            'categories' => $categories,
            'category' => $category,
            'definition' => $definition,
            'records' => $records->paginate(12)->withQueryString(),
            'campuses' => Campus::orderBy('code')->get(),
            'counts' => collect($categories)->map(fn (array $item): int => $item['model']::count()),
        ]);
    }

    public function create(string $category): View
    {
        $definition = $this->definition($category);
        $model = $definition['model'];

        return $this->form($category, new $model, 'Tambah '.$definition['singular']);
    }

    public function store(MasterDataRequest $request, string $category): RedirectResponse
    {
        $definition = $this->definition($category);
        $model = $definition['model'];
        $record = $model::create($request->validated());
        $this->log($request, 'created', $category, $record);

        return redirect()->route('master-data.index', ['category' => $category])->with('success', $definition['singular'].' berhasil ditambahkan.');
    }

    public function edit(string $category, Model $record): View
    {
        $this->ensureRecordCategory($category, $record);

        return $this->form($category, $record, 'Edit '.$this->definition($category)['singular']);
    }

    public function update(MasterDataRequest $request, string $category, Model $record): RedirectResponse
    {
        $this->ensureRecordCategory($category, $record);
        $record->update($request->validated());
        $this->log($request, 'updated', $category, $record);

        return redirect()->route('master-data.index', ['category' => $category])->with('success', $this->definition($category)['singular'].' berhasil diperbarui.');
    }

    public function destroy(Request $request, string $category, Model $record): RedirectResponse
    {
        abort_unless($request->user()?->role === UserRole::SuperAdmin, 403);
        $this->ensureRecordCategory($category, $record);
        $name = $record->getAttribute('name');
        $record->delete();
        $this->log($request, 'deleted', $category, $record, ['name' => $name]);

        return redirect()->route('master-data.index', ['category' => $category])->with('success', $this->definition($category)['singular'].' berhasil dihapus.');
    }

    /** @return array{label: string, singular: string, placeholder: string, model: class-string<Model>} */
    private function definition(string $category): array
    {
        $definition = $this->categories()[$category] ?? null;
        abort_if($definition === null, 404);

        return $definition;
    }

    private function form(string $category, Model $record, string $title): View
    {
        return view('master-data.form', ['title' => $title, 'page' => 'master-data', 'category' => $category, 'definition' => $this->definition($category), 'record' => $record, 'campuses' => Campus::orderBy('code')->get()]);
    }

    private function ensureRecordCategory(string $category, Model $record): void
    {
        $model = $this->definition($category)['model'];
        abort_unless($record instanceof $model, 404);
    }

    /** @param array<string, mixed> $properties */
    private function log(Request $request, string $action, string $category, Model $record, array $properties = []): void
    {
        ActivityLog::create(['actor_id' => $request->user()->id, 'action' => $action, 'subject_type' => $category, 'subject_id' => $record->getKey(), 'properties' => $properties]);
    }
}
