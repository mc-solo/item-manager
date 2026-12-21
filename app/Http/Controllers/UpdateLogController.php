<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shows the update log inside the app.
 *
 * The single source of truth is CHANGELOG.md in the project root: every
 * "## [version] - date" section becomes one release card on the page, in
 * file order (newest first). To publish an update, add the entry to
 * CHANGELOG.md and deploy; no code change is needed here.
 */
class UpdateLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $version = file_exists(base_path('VERSION'))
            ? trim(file_get_contents(base_path('VERSION')))
            : null;

        return view('updates.index', [
            'version' => $version,
            'releases' => $this->parseChangelog(),
        ]);
    }

    /**
     * @return array<int, array{version: string, date: ?string, notes: array<int, string>, groups: array<int, array{name: string, items: array<int, string>}>}>
     */
    private function parseChangelog(): array
    {
        $path = base_path('CHANGELOG.md');

        if (! file_exists($path)) {
            return [];
        }

        $releases = [];
        $release = null;
        $group = null;
        $lastWasNote = false;

        foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
            if (preg_match('/^## \[(.+?)\](?:\s*-\s*(.+))?$/', $line, $matches)) {
                if ($release !== null) {
                    $releases[] = $release;
                }
                $release = [
                    'version' => trim($matches[1]),
                    'date' => isset($matches[2]) ? trim($matches[2]) : null,
                    'notes' => [],
                    'groups' => [],
                ];
                $group = null;
                $lastWasNote = false;
                continue;
            }

            if ($release === null) {
                continue; // Intro and versioning rules before the first release.
            }

            if (preg_match('/^### (.+)$/', $line, $matches)) {
                $release['groups'][] = ['name' => trim($matches[1]), 'items' => []];
                $group = array_key_last($release['groups']);
                $lastWasNote = false;
                continue;
            }

            if (preg_match('/^- (.+)$/', $line, $matches)) {
                $item = $this->formatInline(trim($matches[1]));
                if ($group === null) {
                    $release['groups'][] = ['name' => 'Changes', 'items' => []];
                    $group = array_key_last($release['groups']);
                }
                $release['groups'][$group]['items'][] = $item;
                $lastWasNote = false;
                continue;
            }

            $trimmed = trim($line);

            if ($trimmed === '') {
                $lastWasNote = false;
                continue;
            }

            // Wrapped bullet line: append to the last item.
            if ($group !== null && $release['groups'][$group]['items'] !== []) {
                $last = array_key_last($release['groups'][$group]['items']);
                $release['groups'][$group]['items'][$last] .= ' '.$this->formatInline($trimmed);
                continue;
            }

            // Plain paragraph inside a release, shown as a note. Consecutive
            // lines are one wrapped paragraph.
            if ($lastWasNote && $release['notes'] !== []) {
                $last = array_key_last($release['notes']);
                $release['notes'][$last] .= ' '.$this->formatInline($trimmed);
            } else {
                $release['notes'][] = $this->formatInline($trimmed);
            }
            $lastWasNote = true;
        }

        if ($release !== null) {
            $releases[] = $release;
        }

        // Drop empty groups and the empty Unreleased section.
        foreach ($releases as $i => $release) {
            $releases[$i]['groups'] = array_values(array_filter(
                $release['groups'],
                fn (array $g) => $g['items'] !== []
            ));
        }

        return array_values(array_filter(
            $releases,
            fn (array $r) => $r['groups'] !== [] || $r['notes'] !== []
        ));
    }

    /**
     * Escape the text, then render the small markdown subset used in the
     * changelog: **bold** and `code`.
     */
    private function formatInline(string $text): string
    {
        $html = e($text);
        $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
        $html = preg_replace('/`(.+?)`/', '<code>$1</code>', $html);

        return $html;
    }
}
