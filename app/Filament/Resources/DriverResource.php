<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DriverResource\Pages;
use App\Filament\Resources\DriverResource\RelationManagers;
use App\Models\Driver;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Columns\TextColumn ; 
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput; 
use Filament\Forms\Components\DatePicker ;
use App\Models\Bus;


class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';
    protected static ?string $navigationGroup ='إدارة الموقع' ;
    protected static ?string $navigationLabel = 'السائقين';
    


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            TextInput::make('DriverName')->required()->label('اسم السائق')    
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                    ,

                    TextInput::make('email')
                    ->label('الايميل')
                    ->required()
                    ->extraAttributes([
                        'style' => 'color: #FFD700; background-color: rgba(0, 0, 255, 0.1);'
                    ])
                    ->rules(['email']) // أسهل وأصح طريقة
                    ->placeholder('example@mail.com'),
                
                     
             TextInput::make('phone')->required()->label('رقم الهاتف')    
                        ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                        ->rule(function () {
                            return function (string $attribute, $value, $fail) {
                                
                                $isPhone = preg_match('/^\+?\d{7,15}$/', $value); // يقبل رقم من 7–15 رقم مع إمكانية +
                    
                                if (! $isPhone) {
                                    $fail('يجب رقم هاتف صحيح.');
                                }
                            };
                        })
                        ->placeholder('0912345678')
                      
                        ,

           TextInput::make('age')->required()->label('العمر')
                         ->numeric()
                         ->minValue(1) 
                         ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                                ,

            DatePicker::make('EmploymentDate')->required()->label('تاريخ التوظيف')    
                         ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                                    ,

           
            TextInput::make('LicenseNumber')->required()->label('رقم الرخصة')    
                        ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                        ->integer()
                    ->minValue(0),
                                            
            TextInput::make('YearOfExperience')->required()->label('عدد سنوات الخبرة')    
                        ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                        ->integer()
                    ->minValue(0)                   
                        ,

            TextInput::make('rate')->required()->label('التقييم')    
                     ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                     ->integer()
                     ->default(0)
                     ->minValue(1)
                     ->rules(['integer', 'between:1,5'])                                            
                     ,
                                                                    
            TextInput::make('text')->required()->label('ملاحظات')    
                      ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                                                                        ,

            Select::make('status')
                 ->label('حالة السائق')
                ->options([
                   'active' => 'نشط',
                  'inactive' => 'غير نشط',
                'vacation'=>'اجازة',
                         ])
              ->required()
             ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

             Select::make('type')
             ->label('نوع السائق')
             ->options([
                 'essential' => 'اساسي',
                 'backup' => 'احتياط',
             ])
             ->required()
             ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

                                                    
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //


                TextColumn::make('DriverName')
                ->label('اسم السائق')->searchable()
                ,
                TextColumn::make('email')
                ->label('الايميل')
                ,
                TextColumn::make('phone')
                ->label('رقم الهاتف')
                ,
                TextColumn::make('age')
                ->label('العمر')
                ,
                TextColumn::make('EmploymentDate')
                ->label('تاريخ التوظيف')
                ,
                TextColumn::make('LicenseNumber')
                ->label('رقم الرخصة')
                ,
                TextColumn::make('status')->label('حالة السائق'),
                TextColumn::make('rate')->label('التقييم'),
                TextColumn::make('type')->label('نوع السائق'),
                TextColumn::make('text')->label('ملاحظات'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDrivers::route('/'),
            'create' => Pages\CreateDriver::route('/create'),
            'edit' => Pages\EditDriver::route('/{record}/edit'),
        ];
    }    
}
