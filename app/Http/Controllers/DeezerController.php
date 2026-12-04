<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DeezerController extends Controller
{
     public function search(Request $request)
    {
        $query = $request->query('q', 'top brasil');

        $response = Http::get('https://api.deezer.com/search', [
            'q' => $query,
            'limit' => 15,
        ]);

        if ($response->failed()) {
            return response()->json(['message' => 'Erro ao consultar Deezer'], 502);
        }

        $tracks = collect($response->json('data', []))->map(function ($track) {
            return [
                'id' => $track['id'],
                'title' => $track['title'],
                'nome' => $track['title'],
                'duration' => $track['duration'],
                'audio_url' => $track['preview'],  
                'cover_url' => $track['album']['cover_medium'] ?? null,
                'artist' => [
                    'id' => $track['artist']['id'],
                    'name' => $track['artist']['name'],
                    'nome' => $track['artist']['name'],
                ],
                'album' => [
                    'id' => $track['album']['id'],
                    'title' => $track['album']['title'],
                    'cover_url' => $track['album']['cover_medium'] ?? null,
                ],
            ];
        });

        return response()->json(['data' => $tracks]);
    }

     public function chart()
    {
        $response = Http::get('https://api.deezer.com/chart/0/tracks', [
            'limit' => 15,
        ]);

        if ($response->failed()) {
            return response()->json(['message' => 'Erro ao carregar paradas do Deezer'], 502);
        }

        $tracks = collect($response->json('data', []))->map(function ($track) {
            return [
                'id' => $track['id'],
                'title' => $track['title'],
                'nome' => $track['title'],
                'duration' => $track['duration'],
                'audio_url' => $track['preview'],
                'cover_url' => $track['album']['cover_medium'] ?? null,
                'artist' => [
                    'id' => $track['artist']['id'],
                    'name' => $track['artist']['name'],
                    'nome' => $track['artist']['name'],
                ],
                'album' => [
                    'id' => $track['album']['id'],
                    'title' => $track['album']['title'],
                    'cover_url' => $track['album']['cover_medium'] ?? null,
                ],
            ];
        });

        return response()->json(['data' => $tracks]);
    }
}