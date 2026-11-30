<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Seeder;

class OperationsDemoSeeder extends Seeder
{
    /**
     * Seed tracking events, ETA delays, exceptions, notifications, audit logs, and default settings.
     */
    public function run(): void
    {
        SystemSetting::setValue('delay_low_max_hours', '6', 'Max delay hours for LOW severity.');
        SystemSetting::setValue('delay_medium_max_hours', '24', 'Max delay hours for MEDIUM severity.');

        $admin = User::where('email', 'admin@cargotrace.io')->first();
        $operator = User::where('email', 'operator@cargotrace.io')->first();

        if (! $admin || ! $operator) {
            return;
        }

        $jakarta = Location::where('city', 'Jakarta')->first();
        $singapore = Location::where('city', 'Singapore')->first();
        $rotterdam = Location::where('city', 'Rotterdam')->first();
        $tokyo = Location::where('city', 'Tokyo')->first();
        $surabaya = Location::where('city', 'Surabaya')->first();

        // 1. In-Transit delayed shipment: Jakarta -> Singapore -> Rotterdam
        $s1 = Shipment::where('shipment_number', 'CT-2026-100001')->first();
        if ($s1 && $jakarta && $singapore) {
            $eta1 = $s1->expected_arrival->copy()->addHours(14);
            $s1->update([
                'estimated_arrival' => $eta1,
                'is_delayed' => true,
                'delay_minutes' => 840,
                'delay_severity' => 'MEDIUM',
                'delay_reason' => 'Transshipment berth queue at PSA Singapore.',
            ]);

            if ($s1->trackingEvents()->count() === 0) {
                $events = [
                    [
                        'event_type' => TrackingEvent::TYPE_CREATED,
                        'status' => Shipment::STATUS_CREATED,
                        'status_after_event' => Shipment::STATUS_CREATED,
                        'event_category' => TrackingEvent::CATEGORY_NORMAL,
                        'occurred_at' => $s1->expected_departure->copy()->subDays(2),
                        'location_name' => $jakarta->location_name,
                        'latitude' => $jakarta->latitude,
                        'longitude' => $jakarta->longitude,
                        'description' => 'Shipment manifest registered and container assigned.',
                        'is_exception' => false,
                    ],
                    [
                        'event_type' => TrackingEvent::TYPE_BOOKED,
                        'status' => Shipment::STATUS_BOOKED,
                        'status_after_event' => Shipment::STATUS_BOOKED,
                        'event_category' => TrackingEvent::CATEGORY_NORMAL,
                        'occurred_at' => $s1->expected_departure->copy()->subDay(),
                        'location_name' => $jakarta->location_name,
                        'latitude' => $jakarta->latitude,
                        'longitude' => $jakarta->longitude,
                        'description' => 'Vessel slot confirmed with Maersk Line Global.',
                        'is_exception' => false,
                    ],
                    [
                        'event_type' => TrackingEvent::TYPE_PICKED_UP,
                        'status' => Shipment::STATUS_PICKED_UP,
                        'status_after_event' => Shipment::STATUS_PICKED_UP,
                        'event_category' => TrackingEvent::CATEGORY_NORMAL,
                        'occurred_at' => $s1->expected_departure->copy(),
                        'location_name' => $jakarta->location_name,
                        'latitude' => $jakarta->latitude,
                        'longitude' => $jakarta->longitude,
                        'description' => 'Gate-in completed and customs export seal verified.',
                        'is_exception' => false,
                    ],
                    [
                        'event_type' => TrackingEvent::TYPE_HUB_ARRIVAL,
                        'status' => Shipment::STATUS_IN_TRANSIT,
                        'status_after_event' => Shipment::STATUS_IN_TRANSIT,
                        'event_category' => TrackingEvent::CATEGORY_NORMAL,
                        'occurred_at' => $s1->expected_departure->copy()->addDays(2),
                        'location_name' => $singapore->location_name,
                        'latitude' => $singapore->latitude,
                        'longitude' => $singapore->longitude,
                        'description' => 'Arrived at Singapore transshipment hub; awaiting onward feeder.',
                        'is_exception' => false,
                    ],
                ];

                foreach ($events as $ev) {
                    $s1->trackingEvents()->create(array_merge($ev, ['created_by' => $operator->id]));
                }
            }

            if ($s1->exceptions()->count() === 0) {
                ShipmentException::create([
                    'shipment_id' => $s1->id,
                    'exception_type' => 'PORT_CONGESTION',
                    'severity' => 'MEDIUM',
                    'status' => ShipmentException::STATUS_INVESTIGATING,
                    'description' => 'Berth congestion at PSA Tuas delayed feeder connection by 14 hours.',
                    'detected_at' => $s1->expected_departure->copy()->addDays(2)->addHours(3),
                    'reported_by' => $operator->id,
                ]);
            }
        }

        // 2. Delivered shipment: Singapore -> Tokyo
        $s2 = Shipment::where('shipment_number', 'CT-2026-100002')->first();
        if ($s2 && $singapore && $tokyo) {
            $s2->update([
                'estimated_arrival' => $s2->expected_arrival,
                'actual_arrival' => $s2->expected_arrival,
                'is_delayed' => false,
                'delay_minutes' => 0,
                'delay_severity' => null,
            ]);

            if ($s2->trackingEvents()->count() === 0) {
                $s2->trackingEvents()->createMany([
                    [
                        'event_type' => TrackingEvent::TYPE_CREATED,
                        'status' => Shipment::STATUS_CREATED,
                        'status_after_event' => Shipment::STATUS_CREATED,
                        'event_category' => TrackingEvent::CATEGORY_NORMAL,
                        'occurred_at' => $s2->expected_departure->copy()->subDay(),
                        'location_name' => $singapore->location_name,
                        'latitude' => $singapore->latitude,
                        'longitude' => $singapore->longitude,
                        'description' => 'Shipment registered for priority forwarding.',
                        'is_exception' => false,
                        'created_by' => $operator->id,
                    ],
                    [
                        'event_type' => TrackingEvent::TYPE_DELIVERED,
                        'status' => Shipment::STATUS_DELIVERED,
                        'status_after_event' => Shipment::STATUS_DELIVERED,
                        'event_category' => TrackingEvent::CATEGORY_NORMAL,
                        'occurred_at' => $s2->expected_arrival,
                        'location_name' => $tokyo->location_name,
                        'latitude' => $tokyo->latitude,
                        'longitude' => $tokyo->longitude,
                        'description' => 'Consignee signed proof of delivery at Ohi Terminal.',
                        'is_exception' => false,
                        'created_by' => $operator->id,
                    ],
                ]);
            }
        }

        // 3. High-delay shipment with open exception: Surabaya -> Los Angeles
        $s3 = Shipment::where('shipment_number', 'CT-2026-100003')->first();
        if ($s3 && $surabaya) {
            $eta3 = $s3->expected_arrival->copy()->addHours(30);
            $s3->update([
                'estimated_arrival' => $eta3,
                'is_delayed' => true,
                'delay_minutes' => 1800,
                'delay_severity' => 'HIGH',
                'delay_reason' => 'Customs documentation inspection hold prior to vessel loading.',
            ]);

            if ($s3->trackingEvents()->count() === 0) {
                $s3->trackingEvents()->create([
                    'event_type' => TrackingEvent::TYPE_PICKED_UP,
                    'status' => Shipment::STATUS_PICKED_UP,
                    'status_after_event' => Shipment::STATUS_PICKED_UP,
                    'event_category' => TrackingEvent::CATEGORY_NORMAL,
                    'occurred_at' => $s3->expected_departure,
                    'location_name' => $surabaya->location_name,
                    'latitude' => $surabaya->latitude,
                    'longitude' => $surabaya->longitude,
                    'description' => 'Cargo picked up from exporter warehouse and staged at Tanjung Perak.',
                    'is_exception' => false,
                    'created_by' => $operator->id,
                ]);
            }

            if ($s3->exceptions()->count() === 0) {
                ShipmentException::create([
                    'shipment_id' => $s3->id,
                    'exception_type' => 'CUSTOMS_HOLD',
                    'severity' => 'HIGH',
                    'status' => ShipmentException::STATUS_OPEN,
                    'description' => 'Customs officer requested supplementary textile origin certificate.',
                    'detected_at' => $s3->expected_departure->copy()->addHours(6),
                    'reported_by' => $operator->id,
                ]);
            }
        }

        // 4. Resolved exception example on Booked shipment
        $s4 = Shipment::where('shipment_number', 'CT-2026-100004')->first();
        if ($s4 && $jakarta) {
            $s4->update([
                'estimated_arrival' => $s4->expected_arrival,
                'is_delayed' => false,
                'delay_minutes' => 0,
            ]);

            if ($s4->trackingEvents()->count() === 0) {
                $s4->trackingEvents()->create([
                    'event_type' => TrackingEvent::TYPE_BOOKED,
                    'status' => Shipment::STATUS_BOOKED,
                    'status_after_event' => Shipment::STATUS_BOOKED,
                    'event_category' => TrackingEvent::CATEGORY_NORMAL,
                    'occurred_at' => now()->subHours(12),
                    'location_name' => $jakarta->location_name,
                    'latitude' => $jakarta->latitude,
                    'longitude' => $jakarta->longitude,
                    'description' => 'Reefer booking confirmed.',
                    'is_exception' => false,
                    'created_by' => $operator->id,
                ]);
            }

            if ($s4->exceptions()->count() === 0) {
                ShipmentException::create([
                    'shipment_id' => $s4->id,
                    'exception_type' => 'DOCUMENTATION_ISSUE',
                    'severity' => 'LOW',
                    'status' => ShipmentException::STATUS_RESOLVED,
                    'description' => 'Minor HS code typo on draft packing list.',
                    'detected_at' => now()->subHours(10),
                    'resolved_at' => now()->subHours(6),
                    'resolution_notes' => 'Corrected HS code verified and re-issued.',
                    'reported_by' => $operator->id,
                    'resolved_by' => $admin->id,
                ]);
            }
        }

        // 5. Created shipment
        $s5 = Shipment::where('shipment_number', 'CT-2026-100005')->first();
        if ($s5 && $tokyo) {
            $s5->update([
                'estimated_arrival' => $s5->expected_arrival,
                'is_delayed' => false,
                'delay_minutes' => 0,
            ]);

            if ($s5->trackingEvents()->count() === 0) {
                $s5->trackingEvents()->create([
                    'event_type' => TrackingEvent::TYPE_CREATED,
                    'status' => Shipment::STATUS_CREATED,
                    'status_after_event' => Shipment::STATUS_CREATED,
                    'event_category' => TrackingEvent::CATEGORY_NORMAL,
                    'occurred_at' => now()->subHours(4),
                    'location_name' => $tokyo->location_name,
                    'latitude' => $tokyo->latitude,
                    'longitude' => $tokyo->longitude,
                    'description' => 'Heavy lift shipment order created.',
                    'is_exception' => false,
                    'created_by' => $operator->id,
                ]);
            }
        }

        // Seed Notifications if none exist yet
        if (AppNotification::count() === 0 && $s1 && $s2 && $s3) {
            AppNotification::create([
                'user_id' => $s1->customer_id,
                'shipment_id' => $s1->id,
                'type' => 'SHIPMENT_DELAYED',
                'title' => "Shipment {$s1->shipment_number} Delayed (MEDIUM)",
                'message' => 'Transshipment berth queue at PSA Singapore shifted ETA by +14h.',
                'is_read' => false,
            ]);
            AppNotification::create([
                'user_id' => $s2->customer_id,
                'shipment_id' => $s2->id,
                'type' => 'SHIPMENT_DELIVERED',
                'title' => "Shipment {$s2->shipment_number} Delivered",
                'message' => 'Cargo delivered at Port of Tokyo (Ohi Terminal).',
                'is_read' => true,
                'read_at' => now()->subHours(5),
            ]);
            AppNotification::create([
                'user_id' => $s3->customer_id,
                'shipment_id' => $s3->id,
                'type' => 'EXCEPTION_CREATED',
                'title' => "Exception on {$s3->shipment_number}: CUSTOMS_HOLD",
                'message' => 'Severity HIGH — Customs documentation inspection hold prior to vessel loading.',
                'is_read' => false,
            ]);
            AppNotification::create([
                'user_id' => $admin->id,
                'shipment_id' => $s3->id,
                'type' => 'EXCEPTION_CREATED',
                'title' => "New HIGH Exception ({$s3->shipment_number})",
                'message' => 'CUSTOMS_HOLD requires review.',
                'is_read' => false,
            ]);
        }

        // Seed Audit Logs if none exist yet
        if (AuditLog::count() === 0 && $s1 && $s3) {
            AuditLog::create([
                'user_id' => $admin->id,
                'action' => 'SYSTEM_SETTINGS_UPDATED',
                'entity_type' => 'SystemSetting',
                'entity_id' => null,
                'description' => 'Initialized default delay thresholds (LOW <= 6h, MEDIUM <= 24h).',
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subDays(1),
            ]);
            AuditLog::create([
                'user_id' => $operator->id,
                'action' => 'TRACKING_EVENT_ADDED',
                'entity_type' => 'Shipment',
                'entity_id' => $s1->id,
                'description' => "Logged HUB_ARRIVAL for {$s1->shipment_number} at Port of Singapore.",
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subHours(8),
            ]);
            AuditLog::create([
                'user_id' => $operator->id,
                'action' => 'EXCEPTION_CREATED',
                'entity_type' => 'ShipmentException',
                'entity_id' => 2,
                'description' => "Reported CUSTOMS_HOLD (HIGH) on {$s3->shipment_number}.",
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subHours(4),
            ]);
        }
    }
}
