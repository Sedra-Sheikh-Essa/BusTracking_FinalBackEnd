<div class="relative z-10" style="top:10px; right: -383px; width:220px ; height:1px;  ">

  <x-filament-widgets::widget>
    <x-filament::section>
      <div class="p-4 bg-white rounded-lg shadow-md w-48 text-right flex flex-col gap-2">

        <!-- عنوان الويدجت مع أيقونة باص واقعي -->
        <div class="flex items-center justify-center bg-white rounded-lg shadow-md text-right flex-col  gap-1">
          <!-- أيقونة باص محسنة -->
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 64 64">
            <!-- جسم الباص -->
            <rect x="4" y="8" width="56" height="32" rx="4" fill="green" stroke="#059669" stroke-width="1.5"/>
            <!-- نوافذ -->
            <rect x="8" y="12" width="48" height="10" fill="#ffffff" stroke="#d1d5db" stroke-width="0.5"/>
            <rect x="8" y="26" width="48" height="6" fill="#ffffff" stroke="#d1d5db" stroke-width="0.5"/>
            <!-- عجلات -->
            <circle cx="12" cy="44" r="4" fill="#111" stroke="#000" stroke-width="0.8"/>
            <circle cx="52" cy="44" r="4" fill="#111" stroke="#000" stroke-width="0.8"/>
          </svg>

          <h2 class="text-lg font-semibold text-green-600">
               الباصات النشطة
          </h2>
        </div>

        <!-- العدد -->
        <div class="text-3xl font-bold text-green-600 text-center" style="color:green">
          12
        </div>

       
      </div>
    </x-filament::section>
  </x-filament-widgets::widget>
</div>
