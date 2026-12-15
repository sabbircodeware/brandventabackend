<?php

use App\Livewire\Admin\CaseStudies\Form as CaseStudyForm;
use App\Livewire\Admin\CaseStudies\Index as CaseStudyIndex;
use App\Livewire\Admin\Categories\Form as CategoryForm;
use App\Livewire\Admin\Industries\Form as IndustryForm;
use App\Livewire\Admin\Industries\Index as IndustryIndex;
use App\Livewire\Admin\Pages\Index;
use App\Models\CaseStudy;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Industry;
use App\Models\Page;
use App\Models\Service;
use App\Models\Type;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\TypeSeeder;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, TypeSeeder::class]);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('creates an industry with its page, and removes both together', function () {
    Livewire::test(IndustryForm::class)
        ->set('name.en', 'Health Care')
        ->call('save')
        ->assertHasNoErrors();

    $industry = Industry::sole();
    $page = Page::where('industry_id', $industry->id)->sole();

    expect($industry->slug)->toBe('health-care')
        ->and($page->type)->toBe('industry')
        ->and($page->title)->toBe('Health Care')
        ->and($page->status)->toBe('inactive');

    Livewire::test(IndustryIndex::class)->assertSee('Health Care')->call('toggleStatus', $industry->id);
    expect($page->fresh()->status)->toBe('active');

    Livewire::test(IndustryIndex::class)->call('confirmDelete', $industry->id)->call('delete');
    expect(Industry::count())->toBe(0)->and(Page::where('type', 'industry')->count())->toBe(0);
});

it('creates a case study with several services and its page', function () {
    $services = Service::factory()->count(3)->create();

    Livewire::test(CaseStudyForm::class)
        ->set('name.en', 'Big Launch')
        ->set('serviceIds', [(string) $services[0]->id, (string) $services[2]->id])
        ->call('save')
        ->assertHasNoErrors();

    $caseStudy = CaseStudy::sole();

    expect($caseStudy->services->pluck('id')->sort()->values()->all())->toBe([$services[0]->id, $services[2]->id])
        ->and(Page::where('case_study_id', $caseStudy->id)->sole()->type)->toBe('case_study');

    Livewire::test(CaseStudyForm::class, ['id' => $caseStudy->id])
        ->assertSet('serviceIds', [(string) $services[0]->id, (string) $services[2]->id])
        ->set('serviceIds', [(string) $services[1]->id])
        ->call('save')
        ->assertHasNoErrors();

    expect($caseStudy->services()->pluck('services.id')->all())->toBe([$services[1]->id]);

    Livewire::test(CaseStudyIndex::class)->assertSee('Big Launch')->assertSee($services[1]->name);
});

it('serves the admin screens', function (string $route) {
    // The seeded admin role asks for a second factor; these screens aren't about that.
    Role::where('name', 'admin')->update(['mfa_enabled' => false]);

    $this->get(route($route))->assertOk();
})->with(['admin.industries', 'admin.industries.create', 'admin.case-studies', 'admin.case-studies.create']);

it('creates a page along with a blog category', function () {
    Livewire::test(CategoryForm::class)
        ->set('typeId', Type::idFor(Type::POST))
        ->set('name.en', 'Company News')
        ->call('save')
        ->assertHasNoErrors();

    $category = Category::sole();

    expect(Page::where('category_id', $category->id)->sole()->type)->toBe('post_category');
});

it('drops the page types of a switched-off module from the Pages screen', function () {
    Feature::updateOrCreate(['key' => 'products'], ['label' => 'Products', 'is_enabled' => false]);
    Cache::flush();

    $types = (new Index)->visibleTypes();

    expect($types)->not->toHaveKeys(['product', 'product_category'])->toHaveKeys(['service', 'industry', 'case_study']);
});
