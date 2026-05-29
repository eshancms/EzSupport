<?php

namespace App\Filament\Admin\Resources\TicketResource\Pages;

use App\Filament\Admin\Resources\TicketResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use App\Models\DepartmentTransfer;

class EditTicket extends EditRecord
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        $oldDeptId = $record->department_id;

        // If department changed, create transfer record and clear assignee
        if (isset($data['department_id']) && $data['department_id'] != $oldDeptId && $oldDeptId !== null) {
            DepartmentTransfer::create([
                'ticket_id' => $record->id,
                'from_department_id' => $oldDeptId,
                'to_department_id' => $data['department_id'],
                'transferred_by' => auth()->id(),
                'reason' => 'Department changed via ticket edit',
            ]);

            $data['assigned_to'] = null;
        }

        // First department assignment: status submitted → open
        if ($oldDeptId === null && !empty($data['department_id']) && $record->status->value === 'submitted') {
            $data['status'] = 'open';
        }

        return $data;
    }
}
