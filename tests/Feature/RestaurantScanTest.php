<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Guest;
use App\Models\Meal;
use App\Models\MealRecord;
use App\Models\Room;
use App\Models\Scanner;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantScanTest extends TestCase
{
    use RefreshDatabase;

    private function createCheckIn(Guest $guest, Room $room): CheckIn
    {
        return CheckIn::withoutEvents(function () use ($guest, $room) {
            return CheckIn::create([
                'guest_id' => $guest->id,
                'room_id' => $room->id,
                'date_of_arrival' => Carbon::now()->subDay(),
                'date_of_departure' => null,
            ]);
        });
    }

    private function createScanner(): Scanner
    {
        return Scanner::create([
            'name' => 'Main Restaurant',
            'location' => 'Dining Hall',
            'status' => 'active',
            'type' => 'restaurant',
        ]);
    }

    private function createRoom(): Room
    {
        return Room::create([
            'room_no' => '101',
            'building' => 'A',
            'floor' => '1',
            'status' => 'occupied',
            'description' => 'Test room',
        ]);
    }

    private function createMealSchedule(string $type, string $start, string $end, array $days): Meal
    {
        return Meal::create([
            'meal_type' => $type,
            'range_start' => Carbon::parse($start),
            'range_end' => Carbon::parse($end),
            'week_day' => $days,
        ]);
    }

    public function test_guest_can_record_multiple_meals_per_day(): void
    {
        $guest = Guest::factory()->create();
        $room = $this->createRoom();
        $scanner = $this->createScanner();
        $this->createCheckIn($guest, $room);

        $this->createMealSchedule('BREAKFAST', '2024-01-01 06:00:00', '2024-01-01 10:00:00', ['Monday']);
        $this->createMealSchedule('LUNCH', '2024-01-01 12:00:00', '2024-01-01 15:00:00', ['Monday']);

        Carbon::setTestNow(Carbon::parse('2024-01-01 08:00:00'));
        $breakfastResponse = $this->postJson(route('scanner.process', ['scanner' => $scanner]), [
            'scan_data' => json_encode([
                'guest_id' => $guest->id,
                'room_id' => $room->id,
            ]),
        ]);

        $breakfastResponse->assertOk()->assertJson([
            'success' => true,
            'action' => 'mealed',
        ]);

        $this->assertDatabaseHas('meal_records', [
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'transit_type' => 'BREAKFAST',
        ]);

        Carbon::setTestNow(Carbon::parse('2024-01-01 13:00:00'));
        $lunchResponse = $this->postJson(route('scanner.process', ['scanner' => $scanner]), [
            'scan_data' => json_encode([
                'guest_id' => $guest->id,
                'room_id' => $room->id,
            ]),
        ]);

        $lunchResponse->assertOk()->assertJson([
            'success' => true,
            'action' => 'mealed',
        ]);

        $this->assertDatabaseHas('meal_records', [
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'transit_type' => 'LUNCH',
        ]);

        Carbon::setTestNow(Carbon::parse('2024-01-01 13:30:00'));
        $duplicateLunch = $this->postJson(route('scanner.process', ['scanner' => $scanner]), [
            'scan_data' => json_encode([
                'guest_id' => $guest->id,
                'room_id' => $room->id,
            ]),
        ]);

        $duplicateLunch->assertOk()->assertJson([
            'success' => false,
            'action' => 'denied',
        ]);

        $this->assertEquals(2, MealRecord::count());
    }

    public function test_restaurant_scan_returns_fallback_when_no_meal_window_matches(): void
    {
        $guest = Guest::factory()->create();
        $room = $this->createRoom();
        $scanner = $this->createScanner();
        $this->createCheckIn($guest, $room);

        $this->createMealSchedule('DINNER', '2024-01-01 16:00:00', '2024-01-01 18:00:00', ['Monday']);

        Carbon::setTestNow(Carbon::parse('2024-01-01 22:00:00'));
        $response = $this->postJson(route('scanner.process', ['scanner' => $scanner]), [
            'scan_data' => json_encode([
                'guest_id' => $guest->id,
                'room_id' => $room->id,
            ]),
        ]);

        $response->assertOk()->assertJson([
            'success' => false,
            'action' => 'denied',
            'message' => 'No meal service is available at this time',
        ]);

        $this->assertDatabaseCount('meal_records', 0);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Carbon::setTestNow();
    }
}
