<?php

namespace App\Concerns;

use App\Models\Page;
use App\Models\Seo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Gives a record with a translatable name/description, a featured image and an
 * active/inactive status its own companion Page, the same way Service has one:
 * created with the record, kept in step with it, and deleted with it.
 *
 * The model names the `pages.type` value and the `pages` foreign key column.
 */
trait HasPairedPage
{
    abstract public function pageType(): string;

    abstract public function pageForeignKey(): string;

    public static function bootHasPairedPage(): void
    {
        static::saved(fn ($record) => $record->syncPage());

        // A restore re-saves the record, which brings the page back.
        static::deleted(fn ($record) => $record->page()->delete());
    }

    public function page(): HasOne
    {
        return $this->hasOne(Page::class, $this->pageForeignKey())->where('type', $this->pageType());
    }

    protected function syncPage(): void
    {
        // The record takes its own slug before its page can claim that address.
        $this->persistSlug();

        $page = Page::firstOrNew(['type' => $this->pageType(), $this->pageForeignKey() => $this->id]);

        $page->fill([
            'user_id' => $page->user_id ?: ($this->created_by ?: auth()->id()),
            'title' => $this->getTranslations('name'),
            'description' => $this->getTranslations('description') ?: null,
            'status' => $this->status === 'active' ? 'active' : 'inactive',
        ]);

        // Only blank SEO fields are seeded — copy an admin wrote on the page stays.
        foreach ($this->seoDefaults() as $field => $value) {
            $blank = in_array($field, Seo::TRANSLATABLE, true)
                ? array_filter($page->ownSeoTranslations($field), 'filled') === []
                : blank($page->ownSeoAttribute($field));

            if ($blank && filled($value)) {
                $page->{$field} = $value;
            }
        }

        if ($page->user_id) {
            $page->save();
        }
    }

    /** @return array<string, mixed> */
    protected function seoDefaults(): array
    {
        $titles = array_filter($this->getTranslations('name'), 'filled');
        $descriptions = [];

        foreach (array_filter($this->getTranslations('description'), 'filled') as $locale => $html) {
            $descriptions[$locale] = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) $html)))), 160, '');
        }

        $descriptions = array_filter($descriptions, 'filled');

        return [
            'seo_title' => $titles,
            'og_title' => $titles,
            'twitter_title' => $titles,
            'seo_description' => $descriptions,
            'og_description' => $descriptions,
            'twitter_description' => $descriptions,
            'og_image' => $this->featured_image,
            'twitter_image' => $this->featured_image,
        ];
    }
}
