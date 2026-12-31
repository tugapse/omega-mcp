<?php

namespace Omega\Mcp\Domain\Scene;

use Omega\Mcp\Schema\EngineValueFactory;

/**
 * Generates valid Omega Engine MeshData/Mesh JSON objects for built-in geometric primitives.
 */
final class PrimitiveMeshFactory
{
    /** @var list<string> */
    public const SUPPORTED = [
        'cube',
        'plane',
        'quad',
        'sphere',
        'cylinder',
        'cone',
        'capsule',
        'torus',
        'pin',
        'vase',
    ];

    /**
     * Returns ['mesh' => MeshJson, 'meshData' => MeshDataJson, 'defaultCollider' => ColliderShape].
     *
     * @return array{mesh: array<string, mixed>, meshData: array<string, mixed>, defaultCollider: array<string, mixed>}
     */
    public static function create(string $primitive): array
    {
        $key = strtolower(trim($primitive));
        [$vertices, $normals, $uvs, $indices, $collider] = match ($key) {
            'cube' => self::cube(),
            'plane' => self::plane(),
            'quad' => self::quad(),
            'sphere' => self::sphere(16, 12),
            'cylinder' => self::cylinder(16),
            'cone' => self::cone(16),
            'capsule' => self::lathe(self::capsuleProfile(), 16, ['type' => 'capsule', 'halfHeight' => 0.5, 'radius' => 0.5]),
            'torus' => self::torus(16, 12),
            'pin' => self::lathe(self::pinProfile(), 16, ['type' => 'capsule', 'halfHeight' => 0.6, 'radius' => 0.25]),
            'vase' => self::lathe(self::vaseProfile(), 16, ['type' => 'cylinder', 'halfHeight' => 0.5, 'radius' => 0.35]),
            default => throw new \InvalidArgumentException(sprintf(
                "Unknown primitive '%s'. Supported: %s.",
                $primitive,
                implode(', ', self::SUPPORTED),
            )),
        };

        $count = count($vertices);
        $tangents = array_fill(0, $count, [1.0, 0.0, 0.0]);
        $bitangents = array_fill(0, $count, [0.0, 0.0, 1.0]);

        $meshData = [
            ...EngineValueFactory::base('MeshData'),
            'vertices' => $vertices,
            'normals' => $normals,
            'uvs' => $uvs,
            'indices' => $indices,
            'tangents' => $tangents,
            'bitangents' => $bitangents,
        ];

        $mesh = [
            ...EngineValueFactory::base('Mesh'),
            'meshData' => $meshData,
        ];

        return [
            'mesh' => $mesh,
            'meshData' => $meshData,
            'defaultCollider' => $collider,
        ];
    }

    /** @return array{0: list<list<float>>, 1: list<list<float>>, 2: list<list<float>>, 3: list<int>, 4: array<string, mixed>} */
    private static function cube(): array
    {
        $faces = [
            [[0, 0, 1], [[-0.5, -0.5, 0.5], [0.5, -0.5, 0.5], [0.5, 0.5, 0.5], [-0.5, 0.5, 0.5]]],
            [[0, 0, -1], [[0.5, -0.5, -0.5], [-0.5, -0.5, -0.5], [-0.5, 0.5, -0.5], [0.5, 0.5, -0.5]]],
            [[0, 1, 0], [[-0.5, 0.5, 0.5], [0.5, 0.5, 0.5], [0.5, 0.5, -0.5], [-0.5, 0.5, -0.5]]],
            [[0, -1, 0], [[-0.5, -0.5, -0.5], [0.5, -0.5, -0.5], [0.5, -0.5, 0.5], [-0.5, -0.5, 0.5]]],
            [[1, 0, 0], [[0.5, -0.5, 0.5], [0.5, -0.5, -0.5], [0.5, 0.5, -0.5], [0.5, 0.5, 0.5]]],
            [[-1, 0, 0], [[-0.5, -0.5, -0.5], [-0.5, -0.5, 0.5], [-0.5, 0.5, 0.5], [-0.5, 0.5, -0.5]]],
        ];
        $v = $n = $uv = $idx = [];
        $uvFace = [[0.0, 0.0], [1.0, 0.0], [1.0, 1.0], [0.0, 1.0]];
        foreach ($faces as $f => [$normal, $corners]) {
            $base = $f * 4;
            foreach ($corners as $i => $pos) {
                $v[] = [(float) $pos[0], (float) $pos[1], (float) $pos[2]];
                $n[] = [(float) $normal[0], (float) $normal[1], (float) $normal[2]];
                $uv[] = $uvFace[$i];
            }
            array_push($idx, $base, $base + 1, $base + 2, $base, $base + 2, $base + 3);
        }

        return [$v, $n, $uv, $idx, ['type' => 'box', 'halfExtents' => [0.5, 0.5, 0.5]]];
    }

