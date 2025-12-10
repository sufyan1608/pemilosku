<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class VoterController extends Controller
{
    public function home()
    {
        return view('voter.home');
    }

    public function vote()
    {
        // Ambil status periode & vote
        $periode = Setting::where('attribute', 'periode')->first();
        $vote    = Setting::where('attribute', 'vote')->first();

        // Jika belum login
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // Jika periode belum ON → blok halaman
        if (!$periode || $periode->value !== 'on') {
            return view('voter.cannot-vote');
        }

        // Jika user sudah melakukan voting lengkap
        if (auth()->user()->votes()->count() === 2) {
            return redirect()->route('logout');
        }

        // Ambil kandidat
        $labels = Candidate::query()
            ->select('id', 'name', 'label', 'number', 'image')
            ->orderBy('number')
            ->orderBy('label', 'desc')
            ->get()
            ->groupBy('label');

        // Kirim ke view
        return view('voter.vote', compact('labels', 'vote'));
    }

    public function submit(Request $request)
    {
        abort_if(
            !auth()->check() ||
            in_array(auth()->user()->role_id, [User::ADMIN, User::SUPER_ADMIN]) ||
            auth()->user()->votes()->count() === 2,
            403
        );

        // Ambil status vote
        $vote = Setting::where('attribute', 'vote')->first();

        if (!$vote || $vote->value !== 'on') {
            return redirect()->route('vote')
                ->with('error', 'Voting belum dibuka.');
        }

        // Validasi
        $validated = $request->validate([
            'osis' => ['required', 'numeric'],
            'mpk'  => ['required', 'numeric']
        ]);

        $osis = Candidate::findOrFail($validated['osis']);
        $mpk  = Candidate::findOrFail($validated['mpk']);

        // Validasi label
        if ($osis->label !== 'OSIS' || $mpk->label !== 'MPK') {
            return back()->withErrors(['general' => 'Pilihan tidak sesuai label!']);
        }

        // Simpan vote
        auth()->user()->votes()->createMany([
            [
                'candidate_id' => $validated['osis'],
                'label' => 'OSIS'
            ],
            [
                'candidate_id' => $validated['mpk'],
                'label' => 'MPK'
            ]
        ]);

        return redirect()->route('logout');
    }

    public function logout()
    {
        abort_if(
            !auth()->check() ||
            in_array(auth()->user()->role_id, [User::ADMIN, User::SUPER_ADMIN]),
            403
        );

        if (auth()->user()->votes()->count() !== 2) {
            return redirect()->route('vote');
        }

        return view('voter.logout');
    }
}
