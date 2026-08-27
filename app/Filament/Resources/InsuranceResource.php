<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InsuranceResource\Pages;
use App\Filament\Resources\InsuranceResource\RelationManagers;
use App\Models\Insurance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn ;   
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\ColumnNumber ;
use App\Models\Bus;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class InsuranceResource extends Resource
{
protected static ?string $model = Insurance::class;

     protected static ?string $navigationIcon = 'heroicon-o-shield-check';
     protected static ?string $navigationGroup =' التقارير' ;
     protected static ?string $navigationLabel = 'التأمينات'; 

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('bus_id')->label('الباص')
                ->options(Bus::all()->pluck('busNumber', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),
        
                TextInput::make('insuranceProvider')->required()->label('اسم شركة التأمين')    
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                    ,
                TextInput::make('policyNumber')->required()->label('رقم التأمين')
                ->numeric() 
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                                ,
                Select::make('coverageType')
                 ->label('نوع التأمين')
                 ->options([
                   'liability' => 'تأمين المسؤؤلية',
                   'full' => 'تأمين كامل',
                   'partial'=>'تأمين جزئي',
                         ])
              ->required()
             ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

              DatePicker::make('startDate')->required()->label('تاريخ بدء التأمين')  
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                          ->required() ,

               DatePicker::make('ExpireDate')->required()->label('تاريخ انتهاء صلاحية التأمين ')  
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                          ->required() ,

                          TextInput::make('premuimAmount')
                          ->numeric()
                   ->label('سعر الاشتراك')
                ->formatStateUsing(fn ($state) => number_format($state, 2))
            ->required(),
        

            Select::make('status')
                 ->label('حالة التأمين')
                 ->options([
                   'active' => 'نشط',
                   'expired' => 'منتهي الصلاحية',
                   'pending'=>'قيد الانتظار',
                         ])
              ->required()
             ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

            TextInput::make('text')->required()->label('الوصف')    
            ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),


            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bus.busNumber')
                ->label('رقم الباص')->searchable()
                ,
                 TextColumn::make('insuranceProvide')
                 ->label('اسم شركة التأمين'),
                 TextColumn::make('policyNumber')
                ->label('رقم التأمين')
                ,
                 TextColumn::make('coverageType')
                ->label('نوع التأمين')
                ,
                  TextColumn::make('startDate')
                ->label('تاريخ بدء التأمين')
                ,
                  TextColumn::make('ExpireDate')
                ->label('تاريخ انتهاء صلاحية التأمين ')
                ,
                 TextColumn::make('premiumAmount')
                ->label('سعر الاشتراك')
                ,
                   TextColumn::make('status')
                ->label(' حالة التأمين')
                ,
                 TextColumn::make('text')
                ->label('الوصف')
                ,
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
    public static function getEloquentQuery(): Builder
     { return parent::getEloquentQuery() ->when(request('bus_id'),
         function ($query) { $query->where('bus_id', request('bus_id')); }); } 
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInsurances::route('/'),
            'create' => Pages\CreateInsurance::route('/create'),
            'edit' => Pages\EditInsurance::route('/{record}/edit'),
        ];
    }    
}
