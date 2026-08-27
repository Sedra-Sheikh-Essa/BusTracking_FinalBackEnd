<?php

namespace App\Livewire;

use Filament\Widgets\ChartWidget;
use Carbon\Carbon;
use App\Models\Bus ;
use App\Models\Trip ;


class BusPerformanceChart extends ChartWidget
{
    protected static ?string $heading = 'Bus Performance';
    protected int | array | string $columnSpan ='full';
    protected static ?int $sort =40;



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
               width: 450px;
               height: 300px;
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
   $buses = Bus::all();

   $days = collect(range(0, 6))->map(function ($i) {
       return Carbon::now()->subDays(6 - $i)->format('Y-m-d');
   });

   // مجموعة ألوان جاهزة
   $colors = [
       '#FF6384', '#36A2EB', '#FFCE56',
       '#4BC0C0', '#9966FF', '#FF9F40',
       '#00A36C', '#8B0000', '#6495ED',
       '#DC143C', '#20B2AA'
   ];

   $datasets = [];

   foreach ($buses as $index => $bus) {
       $counts = $days->map(function ($day) use ($bus) {
           return Trip::where('bus_id', $bus->id)
               ->whereDate('created_at', $day)
               ->count();
       });

       $color = $colors[$index % count($colors)]; // توزيع الألوان

       $datasets[] = [
           'label' => 'Bus ' . $bus->busNumber,
           'data' => $counts,
           'borderWidth' => 2,
           'borderColor' => $color,
           'backgroundColor' => $color . '33', // شفافية خفيفة
           'tension' => 0.3, // يجعل الخط أكثر سلاسة
       ];
   }

   return [
       'datasets' => $datasets,
       'labels' => $days->map(fn($day) => Carbon::parse($day)->format('D')),
   ];
}

   

   protected function getType(): string
   {
       return 'line';
   }


}
