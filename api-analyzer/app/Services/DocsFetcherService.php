<?php

namespace App\Services;

class DocsFetcherService
{
    public function parse(string $json): array
    {
        $collection = json_decode($json, true);

        if (!$collection) {
            throw new \Exception('Invalid JSON file');
        }

        return $collection;
    }

    public function extractEndpoints(array $collection): array
    {
        $endpoints = [];
        $items = $collection['item'] ?? [];

        $this->extractItems($items, $endpoints);

        return $endpoints;
    }

    private function extractItems(array $items, array &$endpoints, string $prefix = ''): void
    {
        foreach ($items as $item) {
            if (isset($item['item'])) {
                $folderName = $item['name'] ?? '';
                $this->extractItems($item['item'], $endpoints, $prefix . $folderName . '/');
            } else {
                $request = $item['request'] ?? [];
                $endpoints[] = [
                    'name'     => $item['name'] ?? 'Unknown',
                    'method'   => $request['method'] ?? 'GET',
                    'url'      => $this->extractUrl($request['url'] ?? ''),
                    'has_body' => !empty($request['body']['raw']),
                    'has_auth' => !empty($request['auth']),
                    'responses'=> $item['response'] ?? [],
                ];
            }
        }
    }

    private function extractUrl(mixed $url): string
    {
        if (is_string($url)) return $url;
        if (is_array($url)) {
            return $url['raw'] ?? implode('/', $url['path'] ?? []);
        }
        return '';
    }
}