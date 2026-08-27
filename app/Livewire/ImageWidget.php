<?php

namespace App\Livewire;

use Filament\Widgets\Widget;

class ImageWidget extends Widget
{
    protected int | array | string $columnSpan ='full' ;
    protected static ?int $sort = 8;


    protected static string $view = 'livewire.image-widget';
}