    /** @return array{0: list<list<float>>, 1: list<list<float>>, 2: list<list<float>>, 3: list<int>, 4: array<string, mixed>} */
    private static function plane(): array
    {
        return [
            [[-5.0, 0.0, 5.0], [5.0, 0.0, 5.0], [5.0, 0.0, -5.0], [-5.0, 0.0, -5.0]],
            [[0.0, 1.0, 0.0], [0.0, 1.0, 0.0], [0.0, 1.0, 0.0], [0.0, 1.0, 0.0]],
            [[0.0, 0.0], [1.0, 0.0], [1.0, 1.0], [0.0, 1.0]],
            [0, 1, 2, 0, 2, 3],
            ['type' => 'box', 'halfExtents' => [5.0, 0.05, 5.0]],
        ];
    }

    /** @return array{0: list<list<float>>, 1: list<list<float>>, 2: list<list<float>>, 3: list<int>, 4: array<string, mixed>} */
    private static function quad(): array
    {
        return [
            [[-0.5, -0.5, 0.0], [0.5, -0.5, 0.0], [0.5, 0.5, 0.0], [-0.5, 0.5, 0.0]],
            [[0.0, 0.0, 1.0], [0.0, 0.0, 1.0], [0.0, 0.0, 1.0], [0.0, 0.0, 1.0]],
            [[0.0, 0.0], [1.0, 0.0], [1.0, 1.0], [0.0, 1.0]],
            [0, 1, 2, 0, 2, 3],
            ['type' => 'box', 'halfExtents' => [0.5, 0.5, 0.05]],
        ];
    }

    /** @return array{0: list<list<float>>, 1: list<list<float>>, 2: list<list<float>>, 3: list<int>, 4: array<string, mixed>} */
    private static function sphere(int $slices, int $stacks): array
    {
        $v = $n = $uv = $idx = [];
        for ($j = 0; $j <= $stacks; ++$j) {
            $phi = M_PI * $j / $stacks;
            $sinPhi = sin($phi);
            $cosPhi = cos($phi);
            for ($i = 0; $i <= $slices; ++$i) {
                $theta = 2.0 * M_PI * $i / $slices;
                $nx = $sinPhi * cos($theta);
                $ny = $cosPhi;
                $nz = $sinPhi * sin($theta);
                $v[] = [round($nx * 0.5, 5), round($ny * 0.5, 5), round($nz * 0.5, 5)];
                $n[] = [round($nx, 5), round($ny, 5), round($nz, 5)];
                $uv[] = [round($i / $slices, 4), round(1.0 - $j / $stacks, 4)];
            }
        }
        $stride = $slices + 1;
        for ($j = 0; $j < $stacks; ++$j) {
            for ($i = 0; $i < $slices; ++$i) {
                $a = $j * $stride + $i;
                $b = $a + $stride;
                array_push($idx, $a, $b, $a + 1, $b, $b + 1, $a + 1);
            }
        }

        return [$v, $n, $uv, $idx, ['type' => 'sphere', 'radius' => 0.5]];
    }

    /** @return array{0: list<list<float>>, 1: list<list<float>>, 2: list<list<float>>, 3: list<int>, 4: array<string, mixed>} */
    private static function cylinder(int $slices): array
    {
        return self::lathe(
            [[0.0, -0.5], [0.5, -0.5], [0.5, 0.5], [0.0, 0.5]],
            $slices,
            ['type' => 'cylinder', 'halfHeight' => 0.5, 'radius' => 0.5],
        );
    }

    /** @return array{0: list<list<float>>, 1: list<list<float>>, 2: list<list<float>>, 3: list<int>, 4: array<string, mixed>} */
    private static function cone(int $slices): array
    {
        return self::lathe(
            [[0.0, -0.5], [0.5, -0.5], [0.0, 0.5]],
            $slices,
            ['type' => 'cylinder', 'halfHeight' => 0.5, 'radius' => 0.5],
        );
    }

