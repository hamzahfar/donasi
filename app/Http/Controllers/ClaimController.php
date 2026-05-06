<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClaimController extends Controller
{
    public function approve($id)
    {
        $claim = Claim::with('item')->findOrFail($id);

        // Pastikan user yang login adalah pemilik barang
        if ($claim->item->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Setujui klaim ini
        $claim->status = 'approved';
        $claim->save();

        // Tolak klaim lain untuk item ini
        Claim::where('item_id', $claim->item_id)
            ->where('id', '!=', $claim->id)
            ->where('status', 'pending')
            ->update(['status' => 'rejected', 'notes' => 'Barang telah diberikan kepada pemohon lain.']);

        // Ubah status barang menjadi claimed
        $claim->item->status = 'claimed';
        $claim->item->save();

        // Kirim notifikasi ke pemohon (simulasi ke database)
        Notification::create([
            'user_id' => $claim->user_id,
            'title' => 'Klaim Disetujui!',
            'message' => 'Klaim Anda untuk barang "' . $claim->item->title . '" telah disetujui. Silakan cek detail untuk proses serah terima.',
            'type' => 'claim_approved',
            'related_id' => $claim->id,
            'related_type' => Claim::class,
        ]);

        return back()->with('success', 'Klaim berhasil disetujui.');
    }

    public function reject(Request $request, $id)
    {
        $claim = Claim::with('item')->findOrFail($id);

        if ($claim->item->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:255'
        ]);

        $claim->status = 'rejected';
        $claim->notes = $validated['notes'] ?? 'Klaim ditolak oleh donatur.';
        $claim->save();

        Notification::create([
            'user_id' => $claim->user_id,
            'title' => 'Klaim Ditolak',
            'message' => 'Mohon maaf, klaim Anda untuk barang "' . $claim->item->title . '" ditolak. Alasan: ' . $claim->notes,
            'type' => 'claim_rejected',
            'related_id' => $claim->id,
            'related_type' => Claim::class,
        ]);

        return back()->with('success', 'Klaim berhasil ditolak.');
    }

    public function complete($id)
    {
        $claim = Claim::with('item')->findOrFail($id);

        if ($claim->item->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        if ($claim->status !== 'approved') {
            return back()->with('error', 'Klaim harus disetujui terlebih dahulu sebelum dapat diselesaikan.');
        }

        $claim->status = 'completed';
        $claim->save();

        $claim->item->status = 'completed';
        $claim->item->save();

        Notification::create([
            'user_id' => $claim->user_id,
            'title' => 'Donasi Selesai',
            'message' => 'Proses serah terima untuk barang "' . $claim->item->title . '" telah selesai. Jangan lupa tinggalkan ulasan untuk donatur!',
            'type' => 'donation_completed',
            'related_id' => $claim->id,
            'related_type' => Claim::class,
        ]);

        return back()->with('success', 'Donasi berhasil diselesaikan!');
    }
}
