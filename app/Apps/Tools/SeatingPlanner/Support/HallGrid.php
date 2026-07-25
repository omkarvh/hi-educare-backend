<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Support;

use App\Apps\Tools\SeatingPlanner\Models\ExamHall;
use Illuminate\Support\Collection;

/**
 * Builds a rows × columns × positions matrix for a hall, attaching each seat's
 * occupant allocation (if any). Shared by the editor and the printable chart so
 * both render the identical grid.
 */
class HallGrid
{
    /**
     * @param  Collection  $allocations  allocations for this hall (any order)
     * @return array<int, array{row: int, cells: array<int, array{col: int, positions: array}>}>
     */
    public static function build(ExamHall $hall, Collection $allocations): array
    {
        $byLabel = $allocations->keyBy('seat_label');
        $spp     = max(1, (int) $hall->seats_per_position);
        $grid    = [];

        for ($row = 1; $row <= max(1, (int) $hall->rows); $row++) {
            $cells = [];
            for ($col = 1; $col <= max(1, (int) $hall->columns); $col++) {
                $positions = [];
                for ($pos = 1; $pos <= $spp; $pos++) {
                    $label = $spp > 1 ? "{$row}-{$col}.{$pos}" : "{$row}-{$col}";
                    $positions[] = [
                        'label' => $label,
                        'row'   => $row,
                        'col'   => $col,
                        'pos'   => $pos,
                        'alloc' => $byLabel->get($label),
                    ];
                }
                $cells[] = ['col' => $col, 'positions' => $positions];
            }
            $grid[] = ['row' => $row, 'cells' => $cells];
        }

        return $grid;
    }
}
