<?php

namespace App\Livewire\Admin\CaseStudies;

use App\Livewire\Admin\Shared\ContentIndex;
use App\Models\CaseStudy;

class Index extends ContentIndex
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

    protected function pluralLabel(): string
    {
        return 'Case Studies';
    }

    protected function extraRelations(): array
    {
        return ['services'];
    }
}
