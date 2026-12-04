<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use Illuminate\Http\Request;

class PlaylistController extends Controller
{
    public function index(Request $request)
    {
        $query = Playlist::where('user_id', $request->user()->id)
            ->with(['songs.album.artist'])
            ->latest();

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $playlists = $query->paginate(50);

        return response()->json($playlists, 200);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'cover_url' => 'nullable|string',
        ]);

        $playlist = Playlist::create([
            'title' => $data['title'],
            'user_id' => $request->user()->id,
            'cover_url' => $data['cover_url'] ?? null,
        ]);

        $playlist->load('songs');

        return response()->json([
            'message' => 'Playlist criada com sucesso!',
            'data' => $playlist
        ], 201);
    }

    public function show(Request $request, int|string $id)
    {
        $playlist = Playlist::where('user_id', $request->user()->id)
            ->with(['songs.album.artist'])
            ->find($id);

        if (!$playlist) {
            return response()->json([
                'message' => 'Playlist não encontrada.'
            ], 404);
        }

        return response()->json($playlist, 200);
    }

    public function update(Request $request, int|string $id)
    {
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'cover_url' => 'nullable|string',
        ]);

        $playlist = Playlist::where('user_id', $request->user()->id)->find($id);

        if (!$playlist) {
            return response()->json([
                'message' => 'Playlist não encontrada.'
            ], 404);
        }

        $playlist->update($data);

        return response()->json([
            'message' => 'Playlist atualizada com sucesso!',
            'data' => $playlist
        ], 200);
    }

    public function destroy(Request $request, int|string $id)
    {
        $playlist = Playlist::find($id);

        if (!$playlist) {
            return response()->json([
                'message' => "Playlist #{$id} não encontrada no banco de dados."
            ], 404);
        }

        if ((int) $playlist->user_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'Você não tem permissão para excluir esta playlist.'
            ], 403);
        }

        // Remove vínculos com músicas antes de excluir
        $playlist->songs()->detach();
        $playlist->delete();

        return response()->json([
            'message' => "Playlist com ID {$id} removida com sucesso!"
        ], 200);
    }

    public function restore(Request $request, int|string $id)
    {
        $playlist = Playlist::withTrashed()
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (!$playlist) {
            return response()->json([
                'message' => 'Playlist não encontrada na lixeira.'
            ], 404);
        }

        $playlist->restore();

        return response()->json([
            'message' => "Playlist com ID {$id} restaurada com sucesso!",
            'data' => $playlist
        ], 200);
    }

    public function addSong(Request $request, int|string $id)
    {
        $songId = $request->input('song_id') ?? $request->input('musica_id');

        $request->merge(['song_id' => $songId])->validate([
            'song_id' => 'required|exists:songs,id',
        ]);

        $playlist = Playlist::where('user_id', $request->user()->id)->find($id);

        if (!$playlist) {
            return response()->json([
                'message' => 'Playlist não encontrada.'
            ], 404);
        }

        $playlist->songs()->syncWithoutDetaching([$songId]);

        return response()->json([
            'message' => 'Música adicionada à playlist com sucesso!',
            'data' => $playlist->load('songs.album.artist')
        ], 200);
    }

    public function removeSong(Request $request, int|string $id, int|string $songId)
    {
        $playlist = Playlist::where('user_id', $request->user()->id)->find($id);

        if (!$playlist) {
            return response()->json([
                'message' => 'Playlist não encontrada.'
            ], 404);
        }

        $playlist->songs()->detach($songId);

        return response()->json([
            'message' => 'Música removida da playlist com sucesso!'
        ], 200);
    }
}