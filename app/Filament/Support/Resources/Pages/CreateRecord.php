<?php

namespace App\Filament\Support\Resources\Pages;

use Filament\Resources\Pages\CreateRecord as BaseCreateRecord;

class CreateRecord extends BaseCreateRecord
{
    protected static bool $canCreateAnother = false;
}
