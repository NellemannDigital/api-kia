<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Dealer;
use Inertia\Inertia;
use App\Jobs\SyncDealerJob;
use Illuminate\Support\Facades\Bus;
use Illuminate\Bus\Batch;

class DealerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('dealers/index', [
            'dealers' => Dealer::orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function sync($id)
    {
        $dealer = Dealer::find($id)->get()->toArray();

        $jobs = [
            new SyncDealerJob($dealer),
        ];

        Bus::batch($jobs)
            ->onQueue('dynamics')
            ->dispatch();
    }
}
