<?php

namespace App\Http\Controllers;

use App\Models\Games;
use App\Models\SubmitGames;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SubmitGamesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index() {
        $submittedGames = SubmitGames::all();

        return Inertia::render('Dashboard/SubmitGames', [
            'games' => $submittedGames,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request) {
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request) {

        # "mimes" and "dimensions" read the file itself, "extensions" only checks its name
        $imageMessage = 'Only real .jpg, .jpeg or .png images are allowed.';
        $request->validate([
            'slug' => ['bail', 'required', 'string', 'max:200', 'not_regex:/[\/\\\\\x00-\x1F\x7F]/'],
            'thumbnail' => ['bail', 'required', 'file', 'extensions:jpg,jpeg,png', 'mimes:jpg,png', 'dimensions:min_width=1,min_height=1'],
        ], [
            'slug.required' => 'Please enter the name of the game',
            'slug.not_regex' => 'The name of the game can not contain slashes.',
            'thumbnail.required' => 'Please upload a Thumbnail of the game',
            'thumbnail.uploaded' => 'The Thumbnail could not be uploaded. The file may be too large.',
            'thumbnail.extensions' => $imageMessage,
            'thumbnail.mimes' => $imageMessage,
            'thumbnail.dimensions' => $imageMessage,
        ]);

        $slug = $request->input('slug');

        # Every thumbnail is saved as .jpg, because the whole site looks for {slug}.jpg.
        # Browsers go by the content of an image, so a PNG with this name still shows.
        $fileName = $slug . '.jpg';

        # A visitor must never replace the thumbnail of a game that is already here
        if (
            Games::where('slug', $slug)->exists() ||
            SubmitGames::where('slug', $slug)->exists() ||
            Storage::disk('public')->exists('thumbnails/' . $fileName)
        ) {
            throw ValidationException::withMessages([
                'slug' => 'This game is already on the site or has already been submitted.',
            ]);
        }

        # Put new game into the DB and save its thumbnail, or do neither if one of them fails
        DB::transaction(function () use ($request, $fileName) {
            SubmitGames::create([
                'name' => $request['name'],
                'developer' => $request['developer'],
                'publisher' => $request['publisher'],
                'description' => $request['description'],
                'release_window' => $request['release_window'],
                'slug' => $request['slug'],
                'demo' => $request['demo'],
                'early_access' => $request['early_access'],
                'trailer' => $request['trailer'],
                'twitter' => $request['twitter'],
                'epic' => $request['epic'],
                'facebook' => $request['facebook'],
                'gog' => $request['gog'],
                'homepage' => $request['website'],
                'instagram' => $request['instagram'],
                'nintendo' => $request['switch'],
                'playstation' => $request['playstation'],
                'steam' => $request['steam'],
                'tiktok' => $request['tiktok'],
                'xbox' => $request['xbox'],
                'youtube' => $request['youtube'],
                'kickstarter_page' => $request['kickstarter_page'],
                'discord' => $request['discord'],
                'release_date' => $request['release_date'],
                'kickstarter_status' => $request['kickstarter_status'],
                'isAdded' => false,
                // '' => $request[''],
            ]);

            if ($request->file('thumbnail')->storeAs('thumbnails', $fileName, 'public') === false) {
                throw new \RuntimeException('The thumbnail could not be saved.');
            }
        });

        # Discord Webhook
        $discord_webhook_id = config('discord.webhook.submittedGames.id');
        $discord_webhook_token = config('discord.webhook.submittedGames.token');

        # The game is saved at this point, so a Discord problem should not show the visitor an error
        rescue(fn () => Http::post('https://discord.com/api/webhooks/'. $discord_webhook_id .'/'.$discord_webhook_token.'', [
            'embeds' => [[
                'title' => 'New Game submitted!',
                'description' => "**Game:** " . $request['name'],
                'image' => [
                    'url' => 'https://www.metroidvania.gg/storage/thumbnails/' . $fileName
                ],
                'color' => hexdec('dd8500'),
            ]]
        ]));
    }

    /**
     * Display the specified resource.
     */
    public function show(SubmitGames $submitGames)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SubmitGames $submitGames)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SubmitGames $submitGames)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SubmitGames $submitGames)
    {
        //
    }
}
