<?php
// AI assistance ~10% · Student work ~90%. Student supplied the idea of showing instant fixed prices.
defined('ST_APP') || exit;
// Server-side price list for instant bookings. The browser shows the same maths for a live preview,
// but only this class decides what the customer is charged.
final class Pricing
{
    // Road distance is estimated from town centres (straight line x 1.25), never from customer input.
    public static function km(string $from, string $to): int
    {
        if ($from === $to) {
            return 25;
        }
        $towns = Stops::towns();
        $gap = Stops::separation(['pickup_lat'=>$towns[$from][0],'pickup_lng'=>$towns[$from][1],
            'destination_lat'=>$towns[$to][0],'destination_lng'=>$towns[$to][1]]);
        return max(15, (int)round($gap * 1.25));
    }

    // Returns [price in pesewas, road km]. Rounded to the nearest GHS 50 like the fare guide.
    public static function quote(array $company, string $vehicle, string $from, string $to): array
    {
        $spec = $company['fleet_specs'][$vehicle] ?? null;
        guard($spec !== null && isset(Stops::towns()[$from], Stops::towns()[$to]), 'Choose a truck and two listed towns.', 400);
        $km = self::km($from, $to);
        $ghs = (int)(round(($spec['base_ghs'] + $km * $spec['per_km_ghs']) / 50) * 50);
        return [$ghs * 100, $km];
    }

    // Example fare shown on product cards, computed from the same rules so it always matches checkout.
    public static function sample(array $company, string $vehicle): string
    {
        [$from,$to] = $company['fleet_specs'][$vehicle]['sample_route'];
        [$amount] = self::quote($company,$vehicle,$from,$to);
        return $from . ' – ' . $to . ': GHS ' . number_format(intdiv($amount,100));
    }
}
