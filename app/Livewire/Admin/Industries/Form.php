<?php

namespace App\Livewire\Admin\Industries;

use App\Livewire\Admin\Shared\ContentForm;
use App\Models\Industry;

class Form extends ContentForm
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
}
