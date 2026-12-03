<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Laporan (PRD 4.8, FR-061 s.d. FR-068) - data, export PDF & Excel.
 */
class ReportService
{
    public const TYPES = [
        'events'       => 'Daftar Acara',
        'sales'        => 'Penjualan Tiket',
        'payments'     => 'Transaksi Pembayaran',
        'revenue'      => 'Pendapatan per Acara',
        'per_category' => 'Penjualan per Kategori Tiket',
        'participants' => 'Daftar Peserta',
        'attendance'   => 'Kehadiran Peserta',
    ];

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param array{from?:string,to?:string,event_id?:int|string} $filters
     * @param list<int>|null $eventIds  scope event (null = semua / admin)
     *
     * @return array{title:string, columns:list<string>, rows:list<list<mixed>>, money:list<int>, summary:array<string,string>}
     */
    public function build(string $type, array $filters = [], ?array $eventIds = null): array
    {
        if (! isset(self::TYPES[$type])) {
            throw new RuntimeException('Jenis laporan tidak dikenal.');
        }
        $from    = ! empty($filters['from']) ? $filters['from'] . ' 00:00:00' : '2000-01-01 00:00:00';
        $to      = ! empty($filters['to']) ? $filters['to'] . ' 23:59:59' : '2999-12-31 23:59:59';
        $eventId = ! empty($filters['event_id']) ? (int) $filters['event_id'] : null;

        $scope = function ($b, string $col = 'events.id') use ($eventIds, $eventId) {
            if ($eventIds !== null) {
                $b->whereIn($col, $eventIds === [] ? [0] : $eventIds);
            }
            if ($eventId) {
                $b->where($col, $eventId);
            }

            return $b;
        };

        $result = ['title' => self::TYPES[$type], 'columns' => [], 'rows' => [], 'money' => [], 'summary' => []];

        switch ($type) {
            case 'events':
                $b = $this->db->table('events')
                    ->select("events.event_name, event_categories.category_name, users.name AS organizer, events.event_date, events.venue, events.status,
                        COALESCE(SUM(tc.quota),0) AS quota, COALESCE(SUM(tc.sold_qty),0) AS sold", false)
                    ->join('event_categories', 'event_categories.id = events.category_id', 'left')
                    ->join('users', 'users.id = events.organizer_id', 'left')
                    ->join('ticket_categories tc', 'tc.event_id = events.id AND tc.deleted_at IS NULL', 'left', false)
                    ->where('events.deleted_at', null)
                    ->groupBy('events.id')->orderBy('events.event_date', 'DESC');
                $rows                = $scope($b)->get()->getResultArray();
                $result['columns']   = ['Nama Acara', 'Kategori', 'Organizer', 'Tanggal', 'Lokasi', 'Status', 'Kuota', 'Terjual'];
                $result['rows']      = array_map(static fn ($r) => [$r['event_name'], $r['category_name'], $r['organizer'], $r['event_date'], $r['venue'], $r['status'], (int) $r['quota'], (int) $r['sold']], $rows);
                $result['summary']   = ['Jumlah acara' => (string) count($rows)];
                break;

            case 'sales':
                $b = $this->db->table('bookings')
                    ->select('bookings.booking_code, bookings.paid_at, bookings.customer_name, events.event_name,
                        (SELECT SUM(quantity) FROM booking_items bi WHERE bi.booking_id = bookings.id) AS qty,
                        bookings.subtotal, bookings.admin_fee, bookings.total_amount', false)
                    ->join('events', 'events.id = bookings.event_id')
                    ->where('bookings.status', 'paid')
                    ->where('bookings.paid_at >=', $from)->where('bookings.paid_at <=', $to)
                    ->orderBy('bookings.paid_at', 'DESC');
                $rows              = $scope($b)->get()->getResultArray();
                $result['columns'] = ['Kode Booking', 'Tanggal Bayar', 'Pemesan', 'Acara', 'Jumlah Tiket', 'Subtotal', 'Biaya Admin', 'Total'];
                $result['money']   = [5, 6, 7];
                $result['rows']    = array_map(static fn ($r) => [$r['booking_code'], $r['paid_at'], $r['customer_name'], $r['event_name'], (int) $r['qty'], (float) $r['subtotal'], (float) $r['admin_fee'], (float) $r['total_amount']], $rows);
                $result['summary'] = [
                    'Transaksi lunas' => (string) count($rows),
                    'Tiket terjual'   => (string) array_sum(array_column($rows, 'qty')),
                    'Total penjualan' => rupiah(array_sum(array_column($rows, 'total_amount'))),
                ];
                break;

            case 'payments':
                $b = $this->db->table('payments')
                    ->select('payments.payment_reference, payments.created_at, bookings.booking_code, events.event_name,
                        payments.payment_method, payments.payment_status, payments.paid_at, payments.amount')
                    ->join('bookings', 'bookings.id = payments.booking_id')
                    ->join('events', 'events.id = bookings.event_id')
                    ->where('payments.created_at >=', $from)->where('payments.created_at <=', $to)
                    ->orderBy('payments.created_at', 'DESC');
                $rows              = $scope($b)->get()->getResultArray();
                $result['columns'] = ['Referensi', 'Dibuat', 'Kode Booking', 'Acara', 'Metode', 'Status', 'Dibayar', 'Nominal'];
                $result['money']   = [7];
                $result['rows']    = array_map(static fn ($r) => [$r['payment_reference'], $r['created_at'], $r['booking_code'], $r['event_name'], $r['payment_method'], $r['payment_status'], $r['paid_at'] ?? '-', (float) $r['amount']], $rows);
                $paid              = array_filter($rows, static fn ($r) => $r['payment_status'] === 'paid');
                $result['summary'] = [
                    'Jumlah transaksi' => (string) count($rows),
                    'Berhasil'         => (string) count($paid),
                    'Nominal berhasil' => rupiah(array_sum(array_column($paid, 'amount'))),
                ];
                break;

            case 'revenue':
                $b = $this->db->table('events')
                    ->select("events.event_name, events.event_date,
                        COUNT(bookings.id) AS trx,
                        COALESCE(SUM(bookings.subtotal),0) AS ticket_revenue,
                        COALESCE(SUM(bookings.admin_fee),0) AS fee,
                        COALESCE(SUM(bookings.total_amount),0) AS total", false)
                    ->join('bookings', "bookings.event_id = events.id AND bookings.status = 'paid' AND bookings.paid_at BETWEEN " . $this->db->escape($from) . ' AND ' . $this->db->escape($to), 'left', false)
                    ->where('events.deleted_at', null)
                    ->groupBy('events.id')->orderBy('total', 'DESC');
                $rows              = $scope($b)->get()->getResultArray();
                $result['columns'] = ['Acara', 'Tanggal', 'Transaksi', 'Pendapatan Tiket', 'Biaya Admin', 'Total'];
                $result['money']   = [3, 4, 5];
                $result['rows']    = array_map(static fn ($r) => [$r['event_name'], $r['event_date'], (int) $r['trx'], (float) $r['ticket_revenue'], (float) $r['fee'], (float) $r['total']], $rows);
                $result['summary'] = ['Total pendapatan' => rupiah(array_sum(array_column($rows, 'total')))];
                break;

            case 'per_category':
                $b = $this->db->table('booking_items')
                    ->select('events.event_name, booking_items.ticket_name, SUM(booking_items.quantity) AS qty,
                        booking_items.unit_price, SUM(booking_items.subtotal) AS revenue', false)
                    ->join('bookings', 'bookings.id = booking_items.booking_id')
                    ->join('events', 'events.id = bookings.event_id')
                    ->where('bookings.status', 'paid')
                    ->where('bookings.paid_at >=', $from)->where('bookings.paid_at <=', $to)
                    ->groupBy('booking_items.ticket_category_id, booking_items.ticket_name, booking_items.unit_price, events.event_name')
                    ->orderBy('events.event_name')->orderBy('revenue', 'DESC');
                $rows              = $scope($b)->get()->getResultArray();
                $result['columns'] = ['Acara', 'Kategori Tiket', 'Terjual', 'Harga', 'Pendapatan'];
                $result['money']   = [3, 4];
                $result['rows']    = array_map(static fn ($r) => [$r['event_name'], $r['ticket_name'], (int) $r['qty'], (float) $r['unit_price'], (float) $r['revenue']], $rows);
                $result['summary'] = ['Tiket terjual' => (string) array_sum(array_column($rows, 'qty'))];
                break;

            case 'participants':
            case 'attendance':
                $b = $this->db->table('e_tickets')
                    ->select('e_tickets.ticket_code, e_tickets.attendee_name, e_tickets.attendee_email, booking_items.ticket_name,
                        bookings.booking_code, events.event_name, e_tickets.status, e_tickets.used_at')
                    ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
                    ->join('bookings', 'bookings.id = booking_items.booking_id')
                    ->join('events', 'events.id = bookings.event_id')
                    ->where('e_tickets.issued_at >=', $from)->where('e_tickets.issued_at <=', $to)
                    ->orderBy('events.event_name')->orderBy('e_tickets.attendee_name');
                $rows = $scope($b)->get()->getResultArray();
                $used = count(array_filter($rows, static fn ($r) => $r['status'] === 'used'));
                if ($type === 'participants') {
                    $result['columns'] = ['Kode Tiket', 'Nama Peserta', 'Email', 'Kategori', 'Kode Booking', 'Acara', 'Status'];
                    $result['rows']    = array_map(static fn ($r) => [$r['ticket_code'], $r['attendee_name'], $r['attendee_email'], $r['ticket_name'], $r['booking_code'], $r['event_name'], $r['status']], $rows);
                    $result['summary'] = ['Jumlah peserta' => (string) count($rows)];
                } else {
                    $result['columns'] = ['Kode Tiket', 'Nama Peserta', 'Kategori', 'Acara', 'Kehadiran', 'Waktu Check-in'];
                    $result['rows']    = array_map(static fn ($r) => [$r['ticket_code'], $r['attendee_name'], $r['ticket_name'], $r['event_name'], $r['status'] === 'used' ? 'Hadir' : 'Belum hadir', $r['used_at'] ?? '-'], $rows);
                    $pct               = count($rows) ? round($used / count($rows) * 100, 1) : 0;
                    $result['summary'] = ['Peserta' => (string) count($rows), 'Hadir' => (string) $used, 'Persentase kehadiran' => $pct . '%'];
                }
                break;
        }

        return $result;
    }

    /** FR-061..067 format PDF. */
    public function toPdf(array $report, array $filters): string
    {
        $html = view('reports/pdf', ['report' => $report, 'filters' => $filters]);

        return (new PdfService())->render($html, 'A4', count($report['columns']) > 6 ? 'landscape' : 'portrait');
    }

    /** FR-061..067 format Excel (.xlsx). */
    public function toExcel(array $report, array $filters): string
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            throw new RuntimeException('Library phpoffice/phpspreadsheet belum terpasang. Jalankan composer install.');
        }
        $ss    = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle(mb_substr($report['title'], 0, 31));

        $sheet->setCellValue('A1', 'TIKETIN - Laporan ' . $report['title']);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $period = (! empty($filters['from']) || ! empty($filters['to']))
            ? 'Periode: ' . ($filters['from'] ?: '-') . ' s.d. ' . ($filters['to'] ?: '-')
            : 'Periode: semua';
        $sheet->setCellValue('A2', $period . ' | Dicetak: ' . date('d/m/Y H:i'));

        $headerRow = 4;
        $colCount  = count($report['columns']);
        foreach ($report['columns'] as $i => $col) {
            $sheet->setCellValue([$i + 1, $headerRow], $col);
        }
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '123B72']],
        ]);

        $r = $headerRow + 1;
        foreach ($report['rows'] as $row) {
            foreach (array_values($row) as $i => $val) {
                $sheet->setCellValue([$i + 1, $r], $val);
            }
            $r++;
        }
        foreach ($report['money'] as $idx) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->getStyle("{$col}" . ($headerRow + 1) . ":{$col}{$r}")->getNumberFormat()->setFormatCode('"Rp"#,##0');
        }

        $r++;
        foreach ($report['summary'] as $label => $value) {
            $sheet->setCellValue([1, $r], $label);
            $sheet->setCellValue([2, $r], $value);
            $sheet->getStyle("A{$r}")->getFont()->setBold(true);
            $r++;
        }
        for ($i = 1; $i <= $colCount; $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }
}
