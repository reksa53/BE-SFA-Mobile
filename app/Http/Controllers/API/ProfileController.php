<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    // POST /profile/photo  (semua user yang login: manager maupun sales)
    // Ganti foto profil sendiri. Kirim `photo` (file) untuk mengganti,
    // atau `remove=1` untuk menghapus foto.
    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo'  => 'required_without:remove|nullable|image|max:2048',
            'remove' => 'nullable|boolean',
        ]);

        $user = $request->user();

        // File lama dihapus supaya storage tidak menumpuk.
        if ($user->photo_path) {
            Storage::disk('public')->delete($user->photo_path);
        }

        $user->update([
            'photo_path' => $request->hasFile('photo')
                ? $request->file('photo')->store('profiles', 'public')
                : null,
        ]);

        return response()->json([
            'data' => [
                'photo_url' => $user->photo_path
                    ? asset('storage/' . $user->photo_path)
                    : null,
            ],
        ]);
    }
}
