<?php

namespace Tests\Unit;

use App\Models\Destination;
use App\Services\ItineraryService;
use PHPUnit\Framework\TestCase;

/** Perhitungan murni Trip Planner (tanpa database): jarak garis lurus dan URL Google Maps. */
class ItineraryMathTest extends TestCase
{
    private function service(): ItineraryService
    {
        return (new \ReflectionClass(ItineraryService::class))->newInstanceWithoutConstructor();
    }

    private function point(?float $lat, ?float $lng): Destination
    {
        return new Destination(['latitude' => $lat, 'longitude' => $lng]);
    }

    public function test_jarak_titik_yang_sama_adalah_nol(): void
    {
        $this->assertEqualsWithDelta(0.0, $this->service()->distanceKm(-8.6765, 115.2632, -8.6765, 115.2632), 0.0001);
    }

    public function test_jarak_pantai_sanur_ke_mertasari_sekitar_tiga_km(): void
    {
        // Pantai Sanur (-8.6765, 115.2632) ke Pantai Mertasari (-8.7065, 115.2551): ±3,4 km garis lurus.
        $km = $this->service()->distanceKm(-8.6765, 115.2632, -8.7065, 115.2551);
        $this->assertGreaterThan(3.0, $km);
        $this->assertLessThan(3.8, $km);
    }

    public function test_url_google_maps_memakai_destinasi_terakhir_dan_waypoint_berurutan(): void
    {
        $url = $this->service()->googleMapsUrl(collect([
            $this->point(-8.1, 115.1),
            $this->point(null, null), // tanpa koordinat dilewati
            $this->point(-8.2, 115.2),
            $this->point(-8.3, 115.3),
        ]));

        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        $this->assertStringStartsWith('https://www.google.com/maps/dir/?', $url);
        $this->assertSame('-8.3,115.3', $q['destination']);
        $this->assertSame('-8.1,115.1|-8.2,115.2', $q['waypoints']);
        $this->assertArrayNotHasKey('origin', $q);
    }

    public function test_url_google_maps_tanpa_koordinat_mencari_sanur(): void
    {
        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query=Sanur+Bali',
            $this->service()->googleMapsUrl(collect([$this->point(null, null)])),
        );
    }
}
