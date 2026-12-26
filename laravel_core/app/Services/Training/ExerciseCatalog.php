<?php

declare(strict_types=1);

namespace App\Services\Training;

use RuntimeException;

final class ExerciseCatalog
{
    public const PAGE_SIZE = 24;

    private ?array $records = null;
    private ?array $byId = null;

    public function records(): array
    {
        if ($this->records === null) {
            $json = file_get_contents(resource_path('exercise-catalog/exercises.json'));
            if ($json === false) {
                throw new RuntimeException('Exercise catalogue unavailable.');
            }
            $this->records = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        }
        return $this->records;
    }

    public function contains(string $id): bool
    {
        $this->byId ??= array_column($this->records(), null, 'id');
        return isset($this->byId[$id]);
    }

    public function facets(): array
    {
        $result = ['category' => [], 'equipment' => [], 'level' => [], 'muscle' => []];
        foreach ($this->records() as $row) {
            foreach (['category', 'equipment', 'level'] as $field) {
                if (is_string($row[$field]) && $row[$field] !== '') {
                    $result[$field][$row[$field]] = $row[$field];
                }
            }
            foreach (array_merge($row['primaryMuscles'], $row['secondaryMuscles']) as $muscle) {
                $result['muscle'][$muscle] = $muscle;
            }
        }
        foreach ($result as &$values) {
            sort($values, SORT_STRING);
        }
        unset($values);
        return $result;
    }

    public function search(array $filters): array
    {
        $query = mb_strtolower(trim($filters['q'] ?? ''));
        $persian = PersianExerciseLabels::normalize($query);
        $matches = array_values(array_filter($this->records(), static function (array $row) use ($filters, $query, $persian): bool {
            if ($query !== '' && ! str_contains(mb_strtolower($row['name'].' '.$row['id']), $query)
                && ! str_contains(PersianExerciseLabels::normalize(PersianExerciseLabels::NAMES[$row['id']] ?? ''), $persian)) {
                return false;
            }
            foreach (['category', 'equipment', 'level'] as $field) {
                if (! empty($filters[$field]) && $row[$field] !== $filters[$field]) {
                    return false;
                }
            }
            return empty($filters['muscle']) || in_array($filters['muscle'], array_merge($row['primaryMuscles'], $row['secondaryMuscles']), true);
        }));
        $priority = static function (array $row) use ($query, $persian): int {
            if ($query === '') {
                return 0;
            }
            $name = PersianExerciseLabels::normalize(PersianExerciseLabels::NAMES[$row['id']]);
            return (int) ! ($name === $persian || mb_strtolower($row['name']) === $query || mb_strtolower($row['id']) === $query);
        };
        usort($matches, static fn (array $a, array $b): int => ($priority($a) <=> $priority($b)) ?: strcasecmp($a['name'], $b['name']) ?: strcmp($a['id'], $b['id']));
        $total = count($matches);
        $last = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($last, max(1, (int) ($filters['page'] ?? 1)));
        return [
            'data' => array_map(static fn (array $row): array => $row + [
                'name_fa' => PersianExerciseLabels::NAMES[$row['id']] ?? null,
            ], array_slice($matches, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE)),
            'total' => $total,
            'page' => $page,
            'last_page' => $last,
            'per_page' => self::PAGE_SIZE,
            'facets' => $this->facets(),
        ];
    }
}
