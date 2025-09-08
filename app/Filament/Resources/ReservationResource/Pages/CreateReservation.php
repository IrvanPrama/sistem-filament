<?php

namespace App\Filament\Resources\ReservationResource\Pages;

use App\Filament\Resources\ReservationResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Reservation;
use App\Models\Lapangan;
use Carbon\Carbon;
use Filament\Notifications\Notification;

class CreateReservation extends CreateRecord
{
    protected static string $resource = ReservationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $today = Carbon::today();
        $now   = Carbon::now();

        $date       = Carbon::parse($data['date']);
        $start_time = Carbon::parse($data['date'].' '.$data['start_time']);
        $end_time   = Carbon::parse($data['date'].' '.$data['end_time']);

        // ❌ Cek tanggal sudah lewat
        if ($date->lt($today)) {
            Notification::make()
                ->title('Reservasi Gagal')
                ->body('Tanggal reservasi sudah lewat.')
                ->danger()
                ->send();

            $this->addError('date', 'Tanggal reservasi sudah lewat.');
            $this->halt();
        }

        // ❌ Jika waktu mulai < sekarang → gagal
if ($start_time->lt($now)) {
    Notification::make()
        ->title('Reservasi Gagal')
        ->body('Waktu mulai sudah lewat.')
        ->danger()
        ->send();

    $this->addError('start_time', 'Waktu mulai sudah lewat.');
    $this->halt();
}

// ❌ Jika waktu akhir <= waktu mulai → gagal
if ($end_time->lte($start_time)) {
    Notification::make()
        ->title('Reservasi Gagal')
        ->body('Waktu selesai harus lebih besar dari waktu mulai.')
        ->danger()
        ->send();

    $this->addError('end_time', 'Waktu selesai harus lebih besar dari waktu mulai.');
    $this->halt();
}

        // ❌ Cek overlap dengan jadwal existing
        $isOverlap = Reservation::where('field_id', $data['field_id'])
            ->whereDate('date', $data['date'])
            ->where(function ($query) use ($data) {
                $query->where('start_time', '<', $data['end_time'])
                      ->where('end_time', '>', $data['start_time']);
            })
            ->exists();

        if ($isOverlap) {
            Notification::make()
                ->title('Reservasi Gagal')
                ->body('Jadwal sudah terpakai, silakan pilih jam lain.')
                ->danger()
                ->send();

            $this->addError('start_time', 'Jadwal sudah terpakai, silakan pilih jam lain.');
            $this->halt();
        }

        // ✅ Hitung total biaya
        $durationInHours = $start_time->diffInMinutes($end_time) / 60;

        $field = Lapangan::findOrFail($data['field_id']);
        $pricePerHour = $field->price_per_hour;

        $total = $durationInHours * $pricePerHour;

        if ($total < $pricePerHour) {
            $total = $pricePerHour;
        }

        // $data['total_amount'] = ceil($total / 50000) * 50000;
        $data['total_amount'] = $total ;

        return $data;
    }
}
