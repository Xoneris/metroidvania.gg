<?php

namespace App\Console\Commands;

use App\Models\Games;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RefreshGoGSaleData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:refresh-gog-sale-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = date("Y-m-d");
        $releasedGoGGames = Games::where('release_date', '<=', $today)
            ->where('gog', '!=', '')
            ->get();

        foreach ($releasedGoGGames as $game) {

            sleep(1);

            // $external_api = "https://www.gog.com/games/ajax/filtered?search={$game->name}&mediaType=game";
            $external_api = "https://catalog.gog.com/v1/catalog?query={$game->name}&countryCode=US&locale=en-US&currencyCode=USD";
            $response = Http::get($external_api);
            
            if ($response->successful()) {
                $data = $response->json();
                
                // $price_base = $data['products'][0]['price']['base'];
                // $price_final = $data['products'][0]['price']['final'];
                // $discount_percent = $data['products'][0]['price']['discount'] ?? 0;

                // $this->info("{$game->name} base price is {$price_base} and current price is {$price_final} so the current sale is {$discount_percent}");

                $discount_percent = $data['products'][0]['price']['discount'] ?? 0;
                $discount_percent = (int) substr($discount_percent, 1, -1);
                if ($discount_percent > 0 ) {
                    Cache::put("{$game->slug}-gog-discount", $discount_percent, now()->addHours(4));
                } 
            }
        }
        $this->info("GoG sale data refreshed and cached.");
    }
}
