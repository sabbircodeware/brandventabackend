<?php

namespace App\Livewire\Admin\Industries;

use App\Livewire\Admin\Shared\ContentIndex;
use App\Models\Industry;

class Index extends ContentIndex
{
    protected function model(): string
    {
        return Industry::class;
    }

    protected function resource(): string
    {
        return 'industries';
    }

    protected function label(): string
    {
        return 'Industry';
    }

    protected function pluralLabel(): string
    {
        return 'Industries';
    }
}
