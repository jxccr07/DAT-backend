<?php

namespace App\Http\Middleware;

use App\Support\EnglishCatalog;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On English requests, swaps the Arabic-only catalog text in JSON responses (course, plan, college,
 * major and semester names, people's names) for its English. Only name-like fields are touched,
 * so free text such as message bodies and notes is never rewritten.
 */
class EnglishCatalogNames
{
    private const KEYS = ['major', 'college', 'program', 'department', 'semester', 'title'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only when English was asked for: with no language header the data stays as stored.
        if (! $request->headers->has('Accept-Language') || app()->getLocale() !== 'en' || ! $response instanceof JsonResponse) {
            return $response;
        }

        $data = $response->getData(true);
        if (is_array($data)) {
            $response->setData($this->walk($data));
        }

        return $response;
    }

    private function walk(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->walk($value);
            } elseif (is_string($value) && is_string($key) && $this->isNameKey($key)) {
                $data[$key] = EnglishCatalog::translate($value) ?? $value;
            }
        }

        return $data;
    }

    private function isNameKey(string $key): bool
    {
        return $key === 'name' || str_ends_with($key, '_name') || in_array($key, self::KEYS, true);
    }
}
