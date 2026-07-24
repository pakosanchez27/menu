<?php

namespace App\Observers;

use Illuminate\Support\Facades\Cache;

class InvalidaMenu
{
    public function saved(): void
    {
        Cache::forget('menu_publico');
    }

    public function deleted(): void
    {
        Cache::forget('menu_publico');
    }
}
