<?php

namespace App\Support\Redirects;

use App\Models\Redirect;
use App\Support\PublicCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Looks up the redirects table for a request that would otherwise be a 404.
 */
final class Redirects
{
    /**
     * The active redirect for this request's path (case-insensitive), if any.
     */
    public function find(Request $request): ?Redirect
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return null;
        }

        $path = Redirect::normalisePath('/'.ltrim($request->path(), '/'));

        /** @var array<string, array{id: int, to: string|null, status: int}> $map */
        $map = PublicCache::remember('redirects.map', fn (): array => Redirect::query()
            ->active()
            ->get(['id', 'from_path', 'to_path', 'status_code'])
            ->mapWithKeys(fn (Redirect $redirect): array => [$redirect->from_path => [
                'id' => $redirect->id,
                'to' => $redirect->to_path,
                'status' => $redirect->status_code,
            ]])
            ->all());

        if (! isset($map[$path])) {
            return null;
        }

        $redirect = new Redirect;
        $redirect->forceFill([
            'id' => $map[$path]['id'],
            'from_path' => $path,
            'to_path' => $map[$path]['to'],
            'status_code' => $map[$path]['status'],
        ]);
        $redirect->exists = true;

        return $redirect;
    }

    /**
     * Count the hit without firing model events (which would flush the cache).
     */
    public function recordHit(Redirect $redirect): void
    {
        Redirect::query()->whereKey($redirect->id)->update([
            'hits' => DB::raw('hits + 1'),
            'last_hit_at' => now(),
        ]);
    }

    /**
     * The redirect response, keeping the request's query string (merged with
     * any query on the target; the request's values win).
     */
    public function response(Redirect $redirect, Request $request): RedirectResponse
    {
        $target = (string) $redirect->to_path;
        [$base, $targetQuery] = array_pad(explode('?', $target, 2), 2, '');

        parse_str($targetQuery, $query);
        $query = [...$query, ...$request->query()];

        $url = RedirectRules::isExternal($base) ? $base : rtrim((string) config('app.url'), '/').$base;

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return new RedirectResponse($url, $redirect->status_code);
    }

    /**
     * A record's public URL changed (e.g. its slug was edited): send the old
     * path to the new one. A redirect away from the new path is removed, since
     * that path has content again (this also stops A→B→A loops).
     */
    public function pathMoved(string $oldPath, string $newPath): void
    {
        $old = Redirect::normalisePath($oldPath);
        $new = Redirect::normalisePath($newPath);

        if ($old === $new) {
            return;
        }

        Redirect::query()->where('from_path', $new)->get()->each->delete();

        Redirect::query()->updateOrCreate(
            ['from_path' => $old],
            ['to_path' => $new, 'status_code' => 301, 'is_active' => true],
        );
    }
}
