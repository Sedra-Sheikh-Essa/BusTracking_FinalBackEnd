<?php

namespace App\Livewire;

use Filament\Widgets\ChartWidget;
use App\Models\Bus;


class BusDraw extends ChartWidget
{
      //protected static string $view = 'livewire.bus-chart-free'; 
      protected static ?string $heading = 'حالة الباصات';

      // ترتيب الودجت في الصفحة
      protected static ?int $sort =40;
  
      // عرض الودجت (عمود واحد)
      protected int | array|string $columnSpan ='full' ;
  
      // ارتفاع المخطط
      protected static ?string $maxHeight = '200px';

   


    public function getColumnSpan(): int|string|array
   {
       return 1 ;
   }

      public static function shouldPersistInGrid(): bool
      {
          return false;
      }
   
      public static function getWidgetWrapperAttributes(): array
      {
          return [
              'style' => '
                  position: fixed;
                  bottom: 20px;
                  left: 20px;
                  width: 100px;
                  height: 200px;
                  z-index: 9999;
   
              ',
          ];
      }
   
      protected function getOptions(): array
      {
          return [
              'responsive' => true,
              'maintainAspectRatio' => false, // تثبيت حجم المخطط
              'plugins' => [
                  'legend' => [
                      'position' => 'bottom',
                  ],
              ],
          ];
      }
  
      protected function getData(): array
      {
          $active = Bus::where('status', 'active')->count();
          $stopped = Bus::where('status', 'inactive')->count();
          $maintenance = Bus::where('status', 'maintance')->count(); // تأكد من الإملاء
  
          return [
              'datasets' => [
                  [
                      'label' => 'عدد الباصات',
                      'data' => [$active, $stopped, $maintenance],
                      'backgroundColor' => [
                          '#44ce72ff',
                          '#86c1f1ff',
                          '#f2ec35ff',
                      ],
                      'borderColor' => [
                          '#00b744',
                          '#86c1f1ff',
                          '#f4f06bff',
                      ],
                      'borderWidth' => 2,
                  ],
              ],
              'labels' => ['شغالة', 'متوقفة', 'بالصيانة'],
          ];
      }
  
      protected function getType(): string
      {
          return 'bar';
      }
  

  
}
