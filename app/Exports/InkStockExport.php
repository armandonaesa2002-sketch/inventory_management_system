<?php

namespace App\Exports;

use App\Models\InkStock;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;


class InkStockExport implements FromCollection, WithHeadings, WithEvents
{
    protected $search;
    protected $status;

    public function __construct($search = null, $status = null)
    {
        $this->search = $search;
        $this->status = $status;
    }

    public function collection()
    {
        $query = InkStock::query();

        if ($this->search) {
            $search = $this->search;

            $query->where(function ($query) use ($search) {
                $query->where('brand', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('color', 'like', "%{$search}%");
            });
        }

        if ($this->status) {
            if($this->status == 'critical'){

                $query->whereIn('status', ['Low Stock', 'Out of Stock']);
            } else {
                $query->where('status', $this->status);
            }
        }

        return $query->get()->map(function ($ink_stock) {

            return [
                $ink_stock->brand,
                $ink_stock->type,
                $ink_stock->color,
                $ink_stock->stock,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'BRAND',
            'TYPE',
            'COLOR',
            'STOCK',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                $lastRow = $sheet->getHighestRow();
                $lastColumn = $sheet->getHighestColumn();

                $table = new Table(
                    'A1:' . $lastColumn . $lastRow,
                    'InkStockTable'
                );

                $sheet->addTable($table);
            },
        ];
    }
}
