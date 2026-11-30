<?php

namespace App\Support;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;

class CargoLabels
{
    public static function role(?string $role): string
    {
        return match ($role) {
            User::ROLE_ADMIN => 'Administrator',
            User::ROLE_OPERATOR => 'Operator Logistik',
            User::ROLE_CUSTOMER => 'Pelanggan',
            default => ucfirst((string) $role),
        };
    }

    public static function shipmentStatus(?string $status): string
    {
        return match ($status) {
            Shipment::STATUS_CREATED => 'Dibuat',
            Shipment::STATUS_BOOKED => 'Dijadwalkan',
            Shipment::STATUS_PICKED_UP => 'Telah Dijemput',
            Shipment::STATUS_IN_TRANSIT => 'Dalam Perjalanan',
            Shipment::STATUS_DELIVERED => 'Terkirim',
            default => (string) $status,
        };
    }

    public static function eventCategory(?string $category): string
    {
        return match (strtoupper((string) $category)) {
            TrackingEvent::CATEGORY_EXCEPTION => 'Kendala',
            TrackingEvent::CATEGORY_NORMAL => 'Normal',
            default => (string) $category,
        };
    }

    public static function eventType(?string $type): string
    {
        return match ($type) {
            TrackingEvent::TYPE_CREATED => 'Pengiriman Dibuat',
            TrackingEvent::TYPE_BOOKED => 'Armada Dijadwalkan',
            TrackingEvent::TYPE_PICKED_UP => 'Kargo Dijemput',
            TrackingEvent::TYPE_IN_TRANSIT => 'Pembaruan Perjalanan',
            TrackingEvent::TYPE_HUB_ARRIVAL => 'Tiba di Hub',
            TrackingEvent::TYPE_HUB_DEPARTURE => 'Berangkat dari Hub',
            TrackingEvent::TYPE_CUSTOMS_CLEARANCE => 'Proses Bea Cukai',
            TrackingEvent::TYPE_DELIVERED => 'Telah Diterima',
            TrackingEvent::TYPE_EXCEPTION => 'Kendala Dilaporkan',
            default => str_replace('_', ' ', (string) $type),
        };
    }

    public static function delayStatus(?string $delayStatus): string
    {
        return match (strtoupper((string) $delayStatus)) {
            'EARLY' => 'Lebih Awal',
            'ON_TIME' => 'Tepat Waktu',
            'DELAYED' => 'Terlambat',
            default => (string) $delayStatus,
        };
    }

    public static function severity(?string $severity): string
    {
        return match (strtoupper((string) $severity)) {
            'LOW' => 'Rendah',
            'MEDIUM' => 'Sedang',
            'HIGH' => 'Tinggi',
            default => (string) $severity,
        };
    }

    public static function exceptionStatus(?string $status): string
    {
        return match (strtoupper((string) $status)) {
            ShipmentException::STATUS_OPEN => 'Terbuka',
            ShipmentException::STATUS_INVESTIGATING => 'Sedang Ditangani',
            ShipmentException::STATUS_RESOLVED => 'Selesai',
            default => (string) $status,
        };
    }

    public static function exceptionType(?string $type): string
    {
        return match (strtoupper((string) $type)) {
            'CUSTOMS_HOLD' => 'Penahanan Bea Cukai',
            'WEATHER_DELAY' => 'Penundaan Cuaca',
            'PORT_CONGESTION' => 'Kepadatan Pelabuhan',
            'DAMAGED' => 'Kerusakan Kargo',
            'MISROUTED' => 'Salah Rute',
            'DOCUMENTATION_ISSUE' => 'Kendala Dokumen',
            default => str_replace('_', ' ', (string) $type),
        };
    }

    public static function notificationType(?string $type): string
    {
        return match (strtoupper((string) $type)) {
            AppNotification::TYPE_STATUS_CHANGED => 'Perubahan Status',
            AppNotification::TYPE_SHIPMENT_DELIVERED => 'Pengiriman Terkirim',
            AppNotification::TYPE_SHIPMENT_DELAYED => 'Keterlambatan Pengiriman',
            AppNotification::TYPE_EXCEPTION_CREATED => 'Kendala Baru',
            AppNotification::TYPE_EXCEPTION_RESOLVED => 'Kendala Diselesaikan',
            default => str_replace('_', ' ', (string) $type),
        };
    }

    public static function mapRoleLabel(string $type, ?int $sequence = null, bool $isLatest = false): string
    {
        return match (strtoupper($type)) {
            'ORIGIN' => 'LOKASI ASAL',
            'DESTINATION' => 'LOKASI TUJUAN',
            'CURRENT_LOCATION' => 'LOKASI SAAT INI',
            'EXCEPTION' => $isLatest
                ? 'KENDALA · LOKASI SAAT INI'
                : ($sequence !== null ? "KENDALA #{$sequence}" : 'KENDALA'),
            default => $sequence !== null ? "TITIK PELACAKAN {$sequence}" : 'TITIK PELACAKAN',
        };
    }

    public static function formatDelayBadge(bool $isDelayed, int $delayMinutes): string
    {
        if (! $isDelayed || $delayMinutes <= 0) {
            return 'Sesuai Jadwal';
        }

        $hours = intdiv($delayMinutes, 60);
        $minutes = $delayMinutes % 60;

        if ($hours >= 24) {
            $days = intdiv($hours, 24);
            $remHours = $hours % 24;

            return "+{$days}h {$remHours}j {$minutes}m";
        }

        return "+{$hours}j {$minutes}m";
    }

    public static function formatDurationMinutes(int $totalMinutes): string
    {
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours >= 24) {
            $days = intdiv($hours, 24);
            $remHours = $hours % 24;

            return trim("{$days} hari {$remHours} jam".($minutes > 0 ? " {$minutes} menit" : ''));
        }

        if ($hours > 0) {
            return $minutes > 0 ? "{$hours} jam {$minutes} menit" : "{$hours} jam";
        }

        return "{$minutes} menit";
    }
}
