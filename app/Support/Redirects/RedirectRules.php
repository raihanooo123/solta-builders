<?php

namespace App\Support\Redirects;

use App\Models\Redirect;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Keeps the redirects table safe to follow:
 *
 * - paths are normalised, and a 410 has no target while a 301/302 needs one;
 * - a redirect to itself, or one that would lead back to itself through other
 *   redirects, is refused (loop);
 * - a target that is itself redirected is replaced by the final destination,
 *   and existing redirects to this one's source are repointed after saving,
 *   so every redirect is a single hop (no chains).
 */
final class RedirectRules
{
    /** Longest chain followed when collapsing; anything longer is treated as a loop. */
    private const int MAX_HOPS = 10;

    /**
     * @throws ValidationException
     */
    public function prepare(Redirect $redirect): void
    {
        $redirect->from_path = Redirect::normalisePath($redirect->from_path);
        $redirect->status_code = (int) ($redirect->status_code ?: 301);

        if (! in_array($redirect->status_code, Redirect::STATUS_CODES, true)) {
            throw ValidationException::withMessages(['status_code' => 'Use 301 (moved permanently), 302 (temporary) or 410 (gone).']);
        }

        if ($redirect->isGone()) {
            $redirect->to_path = null;

            return;
        }

        $target = trim((string) $redirect->to_path);

        if ($target === '') {
            throw ValidationException::withMessages(['to_path' => 'A 301 or 302 redirect needs a target.']);
        }

        if (self::isExternal($target)) {
            if (! Str::startsWith($target, 'https://') || filter_var($target, FILTER_VALIDATE_URL) === false) {
                throw ValidationException::withMessages(['to_path' => 'External targets must be full https:// addresses.']);
            }

            $redirect->to_path = $target;

            return;
        }

        if (! Str::startsWith($target, '/')) {
            $target = '/'.$target;
        }

        $redirect->to_path = $this->finalTarget($redirect, $target);
    }

    /**
     * Other redirects that pointed at this one's source now point at its
     * target (or become 410 when this one is gone). Query-builder updates, so
     * no events fire; the public cache is flushed by the save itself.
     */
    public function repointChainsTo(Redirect $redirect): void
    {
        if (! $redirect->is_active) {
            return;
        }

        Redirect::query()
            ->whereKeyNot($redirect->id)
            ->where('status_code', '!=', 410)
            ->get(['id', 'to_path'])
            ->filter(fn (Redirect $other): bool => $other->to_path !== null
                && ! self::isExternal($other->to_path)
                && Redirect::normalisePath($other->to_path) === $redirect->from_path)
            ->each(function (Redirect $other) use ($redirect): void {
                $changes = $redirect->isGone()
                    ? ['to_path' => null, 'status_code' => 410]
                    : ['to_path' => self::withQuery((string) $redirect->to_path, (string) parse_url((string) $other->to_path, PHP_URL_QUERY))];

                Redirect::query()->whereKey($other->id)->update($changes);
            });
    }

    public static function isExternal(string $target): bool
    {
        return (bool) preg_match('#^[a-z][a-z0-9+.-]*://#i', $target) || Str::startsWith($target, '//');
    }

    /**
     * Follow redirects from the target until reaching a path that is not
     * redirected, refusing loops back to this redirect's source.
     *
     * @throws ValidationException
     */
    private function finalTarget(Redirect $redirect, string $target): string
    {
        $seen = [$redirect->from_path];

        for ($hop = 0; $hop <= self::MAX_HOPS; $hop++) {
            $path = Redirect::normalisePath($target);

            if (in_array($path, $seen, true)) {
                throw ValidationException::withMessages(['to_path' => $path === $redirect->from_path && $hop === 0
                    ? 'A redirect cannot point to itself.'
                    : "This would create a redirect loop back to {$redirect->from_path}."]);
            }

            $next = Redirect::query()
                ->active()
                ->where('from_path', $path)
                ->when($redirect->exists, fn ($query) => $query->whereKeyNot($redirect->id))
                ->first();

            if ($next === null) {
                return $target;
            }

            if ($next->isGone() || $next->to_path === null) {
                throw ValidationException::withMessages(['to_path' => "{$path} is marked as gone (410): point to a page that exists."]);
            }

            if (self::isExternal($next->to_path)) {
                return $next->to_path;
            }

            $seen[] = $path;
            $target = self::withQuery($next->to_path, (string) parse_url($target, PHP_URL_QUERY));
        }

        throw ValidationException::withMessages(['to_path' => 'This target is part of a redirect chain that is too long.']);
    }

    /**
     * Keep a query string from the earlier hop when the later target has none.
     */
    private static function withQuery(string $target, string $query): string
    {
        if ($query === '' || str_contains($target, '?')) {
            return $target;
        }

        return $target.'?'.$query;
    }
}
