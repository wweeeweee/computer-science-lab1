<?php
declare(strict_types=1);
require __DIR__ . '/robot.php';
require ($argv[1] ?? __DIR__ . '/maze.php');

function verify(bool $ok, string $where): void {
    if (!$ok) throw new RuntimeException($where);
}

foreach (maps() as $id => $lines) {
    $maze = parseMaze($lines);
    $a = robot($lines);
    $b = bfs($maze);
    $ref = rightHand($maze);
    foreach ($a as $field => $value) verify($value === $ref[$field], "$id $field");
    foreach ([$a, $b] as $result) {
        if ($result['status'] === 'no_path') continue;
        $path = $result['path'];
        verify($path[0] === $maze['start'] && count($path)-1 === $result['moves'], $id);
        foreach ($path as $i => [$r,$c]) {
            verify(canMove($maze['grid'], [$r,$c]), $id);
            if ($i) verify(abs($path[$i-1][0]-$r)+abs($path[$i-1][1]-$c) === 1, $id);
        }
        verify((end($path) === $maze['goal']) === ($result['status'] === 'found'), $id);
    }
    echo "$id BFS " . json_encode($b, JSON_THROW_ON_ERROR) . PHP_EOL;
}
foreach (invalidMaps() + ['extra'=>['SGG'], 'empty'=>['']] as $id=>$input) {
    try { robot($input); } catch (InvalidArgumentException $e) { continue; }
    throw new RuntimeException($id);
}
verify(turnRobot(0,-1)===3 && turnRobot(3,1)===0, 'turn');
for ($n=2; $n<=80; $n++) {
    verify(robot(['S'.str_repeat('.', $n-2).'G'])['moves']===$n-1, "size $n");
}
echo "PASS (8 maps, 7 invalid inputs, rotations, 79 corridors)\n";
