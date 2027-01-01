<?php

namespace App\Http\Controllers;

use App\Models\ManagedAds;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ManagedAdsController extends Controller
{
    private const PAGE_TYPES = ['home', 'game', 'list', 'other'];

    public function index() 
    {
        $totalViews = DB::table('managed_ad_daily_stats')
            ->selectRaw('COALESCE(SUM(views), 0)')
            ->whereColumn('managed_ad_id', 'managed_ads.id');

        $ads = ManagedAds::select('managed_ads.*')
            ->selectSub($totalViews, 'views')
            ->get();

        return Inertia::render('Dashboard/AdManager', [
            'ads' => $ads,
        ]);
    }

    public function store(Request $request) 
    {
        // $validated = $request->validate([
        //     'game_name' => 'string|required',
        //     'report' => 'string|required',
        // ]);

        // dd($request);

        $fileName = $request->file('mediaFile')->getClientOriginalName();
        $path = $request->file('mediaFile')->storeAs('managed-images', $fileName, 'public');

        ManagedAds::create([
            'name' => $request['name'],            
            'media' => $fileName,
            'size' => $request['size'],
            'status' => $request['status'],
            'priority' => $request['priority'],
            'link' => $request['link'],
            'clickedAmount' => 0,
        ]);

    }

    public function update(Request $request, string $id)
    {
        $ad = ManagedAds::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'size' => 'required|string|max:255',
            'status' => 'required|string|max:255',
            'priority' => 'required|string|max:255',
            'link' => 'required|url|max:255',
            'mediaFile' => 'nullable|file|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ]);

        if ($request->hasFile('mediaFile')) {
            $file = $request->file('mediaFile');
            $fileName = $file->getClientOriginalName();
            $path = $file->storeAs('managed-images', $fileName, 'public');
            $ad->media = $fileName;
        }

        $ad->name = $validated['name'];
        $ad->size = $validated['size'];
        $ad->status = $validated['status'];
        $ad->priority = $validated['priority'];
        $ad->link = $validated['link'];

        $ad->save();
    }

    public function delete(string $id) 
    {
        $ad = ManagedAds::findOrFail($id);
        $ad->delete();
    }

    public function recordView(Request $request, string $id)
    {
        $validated = $request->validate([
            'page_type' => ['required', Rule::in(self::PAGE_TYPES)],
        ]);

        $ad = ManagedAds::findOrFail($id);

        if ($this->shouldCount($request)) {
            $this->addToDailyStats($ad, $validated['page_type'], 'views');
        }

        return response()->noContent();
    }

    public function recordClick(Request $request, string $id)
    {
        $ad = ManagedAds::findOrFail($id);

        if ($this->shouldCount($request)) {

            # An unknown page type must not stop the visitor from reaching the link.
            $pageType = $request->query('page_type');
            $pageType = in_array($pageType, self::PAGE_TYPES, true) ? $pageType : 'other';

            $ad->increment('clickedAmount');
            $this->addToDailyStats($ad, $pageType, 'clicks');
        }

        return redirect()->away($ad->link);
    }

    # Creates today's row for this ad and page type, or adds 1 to it.
    private function addToDailyStats(ManagedAds $ad, string $pageType, string $column): void
    {
        DB::table('managed_ad_daily_stats')->upsert(
            [[
                'managed_ad_id' => $ad->id,
                'date' => today()->toDateString(),
                'page_type' => $pageType,
                $column => 1,
            ]],
            ['managed_ad_id', 'date', 'page_type'],
            [$column => DB::raw("$column + 1")]
        );
    }

    # Logged-in visits and bots don't count.
    private function shouldCount(Request $request): bool
    {
        return !$request->user() && !$this->isBot($request);
    }

    private function isBot(Request $request): bool
    {
        $userAgent = $request->userAgent();

        # Cubot is a phone brand, not a bot.
        return !$userAgent
            || preg_match('/(?<!cu)bot|crawl|spider|slurp|headless|lighthouse/i', $userAgent) === 1;
    }
}
