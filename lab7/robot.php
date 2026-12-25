<?php
declare(strict_types=1);

// Нумерация по часовой стрелке от севера.
const STEPS = [[-1,0], [0,1], [1,0], [0,-1]];

function turnRobot(int $direction, int $quarterTurns): int {
    return ($direction + $quarterTurns % 4 + 4) % 4;
}

function canStep(array $map, int $row, int $col): bool {
    return $row >= 0 && $col >= 0 && isset($map[$row][$col]) && $map[$row][$col] !== '#';
}

function atGoal(array $position, array $goal): bool {
    return $position === $goal;
}

function endpoints(array $map): array {
    $width = null;
    $points = [];
    foreach ($map as $r => $line) {
        if (!is_string($line) || $line === '') {
            throw new InvalidArgumentException('Пустая или неверная строка');
        }
        $width ??= strlen($line);
        if (strlen($line) !== $width) {
            throw new InvalidArgumentException('Разная ширина строк');
        }
        foreach (str_split($line) as $c => $cell) {
            if ($cell === '#' || $cell === '.') continue;
            if ($cell !== 'S' && $cell !== 'G') {
                throw new InvalidArgumentException("Неизвестный символ ($r,$c)");
            }
            if (isset($points[$cell])) {
                throw new InvalidArgumentException("Повтор $cell");
            }
            $points[$cell] = [$r, $c];
        }
    }
    if (!$map) throw new InvalidArgumentException('Пустая карта');
    if (!isset($points['S'], $points['G'])) {
        throw new InvalidArgumentException('Нужны S и G');
    }
    return [$points['S'], $points['G']];
}

function robot(array $map): array {
    $map = array_values($map);
    [$pos, $goal] = endpoints($map);
    $heading = 1;
    $path = [$pos];
    $seen = [];
    $checks = 0;
    while (true) {
        if (atGoal($pos, $goal)) {
            $status = 'found';
            break;
        }
        [$r, $c] = $pos;
        if (isset($seen[$r][$c][$heading])) {
            $status = 'cycle';
            break;
        }
        $seen[$r][$c][$heading] = true;
        foreach ([1, 0, -1, 2] as $turn) {
            $next = turnRobot($heading, $turn);
            [$dr, $dc] = STEPS[$next];
            ++$checks;
            if (canStep($map, $r + $dr, $c + $dc)) {
                $heading = $next;
                $pos = [$r + $dr, $c + $dc];
                $path[] = $pos;
                continue 2; // После шага снова проверяем цель.
            }
        }
        $status = 'trapped';
        break;
    }
    $moves = count($path) - 1;
    return compact('status', 'moves', 'checks', 'path');
}

function maps(): array {
    return [
        'A' => ['#######','#S...G#','#######'],
        'B' => ['#######','#S#..G#','#.#.#.#','#...#.#','#######'],
        'C' => ['#####','#S#G#','#####'],
        'D' => ['#######','#S....#','#.....#','#..G..#','#.....#','#.....#','#######'],
        'E' => ['S.G'],
        'T2' => ['########','#S.....#','#..##..#','#..G...#','#......#','########'],
        'GH6' => ["#########","#....#.##","#..#....#","#....#..#","#S###...#","##.#.G..#","#########"],
        'X' => ['#####','#S.G#','#.###','#####'],
    ];
}

function invalidMaps(): array {
    return ['F1'=>[], 'F2'=>['SG','...'], 'F3'=>['S.'], 'F4'=>['SSG'], 'F5'=>['S?G']];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    foreach (maps() + invalidMaps() as $id => $map) {
        try {
            echo $id . ' ' . json_encode(robot($map), JSON_THROW_ON_ERROR) . PHP_EOL;
        } catch (InvalidArgumentException $e) {
            echo "$id Ошибка входа — " . $e->getMessage() . PHP_EOL;
        }
    }
}