    /** @return array{0: list<list<float>>, 1: list<list<float>>, 2: list<list<float>>, 3: list<int>, 4: array<string, mixed>} */
    private static function torus(int $majorSegs, int $minorSegs): array
    {
        $R = 0.35;
        $r = 0.15;
        $v = $n = $uv = $idx = [];
        for ($j = 0; $j <= $majorSegs; ++$j) {
            $u = 2.0 * M_PI * $j / $majorSegs;
            $cu = cos($u);
            $su = sin($u);
            for ($i = 0; $i <= $minorSegs; ++$i) {
                $t = 2.0 * M_PI * $i / $minorSegs;
                $ct = cos($t);
                $st = sin($t);
                $x = ($R + $r * $ct) * $cu;
                $y = $r * $st;
                $z = ($R + $r * $ct) * $su;
                $v[] = [round($x, 5), round($y, 5), round($z, 5)];
                $n[] = [round($ct * $cu, 5), round($st, 5), round($ct * $su, 5)];
                $uv[] = [round($j / $majorSegs, 4), round($i / $minorSegs, 4)];
            }
        }
        $stride = $minorSegs + 1;
        for ($j = 0; $j < $majorSegs; ++$j) {
            for ($i = 0; $i < $minorSegs; ++$i) {
                $a = $j * $stride + $i;
                $b = $a + $stride;
                array_push($idx, $a, $b, $a + 1, $b, $b + 1, $a + 1);
            }
        }

        return [$v, $n, $uv, $idx, ['type' => 'sphere', 'radius' => 0.5]];
    }

    /**
     * @param list<array{0: float, 1: float}> $profile [radius, y] pairs from bottom to top
     * @param array<string, mixed>            $collider
     * @return array{0: list<list<float>>, 1: list<list<float>>, 2: list<list<float>>, 3: list<int>, 4: array<string, mixed>}
     */
    private static function lathe(array $profile, int $slices, array $collider): array
    {
        $v = $n = $uv = $idx = [];
        $rings = count($profile);
        for ($j = 0; $j < $rings; ++$j) {
            [$rad, $y] = $profile[$j];
            $prev = $profile[max(0, $j - 1)];
            $next = $profile[min($rings - 1, $j + 1)];
            $dy = $next[1] - $prev[1];
            $dr = $next[0] - $prev[0];
            $len = max(1e-6, hypot($dy, -$dr));
            $nr = $dy / $len;
            $ny = -$dr / $len;

            for ($i = 0; $i <= $slices; ++$i) {
                $theta = 2.0 * M_PI * $i / $slices;
                $ct = cos($theta);
                $st = sin($theta);
                $v[] = [round($rad * $ct, 5), round($y, 5), round($rad * $st, 5)];
                $n[] = [round($nr * $ct, 5), round($ny, 5), round($nr * $st, 5)];
                $uv[] = [round($i / $slices, 4), round($j / max(1, $rings - 1), 4)];
            }
        }
        $stride = $slices + 1;
        for ($j = 0; $j < $rings - 1; ++$j) {
            for ($i = 0; $i < $slices; ++$i) {
                $a = $j * $stride + $i;
                $b = $a + $stride;
                array_push($idx, $a, $a + 1, $b, $a + 1, $b + 1, $b);
            }
        }

        return [$v, $n, $uv, $idx, $collider];
    }

    /** @return list<array{0: float, 1: float}> */
    private static function capsuleProfile(): array
    {
        $pts = [];
        $steps = 6;
        for ($i = 0; $i <= $steps; ++$i) {
            $a = -M_PI_2 + (M_PI_2 * $i / $steps);
            $pts[] = [cos($a) * 0.5, -0.5 + sin($a) * 0.5];
        }
        for ($i = 0; $i <= $steps; ++$i) {
            $a = M_PI_2 * $i / $steps;
            $pts[] = [cos($a) * 0.5, 0.5 + sin($a) * 0.5];
        }

        return $pts;
    }

    /** @return list<array{0: float, 1: float}> */
    private static function pinProfile(): array
    {
        return [[0.0, 0.0], [0.18, 0.0], [0.24, 0.3], [0.15, 0.7], [0.1, 0.9], [0.16, 1.05], [0.0, 1.2]];
    }

    /** @return list<array{0: float, 1: float}> */
    private static function vaseProfile(): array
    {
        return [[0.0, 0.0], [0.22, 0.0], [0.35, 0.3], [0.25, 0.65], [0.18, 0.85], [0.24, 1.0]];
    }
}
