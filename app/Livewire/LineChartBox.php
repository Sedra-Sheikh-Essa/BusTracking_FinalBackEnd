<?php

namespace App\Livewire;

use Filament\Widgets\Widget;

class LineChartBox extends Widget
 {
    // عرض الودجت (عمود واحد)
 protected int | array|string $columnSpan ='full' ;
  
 // ارتفاع المخطط
 protected static ?string $maxHeight = '20px';


    protected static string $view = 'livewire.line-chart-box';

}
