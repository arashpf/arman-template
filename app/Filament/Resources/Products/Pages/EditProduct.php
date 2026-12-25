<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Support\CurrentSite;
use App\Support\ProductCoverUpload;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // fix49: direct cover upload becomes a Media record of the
        // product's own site; no upload keeps/removes cover per Select.
        // fix57: percent/position always stored clean (int 10-100
        // or null = site default; position always a valid key).
        $data['image_size_percent'] = is_numeric($data['image_size_percent'] ?? null)
            ? max(10, min(100, (int) $data['image_size_percent'])) : null;
        $position = \App\Models\Product::IMAGE_POSITION_LEGACY[$data['image_position'] ?? ''] ?? ($data['image_position'] ?? null);
        $data['image_position'] = in_array($position, array_keys(\App\Models\Product::IMAGE_POSITIONS), true)
            ? $position : 'top-right';
        // fix62: free-placement coordinates always stored clamped.
        $data['image_x_percent'] = is_numeric($data['image_x_percent'] ?? null)
            ? max(0, min(100, (int) $data['image_x_percent'])) : null;
        $data['image_y_percent'] = is_numeric($data['image_y_percent'] ?? null)
            ? max(0, min(100, (int) $data['image_y_percent'])) : null;

        return ProductCoverUpload::apply($data, $this->record->site_id ?: CurrentSite::id());
    }
}
